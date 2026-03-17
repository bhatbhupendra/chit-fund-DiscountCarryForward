<?php
declare(strict_types=1);
require_once __DIR__ . '/../src/config.php';
require_once __DIR__ . '/../src/auth.php';
require_once __DIR__ . '/../src/helpers.php';
require_once __DIR__ . '/../src/ChitService.php';
session_start();
require_login();

$roundId = (int)($_POST['round_id'] ?? 0);

try {
  ChitService::closeRound($roundId);
  flash_set('success', 'Round closed successfully (winner = lowest bid).');
} catch(Throwable $e) {
  flash_set('danger', $e->getMessage());
}
redirect('round_view.php?id=' . $roundId);
