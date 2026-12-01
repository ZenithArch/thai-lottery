<?php
declare(strict_types=1);

namespace ThaiLottery\Services;

use DateTimeImmutable;
use PDO;
use RuntimeException;
use ThaiLottery\Importers\LotteryImporter;
use ThaiLottery\Repositories\DrawRepository;
use Throwable;

class LotterySyncService
{
    private const ARCHIVE_CSV_URL = 'https://raw.githubusercontent.com/heart/Data-Set-Thai-Lotto/master/lotto.csv';
    private const GLO_LATEST_URL = 'https://www.glo.or.th/api/lottery/getLatestLottery';
    private const GLO_RESULT_URL = 'https://www.glo.or.th/api/checking/getLotteryResult';

    private PDO $pdo;
    private LotteryImporter $importer;
    private DrawRepository $repo;
    private string $stateFile;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
        $this->importer = new LotteryImporter($pdo);
        $this->repo = new DrawRepository($pdo);
        $this->stateFile = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'database' . DIRECTORY_SEPARATOR . 'sync_state.json';
    }

    public function getSyncState(): array
    {
        if (!is_file($this->stateFile)) {
            return [
                'last_sync_at' => null,
                'last_glo_date' => null,
                'last_status' => 'never',
                'last_message' => 'ยังไม่เคยซิงค์ข้อมูล',
            ];
        }
        $decoded = json_decode((string) file_get_contents($this->stateFile), true);
        return is_array($decoded) ? $decoded : [];
    }

    /**
     * Automatically keep database populated with real 20-year Thai Government Lottery results.
     */
    public function syncIfNeeded(int $cooldownMinutes = 180, bool $force = false): array
    {
        $summary = $this->repo->getDatasetSummary();

        // Replace sample dataset or populate empty database with full real 20-year history
        if ($summary['real_draws'] < 100 || $summary['sample_draws'] > 0) {
            return $this->syncFullHistory();
        }

        $state = $this->getSyncState();
        if (!$force && !empty($state['last_sync_at'])) {
            $lastTs = strtotime((string) $state['last_sync_at']);
            if ($lastTs !== false && (time() - $lastTs) < ($cooldownMinutes * 60)) {
                return [
                    'synced' => false,
                    'skipped' => true,
                    'reason' => 'cooldown',
                    'state' => $state,
                ];
            }
        }

        return $this->syncLatestFromGlo($force);
    }

    /**
     * Full 20-year real data bootstrap:
     * 1) Real archive 2006-2024 (~430 draws)
     * 2) Official GLO API 2025 -> latest draw (and catches shifted holiday dates)
     */
    public function syncFullHistory(): array
    {
        $archiveImported = 0;
        $gloImported = 0;

        // Step 1: Fetch and import real 2006-2024 historical archive
        $csvRaw = $this->httpGet(self::ARCHIVE_CSV_URL, 25);
        $archiveDraws = $this->parseArchiveCsv($csvRaw);
        if (count($archiveDraws) < 300) {
            throw new RuntimeException('ไม่สามารถอ่านชุดข้อมูลผลสลากย้อนหลัง 20 ปีได้ครบถ้วน');
        }

        $this->pdo->beginTransaction();
        try {
            // Remove any simulated sample draws
            $this->pdo->exec('DELETE FROM draws WHERE is_sample = 1');

            foreach ($archiveDraws as $draw) {
                $this->importer->upsertDraw($draw, false);
                $archiveImported++;
            }
            $this->pdo->commit();
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }

        // Step 2: Catch up from 2025-01-01 to official latest draw via GLO API
        $latestResult = $this->syncLatestFromGlo(true, '2025-01-01');
        $gloImported = (int) ($latestResult['new_or_updated'] ?? 0);

        $summary = $this->repo->getDatasetSummary();
        $state = [
            'last_sync_at' => date('c'),
            'last_glo_date' => $summary['max_date'],
            'last_status' => 'ok',
            'last_message' => "ซิงค์ข้อมูลจริงครบ {$summary['real_draws']} งวด ({$summary['min_date']} ถึง {$summary['max_date']})",
            'source' => 'GLO Official API + Historical Archive (2006–ปัจจุบัน)',
        ];
        $this->saveSyncState($state);

        return [
            'synced' => true,
            'mode' => 'full',
            'archive_imported' => $archiveImported,
            'glo_imported' => $gloImported,
            'total_real_draws' => $summary['real_draws'],
            'min_date' => $summary['min_date'],
            'max_date' => $summary['max_date'],
            'state' => $state,
        ];
    }

    /**
     * Fetch official latest draw from GLO API and backfill any missing draws since max_date.
     */
    public function syncLatestFromGlo(bool $fillGaps = true, ?string $explicitFromDate = null): array
    {
        $summaryBefore = $this->repo->getDatasetSummary();
        $prevMaxDate = $summaryBefore['max_date'];

        $latestRaw = $this->httpPostJson(self::GLO_LATEST_URL, '{}', 12);
        $latestJson = json_decode($latestRaw, true);
        if (!is_array($latestJson) || empty($latestJson['response']['date']) || empty($latestJson['response']['data'])) {
            throw new RuntimeException('ไม่สามารถดึงผลสลากงวดล่าสุดจากสำนักงานสลากกินแบ่งรัฐบาล (GLO) ได้');
        }

        $latestDraw = $this->parseGloDataNode($latestJson['response']);
        $updated = 0;

        if ($latestDraw !== null) {
            $this->importer->upsertDraw($latestDraw, true);
            $updated++;
        }

        $latestGloDate = $latestDraw['draw_date'] ?? (string) $latestJson['response']['date'];

        // Backfill missing draws between previous max_date (or explicit start) and latestGloDate
        $startFillDate = $explicitFromDate;
        if ($startFillDate === null && $fillGaps && $prevMaxDate !== null && $prevMaxDate < $latestGloDate) {
            $diffDays = (int) (new DateTimeImmutable($prevMaxDate))->diff(new DateTimeImmutable($latestGloDate))->days;
            if ($diffDays > 17) {
                $startFillDate = (new DateTimeImmutable($prevMaxDate))->modify('+1 day')->format('Y-m-d');
            }
        }

        if ($startFillDate !== null && $startFillDate <= $latestGloDate) {
            $fetchedDraws = $this->fetchGloRangeParallel($startFillDate, $latestGloDate);
            if (!empty($fetchedDraws)) {
                $this->pdo->beginTransaction();
                try {
                    foreach ($fetchedDraws as $d) {
                        $this->importer->upsertDraw($d, false);
                        $updated++;
                    }
                    $this->pdo->commit();
                } catch (Throwable $e) {
                    if ($this->pdo->inTransaction()) {
                        $this->pdo->rollBack();
                    }
                    throw $e;
                }
            }
        }

        $summaryAfter = $this->repo->getDatasetSummary();
        $state = [
            'last_sync_at' => date('c'),
            'last_glo_date' => $summaryAfter['max_date'],
            'last_status' => 'ok',
            'last_message' => "อัปเดตผลสลากจริงล่าสุดถึงงวด {$summaryAfter['max_date']} (รวม {$summaryAfter['real_draws']} งวด)",
            'source' => 'GLO Official API + Historical Archive (2006–ปัจจุบัน)',
        ];
        $this->saveSyncState($state);

        return [
            'synced' => true,
            'mode' => 'incremental',
            'new_or_updated' => $updated,
            'latest_date' => $summaryAfter['max_date'],
            'total_real_draws' => $summaryAfter['real_draws'],
            'state' => $state,
        ];
    }

    /**
     * Fetch official GLO draws across a date range using parallel curl_multi requests.
     * Checks normal draw days (1, 16) plus common Thai holiday shifts (2, 15, 17, 30, 31).
     *
     * @return array<int, array>
     */
    private function fetchGloRangeParallel(string $fromDate, string $toDate): array
    {
        $start = new DateTimeImmutable(substr($fromDate, 0, 7) . '-01');
        $end = new DateTimeImmutable($toDate);

        // Collect existing dates so we skip already-stored draws
        $existingStmt = $this->pdo->prepare('SELECT draw_date FROM draws WHERE is_sample = 0 AND draw_date >= :from');
        $existingStmt->execute([':from' => $fromDate]);
        $existingDates = array_flip(array_map('strval', $existingStmt->fetchAll(PDO::FETCH_COLUMN)));

        $candidates = [];
        $cursor = $start;
        while ($cursor <= $end) {
            $y = $cursor->format('Y');
            $m = $cursor->format('m');
            // Regular Thai lottery days + holiday-shifted dates (e.g. Jan 2/17, May 2, Dec 30, Songkran/Visakha shifts)
            $days = ['01', '02', '15', '16', '17'];
            if ($m === '12') {
                $days[] = '30';
                $days[] = '31';
            } elseif ($m === '07' || $m === '08') {
                $days[] = '31';
            }

            foreach ($days as $d) {
                $iso = "{$y}-{$m}-{$d}";
                if ($iso >= $fromDate && $iso <= $toDate && !isset($existingDates[$iso])) {
                    $candidates[] = ['date' => $d, 'month' => $m, 'year' => $y, 'iso' => $iso];
                }
            }
            $cursor = $cursor->modify('+1 month');
        }

        if (empty($candidates)) {
            return [];
        }

        $draws = [];
        $batches = array_chunk($candidates, 12);

        foreach ($batches as $batch) {
            $mh = curl_multi_init();
            $handles = [];

            foreach ($batch as $idx => $item) {
                $payload = json_encode([
                    'date' => $item['date'],
                    'month' => $item['month'],
                    'year' => $item['year'],
                ]);
                $ch = $this->createCurlHandle(self::GLO_RESULT_URL, 10, (string) $payload);
                curl_multi_add_handle($mh, $ch);
                $handles[$idx] = $ch;
            }

            $running = null;
            do {
                $status = curl_multi_exec($mh, $running);
                if ($running) {
                    curl_multi_select($mh, 0.2);
                }
            } while ($running && $status === CURLM_OK);

            foreach ($handles as $ch) {
                $body = curl_multi_getcontent($ch);
                curl_multi_remove_handle($mh, $ch);
                curl_close($ch);

                if (!is_string($body) || $body === '') {
                    continue;
                }
                $json = json_decode($body, true);
                if (!is_array($json) || empty($json['response']['result']['date']) || empty($json['response']['result']['data'])) {
                    continue;
                }
                $parsed = $this->parseGloDataNode($json['response']['result']);
                if ($parsed !== null) {
                    $draws[$parsed['draw_date']] = $parsed;
                }
            }

            curl_multi_close($mh);
        }

        ksort($draws, SORT_STRING);
        return array_values($draws);
    }

    /**
     * Parse GLO official response node (works for both getLatestLottery & getLotteryResult).
     */
    private function parseGloDataNode(array $node): ?array
    {
        $date = trim((string) ($node['date'] ?? ''));
        $data = $node['data'] ?? null;
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || !is_array($data)) {
            return null;
        }

        $first = trim((string) ($data['first']['number'][0]['value'] ?? ''));
        $bottom2 = trim((string) ($data['last2']['number'][0]['value'] ?? ''));
        if ($first === '' || $bottom2 === '' || !ctype_digit($first) || !ctype_digit($bottom2)) {
            return null;
        }

        $front3 = [];
        foreach (($data['last3f']['number'] ?? []) as $n) {
            $v = trim((string) ($n['value'] ?? ''));
            if ($v !== '' && ctype_digit($v)) {
                $front3[] = str_pad($v, 3, '0', STR_PAD_LEFT);
            }
        }

        $bottom3 = [];
        foreach (($data['last3b']['number'] ?? []) as $n) {
            $v = trim((string) ($n['value'] ?? ''));
            if ($v !== '' && ctype_digit($v)) {
                $bottom3[] = str_pad($v, 3, '0', STR_PAD_LEFT);
            }
        }

        return [
            'draw_date' => $date,
            'first_prize' => str_pad($first, 6, '0', STR_PAD_LEFT),
            'bottom_2' => str_pad($bottom2, 2, '0', STR_PAD_LEFT),
            'front_3' => $front3,
            'bottom_3' => $bottom3,
            'is_sample' => 0,
        ];
    }

    /**
     * Parse heart/Data-Set-Thai-Lotto CSV (2006-2024 real draws).
     *
     * @return array<int, array>
     */
    private function parseArchiveCsv(string $csvContent): array
    {
        $stream = fopen('php://temp', 'r+');
        if ($stream === false) {
            return [];
        }
        fwrite($stream, $csvContent);
        rewind($stream);

        $headers = fgetcsv($stream);
        if (!is_array($headers)) {
            fclose($stream);
            return [];
        }
        $headers = array_map(static fn($h) => strtolower(trim((string) $h)), $headers);

        $draws = [];
        while (($row = fgetcsv($stream)) !== false) {
            if (count($row) < 5) {
                continue;
            }
            $assoc = [];
            foreach ($headers as $idx => $key) {
                $assoc[$key] = isset($row[$idx]) ? trim((string) $row[$idx]) : '';
            }

            $date = $assoc['date'] ?? '';
            $first = preg_replace('/\D+/', '', (string) ($assoc['prize_1st'] ?? ''));
            $bottom2 = preg_replace('/\D+/', '', (string) ($assoc['prize_2digits'] ?? ''));

            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || $first === '' || $bottom2 === '') {
                continue;
            }

            preg_match_all('/\d{3}/', (string) ($assoc['prize_pre_3digit'] ?? ''), $mFront);
            preg_match_all('/\d{3}/', (string) ($assoc['prize_sub_3digits'] ?? ''), $mBottom);

            $draws[$date] = [
                'draw_date' => $date,
                'first_prize' => str_pad((string) $first, 6, '0', STR_PAD_LEFT),
                'bottom_2' => str_pad((string) $bottom2, 2, '0', STR_PAD_LEFT),
                'front_3' => $mFront[0] ?? [],
                'bottom_3' => $mBottom[0] ?? [],
                'is_sample' => 0,
            ];
        }

        fclose($stream);
        ksort($draws, SORT_STRING);
        return array_values($draws);
    }

    private function httpGet(string $url, int $timeoutSec = 20): string
    {
        $ch = $this->createCurlHandle($url, $timeoutSec, null);
        $body = curl_exec($ch);
        $errNo = curl_errno($ch);
        $errMsg = curl_error($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($body === false || $code < 200 || $code >= 300) {
            throw new RuntimeException("HTTP GET ล้มเหลว ({$code} / {$errNo}): {$errMsg}");
        }
        return (string) $body;
    }

    private function httpPostJson(string $url, string $jsonBody, int $timeoutSec = 12): string
    {
        $ch = $this->createCurlHandle($url, $timeoutSec, $jsonBody);
        $body = curl_exec($ch);
        $errNo = curl_errno($ch);
        $errMsg = curl_error($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($body === false || $code < 200 || $code >= 300) {
            throw new RuntimeException("HTTP POST ล้มเหลว ({$code} / {$errNo}): {$errMsg}");
        }
        return (string) $body;
    }

    /**
     * @return \CurlHandle|resource
     */
    private function createCurlHandle(string $url, int $timeoutSec, ?string $jsonPayload)
    {
        $ch = curl_init($url);
        $headers = [
            'User-Agent: Mozilla/5.0 (compatible; ThaiLotteryAnalytics/2.0)',
            'Accept: application/json, text/plain, */*',
        ];

        $opts = [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_TIMEOUT => $timeoutSec,
            CURLOPT_CONNECTTIMEOUT => 6,
            CURLOPT_HTTPHEADER => $headers,
        ];

        // Use XAMPP's bundled CA cert if available; otherwise avoid local Windows CA bundle failure
        $caBundle = 'C:\\xampp\\apache\\bin\\curl-ca-bundle.crt';
        if (is_file($caBundle)) {
            $opts[CURLOPT_CAINFO] = $caBundle;
            $opts[CURLOPT_SSL_VERIFYPEER] = true;
        } else {
            $opts[CURLOPT_SSL_VERIFYPEER] = false;
        }

        if ($jsonPayload !== null) {
            $headers[] = 'Content-Type: application/json';
            $opts[CURLOPT_HTTPHEADER] = $headers;
            $opts[CURLOPT_POST] = true;
            $opts[CURLOPT_POSTFIELDS] = $jsonPayload;
        }

        curl_setopt_array($ch, $opts);
        return $ch;
    }

    private function saveSyncState(array $state): void
    {
        $dir = dirname($this->stateFile);
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
        file_put_contents(
            $this->stateFile,
            json_encode($state, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT)
        );
    }
}
