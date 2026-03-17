<?php
declare(strict_types=1);
require_once __DIR__ . '/../src/config.php';
require_once __DIR__ . '/../src/auth.php';
require_once __DIR__ . '/../src/helpers.php';
require_once __DIR__ . '/../src/ChitService.php';
session_start();
require_login();

$groupId = (int)($_POST['group_id'] ?? 0);

try {
  ChitService::autoCreateRounds($groupId);
  flash_set('success', 'Rounds and contribution rows created.');
} catch (Throwable $e) {
  flash_set('danger', $e->getMessage());
}
redirect('group_view.php?id=' . $groupId);
