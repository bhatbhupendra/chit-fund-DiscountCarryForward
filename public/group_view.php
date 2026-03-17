<?php
declare(strict_types=1);
require_once __DIR__ . '/../src/config.php';
require_once __DIR__ . '/../src/auth.php';
require_once __DIR__ . '/../src/db.php';
require_once __DIR__ . '/../src/helpers.php';
require_once __DIR__ . '/../src/ChitService.php';
session_start();
require_login();

$pdo = db();
$groupId = (int)($_GET['id'] ?? 0);
$g = $pdo->prepare("SELECT * FROM chit_groups WHERE id=?");
$g->execute([$groupId]);
$group = $g->fetch();
if (!$group) { http_response_code(404); echo "Group not found"; exit; }

$members = $pdo->prepare("SELECT * FROM v_group_members WHERE group_id=? ORDER BY group_member_id ASC");
$members->execute([$groupId]);
$gm = $members->fetchAll();

$rounds = $pdo->prepare("SELECT r.*,
  (SELECT COUNT(*) FROM bids b WHERE b.round_id=r.id) AS bid_count,
  (SELECT COUNT(*) FROM contributions c WHERE c.round_id=r.id AND c.status='PAID') AS paid_count,
  (SELECT COUNT(*) FROM contributions c WHERE c.round_id=r.id) AS total_contrib
  FROM rounds r WHERE r.group_id=? ORDER BY r.round_no ASC");
$rounds->execute([$groupId]);
$roundRows = $rounds->fetchAll();

include __DIR__ . '/../views/header.php';
?>
<div class="d-flex justify-content-between align-items-center">
  <div>
    <h4 class="mb-1"><?= h($group['name']) ?></h4>
    <div class="text-muted">
      <?= h($group['currency']) ?> <?= h((string)$group['monthly_amount']) ?> × <?= h((string)$group['member_count']) ?> members, <?= h((string)$group['duration_months']) ?> months
      · Start: <?= h((string)$group['start_date']) ?>
    </div>
  </div>
  <div class="d-flex gap-2">
    <a class="btn btn-outline-secondary" href="groups.php">Back</a>
    <form method="post" action="group_autocreate_rounds.php" class="m-0">
      <input type="hidden" name="group_id" value="<?= h((string)$groupId) ?>">
      <button class="btn btn-dark" type="submit" <?= $roundRows ? 'disabled' : '' ?>>Auto-create rounds</button>
    </form>
  </div>
</div>

<hr class="my-4">

<div class="row g-3">
  <div class="col-lg-6">
    <div class="d-flex justify-content-between align-items-center mb-2">
      <h5 class="mb-0">Group Members</h5>
      <a class="btn btn-sm btn-dark" href="group_add_member.php?group_id=<?= h((string)$groupId) ?>">+ Add member</a>
    </div>
    <div class="card shadow-sm">
      <div class="table-responsive">
        <table class="table table-sm table-striped mb-0">
          <thead><tr><th>#</th><th>Name</th><th>Status</th><th>Payout</th><th></th></tr></thead>
          <tbody>
            <?php foreach ($gm as $i => $m): ?>
              <tr>
                <td><?= h((string)($i+1)) ?></td>
                <td><?= h($m['full_name']) ?></td>
                <td><?= $m['has_taken_payout'] ? '<span class="badge text-bg-success">Taken</span>' : '<span class="badge text-bg-secondary">Not yet</span>' ?></td>
                <td><?= $m['payout_round_no'] ? 'Round ' . h((string)$m['payout_round_no']) : '-' ?></td>
                <td><a class="btn btn-sm btn-outline-dark" href="member_history.php?group_member_id=<?= h((string)$m['group_member_id']) ?>">History</a></td>
              </tr>
            <?php endforeach; ?>
            <?php if (!$gm): ?>
              <tr><td colspan="5" class="text-muted">No members in this group yet.</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <div class="col-lg-6">
    <h5 class="mb-2">Rounds</h5>
    <div class="card shadow-sm">
      <div class="table-responsive">
        <table class="table table-sm table-striped mb-0">
          <thead>
            <tr><th>Round</th><th>Due</th><th>Total Pool</th><th>Paid</th><th>Bids</th><th>Status</th><th></th></tr>
          </thead>
          <tbody>
            <?php foreach ($roundRows as $r): ?>
              <tr>
                <td><?= h((string)$r['round_no']) ?></td>
                <td><?= h((string)$r['due_date']) ?></td>
                <td><?= h($group['currency']) ?> <?= h((string)$r['total_pool']) ?></td>
                <td><?= h((string)$r['paid_count']) ?>/<?= h((string)$r['total_contrib']) ?></td>
                <td><?= h((string)$r['bid_count']) ?></td>
                <td><?= h($r['status']) ?></td>
                <td><a class="btn btn-sm btn-dark" href="round_view.php?id=<?= h((string)$r['id']) ?>">Open</a></td>
              </tr>
            <?php endforeach; ?>
            <?php if (!$roundRows): ?>
              <tr><td colspan="7" class="text-muted">No rounds yet. Click “Auto-create rounds”.</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<?php include __DIR__ . '/../views/footer.php'; ?>
