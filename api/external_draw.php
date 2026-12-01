<?php
declare(strict_types=1);

require_once __DIR__ . DIRECTORY_SEPARATOR . 'bootstrap.php';

/**
 * Live External Draw Detail Endpoint (fetches complete prizes 1-5 + nearby + running numbers from Official GLO API).
 * GET /api/external_draw.php?date=2026-11-16
 */

function fetchGloJson(string $url, array $payload): array
{
    $ch = curl_init($url);
    $opts = [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_TIMEOUT => 12,
        CURLOPT_CONNECTTIMEOUT => 6,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode($payload),
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json',
            'Accept: application/json',
            'User-Agent: Mozilla/5.0 (compatible; LottoTH/2.0)',
        ],
    ];
    $caBundle = 'C:\\xampp\\apache\\bin\\curl-ca-bundle.crt';
    if (is_file($caBundle)) {
        $opts[CURLOPT_CAINFO] = $caBundle;
        $opts[CURLOPT_SSL_VERIFYPEER] = true;
    } else {
        $opts[CURLOPT_SSL_VERIFYPEER] = false;
    }
    curl_setopt_array($ch, $opts);
    $body = curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($body === false || $code < 200 || $code >= 300) {
        throw new RuntimeException("ไม่สามารถเชื่อมต่อ GLO API ได้ (HTTP {$code})");
    }
    $decoded = json_decode((string) $body, true);
    if (!is_array($decoded)) {
        throw new RuntimeException('ข้อมูลที่ได้รับจาก GLO API ไม่ถูกต้อง');
    }
    return $decoded;
}

function extractGloValues(array $data, string $key): array
{
    $list = $data[$key]['number'] ?? [];
    if (!is_array($list)) {
        return [];
    }
    $out = [];
    foreach ($list as $item) {
        $v = trim((string) ($item['value'] ?? ''));
        if ($v !== '') {
            $out[] = $v;
        }
    }
    return $out;
}

try {
    $date = trim((string) ($_GET['date'] ?? ''));

    if ($date === '' || $date === 'latest') {
        $raw = fetchGloJson('https://www.glo.or.th/api/lottery/getLatestLottery', []);
        $node = $raw['response'] ?? null;
    } else {
        if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $date, $m)) {
            jsonResponse(['ok' => false, 'error' => 'รูปแบบวันที่ต้องเป็น YYYY-MM-DD'], 400);
        }
        $raw = fetchGloJson('https://www.glo.or.th/api/checking/getLotteryResult', [
            'date' => $m[3],
            'month' => $m[2],
            'year' => $m[1],
        ]);
        $node = $raw['response']['result'] ?? null;
    }

    if (!is_array($node) || empty($node['date']) || empty($node['data'])) {
        jsonResponse(['ok' => false, 'error' => 'ไม่พบข้อมูลผลรางวัลจาก GLO API สำหรับงวดนี้'], 404);
    }

    $d = $node['data'];
    $first = extractGloValues($d, 'first')[0] ?? '';

    jsonResponse([
        'ok' => true,
        'source' => 'สำนักงานสลากกินแบ่งรัฐบาล (GLO Official API • ดึงสด)',
        'draw' => [
            'draw_date' => (string) $node['date'],
            'pdf_url' => $node['pdf_url'] ?? null,
            'youtube_url' => $node['youtube_url'] ?? null,
            'first_prize' => $first,
            'nearby_1st' => extractGloValues($d, 'near1'),
            'front_3' => extractGloValues($d, 'last3f'),
            'bottom_3' => extractGloValues($d, 'last3b'),
            'bottom_2' => extractGloValues($d, 'last2')[0] ?? '',
            'prize_2nd' => extractGloValues($d, 'second'),
            'prize_3rd' => extractGloValues($d, 'third'),
            'prize_4th' => extractGloValues($d, 'fourth'),
            'prize_5th' => extractGloValues($d, 'fifth'),
        ],
    ]);
} catch (Throwable $e) {
    jsonResponse(['ok' => false, 'error' => $e->getMessage()], 502);
}
