<?php
declare(strict_types=1);
require_once __DIR__ . '/../src/config.php';
require_once __DIR__ . '/../src/auth.php';
require_once __DIR__ . '/../src/db.php';
require_once __DIR__ . '/../src/helpers.php';
session_start();
require_login();

$pdo = db();
$gmId = (int)($_GET['group_member_id'] ?? 0);

$gm = $pdo->prepare("SELECT v.*, g.name AS group_name, g.currency FROM v_group_members v JOIN chit_groups g ON g.id=v.group_id WHERE v.group_member_id=?");
$gm->execute([$gmId]);
$member = $gm->fetch();
if (!$member) { http_response_code(404); echo "Member not found"; exit; }

$payments = $pdo->prepare("
  SELECT r.round_no, r.due_date, c.amount, c.status, c.paid_at
  FROM contributions c
  JOIN rounds r ON r.id=c.round_id
  WHERE c.group_member_id=?
  ORDER BY r.round_no ASC
");
$payments->execute([$gmId]);
$payRows = $payments->fetchAll();

$payout = $pdo->prepare("
  SELECT p.*, r.round_no
  FROM payouts p
  JOIN rounds r ON r.id=p.round_id
  WHERE p.winner_group_member_id=?
");
$payout->execute([$gmId]);
$payoutRow = $payout->fetch();

include __DIR__ . '/../views/header.php';
?>
<div class="d-flex justify-content-between align-items-center">
  <div>
    <h4 class="mb-1"><?= h($member['full_name']) ?></h4>
    <div class="text-muted">Group: <?= h($member['group_name']) ?></div>
  </div>
  <a class="btn btn-outline-secondary" href="group_view.php?id=<?= h((string)$member['group_id']) ?>">Back</a>
</div>

<hr class="my-4">

<?php if ($payoutRow): ?>
  <div class="alert alert-success">
    <b>Payout received:</b> Round <?= h((string)$payoutRow['round_no']) ?> · Amount <?= h($member['currency']) ?> <?= h((string)$payoutRow['payout_amount']) ?>
    · Carry-forward generated <?= h($member['currency']) ?> <?= h((string)$payoutRow['carry_forward']) ?>
  </div>
<?php else: ?>
  <div class="alert alert-secondary">No payout received yet.</div>
<?php endif; ?>

<div class="card shadow-sm">
  <div class="table-responsive">
    <table class="table table-striped mb-0">
      <thead><tr><th>Round</th><th>Due date</th><th>Amount</th><th>Status</th><th>Paid at</th></tr></thead>
      <tbody>
        <?php foreach ($payRows as $p): ?>
          <tr>
            <td><?= h((string)$p['round_no']) ?></td>
            <td><?= h((string)$p['due_date']) ?></td>
            <td><?= h($member['currency']) ?> <?= h((string)$p['amount']) ?></td>
            <td><?= h($p['status']) ?></td>
            <td><?= h((string)($p['paid_at'] ?? '')) ?></td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$payRows): ?>
          <tr><td colspan="5" class="text-muted">No records.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php include __DIR__ . '/../views/footer.php'; ?>
