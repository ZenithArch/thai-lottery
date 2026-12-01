<?php
declare(strict_types=1);

namespace ThaiLottery\Services;

use DateTimeImmutable;
use PDO;
use ThaiLottery\Repositories\DrawRepository;

class UpcomingDrawService
{
    private const THAI_WEEKDAYS = [
        1 => 'วันจันทร์',
        2 => 'วันอังคาร',
        3 => 'วันพุธ',
        4 => 'วันพฤหัสบดี',
        5 => 'วันศุกร์',
        6 => 'วันเสาร์',
        7 => 'วันอาทิตย์',
    ];

    private const THAI_MONTHS = [
        1 => 'มกราคม',
        2 => 'กุมภาพันธ์',
        3 => 'มีนาคม',
        4 => 'เมษายน',
        5 => 'พฤษภาคม',
        6 => 'มิถุนายน',
        7 => 'กรกฎาคม',
        8 => 'สิงหาคม',
        9 => 'กันยายน',
        10 => 'ตุลาคม',
        11 => 'พฤศจิกายน',
        12 => 'ธันวาคม',
    ];

    private PDO $pdo;
    private DrawRepository $repo;
    private StatsService $statsService;

    public function __construct(PDO $pdo, DrawRepository $repo, StatsService $statsService)
    {
        $this->pdo = $pdo;
        $this->repo = $repo;
        $this->statsService = $statsService;
    }

    /**
     * Detect the upcoming Thai Government Lottery draw date (within the 15-day pre-draw window)
     * or normalize a user-selected target date.
     */
    public function resolveTargetDraw(?string $explicitDate = null): array
    {
        $today = new DateTimeImmutable('today');
        $summary = $this->repo->getDatasetSummary();
        $latestStored = $summary['max_date'] ?? null;

        if ($explicitDate !== null && preg_match('/^\d{4}-\d{2}-\d{2}$/', trim($explicitDate))) {
            $target = new DateTimeImmutable(trim($explicitDate));
        } else {
            $target = $this->computeNextDrawDate($today, $latestStored);
        }

        $diff = (int) $today->diff($target)->format('%r%a');
        $month = (int) $target->format('n');
        $day = (int) $target->format('j');
        $weekdayIso = (int) $target->format('N');

        [$slotKey, $slotLabel, $dayMin, $dayMax] = $this->classifyDaySlot($day);

        // Build quick upcoming draw date choices (next 4 scheduled draws)
        $upcomingOptions = $this->generateUpcomingSchedule($today, $latestStored, 4);

        return [
            'target_date' => $target->format('Y-m-d'),
            'thai_date' => sprintf('%d %s %d', $day, self::THAI_MONTHS[$month], (int) $target->format('Y') + 543),
            'short_calendar_label' => sprintf('%d %s', $day, self::THAI_MONTHS[$month]),
            'month' => $month,
            'month_name' => self::THAI_MONTHS[$month],
            'day' => $day,
            'weekday_iso' => $weekdayIso,
            'weekday_name' => self::THAI_WEEKDAYS[$weekdayIso],
            'slot_key' => $slotKey,
            'slot_label' => $slotLabel,
            'slot_day_range' => [$dayMin, $dayMax],
            'days_remaining' => $diff,
            'is_draw_day' => $diff === 0,
            'within_15_days' => $diff >= 0 && $diff <= 15,
            'countdown_label' => $diff === 0
                ? 'วันออกรางวัลวันนี้!'
                : ($diff > 0 ? "อีก {$diff} วันก่อนออกรางวัล" : 'งวดย้อนหลัง (โหมดจำลองวิเคราะห์)'),
            'upcoming_options' => $upcomingOptions,
        ];
    }

    /**
     * Full 6-dimension Pre-Draw Analytics for the upcoming draw (e.g., 1 December).
     */
    public function analyze(int $digits, string $prizeType, int $years = 20, ?string $explicitTargetDate = null): array
    {
        $digits = $digits === 3 ? 3 : 2;
        $prizeType = $this->statsService->normalizePrizeType($digits, $prizeType);
        $years = max(5, min(30, $years));

        $targetInfo = $this->resolveTargetDraw($explicitTargetDate);
        $summary = $this->repo->getDatasetSummary();
        $anchorDate = $summary['max_date'] ?? date('Y-m-d');
        $cutoffDate = (new DateTimeImmutable($anchorDate))->modify("-{$years} years")->format('Y-m-d');

        // Load all draws and target prize numbers within window once (fast in-memory analytics over <=480 draws)
        $draws = $this->loadDrawsWithNumbers($cutoffDate, $digits, $prizeType);
        $allDrawsChrono = $this->loadDrawsWithNumbers('2000-01-01', $digits, $prizeType);

        // Dimension 1: Exact same calendar draw (e.g. every Dec 1-2 across past 20 years)
        [$dayMin, $dayMax] = $targetInfo['slot_day_range'];
        $sameDateDraws = array_values(array_filter(
            $draws,
            static fn(array $d): bool => $d['draw_month'] === $targetInfo['month']
                && $d['draw_day'] >= $dayMin
                && $d['draw_day'] <= $dayMax
        ));
        $sameDateFreq = $this->countNumberFreq($sameDateDraws);
        $sameDateDigits = $this->countDigitFreq($sameDateDraws);

        // Dimension 2: Same calendar month (e.g. all December draws)
        $sameMonthDraws = array_values(array_filter(
            $draws,
            static fn(array $d): bool => $d['draw_month'] === $targetInfo['month']
        ));
        $sameMonthFreq = $this->countNumberFreq($sameMonthDraws);
        $sameMonthDigits = $this->countDigitFreq($sameMonthDraws);

        // Dimension 3: Same day of week (e.g. all Tuesday draws)
        $sameWeekdayDraws = array_values(array_filter(
            $draws,
            static fn(array $d): bool => $d['weekday_iso'] === $targetInfo['weekday_iso']
        ));
        $sameWeekdayFreq = $this->countNumberFreq($sameWeekdayDraws);

        // Dimension 4: Same monthly cycle slot (early month 1-2 vs mid month 15-17 vs late 30-31)
        $sameSlotDraws = array_values(array_filter(
            $draws,
            static fn(array $d): bool => $d['draw_day'] >= $dayMin && $d['draw_day'] <= $dayMax
        ));
        $sameSlotFreq = $this->countNumberFreq($sameSlotDraws);

        // Dimension 5: 15-Day Follow-up / Transition after the latest draw's winning number
        $followup = $this->analyzePostLatestFollowup($allDrawsChrono, $digits, $prizeType);

        // Dimension 6: Composite Decision Watchlist (blends all 5 signals + overall overdue)
        $fullStats = $this->statsService->getFullNumberStats($digits, $prizeType, $years, 'exact');
        $watchlist = $this->buildDecisionWatchlist(
            $fullStats['all_numbers'],
            $sameDateFreq,
            $sameMonthFreq,
            $sameWeekdayFreq,
            $sameSlotFreq,
            $followup['next_freq_map'],
            $targetInfo,
            $followup['trigger_number']
        );

        // Hydrate full breakdown for the same-calendar-date historical table (e.g. all past Dec 1 draws)
        $sameDateHistory = $this->hydrateDrawHistory(
            array_map(static fn(array $d): string => $d['draw_date'], $sameDateDraws)
        );

        return [
            'target' => $targetInfo,
            'meta' => [
                'digits' => $digits,
                'prize_type' => $prizeType,
                'prize_label' => StatsService::PRIZE_LABELS[$prizeType] ?? $prizeType,
                'years' => $years,
                'cutoff_date' => $cutoffDate,
                'total_draws_analyzed' => count($draws),
                'disclaimer' => 'สถิตินี้คำนวณจากผลสลากจริงในอดีตเพื่อประกอบการวิเคราะห์และตัดสินใจเท่านั้น การออกรางวัลแต่ละงวดเป็นเหตุการณ์อิสระต่อกัน',
            ],
            'dimensions' => [
                'same_calendar_draw' => [
                    'label' => "สถิติเฉพาะงวด {$targetInfo['short_calendar_label']} ย้อนหลัง",
                    'draw_count' => count($sameDateDraws),
                    'top_numbers' => array_slice($this->formatFreqList($sameDateFreq, count($sameDateDraws)), 0, 12),
                    'hot_digits' => $this->formatTopDigits($sameDateDigits),
                    'history' => $sameDateHistory,
                ],
                'same_month' => [
                    'label' => "สถิติเดือน{$targetInfo['month_name']}ทั้งหมด",
                    'draw_count' => count($sameMonthDraws),
                    'top_numbers' => array_slice($this->formatFreqList($sameMonthFreq, count($sameMonthDraws)), 0, 12),
                    'hot_digits' => $this->formatTopDigits($sameMonthDigits),
                ],
                'same_weekday' => [
                    'label' => "สถิติหวยออก{$targetInfo['weekday_name']}",
                    'draw_count' => count($sameWeekdayDraws),
                    'top_numbers' => array_slice($this->formatFreqList($sameWeekdayFreq, count($sameWeekdayDraws)), 0, 12),
                ],
                'same_cycle_slot' => [
                    'label' => "สถิติ{$targetInfo['slot_label']}",
                    'draw_count' => count($sameSlotDraws),
                    'top_numbers' => array_slice($this->formatFreqList($sameSlotFreq, count($sameSlotDraws)), 0, 12),
                ],
                'post_latest_followup' => $followup['public'],
            ],
            'decision_watchlist' => array_slice($watchlist, 0, 15),
        ];
    }

    /**
     * Return score map keyed by number for RandomizerService mode `upcoming_draw_weighted`.
     *
     * @return array<string, float>
     */
    public function getUpcomingScoreMap(int $digits, string $prizeType, int $years = 20, ?string $targetDate = null): array
    {
        $digits = $digits === 3 ? 3 : 2;
        $prizeType = $this->statsService->normalizePrizeType($digits, $prizeType);
        $years = max(5, min(30, $years));

        $targetInfo = $this->resolveTargetDraw($targetDate);
        $summary = $this->repo->getDatasetSummary();
        $anchorDate = $summary['max_date'] ?? date('Y-m-d');
        $cutoffDate = (new DateTimeImmutable($anchorDate))->modify("-{$years} years")->format('Y-m-d');

        $draws = $this->loadDrawsWithNumbers($cutoffDate, $digits, $prizeType);
        $allDrawsChrono = $this->loadDrawsWithNumbers('2000-01-01', $digits, $prizeType);
        [$dayMin, $dayMax] = $targetInfo['slot_day_range'];

        $sameDateFreq = $this->countNumberFreq(array_filter(
            $draws,
            static fn(array $d): bool => $d['draw_month'] === $targetInfo['month'] && $d['draw_day'] >= $dayMin && $d['draw_day'] <= $dayMax
        ));
        $sameMonthFreq = $this->countNumberFreq(array_filter(
            $draws,
            static fn(array $d): bool => $d['draw_month'] === $targetInfo['month']
        ));
        $sameWeekdayFreq = $this->countNumberFreq(array_filter(
            $draws,
            static fn(array $d): bool => $d['weekday_iso'] === $targetInfo['weekday_iso']
        ));
        $sameSlotFreq = $this->countNumberFreq(array_filter(
            $draws,
            static fn(array $d): bool => $d['draw_day'] >= $dayMin && $d['draw_day'] <= $dayMax
        ));
        $followup = $this->analyzePostLatestFollowup($allDrawsChrono, $digits, $prizeType);

        $fullStats = $this->statsService->getFullNumberStats($digits, $prizeType, $years, 'exact');
        $watchlist = $this->buildDecisionWatchlist(
            $fullStats['all_numbers'],
            $sameDateFreq,
            $sameMonthFreq,
            $sameWeekdayFreq,
            $sameSlotFreq,
            $followup['next_freq_map'],
            $targetInfo,
            $followup['trigger_number']
        );

        $scores = [];
        foreach ($watchlist as $row) {
            $scores[$row['number']] = $row['decision_score'];
        }
        return $scores;
    }

    /**
     * Build ranked Decision Watchlist combining all contextual pre-draw signals.
     */
    private function buildDecisionWatchlist(
        array $allNumbers,
        array $sameDateFreq,
        array $sameMonthFreq,
        array $sameWeekdayFreq,
        array $sameSlotFreq,
        array $followupFreq,
        array $targetInfo,
        ?string $triggerNumber
    ): array {
        $list = [];

        foreach ($allNumbers as $item) {
            $num = (string) $item['number'];
            $cDate = $sameDateFreq[$num]['count'] ?? 0;
            $cMonth = $sameMonthFreq[$num]['count'] ?? 0;
            $cWeek = $sameWeekdayFreq[$num]['count'] ?? 0;
            $cSlot = $sameSlotFreq[$num]['count'] ?? 0;
            $cFollow = $followupFreq[$num]['count'] ?? 0;

            // Weighted multi-signal score emphasizing exact calendar match + month + weekday + transition
            $score = ($cDate * 4.5)
                + ($cMonth * 2.2)
                + ($cWeek * 1.8)
                + ($cSlot * 0.7)
                + ($cFollow * 3.5)
                + ($item['hit_count'] * 0.35);

            $signals = [];
            if ($cDate > 0) {
                $signals[] = "งวด {$targetInfo['short_calendar_label']} ({$cDate} ครั้ง)";
            }
            if ($cMonth > 0) {
                $signals[] = "เดือน{$targetInfo['month_name']} ({$cMonth} ครั้ง)";
            }
            if ($cWeek > 0) {
                $signals[] = "{$targetInfo['weekday_name']} ({$cWeek} ครั้ง)";
            }
            if ($cFollow > 0 && $triggerNumber !== null) {
                $signals[] = "ตามหลัง {$triggerNumber} ({$cFollow} ครั้ง)";
            }
            if ($cSlot >= 2 && count($signals) < 3) {
                $signals[] = "{$targetInfo['slot_label']} ({$cSlot} ครั้ง)";
            }

            $list[] = [
                'number' => $num,
                'decision_score' => round($score, 2),
                'same_date_hits' => $cDate,
                'same_month_hits' => $cMonth,
                'same_weekday_hits' => $cWeek,
                'same_slot_hits' => $cSlot,
                'followup_hits' => $cFollow,
                'total_hits' => $item['hit_count'],
                'draws_since_last' => $item['draws_since_last'],
                'last_draw_date' => $item['last_draw_date'],
                'signals' => $signals,
            ];
        }

        usort($list, static function (array $a, array $b): int {
            if ($b['decision_score'] !== $a['decision_score']) {
                return $b['decision_score'] <=> $a['decision_score'];
            }
            if ($b['same_date_hits'] !== $a['same_date_hits']) {
                return $b['same_date_hits'] <=> $a['same_date_hits'];
            }
            return $b['total_hits'] <=> $a['total_hits'];
        });

        return $list;
    }

    /**
     * Analyze what numbers historically followed ~15 days after the latest draw's winning number.
     */
    private function analyzePostLatestFollowup(array $drawsDesc, int $digits, string $prizeType): array
    {
        if (count($drawsDesc) < 2) {
            return [
                'trigger_number' => null,
                'next_freq_map' => [],
                'public' => [
                    'label' => 'สถิติเลขที่มักออกตามหลังงวดล่าสุด',
                    'trigger_draw_date' => null,
                    'trigger_number' => null,
                    'matched_past_occurrences' => 0,
                    'top_numbers' => [],
                ],
            ];
        }

        // drawsDesc is ordered newest -> oldest; reverse to oldest -> newest
        $chrono = array_reverse($drawsDesc);
        $latest = $chrono[count($chrono) - 1];

        // Use the primary number of latest draw (or its 2-digit suffix for broader 3-digit matching)
        $triggerNums = $latest['numbers'];
        $primaryTrigger = $triggerNums[0] ?? null;

        $nextDrawMatches = [];
        $matchedPastCount = 0;

        for ($i = 0, $max = count($chrono) - 1; $i < $max; $i++) {
            $curr = $chrono[$i];
            $next = $chrono[$i + 1];

            $hitTrigger = false;
            if ($digits === 2) {
                $hitTrigger = !empty(array_intersect($curr['numbers'], $triggerNums));
            } else {
                // For 3-digit numbers, exact repeats are rare across 474 draws, so match exact OR same last-2 digits
                $triggerSuffixes = array_map(static fn(string $n): string => substr($n, -2), $triggerNums);
                foreach ($curr['numbers'] as $cn) {
                    if (in_array($cn, $triggerNums, true) || in_array(substr($cn, -2), $triggerSuffixes, true)) {
                        $hitTrigger = true;
                        break;
                    }
                }
            }

            if ($hitTrigger) {
                $matchedPastCount++;
                $nextDrawMatches[] = $next;
            }
        }

        $nextFreqMap = $this->countNumberFreq($nextDrawMatches);
        $triggerLabel = $digits === 3 && $primaryTrigger !== null
            ? "ท้าย " . substr($primaryTrigger, -2) . " (จาก {$primaryTrigger})"
            : (string) ($primaryTrigger ?? '-');

        return [
            'trigger_number' => $primaryTrigger,
            'next_freq_map' => $nextFreqMap,
            'public' => [
                'label' => "เลขที่มักออกตามหลังงวดล่าสุด ({$triggerLabel})",
                'trigger_draw_date' => $latest['draw_date'],
                'trigger_number' => $primaryTrigger,
                'trigger_label' => $triggerLabel,
                'matched_past_occurrences' => $matchedPastCount,
                'top_numbers' => array_slice($this->formatFreqList($nextFreqMap, $matchedPastCount), 0, 10),
            ],
        ];
    }

    /**
     * Load draws descending with their filtered numbers array.
     */
    private function loadDrawsWithNumbers(string $cutoffDate, int $digits, string $prizeType): array
    {
        $stmtDraws = $this->pdo->prepare(
            'SELECT id, draw_date, draw_year, draw_month, draw_day, first_prize
             FROM draws
             WHERE draw_date >= :cutoff
             ORDER BY draw_date DESC'
        );
        $stmtDraws->execute([':cutoff' => $cutoffDate]);
        $draws = $stmtDraws->fetchAll();

        if (empty($draws)) {
            return [];
        }

        $params = [
            ':cutoff' => $cutoffDate,
            ':digits' => $digits,
        ];
        $typeSql = '';
        if ($prizeType !== 'all') {
            $typeSql = ' AND prize_type = :prize_type';
            $params[':prize_type'] = $prizeType;
        }

        $stmtNums = $this->pdo->prepare(
            "SELECT draw_id, number_value
             FROM draw_numbers
             WHERE draw_date >= :cutoff
               AND digit_length = :digits
               {$typeSql}
             ORDER BY prize_slot ASC"
        );
        $stmtNums->execute($params);

        $byDraw = [];
        foreach ($stmtNums->fetchAll() as $row) {
            $byDraw[(int) $row['draw_id']][] = (string) $row['number_value'];
        }

        $result = [];
        foreach ($draws as $d) {
            $id = (int) $d['id'];
            $nums = $byDraw[$id] ?? [];
            if (empty($nums)) {
                continue;
            }
            $dateStr = (string) $d['draw_date'];
            $result[] = [
                'id' => $id,
                'draw_date' => $dateStr,
                'draw_year' => (int) $d['draw_year'],
                'draw_month' => (int) $d['draw_month'],
                'draw_day' => (int) $d['draw_day'],
                'weekday_iso' => (int) date('N', strtotime($dateStr)),
                'first_prize' => (string) $d['first_prize'],
                'numbers' => $nums,
            ];
        }

        return $result;
    }

    /**
     * @param array<int, array> $draws
     * @return array<string, array{number: string, count: int, last_date: string}>
     */
    private function countNumberFreq(array $draws): array
    {
        $map = [];
        foreach ($draws as $d) {
            foreach ($d['numbers'] as $num) {
                $k = (string) $num;
                if (!isset($map[$k])) {
                    $map[$k] = ['number' => $k, 'count' => 0, 'last_date' => $d['draw_date']];
                }
                $map[$k]['count']++;
                if ($d['draw_date'] > $map[$k]['last_date']) {
                    $map[$k]['last_date'] = $d['draw_date'];
                }
            }
        }
        return $map;
    }

    /**
     * @param array<int, array> $draws
     * @return array<int, int>
     */
    private function countDigitFreq(array $draws): array
    {
        $counts = array_fill(0, 10, 0);
        foreach ($draws as $d) {
            foreach ($d['numbers'] as $num) {
                foreach (str_split((string) $num) as $ch) {
                    if ($ch >= '0' && $ch <= '9') {
                        $counts[(int) $ch]++;
                    }
                }
            }
        }
        return $counts;
    }

    private function formatFreqList(array $freqMap, int $totalDraws): array
    {
        $list = [];
        foreach ($freqMap as $row) {
            $list[] = [
                'number' => (string) $row['number'],
                'hit_count' => (int) $row['count'],
                'hit_rate_pct' => $totalDraws > 0 ? round(($row['count'] / $totalDraws) * 100, 1) : 0.0,
                'last_draw_date' => (string) $row['last_date'],
            ];
        }

        usort($list, static function (array $a, array $b): int {
            if ($b['hit_count'] !== $a['hit_count']) {
                return $b['hit_count'] <=> $a['hit_count'];
            }
            return strcmp($b['last_draw_date'], $a['last_draw_date']);
        });

        return $list;
    }

    private function formatTopDigits(array $digitCounts): array
    {
        $list = [];
        foreach ($digitCounts as $d => $cnt) {
            $list[] = ['digit' => (string) $d, 'count' => (int) $cnt];
        }
        usort($list, static fn(array $a, array $b): int => $b['count'] <=> $a['count']);
        return $list;
    }

    private function hydrateDrawHistory(array $dates): array
    {
        if (empty($dates)) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($dates), '?'));
        $stmtDraws = $this->pdo->prepare(
            "SELECT id, draw_date, draw_year, first_prize
             FROM draws
             WHERE draw_date IN ({$placeholders})
             ORDER BY draw_date DESC"
        );
        $stmtDraws->execute($dates);
        $draws = $stmtDraws->fetchAll();

        $ids = array_map(static fn($r) => (int) $r['id'], $draws);
        $idPh = implode(',', array_fill(0, count($ids), '?'));
        $stmtNums = $this->pdo->prepare(
            "SELECT draw_id, prize_type, number_value
             FROM draw_numbers
             WHERE draw_id IN ({$idPh})
             ORDER BY prize_type, prize_slot"
        );
        $stmtNums->execute($ids);

        $grouped = [];
        foreach ($stmtNums->fetchAll() as $n) {
            $grouped[(int) $n['draw_id']][$n['prize_type']][] = (string) $n['number_value'];
        }

        $out = [];
        foreach ($draws as $d) {
            $id = (int) $d['id'];
            $g = $grouped[$id] ?? [];
            $out[] = [
                'draw_date' => (string) $d['draw_date'],
                'buddhist_year' => ((int) $d['draw_year']) + 543,
                'first_prize' => (string) $d['first_prize'],
                'top_2' => $g['top_2'][0] ?? substr((string) $d['first_prize'], -2),
                'bottom_2' => $g['bottom_2'][0] ?? '',
                'top_3' => $g['top_3'][0] ?? substr((string) $d['first_prize'], -3),
                'front_3' => $g['front_3'] ?? [],
                'bottom_3' => $g['bottom_3'] ?? [],
            ];
        }

        return $out;
    }

    private function computeNextDrawDate(DateTimeImmutable $today, ?string $latestStored): DateTimeImmutable
    {
        $schedule = $this->generateUpcomingSchedule($today, $latestStored, 1);
        return new DateTimeImmutable($schedule[0]['date']);
    }

    private function generateUpcomingSchedule(DateTimeImmutable $today, ?string $latestStored, int $count = 4): array
    {
        $options = [];
        $cursorMonth = new DateTimeImmutable($today->format('Y-m-01'));
        $todayStr = $today->format('Y-m-d');

        for ($mOffset = 0; $mOffset < 5 && count($options) < $count; $mOffset++) {
            $ym = $cursorMonth->modify("+{$mOffset} months");
            $y = (int) $ym->format('Y');
            $m = (int) $ym->format('n');

            // Standard Thai lottery schedule with common holiday adjustments (Jan 2/17, May 2, Dec 30)
            $days = [1, 16];
            if ($m === 1) {
                $days = [17]; // Jan 1 draw is usually held on Dec 30; Jan 16 shifts to Jan 17 (Teachers' Day)
            } elseif ($m === 5) {
                $days = [2, 16]; // May 1 Labor Day shifts to May 2
            } elseif ($m === 12) {
                $days = [1, 16, 30]; // Year-end draw on Dec 30
            }

            foreach ($days as $d) {
                $iso = sprintf('%04d-%02d-%02d', $y, $m, $d);
                // Keep draws that are today or in the future AND not already published in DB
                if ($iso >= $todayStr && ($latestStored === null || $iso > $latestStored)) {
                    $options[] = [
                        'date' => $iso,
                        'label' => sprintf('%d %s %d', $d, self::THAI_MONTHS[$m], $y + 543),
                    ];
                    if (count($options) >= $count) {
                        break;
                    }
                }
            }
        }

        return $options;
    }

    private function classifyDaySlot(int $day): array
    {
        if ($day <= 5) {
            return ['early', 'งวดต้นเดือน (วันที่ 1–2)', 1, 5];
        }
        if ($day <= 22) {
            return ['mid', 'งวดกลางเดือน (วันที่ 15–17)', 14, 20];
        }
        return ['late', 'งวดปลายเดือน (วันที่ 30–31)', 28, 31];
    }
}
