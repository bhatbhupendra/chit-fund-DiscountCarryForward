<?php
declare(strict_types=1);
require_once __DIR__ . '/../src/config.php';
require_once __DIR__ . '/../src/auth.php';
require_once __DIR__ . '/../src/helpers.php';
require_once __DIR__ . '/../src/ChitService.php';
session_start();
require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $name = trim($_POST['name'] ?? '');
  $currency = trim($_POST['currency'] ?? 'NPR');
  $member_count = (int)($_POST['member_count'] ?? 10);
  $monthly_amount = trim($_POST['monthly_amount'] ?? '100000');
  $duration_months = (int)($_POST['duration_months'] ?? $member_count);
  $start_date = $_POST['start_date'] ?? date('Y-m-d');

  if ($name === '' || $member_count <= 0 || $duration_months <= 0) {
    flash_set('danger', 'Please fill valid values.');
  } else {
    $id = ChitService::createGroup($name, $currency, $member_count, $monthly_amount, $duration_months, $start_date);
    flash_set('success', 'Group created.');
    redirect('group_view.php?id=' . $id);
  }
}

include __DIR__ . '/../views/header.php';
?>
<h4>Create Group</h4>
<div class="card shadow-sm">
  <div class="card-body">
    <form method="post" class="row g-3">
      <div class="col-md-6">
        <label class="form-label">Group name</label>
        <input class="form-control" name="name" required placeholder="e.g. Office Chitta 2026">
      </div>
      <div class="col-md-2">
        <label class="form-label">Currency</label>
        <input class="form-control" name="currency" value="NPR">
      </div>
      <div class="col-md-2">
        <label class="form-label">Members</label>
        <input class="form-control" type="number" name="member_count" value="10" min="2" required>
      </div>
      <div class="col-md-2">
        <label class="form-label">Duration (months)</label>
        <input class="form-control" type="number" name="duration_months" value="10" min="1" required>
      </div>
      <div class="col-md-4">
        <label class="form-label">Monthly amount (per member)</label>
        <input class="form-control" name="monthly_amount" value="100000" required>
      </div>
      <div class="col-md-4">
        <label class="form-label">Start date</label>
        <input class="form-control" type="date" name="start_date" value="<?= h(date('Y-m-d')) ?>" required>
      </div>
      <div class="col-12">
        <button class="btn btn-dark">Create</button>
        <a class="btn btn-outline-secondary" href="groups.php">Cancel</a>
      </div>
    </form>
  </div>
</div>
<?php include __DIR__ . '/../views/footer.php'; ?>
