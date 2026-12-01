<?php
declare(strict_types=1);

require_once __DIR__ . DIRECTORY_SEPARATOR . 'bootstrap.php';

use ThaiLottery\Repositories\DrawRepository;
use ThaiLottery\Services\RandomizerService;
use ThaiLottery\Services\StatsService;
use ThaiLottery\Services\UpcomingDrawService;

try {
    $pdo = bootstrapDatabase(true);
    $repo = new DrawRepository($pdo);
    $statsService = new StatsService($repo);
    $upcomingService = new UpcomingDrawService($pdo, $repo, $statsService);
    $randomizer = new RandomizerService($statsService, $repo, $upcomingService);

    $input = $_SERVER['REQUEST_METHOD'] === 'POST' ? readJsonBody() : $_GET;
    if (empty($input) && !empty($_POST)) {
        $input = $_POST;
    }

    $result = $randomizer->generate($input);

    jsonResponse([
        'ok' => true,
        'result' => $result,
    ]);
} catch (Throwable $e) {
    jsonResponse([
        'ok' => false,
        'error' => $e->getMessage(),
    ], 400);
}
