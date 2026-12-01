<?php
declare(strict_types=1);

namespace ThaiLottery\Services;

use InvalidArgumentException;
use ThaiLottery\Repositories\DrawRepository;

class RandomizerService
{
    public const VALID_MODES = [
        'pure' => 'สุ่มแท้ (Pure CSPRNG — โอกาสเท่ากันทุกเลข)',
        'hot_weighted' => 'ถ่วงน้ำหนักเลขออกบ่อย (Hot-Weighted)',
        'cold_weighted' => 'ถ่วงน้ำหนักเลขออกน้อย (Cold-Weighted)',
        'overdue_weighted' => 'ถ่วงน้ำหนักเลขเว้นช่วงนาน (Overdue-Weighted)',
        'consistent_5_10_20' => 'สูตรเสถียร 5–10–20 ปี (Multi-Window Consistent)',
        'position_digit_weighted' => 'สูตรเด่นแยกตามหลัก (Position-Digit Weighted)',
        'hybrid_hot_overdue' => 'สูตรผสม ฮิตแต่เว้นช่วง (Hot + Overdue Hybrid)',
        'balanced_mix' => 'สูตรจัดพอร์ตสมดุล (Hot + Overdue + Pure Mix)',
        'upcoming_draw_weighted' => 'สูตรวิเคราะห์งวดที่จะถึง (15 วันก่อนออก)',
    ];

    private StatsService $statsService;
    private DrawRepository $repo;
    private ?UpcomingDrawService $upcomingService;

    public function __construct(StatsService $statsService, DrawRepository $repo, ?UpcomingDrawService $upcomingService = null)
    {
        $this->statsService = $statsService;
        $this->repo = $repo;
        $this->upcomingService = $upcomingService;
    }

    /**
     * Generate lottery numbers using selected strategy & advanced constraint filters.
     */
    public function generate(array $options): array
    {
        $digits = ((int) ($options['digits'] ?? 2)) === 3 ? 3 : 2;
        $prizeType = $this->statsService->normalizePrizeType(
            $digits,
            (string) ($options['prize_type'] ?? ($digits === 2 ? 'bottom_2' : 'top_3'))
        );
        $years = max(1, min(30, (int) ($options['years'] ?? 10)));
        $mode = strtolower(trim((string) ($options['mode'] ?? 'hot_weighted')));
        if (!isset(self::VALID_MODES[$mode])) {
            $mode = 'pure';
        }
        $count = max(1, min(50, (int) ($options['count'] ?? 6)));
        $uniqueBatch = !isset($options['unique_batch']) || (bool) $options['unique_batch'];
        $weightStrength = max(0.5, min(5.0, (float) ($options['weight_strength'] ?? 2.0)));
        $includePermutations = !empty($options['include_permutations']);

        // Pull exact historical stats for candidate enrichment and weighting
        $stats = $this->statsService->getFullNumberStats($digits, $prizeType, $years, 'exact');
        $candidates = $stats['all_numbers'];

        // Apply user constraint filters
        $filterResult = $this->applyFilters($candidates, $digits, $prizeType, $options);
        $candidates = $filterResult['candidates'];
        $activeFilters = $filterResult['active_filters'];

        if (empty($candidates)) {
            throw new InvalidArgumentException('ไม่มีตัวเลขที่ตรงตามเงื่อนไขตัวกรองที่กำหนด กรุณาผ่อนปรนตัวกรองบางข้อแล้วลองใหม่');
        }

        if ($uniqueBatch && $count > count($candidates)) {
            $count = count($candidates);
        }

        // Load extra statistical maps only when needed by specific formulas
        $extraContext = [];
        if ($mode === 'consistent_5_10_20') {
            $extraContext['multi_window'] = $this->statsService->getMultiWindowScoreMap(
                $digits,
                $prizeType,
                'exact',
                $stats['meta']['latest_date']
            );
        } elseif ($mode === 'position_digit_weighted') {
            $extraContext['digit_dist'] = $this->statsService->getDigitDistribution($digits, $prizeType, $years);
        } elseif ($mode === 'upcoming_draw_weighted' && $this->upcomingService !== null) {
            $targetDate = isset($options['target_date']) && trim((string) $options['target_date']) !== ''
                ? trim((string) $options['target_date'])
                : null;
            $extraContext['upcoming_scores'] = $this->upcomingService->getUpcomingScoreMap($digits, $prizeType, $years, $targetDate);
        }

        $picked = [];
        if ($mode === 'balanced_mix') {
            $picked = $this->generateBalancedMix($candidates, $count, $weightStrength, $uniqueBatch, $includePermutations);
        } else {
            $weightedPool = $this->buildWeightedPool($candidates, $mode, $weightStrength, $extraContext);
            $totalWeight = array_sum(array_column($weightedPool, 'weight'));
            $workingPool = $weightedPool;

            for ($i = 0; $i < $count; $i++) {
                $chosenIdx = $this->weightedPickIndex($workingPool);
                $item = $workingPool[$chosenIdx];
                $probPct = $totalWeight > 0 ? round(($item['weight'] / $totalWeight) * 100, 3) : 0.0;

                $picked[] = $this->formatPickedItem($item, $probPct, $mode, $includePermutations);

                if ($uniqueBatch) {
                    array_splice($workingPool, $chosenIdx, 1);
                    if (empty($workingPool)) {
                        break;
                    }
                }
            }
        }

        return [
            'meta' => [
                'digits' => $digits,
                'prize_type' => $prizeType,
                'prize_label' => StatsService::PRIZE_LABELS[$prizeType] ?? $prizeType,
                'years' => $years,
                'mode' => $mode,
                'mode_label' => self::VALID_MODES[$mode],
                'requested_count' => (int) ($options['count'] ?? 6),
                'generated_count' => count($picked),
                'eligible_pool_size' => count($candidates),
                'total_draws_analyzed' => $stats['meta']['total_draws'],
                'active_filters' => $activeFilters,
                'generated_at' => date('c'),
                'disclaimer' => 'การออกรางวัลแต่ละงวดเป็นอิสระต่อกัน สถิติย้อนหลังและการถ่วงน้ำหนักใช้เพื่อการวิเคราะห์และความบันเทิงเท่านั้น',
            ],
            'numbers' => $picked,
        ];
    }

    /**
     * Portfolio mix strategy: blends Hot, Overdue, and Pure picks inside one batch.
     */
    private function generateBalancedMix(
        array $candidates,
        int $count,
        float $strength,
        bool $uniqueBatch,
        bool $includePermutations
    ): array {
        $subModes = ['hot_weighted', 'overdue_weighted', 'pure'];
        $pools = [];
        $totals = [];

        foreach ($subModes as $sm) {
            $pools[$sm] = $this->buildWeightedPool($candidates, $sm, $strength, []);
            $totals[$sm] = array_sum(array_column($pools[$sm], 'weight'));
        }

        $usedNumbers = [];
        $picked = [];

        for ($i = 0; $i < $count; $i++) {
            $sm = $subModes[$i % count($subModes)];
            $pool = $pools[$sm];

            if ($uniqueBatch && !empty($usedNumbers)) {
                $pool = array_values(array_filter(
                    $pool,
                    static fn(array $c): bool => !isset($usedNumbers[$c['number']])
                ));
            }
            if (empty($pool)) {
                break;
            }

            $idx = $this->weightedPickIndex($pool);
            $item = $pool[$idx];
            $probPct = $totals[$sm] > 0 ? round(($item['weight'] / $totals[$sm]) * 100, 3) : 0.0;
            $picked[] = $this->formatPickedItem($item, $probPct, $sm, $includePermutations);
            $usedNumbers[$item['number']] = true;
        }

        return $picked;
    }

    private function formatPickedItem(array $item, float $probPct, string $sourceStrategy, bool $includePermutations): array
    {
        $num = (string) $item['number'];
        $digitsArr = array_map('intval', str_split($num));
        $digitSum = array_sum($digitsArr);
        $evenCount = count(array_filter($digitsArr, static fn(int $d): bool => $d % 2 === 0));
        $oddCount = count($digitsArr) - $evenCount;

        $strategyTag = match ($sourceStrategy) {
            'hot_weighted' => 'Hot',
            'cold_weighted' => 'Cold',
            'overdue_weighted' => 'Overdue',
            'consistent_5_10_20' => 'เสถียร 5-10-20 ปี',
            'position_digit_weighted' => 'เด่นตามหลัก',
            'hybrid_hot_overdue' => 'ฮิต+เว้นช่วง',
            'upcoming_draw_weighted' => 'เจาะงวดที่จะถึง',
            default => 'Pure',
        };

        $entry = [
            'number' => $num,
            'hit_count' => $item['hit_count'],
            'hit_rate_pct' => $item['hit_rate_pct'],
            'last_draw_date' => $item['last_draw_date'],
            'draws_since_last' => $item['draws_since_last'],
            'selection_weight_pct' => $probPct,
            'strategy_tag' => $strategyTag,
            'digit_sum' => $digitSum,
            'parity_label' => $evenCount === count($digitsArr)
                ? 'คู่ล้วน'
                : ($oddCount === count($digitsArr) ? 'คี่ล้วน' : "คู่ {$evenCount} / คี่ {$oddCount}"),
        ];

        if ($includePermutations) {
            $entry['permutations'] = $this->computePermutations($num);
        }

        return $entry;
    }

    /**
     * Filter candidates according to all basic & advanced constraints.
     *
     * @return array{candidates: array, active_filters: string[]}
     */
    private function applyFilters(array $candidates, int $digits, string $prizeType, array $options): array
    {
        $activeFilters = [];

        $includeDigit = (string) preg_replace('/\D+/', '', (string) ($options['include_digit'] ?? ''));
        $excludeDigitsRaw = (string) preg_replace('/\D+/', '', (string) ($options['exclude_digits'] ?? ''));
        $excludeDigitsSet = $excludeDigitsRaw !== '' ? array_flip(str_split($excludeDigitsRaw)) : [];

        $fixedPrefix = (string) preg_replace('/\D+/', '', (string) ($options['fixed_prefix'] ?? ''));
        $fixedSuffix = (string) preg_replace('/\D+/', '', (string) ($options['fixed_suffix'] ?? ''));

        $excludeDoubles = !empty($options['exclude_doubles']);
        $onlyDoubles = !empty($options['only_doubles']);
        $excludeSequential = !empty($options['exclude_sequential']);

        $excludeRecentDraws = isset($options['exclude_recent_draws'])
            ? max(0, min(20, (int) $options['exclude_recent_draws']))
            : (!empty($options['exclude_latest']) ? 1 : 0);

        $parityPattern = strtolower(trim((string) ($options['parity_pattern'] ?? 'any')));
        $highLowPattern = strtolower(trim((string) ($options['high_low_pattern'] ?? 'any')));

        $sumMin = isset($options['sum_min']) && $options['sum_min'] !== '' && $options['sum_min'] !== null
            ? (int) $options['sum_min']
            : null;
        $sumMax = isset($options['sum_max']) && $options['sum_max'] !== '' && $options['sum_max'] !== null
            ? (int) $options['sum_max']
            : null;
        $minHits = isset($options['min_hits']) && $options['min_hits'] !== '' && $options['min_hits'] !== null
            ? max(0, (int) $options['min_hits'])
            : 0;

        if ($includeDigit !== '') {
            $activeFilters[] = 'เลขวิ่ง: ' . implode(',', array_unique(str_split($includeDigit)));
        }
        if (!empty($excludeDigitsSet)) {
            $activeFilters[] = 'เลขดับ: ' . implode(',', array_keys($excludeDigitsSet));
        }
        if ($fixedPrefix !== '') {
            $activeFilters[] = "ขึ้นต้น: {$fixedPrefix}";
        }
        if ($fixedSuffix !== '') {
            $activeFilters[] = "ลงท้าย: {$fixedSuffix}";
        }
        if ($onlyDoubles) {
            $activeFilters[] = 'เฉพาะเลขเบิ้ล/หาม';
        } elseif ($excludeDoubles) {
            $activeFilters[] = 'ตัดเลขเบิ้ล';
        }
        if ($excludeSequential) {
            $activeFilters[] = 'ตัดเลขเรียง';
        }
        if ($excludeRecentDraws > 0) {
            $activeFilters[] = "ตัด {$excludeRecentDraws} งวดล่าสุด";
        }
        if (in_array($parityPattern, ['all_even', 'all_odd', 'mixed'], true)) {
            $activeFilters[] = match ($parityPattern) {
                'all_even' => 'คู่ล้วน',
                'all_odd' => 'คี่ล้วน',
                default => 'ผสมคู่-คี่',
            };
        }
        if (in_array($highLowPattern, ['all_high', 'all_low', 'mixed'], true)) {
            $activeFilters[] = match ($highLowPattern) {
                'all_high' => 'สูงล้วน (5-9)',
                'all_low' => 'ต่ำล้วน (0-4)',
                default => 'ผสมสูง-ต่ำ',
            };
        }
        if ($sumMin !== null || $sumMax !== null) {
            $activeFilters[] = 'ผลรวม: ' . ($sumMin ?? 0) . '–' . ($sumMax ?? ($digits * 9));
        }
        if ($minHits > 0) {
            $activeFilters[] = "เคยออก ≥ {$minHits} ครั้ง";
        }

        $excludeSet = [];
        $rawExcludes = $options['exclude_numbers'] ?? [];
        if (is_string($rawExcludes)) {
            $rawExcludes = preg_split('/[\s,;]+/', trim($rawExcludes)) ?: [];
        }
        if (is_array($rawExcludes)) {
            foreach ($rawExcludes as $ex) {
                $clean = preg_replace('/\D+/', '', (string) $ex);
                if ($clean !== null && $clean !== '' && strlen($clean) <= $digits) {
                    $excludeSet[str_pad($clean, $digits, '0', STR_PAD_LEFT)] = true;
                }
            }
        }
        if (!empty($excludeSet)) {
            $activeFilters[] = 'ตัดเลขเฉพาะ ' . count($excludeSet) . ' ชุด';
        }

        if ($excludeRecentDraws > 0) {
            foreach ($this->repo->getLatestDrawNumbers($digits, $prizeType, $excludeRecentDraws) as $latestNum) {
                $excludeSet[$latestNum] = true;
            }
        }

        $includeChars = $includeDigit !== '' ? array_unique(str_split($includeDigit)) : [];

        $filtered = [];
        foreach ($candidates as $item) {
            $num = (string) $item['number'];

            if (isset($excludeSet[$num])) {
                continue;
            }
            if ($minHits > 0 && $item['hit_count'] < $minHits) {
                continue;
            }

            // Include running digit(s): must contain at least one of the specified running digits
            if (!empty($includeChars)) {
                $matchedAny = false;
                foreach ($includeChars as $ch) {
                    if (str_contains($num, $ch)) {
                        $matchedAny = true;
                        break;
                    }
                }
                if (!$matchedAny) {
                    continue;
                }
            }

            // Exclude dead digits: none of these digits may appear anywhere in the number
            if (!empty($excludeDigitsSet)) {
                $hasDead = false;
                foreach (str_split($num) as $ch) {
                    if (isset($excludeDigitsSet[$ch])) {
                        $hasDead = true;
                        break;
                    }
                }
                if ($hasDead) {
                    continue;
                }
            }

            if ($fixedPrefix !== '' && !str_starts_with($num, $fixedPrefix)) {
                continue;
            }
            if ($fixedSuffix !== '' && !str_ends_with($num, $fixedSuffix)) {
                continue;
            }

            $isRepeated = $this->hasRepeatedDigits($num);
            if ($onlyDoubles && !$isRepeated) {
                continue;
            }
            if (!$onlyDoubles && $excludeDoubles && $isRepeated) {
                continue;
            }
            if ($excludeSequential && $this->isSequential($num)) {
                continue;
            }

            $nums = array_map('intval', str_split($num));
            $sum = array_sum($nums);
            if ($sumMin !== null && $sum < $sumMin) {
                continue;
            }
            if ($sumMax !== null && $sum > $sumMax) {
                continue;
            }

            if (in_array($parityPattern, ['all_even', 'all_odd', 'mixed'], true)) {
                $evens = count(array_filter($nums, static fn(int $d): bool => $d % 2 === 0));
                if ($parityPattern === 'all_even' && $evens !== $digits) {
                    continue;
                }
                if ($parityPattern === 'all_odd' && $evens !== 0) {
                    continue;
                }
                if ($parityPattern === 'mixed' && ($evens === 0 || $evens === $digits)) {
                    continue;
                }
            }

            if (in_array($highLowPattern, ['all_high', 'all_low', 'mixed'], true)) {
                $highs = count(array_filter($nums, static fn(int $d): bool => $d >= 5));
                if ($highLowPattern === 'all_high' && $highs !== $digits) {
                    continue;
                }
                if ($highLowPattern === 'all_low' && $highs !== 0) {
                    continue;
                }
                if ($highLowPattern === 'mixed' && ($highs === 0 || $highs === $digits)) {
                    continue;
                }
            }

            $filtered[] = $item;
        }

        return [
            'candidates' => $filtered,
            'active_filters' => $activeFilters,
        ];
    }

    private function hasRepeatedDigits(string $num): bool
    {
        $chars = str_split($num);
        return count(array_unique($chars)) < count($chars);
    }

    private function isSequential(string $num): bool
    {
        $nums = array_map('intval', str_split($num));
        $asc = true;
        $desc = true;
        for ($i = 1, $len = count($nums); $i < $len; $i++) {
            if ($nums[$i] !== $nums[$i - 1] + 1) {
                $asc = false;
            }
            if ($nums[$i] !== $nums[$i - 1] - 1) {
                $desc = false;
            }
        }
        return $asc || $desc;
    }

    /**
     * Compute unique alternative permutations (เลขกลับ / โต๊ด) excluding the original number.
     *
     * @return string[]
     */
    private function computePermutations(string $num): array
    {
        $chars = str_split($num);
        $results = [];
        $this->permuteRecursive($chars, 0, count($chars) - 1, $results);
        unset($results[$num]);
        $perms = array_values($results);
        sort($perms, SORT_STRING);
        return $perms;
    }

    private function permuteRecursive(array $chars, int $left, int $right, array &$results): void
    {
        if ($left === $right) {
            $s = implode('', $chars);
            $results[$s] = $s;
            return;
        }
        for ($i = $left; $i <= $right; $i++) {
            $tmp = $chars[$left];
            $chars[$left] = $chars[$i];
            $chars[$i] = $tmp;
            $this->permuteRecursive($chars, $left + 1, $right, $results);
            $tmp = $chars[$left];
            $chars[$left] = $chars[$i];
            $chars[$i] = $tmp;
        }
    }

    /**
     * Assign numeric weights to each candidate based on the selected strategy.
     */
    private function buildWeightedPool(array $candidates, string $mode, float $strength, array $extraContext): array
    {
        $maxHits = 0;
        $maxGap = 0;
        foreach ($candidates as $c) {
            if ($c['hit_count'] > $maxHits) {
                $maxHits = $c['hit_count'];
            }
            if ($c['draws_since_last'] > $maxGap) {
                $maxGap = $c['draws_since_last'];
            }
        }

        $multiWindow = $extraContext['multi_window'] ?? [];
        $positions = $extraContext['digit_dist']['positions'] ?? [];
        $upcomingScores = $extraContext['upcoming_scores'] ?? [];

        $pool = [];
        foreach ($candidates as $c) {
            $num = (string) $c['number'];

            if ($mode === 'upcoming_draw_weighted') {
                $score = (float) ($upcomingScores[$num] ?? 0.0);
                $weight = 1.0 + pow($score, $strength);
            } elseif ($mode === 'consistent_5_10_20') {
                $score = (float) ($multiWindow[$num]['consistency_score'] ?? 0.0);
                $weight = 1.0 + pow($score, $strength);
            } elseif ($mode === 'position_digit_weighted' && !empty($positions)) {
                $product = 1.0;
                $chars = str_split($num);
                foreach ($chars as $posIdx => $ch) {
                    $posCounts = $positions[$posIdx]['counts'] ?? [];
                    $posTotal = max(1, array_sum($posCounts));
                    $digitCount = (float) ($posCounts[(int) $ch] ?? 0);
                    // Normalized relative lift per digit position (avg = 1.0)
                    $lift = ($digitCount / $posTotal) * 10.0;
                    $product *= max(0.25, $lift);
                }
                $weight = 0.5 + pow($product, $strength);
            } elseif ($mode === 'hybrid_hot_overdue') {
                // High historical frequency AND currently overdue (mean-reversion style weighting)
                $hotNorm = $maxHits > 0 ? ($c['hit_count'] / $maxHits) : 0.0;
                $gapNorm = $maxGap > 0 ? ($c['draws_since_last'] / $maxGap) : 0.0;
                // Only boost numbers that have appeared historically and have been absent for a while
                $combined = ($hotNorm * 0.55 + $gapNorm * 0.45) * ($c['hit_count'] > 0 ? 10.0 : 1.0);
                $weight = 1.0 + pow($combined, $strength);
            } else {
                $weight = match ($mode) {
                    'hot_weighted' => 1.0 + pow((float) $c['hit_count'], $strength),
                    'cold_weighted' => 1.0 + pow((float) max(0, $maxHits - $c['hit_count']), $strength),
                    'overdue_weighted' => 1.0 + pow($maxGap > 0 ? ($c['draws_since_last'] / $maxGap) * 10.0 : 0.0, $strength),
                    default => 1.0,
                };
            }

            $c['weight'] = max(0.0001, $weight);
            $pool[] = $c;
        }

        return $pool;
    }

    /**
     * Cryptographically secure weighted random selection (Roulette Wheel using random_int).
     */
    private function weightedPickIndex(array $pool): int
    {
        $scale = 10000;
        $totalScaled = 0;
        foreach ($pool as $item) {
            $totalScaled += max(1, (int) round($item['weight'] * $scale));
        }

        $target = random_int(1, $totalScaled);
        $running = 0;
        foreach ($pool as $idx => $item) {
            $running += max(1, (int) round($item['weight'] * $scale));
            if ($target <= $running) {
                return $idx;
            }
        }

        return count($pool) - 1;
    }
}
