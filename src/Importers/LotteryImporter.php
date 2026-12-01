<?php
declare(strict_types=1);

namespace ThaiLottery\Importers;

use DateTimeImmutable;
use InvalidArgumentException;
use PDO;
use Throwable;

class LotteryImporter
{
    public const FRONT_3_START_DATE = '2015-09-01';

    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * Upsert a single lottery draw and break down its 2-digit and 3-digit prize numbers.
     *
     * @param array{
     *   draw_date: string,
     *   first_prize: string,
     *   bottom_2: string,
     *   front_3?: string[],
     *   bottom_3?: string[],
     *   is_sample?: bool|int
     * } $draw
     */
    public function upsertDraw(array $draw, bool $useTransaction = true): int
    {
        $drawDate = $this->normalizeDate((string) ($draw['draw_date'] ?? ''));
        $firstPrize = $this->normalizeDigits((string) ($draw['first_prize'] ?? ''), 6, 'รางวัลที่ 1');
        $bottom2 = $this->normalizeDigits((string) ($draw['bottom_2'] ?? ''), 2, 'เลขท้าย 2 ตัว');

        $front3List = $this->normalizeNumberList($draw['front_3'] ?? [], 3, 'เลขหน้า 3 ตัว');
        $bottom3List = $this->normalizeNumberList($draw['bottom_3'] ?? [], 3, 'เลขท้าย 3 ตัว');
        $isSample = !empty($draw['is_sample']) ? 1 : 0;

        $dt = new DateTimeImmutable($drawDate);
        $year = (int) $dt->format('Y');
        $month = (int) $dt->format('n');
        $day = (int) $dt->format('j');

        if ($useTransaction) {
            $this->pdo->beginTransaction();
        }

        try {
            $stmtFind = $this->pdo->prepare('SELECT id FROM draws WHERE draw_date = :draw_date');
            $stmtFind->execute([':draw_date' => $drawDate]);
            $existingId = $stmtFind->fetchColumn();

            if ($existingId !== false) {
                $drawId = (int) $existingId;
                $stmtUpdate = $this->pdo->prepare(
                    'UPDATE draws SET draw_year = :year, draw_month = :month, draw_day = :day, first_prize = :first_prize, is_sample = :is_sample WHERE id = :id'
                );
                $stmtUpdate->execute([
                    ':year' => $year,
                    ':month' => $month,
                    ':day' => $day,
                    ':first_prize' => $firstPrize,
                    ':is_sample' => $isSample,
                    ':id' => $drawId,
                ]);

                $stmtDel = $this->pdo->prepare('DELETE FROM draw_numbers WHERE draw_id = :draw_id');
                $stmtDel->execute([':draw_id' => $drawId]);
            } else {
                $stmtIns = $this->pdo->prepare(
                    'INSERT INTO draws (draw_date, draw_year, draw_month, draw_day, first_prize, is_sample)
                     VALUES (:draw_date, :year, :month, :day, :first_prize, :is_sample)'
                );
                $stmtIns->execute([
                    ':draw_date' => $drawDate,
                    ':year' => $year,
                    ':month' => $month,
                    ':day' => $day,
                    ':first_prize' => $firstPrize,
                    ':is_sample' => $isSample,
                ]);
                $drawId = (int) $this->pdo->lastInsertId();
            }

            $rows = [];
            $top2 = substr($firstPrize, -2);
            $top3 = substr($firstPrize, -3);

            $rows[] = ['digit_length' => 2, 'prize_type' => 'top_2', 'prize_slot' => 1, 'number_value' => $top2];
            $rows[] = ['digit_length' => 2, 'prize_type' => 'bottom_2', 'prize_slot' => 1, 'number_value' => $bottom2];
            $rows[] = ['digit_length' => 3, 'prize_type' => 'top_3', 'prize_slot' => 1, 'number_value' => $top3];

            foreach ($front3List as $idx => $num) {
                $rows[] = ['digit_length' => 3, 'prize_type' => 'front_3', 'prize_slot' => $idx + 1, 'number_value' => $num];
            }

            foreach ($bottom3List as $idx => $num) {
                $rows[] = ['digit_length' => 3, 'prize_type' => 'bottom_3', 'prize_slot' => $idx + 1, 'number_value' => $num];
            }

            $stmtNum = $this->pdo->prepare(
                'INSERT INTO draw_numbers (draw_id, draw_date, digit_length, prize_type, prize_slot, number_value, sorted_digits)
                 VALUES (:draw_id, :draw_date, :digit_length, :prize_type, :prize_slot, :number_value, :sorted_digits)'
            );

            foreach ($rows as $row) {
                $stmtNum->execute([
                    ':draw_id' => $drawId,
                    ':draw_date' => $drawDate,
                    ':digit_length' => $row['digit_length'],
                    ':prize_type' => $row['prize_type'],
                    ':prize_slot' => $row['prize_slot'],
                    ':number_value' => $row['number_value'],
                    ':sorted_digits' => self::sortDigits($row['number_value']),
                ]);
            }

            if ($useTransaction) {
                $this->pdo->commit();
            }

            return $drawId;
        } catch (Throwable $e) {
            if ($useTransaction && $this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Import draws from CSV string.
     * Expected headers: draw_date,first_prize,bottom_2,front_3_1,front_3_2,bottom_3_1,bottom_3_2[,bottom_3_3,bottom_3_4]
     *
     * @return array{imported: int, errors: string[]}
     */
    public function importCsvString(string $csvContent, bool $clearExisting = false): array
    {
        $lines = preg_split('/\r\n|\r|\n/', trim($csvContent));
        if (!$lines || count($lines) < 2) {
            throw new InvalidArgumentException('ไฟล์ CSV ไม่มีข้อมูล หรือไม่มีแถวหัวตาราง');
        }

        // Remove UTF-8 BOM if present
        $lines[0] = (string) preg_replace('/^\xEF\xBB\xBF/', '', $lines[0]);
        $headers = array_map(static fn($h) => strtolower(trim((string) $h)), str_getcsv($lines[0]));

        $imported = 0;
        $errors = [];

        $this->pdo->beginTransaction();
        try {
            if ($clearExisting) {
                $this->clearAllDraws();
            }

            for ($i = 1, $total = count($lines); $i < $total; $i++) {
                $line = trim($lines[$i]);
                if ($line === '') {
                    continue;
                }

                $values = str_getcsv($line);
                $row = [];
                foreach ($headers as $idx => $key) {
                    $row[$key] = isset($values[$idx]) ? trim((string) $values[$idx]) : '';
                }

                try {
                    $front3 = array_values(array_filter([
                        $row['front_3_1'] ?? '',
                        $row['front_3_2'] ?? '',
                    ], static fn($v) => $v !== ''));

                    $bottom3 = array_values(array_filter([
                        $row['bottom_3_1'] ?? '',
                        $row['bottom_3_2'] ?? '',
                        $row['bottom_3_3'] ?? '',
                        $row['bottom_3_4'] ?? '',
                    ], static fn($v) => $v !== ''));

                    $this->upsertDraw([
                        'draw_date' => $row['draw_date'] ?? '',
                        'first_prize' => $row['first_prize'] ?? '',
                        'bottom_2' => $row['bottom_2'] ?? '',
                        'front_3' => $front3,
                        'bottom_3' => $bottom3,
                        'is_sample' => 0,
                    ], false);
                    $imported++;
                } catch (Throwable $rowErr) {
                    $errors[] = 'บรรทัดที่ ' . ($i + 1) . ': ' . $rowErr->getMessage();
                }
            }

            $this->pdo->commit();
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }

        return ['imported' => $imported, 'errors' => $errors];
    }

    /**
     * Import draws from JSON array string.
     *
     * @return array{imported: int, errors: string[]}
     */
    public function importJsonString(string $jsonContent, bool $clearExisting = false): array
    {
        $decoded = json_decode($jsonContent, true);
        if (!is_array($decoded)) {
            throw new InvalidArgumentException('รูปแบบ JSON ไม่ถูกต้อง (ต้องเป็นอาเรย์ของงวดรางวัล)');
        }

        $items = isset($decoded['draws']) && is_array($decoded['draws']) ? $decoded['draws'] : $decoded;
        $imported = 0;
        $errors = [];

        $this->pdo->beginTransaction();
        try {
            if ($clearExisting) {
                $this->clearAllDraws();
            }

            foreach ($items as $idx => $item) {
                if (!is_array($item)) {
                    continue;
                }
                try {
                    $item['is_sample'] = 0;
                    $this->upsertDraw($item, false);
                    $imported++;
                } catch (Throwable $rowErr) {
                    $errors[] = 'รายการที่ ' . ($idx + 1) . ': ' . $rowErr->getMessage();
                }
            }

            $this->pdo->commit();
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }

        return ['imported' => $imported, 'errors' => $errors];
    }

    /**
     * Generate a realistic 20-year historical Thai Lottery dataset for testing & analysis.
     * Accurately reflects the 2015-09-01 rule change (4x bottom_3 before, 2x front_3 + 2x bottom_3 after).
     *
     * @return array{draws_created: int, from_date: string, to_date: string}
     */
    public function seedSampleData(int $years = 20, bool $clearExisting = true): array
    {
        $years = max(1, min(30, $years));
        $now = new DateTimeImmutable('now');
        $endYear = (int) $now->format('Y');
        $startYear = $endYear - $years;

        // Build draw schedule (1st and 16th of every month up to today)
        $dates = [];
        for ($y = $startYear; $y <= $endYear; $y++) {
            for ($m = 1; $m <= 12; $m++) {
                foreach ([1, 16] as $d) {
                    $candidate = sprintf('%04d-%02d-%02d', $y, $m, $d);
                    if ($candidate <= $now->format('Y-m-d')) {
                        $dates[] = $candidate;
                    }
                }
            }
        }

        // Keep exact window of years * 24 draws (e.g. 20 years = 480 draws)
        $targetCount = $years * 24;
        if (count($dates) > $targetCount) {
            $dates = array_slice($dates, -$targetCount);
        }

        $this->pdo->beginTransaction();
        try {
            if ($clearExisting) {
                $this->clearAllDraws();
            }

            foreach ($dates as $drawDate) {
                $firstPrize = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
                $bottom2 = str_pad((string) random_int(0, 99), 2, '0', STR_PAD_LEFT);

                if ($drawDate < self::FRONT_3_START_DATE) {
                    // Historical rule before 1 Sep 2015: 4x bottom 3-digit prizes, no front 3-digit prizes
                    $front3 = [];
                    $bottom3 = [
                        str_pad((string) random_int(0, 999), 3, '0', STR_PAD_LEFT),
                        str_pad((string) random_int(0, 999), 3, '0', STR_PAD_LEFT),
                        str_pad((string) random_int(0, 999), 3, '0', STR_PAD_LEFT),
                        str_pad((string) random_int(0, 999), 3, '0', STR_PAD_LEFT),
                    ];
                } else {
                    // Current rule from 1 Sep 2015 onwards: 2x front 3-digit + 2x bottom 3-digit
                    $front3 = [
                        str_pad((string) random_int(0, 999), 3, '0', STR_PAD_LEFT),
                        str_pad((string) random_int(0, 999), 3, '0', STR_PAD_LEFT),
                    ];
                    $bottom3 = [
                        str_pad((string) random_int(0, 999), 3, '0', STR_PAD_LEFT),
                        str_pad((string) random_int(0, 999), 3, '0', STR_PAD_LEFT),
                    ];
                }

                $this->upsertDraw([
                    'draw_date' => $drawDate,
                    'first_prize' => $firstPrize,
                    'bottom_2' => $bottom2,
                    'front_3' => $front3,
                    'bottom_3' => $bottom3,
                    'is_sample' => 1,
                ], false);
            }

            $this->pdo->commit();
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }

        return [
            'draws_created' => count($dates),
            'from_date' => $dates[0] ?? '',
            'to_date' => $dates[count($dates) - 1] ?? '',
        ];
    }

    public function clearAllDraws(): void
    {
        $this->pdo->exec('DELETE FROM draw_numbers');
        $this->pdo->exec('DELETE FROM draws');
    }

    public static function sortDigits(string $number): string
    {
        $chars = str_split($number);
        sort($chars, SORT_STRING);
        return implode('', $chars);
    }

    private function normalizeDate(string $date): string
    {
        $date = trim($date);
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            throw new InvalidArgumentException("รูปแบบวันที่ไม่ถูกต้อง (ต้องเป็น YYYY-MM-DD): {$date}");
        }
        $dt = DateTimeImmutable::createFromFormat('Y-m-d', $date);
        if (!$dt || $dt->format('Y-m-d') !== $date) {
            throw new InvalidArgumentException("วันที่ไม่มีอยู่จริง: {$date}");
        }
        return $date;
    }

    private function normalizeDigits(string $value, int $length, string $label): string
    {
        $clean = preg_replace('/\D+/', '', trim($value));
        if ($clean === null || $clean === '' || strlen($clean) > $length) {
            throw new InvalidArgumentException("{$label} ต้องเป็นตัวเลข {$length} หลัก (ได้รับ: {$value})");
        }
        return str_pad($clean, $length, '0', STR_PAD_LEFT);
    }

    /**
     * @param mixed $list
     * @return string[]
     */
    private function normalizeNumberList($list, int $length, string $label): array
    {
        if (is_string($list)) {
            $list = array_filter(array_map('trim', explode(',', $list)), static fn($v) => $v !== '');
        }
        if (!is_array($list)) {
            return [];
        }
        $normalized = [];
        foreach ($list as $item) {
            $str = trim((string) $item);
            if ($str === '') {
                continue;
            }
            $normalized[] = $this->normalizeDigits($str, $length, $label);
        }
        return $normalized;
    }
}
