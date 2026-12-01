<?php
declare(strict_types=1);

require_once __DIR__ . DIRECTORY_SEPARATOR . 'bootstrap.php';

use ThaiLottery\Repositories\DrawRepository;
use ThaiLottery\Services\StatsService;
use ThaiLottery\Services\UpcomingDrawService;

try {
    $pdo = bootstrapDatabase(true);
    $repo = new DrawRepository($pdo);
    $statsService = new StatsService($repo);
    $upcomingService = new UpcomingDrawService($pdo, $repo, $statsService);

    $digits = (int) ($_GET['digits'] ?? 2);
    $prizeType = (string) ($_GET['prize_type'] ?? ($digits === 3 ? 'top_3' : 'bottom_2'));
    $years = (int) ($_GET['years'] ?? 20);
    $targetDate = isset($_GET['target_date']) && trim((string) $_GET['target_date']) !== ''
        ? trim((string) $_GET['target_date'])
        : null;

    $analysis = $upcomingService->analyze($digits, $prizeType, $years, $targetDate);

    jsonResponse([
        'ok' => true,
        'upcoming' => $analysis,
    ]);
} catch (Throwable $e) {
    jsonResponse([
        'ok' => false,
        'error' => $e->getMessage(),
    ], 400);
}
