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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $name = trim($_POST['full_name'] ?? '');
  if ($name !== '') {
    $phone = trim($_POST['phone'] ?? '') ?: null;
    $email = trim($_POST['email'] ?? '') ?: null;
    ChitService::createMember($name, $phone, $email);
    flash_set('success', 'Member created.');
    redirect('members.php');
  }
  flash_set('danger', 'Name is required.');
  redirect('members.php');
}

$rows = $pdo->query("SELECT * FROM members ORDER BY id DESC")->fetchAll();

include __DIR__ . '/../views/header.php';
?>
<div class="row g-3">
    <div class="col-lg-5">
        <h4>Create Member</h4>
        <div class="card shadow-sm">
            <div class="card-body">
                <form method="post" class="row g-3">
                    <div class="form-text">Member code will be auto-generated.</div>
                    <div class="col-12">
                        <label class="form-label">Full name</label>
                        <input class="form-control" name="full_name" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Phone</label>
                        <input class="form-control" name="phone">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Email</label>
                        <input class="form-control" name="email">
                    </div>
                    <div class="col-12">
                        <button class="btn btn-dark">Create</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        <h4>All Members</h4>
        <div class="card shadow-sm">
            <div class="table-responsive">
                <table class="table table-striped mb-0">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Name</th>
                            <th>Code</th>
                            <th>Phone</th>
                            <th>Email</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($rows as $m): ?>
                        <tr>
                            <td><?= h((string)$m['id']) ?></td>
                            <td><?= h($m['full_name']) ?></td>
                            <td><code><?= h($m['member_code']) ?></code></td>
                            <td><?= h((string)($m['phone'] ?? '')) ?></td>
                            <td><?= h((string)($m['email'] ?? '')) ?></td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (!$rows): ?>
                        <tr>
                        <tr>
                            <td colspan="5" class="text-muted">No members yet.</td>
                        </tr>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?php include __DIR__ . '/../views/footer.php'; ?>