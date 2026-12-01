<?php
declare(strict_types=1);

require_once __DIR__ . DIRECTORY_SEPARATOR . 'bootstrap.php';

use ThaiLottery\Repositories\DrawRepository;

try {
    $pdo = bootstrapDatabase(true);
    $repo = new DrawRepository($pdo);

    $page = (int) ($_GET['page'] ?? 1);
    $perPage = (int) ($_GET['per_page'] ?? 15);
    $year = isset($_GET['year']) && $_GET['year'] !== '' ? (int) $_GET['year'] : null;
    $search = isset($_GET['search']) ? (string) $_GET['search'] : null;

    $data = $repo->getDrawsPaginated($page, $perPage, $year, $search);
    $years = $repo->getAvailableYears();

    jsonResponse([
        'ok' => true,
        'draws' => $data['items'],
        'pagination' => $data['pagination'],
        'available_years' => $years,
    ]);
} catch (Throwable $e) {
    jsonResponse([
        'ok' => false,
        'error' => $e->getMessage(),
    ], 400);
}
