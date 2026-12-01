<?php
declare(strict_types=1);

namespace ThaiLottery\Repositories;

use PDO;

class DrawRepository
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * Summary metadata about the currently stored dataset.
     */
    public function getDatasetSummary(): array
    {
        $row = $this->pdo->query(
            'SELECT
                COUNT(*) AS total_draws,
                MIN(draw_date) AS min_date,
                MAX(draw_date) AS max_date,
                SUM(CASE WHEN is_sample = 1 THEN 1 ELSE 0 END) AS sample_draws,
                SUM(CASE WHEN is_sample = 0 THEN 1 ELSE 0 END) AS real_draws
             FROM draws'
        )->fetch();

        $latestDraw = null;
        if (!empty($row['max_date'])) {
            $latestList = $this->getDrawsByDates([$row['max_date']]);
            $latestDraw = $latestList[0] ?? null;
        }

        return [
            'total_draws' => (int) ($row['total_draws'] ?? 0),
            'min_date' => $row['min_date'] ?? null,
            'max_date' => $row['max_date'] ?? null,
            'sample_draws' => (int) ($row['sample_draws'] ?? 0),
            'real_draws' => (int) ($row['real_draws'] ?? 0),
            'is_sample_dataset' => ((int) ($row['total_draws'] ?? 0) > 0) && ((int) ($row['real_draws'] ?? 0) === 0),
            'latest_draw' => $latestDraw,
        ];
    }

    /**
     * Returns draw dates descending (latest first) starting from cutoffDate.
     *
     * @return string[]
     */
    public function getDrawDatesSince(string $cutoffDate, ?string $prizeTypeFilter = null): array
    {
        if ($prizeTypeFilter !== null && $prizeTypeFilter !== 'all') {
            $stmt = $this->pdo->prepare(
                'SELECT DISTINCT draw_date
                 FROM draw_numbers
                 WHERE draw_date >= :cutoff AND prize_type = :prize_type
                 ORDER BY draw_date DESC'
            );
            $stmt->execute([
                ':cutoff' => $cutoffDate,
                ':prize_type' => $prizeTypeFilter,
            ]);
        } else {
            $stmt = $this->pdo->prepare(
                'SELECT draw_date
                 FROM draws
                 WHERE draw_date >= :cutoff
                 ORDER BY draw_date DESC'
            );
            $stmt->execute([':cutoff' => $cutoffDate]);
        }

        return array_map('strval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    }

    /**
     * Aggregated frequency and last seen date per number within the date window.
     *
     * @return array<string, array{number: string, hit_count: int, last_draw_date: string, first_draw_date: string}>
     */
    public function getFrequencyMap(
        int $digits,
        string $prizeType,
        string $cutoffDate,
        string $matchMode = 'exact'
    ): array {
        $col = $matchMode === 'permutation' ? 'sorted_digits' : 'number_value';
        $params = [
            ':digits' => $digits,
            ':cutoff' => $cutoffDate,
        ];

        $typeClause = '';
        if ($prizeType !== 'all') {
            $typeClause = ' AND prize_type = :prize_type';
            $params[':prize_type'] = $prizeType;
        }

        $sql = "SELECT
                    {$col} AS num,
                    COUNT(*) AS hit_count,
                    MAX(draw_date) AS last_draw_date,
                    MIN(draw_date) AS first_draw_date
                FROM draw_numbers
                WHERE digit_length = :digits
                  AND draw_date >= :cutoff
                  {$typeClause}
                GROUP BY {$col}";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        $map = [];
        foreach ($stmt->fetchAll() as $row) {
            $num = (string) $row['num'];
            $map[$num] = [
                'number' => $num,
                'hit_count' => (int) $row['hit_count'],
                'last_draw_date' => (string) $row['last_draw_date'],
                'first_draw_date' => (string) $row['first_draw_date'],
            ];
        }

        return $map;
    }

    /**
     * Returns raw numbers in the window for per-position digit distribution analysis.
     *
     * @return string[]
     */
    public function getRawNumbersInWindow(int $digits, string $prizeType, string $cutoffDate): array
    {
        $params = [
            ':digits' => $digits,
            ':cutoff' => $cutoffDate,
        ];
        $typeClause = '';
        if ($prizeType !== 'all') {
            $typeClause = ' AND prize_type = :prize_type';
            $params[':prize_type'] = $prizeType;
        }

        $stmt = $this->pdo->prepare(
            "SELECT number_value
             FROM draw_numbers
             WHERE digit_length = :digits
               AND draw_date >= :cutoff
               {$typeClause}"
        );
        $stmt->execute($params);

        return array_map('strval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    }

    /**
     * Get numbers drawn in the latest N draws (used to exclude recent winners if requested).
     *
     * @return string[]
     */
    public function getLatestDrawNumbers(int $digits, string $prizeType = 'all', int $recentDraws = 1): array
    {
        $recentDraws = max(1, min(20, $recentDraws));
        $stmtDates = $this->pdo->prepare('SELECT draw_date FROM draws ORDER BY draw_date DESC LIMIT :lim');
        $stmtDates->bindValue(':lim', $recentDraws, PDO::PARAM_INT);
        $stmtDates->execute();
        $dates = array_map('strval', $stmtDates->fetchAll(PDO::FETCH_COLUMN));

        if (empty($dates)) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($dates), '?'));
        $params = $dates;
        $params[] = $digits;

        $typeClause = '';
        if ($prizeType !== 'all') {
            $typeClause = ' AND prize_type = ?';
            $params[] = $prizeType;
        }

        $stmt = $this->pdo->prepare(
            "SELECT DISTINCT number_value
             FROM draw_numbers
             WHERE draw_date IN ({$placeholders})
               AND digit_length = ?
               {$typeClause}"
        );
        $stmt->execute($params);

        return array_map('strval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    }

    /**
     * Paginated list of draws with structured prize fields.
     */
    public function getDrawsPaginated(int $page = 1, int $perPage = 20, ?int $year = null, ?string $search = null): array
    {
        $page = max(1, $page);
        $perPage = max(5, min(100, $perPage));
        $offset = ($page - 1) * $perPage;

        $where = [];
        $params = [];

        if ($year !== null && $year > 1900) {
            $where[] = 'd.draw_year = :year';
            $params[':year'] = $year;
        }

        if ($search !== null && trim($search) !== '') {
            $cleanSearch = '%' . trim($search) . '%';
            $where[] = '(d.draw_date LIKE :search1 OR d.first_prize LIKE :search2 OR EXISTS (
                SELECT 1 FROM draw_numbers dn
                WHERE dn.draw_id = d.id AND dn.number_value LIKE :search3
            ))';
            $params[':search1'] = $cleanSearch;
            $params[':search2'] = $cleanSearch;
            $params[':search3'] = $cleanSearch;
        }

        $whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

        $countStmt = $this->pdo->prepare("SELECT COUNT(*) FROM draws d {$whereSql}");
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $dateStmt = $this->pdo->prepare(
            "SELECT d.draw_date
             FROM draws d
             {$whereSql}
             ORDER BY d.draw_date DESC
             LIMIT :limit OFFSET :offset"
        );
        foreach ($params as $k => $v) {
            $dateStmt->bindValue($k, $v);
        }
        $dateStmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $dateStmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $dateStmt->execute();

        $dates = array_map('strval', $dateStmt->fetchAll(PDO::FETCH_COLUMN));
        $items = $this->getDrawsByDates($dates);

        return [
            'items' => $items,
            'pagination' => [
                'page' => $page,
                'per_page' => $perPage,
                'total' => $total,
                'total_pages' => (int) ceil($total / $perPage),
            ],
        ];
    }

    /**
     * Get distinct available years descending for UI filter dropdown.
     *
     * @return int[]
     */
    public function getAvailableYears(): array
    {
        $rows = $this->pdo->query('SELECT DISTINCT draw_year FROM draws ORDER BY draw_year DESC')->fetchAll(PDO::FETCH_COLUMN);
        return array_map('intval', $rows);
    }

    /**
     * Hydrate draws with their prize breakdown.
     *
     * @param string[] $dates
     */
    private function getDrawsByDates(array $dates): array
    {
        if (empty($dates)) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($dates), '?'));
        $stmtDraws = $this->pdo->prepare(
            "SELECT id, draw_date, draw_year, draw_month, draw_day, first_prize, is_sample
             FROM draws
             WHERE draw_date IN ({$placeholders})
             ORDER BY draw_date DESC"
        );
        $stmtDraws->execute($dates);
        $draws = $stmtDraws->fetchAll();

        $drawIds = array_map(static fn($r) => (int) $r['id'], $draws);
        $idPlaceholders = implode(',', array_fill(0, count($drawIds), '?'));
        $stmtNums = $this->pdo->prepare(
            "SELECT draw_id, prize_type, prize_slot, number_value
             FROM draw_numbers
             WHERE draw_id IN ({$idPlaceholders})
             ORDER BY prize_type, prize_slot"
        );
        $stmtNums->execute($drawIds);

        $grouped = [];
        foreach ($stmtNums->fetchAll() as $n) {
            $did = (int) $n['draw_id'];
            $grouped[$did][$n['prize_type']][] = (string) $n['number_value'];
        }

        $result = [];
        foreach ($draws as $d) {
            $did = (int) $d['id'];
            $nums = $grouped[$did] ?? [];
            $result[] = [
                'id' => $did,
                'draw_date' => (string) $d['draw_date'],
                'draw_year' => (int) $d['draw_year'],
                'first_prize' => (string) $d['first_prize'],
                'top_2' => $nums['top_2'][0] ?? substr((string) $d['first_prize'], -2),
                'bottom_2' => $nums['bottom_2'][0] ?? '',
                'top_3' => $nums['top_3'][0] ?? substr((string) $d['first_prize'], -3),
                'front_3' => $nums['front_3'] ?? [],
                'bottom_3' => $nums['bottom_3'] ?? [],
                'is_sample' => (bool) $d['is_sample'],
            ];
        }

        return $result;
    }
}
