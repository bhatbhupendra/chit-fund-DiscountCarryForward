<?php
declare(strict_types=1);
require_once __DIR__ . '/../src/config.php';
require_once __DIR__ . '/../src/auth.php';
require_once __DIR__ . '/../src/db.php';
require_once __DIR__ . '/../src/helpers.php';
session_start();
require_login();

$pdo = db();
$counts = [
  'groups' => (int)$pdo->query("SELECT COUNT(*) c FROM chit_groups")->fetch()['c'],
  'members' => (int)$pdo->query("SELECT COUNT(*) c FROM members")->fetch()['c'],
  'open_rounds' => (int)$pdo->query("SELECT COUNT(*) c FROM rounds WHERE status='OPEN'")->fetch()['c'],
];

include __DIR__ . '/../views/header.php';
?>
<div class="row g-3">
  <div class="col-md-4">
    <div class="card shadow-sm"><div class="card-body">
      <div class="text-muted">Groups</div>
      <div class="display-6"><?= h((string)$counts['groups']) ?></div>
      <a class="btn btn-sm btn-outline-dark mt-2" href="groups.php">Manage groups</a>
    </div></div>
  </div>
  <div class="col-md-4">
    <div class="card shadow-sm"><div class="card-body">
      <div class="text-muted">Members</div>
      <div class="display-6"><?= h((string)$counts['members']) ?></div>
      <a class="btn btn-sm btn-outline-dark mt-2" href="members.php">Manage members</a>
    </div></div>
  </div>
  <div class="col-md-4">
    <div class="card shadow-sm"><div class="card-body">
      <div class="text-muted">Open rounds</div>
      <div class="display-6"><?= h((string)$counts['open_rounds']) ?></div>
    </div></div>
  </div>
</div>

<hr class="my-4">

<h5>Recent Groups</h5>
<?php
$recent = $pdo->query("SELECT * FROM chit_groups ORDER BY id DESC LIMIT 10")->fetchAll();
?>
<div class="card shadow-sm">
  <div class="table-responsive">
    <table class="table table-striped mb-0">
      <thead><tr>
        <th>ID</th><th>Name</th><th>Members</th><th>Monthly</th><th>Status</th><th></th>
      </tr></thead>
      <tbody>
        <?php foreach ($recent as $g): ?>
          <tr>
            <td><?= h((string)$g['id']) ?></td>
            <td><?= h($g['name']) ?></td>
            <td><?= h((string)$g['member_count']) ?></td>
            <td><?= h($g['currency']) ?> <?= h((string)$g['monthly_amount']) ?></td>
            <td><?= h($g['status']) ?></td>
            <td><a class="btn btn-sm btn-dark" href="group_view.php?id=<?= h((string)$g['id']) ?>">Open</a></td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$recent): ?>
          <tr><td colspan="6" class="text-muted">No groups yet.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php include __DIR__ . '/../views/footer.php'; ?>
