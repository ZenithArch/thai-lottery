<?php
declare(strict_types=1);

require_once __DIR__ . DIRECTORY_SEPARATOR . 'bootstrap.php';

use ThaiLottery\Database;
use ThaiLottery\Repositories\DrawRepository;
use ThaiLottery\Services\LotterySyncService;
use ThaiLottery\Services\StatsService;

try {
    $pdo = bootstrapDatabase(true);
    $repo = new DrawRepository($pdo);
    $statsService = new StatsService($repo);
    $syncService = new LotterySyncService($pdo);

    $digits = (int) ($_GET['digits'] ?? 2);
    $prizeType = (string) ($_GET['prize_type'] ?? ($digits === 3 ? 'top_3' : 'bottom_2'));
    $years = (int) ($_GET['years'] ?? 10);
    $matchMode = (string) ($_GET['mode'] ?? 'exact');
    $limit = (int) ($_GET['limit'] ?? 20);

    $stats = $statsService->getDashboardStats($digits, $prizeType, $years, $matchMode, $limit);
    $summary = $repo->getDatasetSummary();

    jsonResponse([
        'ok' => true,
        'driver' => Database::getActiveDriver(),
        'dataset' => $summary,
        'sync_state' => $syncService->getSyncState(),
        'stats' => $stats,
    ]);
} catch (Throwable $e) {
    jsonResponse([
        'ok' => false,
        'error' => $e->getMessage(),
    ], 400);
}
