<?php
declare(strict_types=1);

/**
 * CLI Real Data Auto-Sync script.
 *
 * Usage:
 *   php database/setup.php           # Sync real 20-year history if needed + latest GLO draws
 *   php database/setup.php --full    # Force full 20-year real archive + GLO sync
 *   php database/setup.php --latest  # Force check official GLO latest draw
 */

require_once dirname(__DIR__) . DIRECTORY_SEPARATOR . 'src' . DIRECTORY_SEPARATOR . 'autoload.php';

use ThaiLottery\Database;
use ThaiLottery\Services\LotterySyncService;

$pdo = Database::getConnection();
$driver = Database::getActiveDriver();
$sync = new LotterySyncService($pdo);

echo "[INFO] Connected via driver: {$driver}\n";

$forceFull = in_array('--full', $argv ?? [], true);
$forceLatest = in_array('--latest', $argv ?? [], true);

if ($forceFull) {
    $res = $sync->syncFullHistory();
} elseif ($forceLatest) {
    $res = $sync->syncLatestFromGlo(true);
} else {
    $res = $sync->syncIfNeeded(0, true);
}

echo json_encode($res, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) . "\n";
