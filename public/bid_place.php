<?php
declare(strict_types=1);
require_once __DIR__ . '/../src/config.php';
require_once __DIR__ . '/../src/auth.php';
require_once __DIR__ . '/../src/helpers.php';
require_once __DIR__ . '/../src/ChitService.php';
session_start();
require_login();

$roundId = (int)($_POST['round_id'] ?? 0);
$gmId = (int)($_POST['group_member_id'] ?? 0);
$bidAmount = trim($_POST['bid_amount'] ?? '');

try {
  if ($roundId <= 0 || $gmId <= 0 || $bidAmount === '') throw new RuntimeException("Invalid bid inputs");
  ChitService::placeBid($roundId, $gmId, $bidAmount);
  flash_set('success', 'Bid placed.');
} catch(Throwable $e) {
  flash_set('danger', $e->getMessage());
}
redirect('round_view.php?id=' . $roundId);
