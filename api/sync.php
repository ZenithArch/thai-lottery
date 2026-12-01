<?php
declare(strict_types=1);

require_once __DIR__ . DIRECTORY_SEPARATOR . 'bootstrap.php';

use ThaiLottery\Repositories\DrawRepository;
use ThaiLottery\Services\LotterySyncService;

try {
    $pdo = bootstrapDatabase(false);
    $syncService = new LotterySyncService($pdo);
    $repo = new DrawRepository($pdo);

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $input = readJsonBody();
        $mode = (string) ($input['mode'] ?? 'auto');
        $force = !empty($input['force']) || $mode === 'latest' || $mode === 'full';

        if ($mode === 'full') {
            $result = $syncService->syncFullHistory();
        } else {
            $result = $syncService->syncIfNeeded(180, $force);
        }

        jsonResponse([
            'ok' => true,
            'sync' => $result,
            'dataset' => $repo->getDatasetSummary(),
            'state' => $syncService->getSyncState(),
        ]);
    }

    jsonResponse([
        'ok' => true,
        'dataset' => $repo->getDatasetSummary(),
        'state' => $syncService->getSyncState(),
    ]);
} catch (Throwable $e) {
    jsonResponse([
        'ok' => false,
        'error' => $e->getMessage(),
    ], 500);
}
