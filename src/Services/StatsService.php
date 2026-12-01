<?php
declare(strict_types=1);

namespace ThaiLottery\Services;

use DateTimeImmutable;
use InvalidArgumentException;
use ThaiLottery\Importers\LotteryImporter;
use ThaiLottery\Repositories\DrawRepository;

class StatsService
{
    public const VALID_PRIZE_TYPES = [
        2 => ['all', 'top_2', 'bottom_2'],
        3 => ['all', 'top_3', 'front_3', 'bottom_3'],
    ];

    public const PRIZE_LABELS = [
        'all' => 'รวมทุกประเภท',
        'top_2' => '2 ตัวบน (ท้ายรางวัลที่ 1)',
        'bottom_2' => '2 ตัวล่าง',
        'top_3' => '3 ตัวบน (ท้ายรางวัลที่ 1)',
        'front_3' => 'เลขหน้า 3 ตัว',
        'bottom_3' => 'เลขท้าย 3 ตัว',
    ];

    private DrawRepository $repo;

    public function __construct(DrawRepository $repo)
    {
        $this->repo = $repo;
    }

    public function normalizePrizeType(int $digits, string $prizeType): string
    {
        if (!isset(self::VALID_PRIZE_TYPES[$digits])) {
            throw new InvalidArgumentException('จำนวนหลักต้องเป็น 2 หรือ 3 เท่านั้น');
        }
        $prizeType = strtolower(trim($prizeType));
        if (!in_array($prizeType, self::VALID_PRIZE_TYPES[$digits], true)) {
            return $digits === 2 ? 'bottom_2' : 'top_3';
        }
        return $prizeType;
    }

    /**
     * Build complete statistics array for all possible numbers in the given window.
     *
     * @return array{
     *   meta: array,
     *   all_numbers: array<int, array>
     * }
     */
    public function getFullNumberStats(
        int $digits,
        string $prizeType,
        int $years,
        string $matchMode = 'exact'
    ): array {
        $digits = $digits === 3 ? 3 : 2;
        $prizeType = $this->normalizePrizeType($digits, $prizeType);
        $years = max(1, min(30, $years));
        $matchMode = $matchMode === 'permutation' ? 'permutation' : 'exact';

        $summary = $this->repo->getDatasetSummary();
        $anchorDate = $summary['max_date'] ?? date('Y-m-d');
        $cutoffDate = (new DateTimeImmutable($anchorDate))
            ->modify("-{$years} years")
            ->format('Y-m-d');

        $drawDates = $this->repo->getDrawDatesSince($cutoffDate, $prizeType === 'front_3' ? 'front_3' : null);
        $totalDraws = count($drawDates);

        // Map draw_date -> draws_ago index (0 = latest draw, 1 = previous draw, ...)
        $dateIndexMap = [];
        foreach ($drawDates as $idx => $dDate) {
            $dateIndexMap[$dDate] = $idx;
        }

        $freqMap = $this->repo->getFrequencyMap($digits, $prizeType, $cutoffDate, $matchMode);
        $universe = $this->buildNumberUniverse($digits, $matchMode);

        $totalOccurrences = 0;
        foreach ($freqMap as $row) {
            $totalOccurrences += $row['hit_count'];
        }

        $allNumbers = [];
        $neverDrawnCount = 0;

        foreach ($universe as $num) {
            $info = $freqMap[$num] ?? null;
            $hits = $info ? $info['hit_count'] : 0;
            $lastDate = $info ? $info['last_draw_date'] : null;
            $firstDate = $info ? $info['first_draw_date'] : null;

            if ($hits === 0) {
                $neverDrawnCount++;
                $drawsSinceLast = $totalDraws;
            } else {
                $drawsSinceLast = $dateIndexMap[$lastDate] ?? $totalDraws;
            }

            $hitRatePct = $totalDraws > 0 ? round(($hits / $totalDraws) * 100, 2) : 0.0;
            $sharePct = $totalOccurrences > 0 ? round(($hits / $totalOccurrences) * 100, 3) : 0.0;

            $allNumbers[] = [
                'number' => $num,
                'hit_count' => $hits,
                'hit_rate_pct' => $hitRatePct,
                'share_pct' => $sharePct,
                'last_draw_date' => $lastDate,
                'first_draw_date' => $firstDate,
                'draws_since_last' => $drawsSinceLast,
            ];
        }

        $universeSize = count($universe);
        $avgFreq = $universeSize > 0 ? round($totalOccurrences / $universeSize, 2) : 0.0;

        $historicalNotice = null;
        if ($digits === 3 && in_array($prizeType, ['front_3', 'bottom_3', 'all'], true) && $cutoffDate < LotteryImporter::FRONT_3_START_DATE) {
            if ($prizeType === 'front_3') {
                $historicalNotice = 'หมายเหตุ: รางวัลเลขหน้า 3 ตัวเริ่มออกครั้งแรกงวดวันที่ 1 ก.ย. 2558 (2015) สถิติจึงนับเฉพาะงวดที่มีรางวัลประเภทนี้จริง';
            } else {
                $historicalNotice = 'หมายเหตุ: ก่อนงวดวันที่ 1 ก.ย. 2558 (2015) สลากกินแบ่งมีเลขท้าย 3 ตัวจำนวน 4 รางวัล และยังไม่มีเลขหน้า 3 ตัว ระบบคำนวณตามข้อมูลจริงของแต่ละยุค';
            }
        }

        return [
            'meta' => [
                'digits' => $digits,
                'prize_type' => $prizeType,
                'prize_label' => self::PRIZE_LABELS[$prizeType] ?? $prizeType,
                'years' => $years,
                'match_mode' => $matchMode,
                'cutoff_date' => $cutoffDate,
                'latest_date' => $anchorDate,
                'total_draws' => $totalDraws,
                'total_occurrences' => $totalOccurrences,
                'universe_size' => $universeSize,
                'never_drawn_count' => $neverDrawnCount,
                'avg_frequency' => $avgFreq,
                'historical_notice' => $historicalNotice,
                'is_sample_dataset' => $summary['is_sample_dataset'],
            ],
            'all_numbers' => $allNumbers,
        ];
    }

    /**
     * Full dashboard payload: Hot, Cold, Overdue, Digit Distribution, and 5y vs 10y vs 20y consistency comparison.
     */
    public function getDashboardStats(
        int $digits,
        string $prizeType,
        int $years,
        string $matchMode = 'exact',
        int $topLimit = 20
    ): array {
        $topLimit = max(5, min(100, $topLimit));
        $full = $this->getFullNumberStats($digits, $prizeType, $years, $matchMode);
        $all = $full['all_numbers'];
        $meta = $full['meta'];

        // Hot numbers: highest frequency first, tie-break by most recently drawn
        $hot = $all;
        usort($hot, static function (array $a, array $b): int {
            if ($b['hit_count'] !== $a['hit_count']) {
                return $b['hit_count'] <=> $a['hit_count'];
            }
            if ($a['draws_since_last'] !== $b['draws_since_last']) {
                return $a['draws_since_last'] <=> $b['draws_since_last'];
            }
            return strcmp($a['number'], $b['number']);
        });

        // Cold numbers: lowest frequency first, tie-break by longest gap
        $cold = $all;
        usort($cold, static function (array $a, array $b): int {
            if ($a['hit_count'] !== $b['hit_count']) {
                return $a['hit_count'] <=> $b['hit_count'];
            }
            if ($b['draws_since_last'] !== $a['draws_since_last']) {
                return $b['draws_since_last'] <=> $a['draws_since_last'];
            }
            return strcmp($a['number'], $b['number']);
        });

        // Overdue numbers: longest draws_since_last first, tie-break by highest historical hits (popular but missing recently)
        $overdue = $all;
        usort($overdue, static function (array $a, array $b): int {
            if ($b['draws_since_last'] !== $a['draws_since_last']) {
                return $b['draws_since_last'] <=> $a['draws_since_last'];
            }
            if ($b['hit_count'] !== $a['hit_count']) {
                return $b['hit_count'] <=> $a['hit_count'];
            }
            return strcmp($a['number'], $b['number']);
        });

        // Per-position digit frequency (0-9)
        $digitDistribution = $this->computeDigitDistribution(
            $meta['digits'],
            $meta['prize_type'],
            $meta['cutoff_date']
        );

        // Multi-window comparison (5y vs 10y vs 20y) for the top consistent numbers
        $comparison = $this->computeMultiWindowComparison(
            $meta['digits'],
            $meta['prize_type'],
            $meta['match_mode'],
            $meta['latest_date'],
            12
        );

        return [
            'meta' => $meta,
            'hot_numbers' => array_slice($hot, 0, $topLimit),
            'cold_numbers' => array_slice($cold, 0, $topLimit),
            'overdue_numbers' => array_slice($overdue, 0, $topLimit),
            'digit_distribution' => $digitDistribution,
            'multi_window_comparison' => $comparison,
        ];
    }

    /**
     * Public helper: Compute consistency scores across 5y, 10y, and 20y windows keyed by number.
     *
     * @return array<string, array{hits_5y: int, hits_10y: int, hits_20y: int, consistency_score: float}>
     */
    public function getMultiWindowScoreMap(
        int $digits,
        string $prizeType,
        string $matchMode = 'exact',
        ?string $anchorDate = null
    ): array {
        $digits = $digits === 3 ? 3 : 2;
        $prizeType = $this->normalizePrizeType($digits, $prizeType);
        $matchMode = $matchMode === 'permutation' ? 'permutation' : 'exact';

        if ($anchorDate === null) {
            $summary = $this->repo->getDatasetSummary();
            $anchorDate = $summary['max_date'] ?? date('Y-m-d');
        }

        $windows = [5, 10, 20];
        $maps = [];
        $totals = [];

        foreach ($windows as $y) {
            $cutoff = (new DateTimeImmutable($anchorDate))->modify("-{$y} years")->format('Y-m-d');
            $maps[$y] = $this->repo->getFrequencyMap($digits, $prizeType, $cutoff, $matchMode);
            $totals[$y] = array_sum(array_map(static fn($r) => $r['hit_count'], $maps[$y]));
        }

        $result = [];
        foreach ($maps[20] as $row20) {
            $num = (string) $row20['number'];
            $c5 = $maps[5][$num]['hit_count'] ?? 0;
            $c10 = $maps[10][$num]['hit_count'] ?? 0;
            $c20 = $row20['hit_count'];

            $r5 = $totals[5] > 0 ? ($c5 / $totals[5]) : 0.0;
            $r10 = $totals[10] > 0 ? ($c10 / $totals[10]) : 0.0;
            $r20 = $totals[20] > 0 ? ($c20 / $totals[20]) : 0.0;
            $score = ($r5 * 0.40) + ($r10 * 0.35) + ($r20 * 0.25);

            $result[$num] = [
                'hits_5y' => $c5,
                'hits_10y' => $c10,
                'hits_20y' => $c20,
                'consistency_score' => round($score * 1000, 2),
                'last_draw_date' => $row20['last_draw_date'] ?? null,
            ];
        }

        return $result;
    }

    /**
     * Public helper: Count digit 0..9 occurrences overall and per position (หลักร้อย/สิบ/หน่วย).
     */
    public function getDigitDistribution(int $digits, string $prizeType, int $years): array
    {
        $digits = $digits === 3 ? 3 : 2;
        $prizeType = $this->normalizePrizeType($digits, $prizeType);
        $years = max(1, min(30, $years));
        $summary = $this->repo->getDatasetSummary();
        $anchorDate = $summary['max_date'] ?? date('Y-m-d');
        $cutoffDate = (new DateTimeImmutable($anchorDate))->modify("-{$years} years")->format('Y-m-d');

        return $this->computeDigitDistribution($digits, $prizeType, $cutoffDate);
    }

    /**
     * Compare top numbers across 5, 10, and 20 years simultaneously.
     */
    private function computeMultiWindowComparison(
        int $digits,
        string $prizeType,
        string $matchMode,
        string $anchorDate,
        int $limit = 12
    ): array {
        $scoreMap = $this->getMultiWindowScoreMap($digits, $prizeType, $matchMode, $anchorDate);
        $scored = [];

        foreach ($scoreMap as $num => $row) {
            $scored[] = [
                'number' => str_pad((string) $num, $digits, '0', STR_PAD_LEFT),
                'hits_5y' => $row['hits_5y'],
                'hits_10y' => $row['hits_10y'],
                'hits_20y' => $row['hits_20y'],
                'consistency_score' => $row['consistency_score'],
                'last_draw_date' => $row['last_draw_date'],
            ];
        }

        usort($scored, static function (array $a, array $b): int {
            if ($b['consistency_score'] !== $a['consistency_score']) {
                return $b['consistency_score'] <=> $a['consistency_score'];
            }
            return $b['hits_20y'] <=> $a['hits_20y'];
        });

        return array_slice($scored, 0, $limit);
    }

    /**
     * Count digit 0..9 occurrences overall and per position (หลักร้อย/สิบ/หน่วย).
     */
    private function computeDigitDistribution(int $digits, string $prizeType, string $cutoffDate): array
    {
        $rawNumbers = $this->repo->getRawNumbersInWindow($digits, $prizeType, $cutoffDate);
        $overall = array_fill(0, 10, 0);
        $positions = [];
        for ($p = 0; $p < $digits; $p++) {
            $positions[$p] = array_fill(0, 10, 0);
        }

        foreach ($rawNumbers as $num) {
            if (strlen($num) !== $digits) {
                continue;
            }
            for ($p = 0; $p < $digits; $p++) {
                $d = (int) $num[$p];
                if ($d >= 0 && $d <= 9) {
                    $overall[$d]++;
                    $positions[$p][$d]++;
                }
            }
        }

        $positionLabels = $digits === 2
            ? ['หลักสิบ', 'หลักหน่วย']
            : ['หลักร้อย', 'หลักสิบ', 'หลักหน่วย'];

        $formattedPositions = [];
        foreach ($positions as $idx => $counts) {
            $formattedPositions[] = [
                'label' => $positionLabels[$idx],
                'counts' => $counts,
            ];
        }

        return [
            'overall' => $overall,
            'positions' => $formattedPositions,
        ];
    }

    /**
     * Build complete universe of numbers (exact or sorted combinations).
     *
     * @return string[]
     */
    private function buildNumberUniverse(int $digits, string $matchMode): array
    {
        $max = $digits === 3 ? 999 : 99;
        if ($matchMode === 'exact') {
            $list = [];
            for ($i = 0; $i <= $max; $i++) {
                $list[] = str_pad((string) $i, $digits, '0', STR_PAD_LEFT);
            }
            return $list;
        }

        $unique = [];
        for ($i = 0; $i <= $max; $i++) {
            $s = LotteryImporter::sortDigits(str_pad((string) $i, $digits, '0', STR_PAD_LEFT));
            $unique[$s] = $s;
        }
        $values = array_values($unique);
        sort($values, SORT_STRING);
        return $values;
    }
}
