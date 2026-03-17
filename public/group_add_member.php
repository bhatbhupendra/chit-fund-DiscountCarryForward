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
$groupId = (int)($_GET['group_id'] ?? $_POST['group_id'] ?? 0);

$g = $pdo->prepare("SELECT * FROM chit_groups WHERE id=?");
$g->execute([$groupId]);
$group = $g->fetch();
if (!$group) { http_response_code(404); echo "Group not found"; exit; }

$allMembers = $pdo->query("SELECT * FROM members ORDER BY id DESC LIMIT 200")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $mode = $_POST['mode'] ?? 'existing';
  $joinDate = $_POST['join_date'] ?? date('Y-m-d');

  try {
    if ($mode === 'new') {
      $name = trim($_POST['full_name'] ?? '');
      if ($name === '') throw new RuntimeException("Name is required");
      $phone = trim($_POST['phone'] ?? '') ?: null;
      $email = trim($_POST['email'] ?? '') ?: null;
      $memberId = ChitService::createMember($name, $phone, $email);
      ChitService::addMemberToGroup($groupId, $memberId, $joinDate);
    } else {
      $memberId = (int)($_POST['member_id'] ?? 0);
      if ($memberId <= 0) throw new RuntimeException("Select a member");
      ChitService::addMemberToGroup($groupId, $memberId, $joinDate);
    }
    flash_set('success', 'Member added to group.');
    redirect('group_view.php?id=' . $groupId);
  } catch(Throwable $e) {
    flash_set('danger', $e->getMessage());
    redirect('group_add_member.php?group_id=' . $groupId);
  }
}

include __DIR__ . '/../views/header.php';
?>
<h4>Add member to: <?= h($group['name']) ?></h4>

<div class="card shadow-sm">
    <div class="card-body">
        <form method="post" class="row g-3">
            <input type="hidden" name="group_id" value="<?= h((string)$groupId) ?>">
            <div class="col-12">
                <label class="form-label">Mode</label>
                <select class="form-select" name="mode" id="modeSelect" onchange="toggleMode()">
                    <option value="existing" selected>Use existing member</option>
                    <option value="new">Create new member</option>
                </select>
            </div>

            <div id="existingBox" class="col-12">
                <label class="form-label">Select member</label>
                <select class="form-select" name="member_id">
                    <option value="">-- Select --</option>
                    <?php foreach ($allMembers as $m): ?>
                    <option value="<?= h((string)$m['id']) ?>">
                        <?= h($m['full_name']) ?> (<?= h($m['member_code']) ?>)
                    </option>
                    <?php endforeach; ?>
                </select>
                <div class="form-text">Tip: if member is not in list, choose “Create new member”.</div>
            </div>

            <div id="newBox" class="col-12" style="display:none;">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Full name</label>
                        <input class="form-control" name="full_name">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Phone</label>
                        <input class="form-control" name="phone">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Email</label>
                        <input class="form-control" name="email">
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <label class="form-label">Join date</label>
                <input class="form-control" type="date" name="join_date" value="<?= h(date('Y-m-d')) ?>">
            </div>

            <div class="col-12">
                <button class="btn btn-dark">Add</button>
                <a class="btn btn-outline-secondary" href="group_view.php?id=<?= h((string)$groupId) ?>">Cancel</a>
            </div>
        </form>
    </div>
</div>

<script>
function toggleMode() {
    const mode = document.getElementById('modeSelect').value;
    document.getElementById('existingBox').style.display = (mode === 'existing') ? 'block' : 'none';
    document.getElementById('newBox').style.display = (mode === 'new') ? 'block' : 'none';
}
</script>
<?php include __DIR__ . '/../views/footer.php'; ?>