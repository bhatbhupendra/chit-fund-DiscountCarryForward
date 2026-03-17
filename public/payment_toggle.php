<?php
declare(strict_types=1);
require_once __DIR__ . '/../src/config.php';
require_once __DIR__ . '/../src/auth.php';
require_once __DIR__ . '/../src/helpers.php';
require_once __DIR__ . '/../src/ChitService.php';
session_start();
require_login();

$contributionId = (int)($_POST['contribution_id'] ?? 0);
$set = $_POST['set'] ?? '';
$roundId = (int)($_POST['round_id'] ?? 0);

try {
  if ($set === 'PAID') {
    ChitService::markContributionPaid($contributionId);
    flash_set('success', 'Marked PAID.');
  } else {
    ChitService::markContributionDue($contributionId);
    flash_set('success', 'Marked DUE.');
  }
} catch(Throwable $e) {
  flash_set('danger', $e->getMessage());
}

redirect('round_view.php?id=' . $roundId);
