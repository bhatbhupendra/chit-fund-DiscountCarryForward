<?php
declare(strict_types=1);
require_once __DIR__ . '/../src/config.php';
require_once __DIR__ . '/../src/auth.php';
require_once __DIR__ . '/../src/db.php';
require_once __DIR__ . '/../src/helpers.php';
session_start();
require_login();
$pdo = db();

$rows = $pdo->query("SELECT * FROM chit_groups ORDER BY id DESC")->fetchAll();

include __DIR__ . '/../views/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h4 class="mb-0">Groups</h4>
  <a class="btn btn-dark" href="group_create.php">+ Create Group</a>
</div>

<div class="card shadow-sm">
  <div class="table-responsive">
    <table class="table table-striped mb-0">
      <thead><tr>
        <th>ID</th><th>Name</th><th>Members</th><th>Monthly</th><th>Duration</th><th>Start</th><th>Status</th><th></th>
      </tr></thead>
      <tbody>
        <?php foreach ($rows as $g): ?>
          <tr>
            <td><?= h((string)$g['id']) ?></td>
            <td><?= h($g['name']) ?></td>
            <td><?= h((string)$g['member_count']) ?></td>
            <td><?= h($g['currency']) ?> <?= h((string)$g['monthly_amount']) ?></td>
            <td><?= h((string)$g['duration_months']) ?> months</td>
            <td><?= h((string)$g['start_date']) ?></td>
            <td><?= h($g['status']) ?></td>
            <td><a class="btn btn-sm btn-dark" href="group_view.php?id=<?= h((string)$g['id']) ?>">Open</a></td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$rows): ?>
          <tr><td colspan="8" class="text-muted">No groups found.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php include __DIR__ . '/../views/footer.php'; ?>
