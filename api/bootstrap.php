<?php
declare(strict_types=1);

require_once dirname(__DIR__) . DIRECTORY_SEPARATOR . 'src' . DIRECTORY_SEPARATOR . 'autoload.php';

use ThaiLottery\Database;
use ThaiLottery\Services\LotterySyncService;

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

function jsonResponse(array $payload, int $statusCode = 200): void
{
    http_response_code($statusCode);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
    exit;
}

function readJsonBody(): array
{
    $raw = file_get_contents('php://input');
    if ($raw === false || trim($raw) === '') {
        return [];
    }
    $decoded = json_decode($raw, true);
    return is_array($decoded) ? $decoded : [];
}

function bootstrapDatabase(bool $autoSyncIfNeeded = true): PDO
{
    $pdo = Database::getConnection();

    if ($autoSyncIfNeeded) {
        try {
            $sync = new LotterySyncService($pdo);
            $sync->syncIfNeeded(180, false);
        } catch (Throwable $e) {
            // If offline and we already have rows, continue gracefully without breaking the UI
            $count = (int) $pdo->query('SELECT COUNT(*) FROM draws')->fetchColumn();
            if ($count === 0) {
                throw $e;
            }
        }
    }

    return $pdo;
}
