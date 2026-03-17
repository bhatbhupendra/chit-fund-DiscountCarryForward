<?php
declare(strict_types=1);
require_once __DIR__ . '/../src/config.php';
require_once __DIR__ . '/../src/db.php';
require_once __DIR__ . '/../src/helpers.php';
require_once __DIR__ . '/../src/ChitService.php';

session_start();

$pdo = db();
$memberCode = trim($_POST['member_code'] ?? $_GET['member_code'] ?? '');
$member = null;
$groups = [];

if ($memberCode !== '') {
  $st = $pdo->prepare("SELECT * FROM members WHERE member_code = ? LIMIT 1");
  $st->execute([$memberCode]);
  $member = $st->fetch();

  if ($member) {
    $g = $pdo->prepare("
      SELECT 
        cg.id AS group_id,
        cg.name AS group_name,
        cg.currency,
        cg.monthly_amount,
        cg.status AS group_status,
        gm.id AS group_member_id,
        gm.has_taken_payout,
        gm.payout_round_no,
        r.id AS round_id,
        r.round_no,
        r.due_date,
        r.total_pool,
        r.status AS round_status,
        (
          SELECT COUNT(*) 
          FROM bids b 
          WHERE b.round_id = r.id AND b.group_member_id = gm.id
        ) AS already_bid
      FROM group_members gm
      INNER JOIN chit_groups cg ON cg.id = gm.group_id
      LEFT JOIN rounds r 
        ON r.group_id = cg.id 
       AND r.status = 'OPEN'
      WHERE gm.member_id = ? AND gm.is_active = 1
      ORDER BY cg.id DESC, r.round_no ASC
    ");
    $g->execute([(int)$member['id']]);
    $groups = $g->fetchAll();
  }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['place_bid'])) {
  try {
    $roundId = (int)($_POST['round_id'] ?? 0);
    $bidAmount = trim($_POST['bid_amount'] ?? '');
    $postedCode = trim($_POST['member_code'] ?? '');

    if ($postedCode === '') {
      throw new RuntimeException("Member code is required.");
    }

    ChitService::placeBidByMemberCode($roundId, $postedCode, $bidAmount);
    flash_set('success', 'Your bid has been placed successfully.');
    redirect('bet.php?member_code=' . urlencode($postedCode));
  } catch (Throwable $e) {
    flash_set('danger', $e->getMessage());
    redirect('bet.php?member_code=' . urlencode($_POST['member_code'] ?? ''));
  }
}

$f = flash_get();
?>
<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= h(APP_NAME) ?> - Member Bet</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="bg-light">
    <div class="container py-5">
        <div class="mx-auto" style="max-width: 950px;">
            <div class="text-center mb-4">
                <h2 class="mb-1">Member Bet Portal</h2>
                <div class="text-muted">Enter your unique member code to view your groups and place a bid.</div>
            </div>

            <?php if ($f): ?>
            <div class="alert alert-<?= h($f['type']) ?>"><?= h($f['msg']) ?></div>
            <?php endif; ?>

            <div class="card shadow-sm mb-4">
                <div class="card-body">
                    <form method="get" class="row g-3 align-items-end">
                        <div class="col-md-9">
                            <label class="form-label">Member Code</label>
                            <input type="text" name="member_code" class="form-control" value="<?= h($memberCode) ?>"
                                placeholder="Example: RAM12345678" required>
                        </div>
                        <div class="col-md-3">
                            <button class="btn btn-dark w-100">Search</button>
                        </div>
                    </form>
                </div>
            </div>

            <?php if ($memberCode !== '' && !$member): ?>
            <div class="alert alert-danger">No member found for this code.</div>
            <?php endif; ?>

            <?php if ($member): ?>
            <div class="card shadow-sm mb-4">
                <div class="card-body">
                    <h5 class="mb-1"><?= h($member['full_name']) ?></h5>
                    <div class="text-muted">
                        Code: <code><?= h($member['member_code']) ?></code>
                        <?php if (!empty($member['phone'])): ?> · Phone: <?= h($member['phone']) ?><?php endif; ?>
                        <?php if (!empty($member['email'])): ?> · Email: <?= h($member['email']) ?><?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="card shadow-sm">
                <div class="table-responsive">
                    <table class="table table-striped mb-0 align-middle">
                        <thead>
                            <tr>
                                <th>Group</th>
                                <th>Open Round</th>
                                <th>Total Pool</th>
                                <th>Payout Status</th>
                                <th>Your Bid</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($groups): ?>
                            <?php foreach ($groups as $row): ?>
                            <tr>
                                <td>
                                    <strong><?= h($row['group_name']) ?></strong><br>
                                    <small class="text-muted">
                                        <?= h($row['currency']) ?> <?= h((string)$row['monthly_amount']) ?>
                                    </small>
                                </td>
                                <td>
                                    <?php if ($row['round_id']): ?>
                                    Round <?= h((string)$row['round_no']) ?><br>
                                    <small class="text-muted">Due: <?= h((string)$row['due_date']) ?></small>
                                    <?php else: ?>
                                    <span class="text-muted">No open round</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($row['round_id']): ?>
                                    <?= h($row['currency']) ?> <?= h((string)$row['total_pool']) ?>
                                    <?php else: ?>
                                    -
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ((int)$row['has_taken_payout'] === 1): ?>
                                    <span class="badge text-bg-success">Already Took Payout</span>
                                    <?php if (!empty($row['payout_round_no'])): ?>
                                    <div><small class="text-muted">Round
                                            <?= h((string)$row['payout_round_no']) ?></small></div>
                                    <?php endif; ?>
                                    <?php else: ?>
                                    <span class="badge text-bg-secondary">Eligible</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if (!$row['round_id']): ?>
                                    <span class="text-muted">Round not open</span>
                                    <?php elseif ((int)$row['has_taken_payout'] === 1): ?>
                                    <span class="text-muted">Not allowed</span>
                                    <?php elseif ((int)$row['already_bid'] > 0): ?>
                                    <span class="badge text-bg-info">Already Bid</span>
                                    <?php else: ?>
                                    <form method="post" class="row g-2">
                                        <input type="hidden" name="place_bid" value="1">
                                        <input type="hidden" name="member_code"
                                            value="<?= h($member['member_code']) ?>">
                                        <input type="hidden" name="round_id" value="<?= h((string)$row['round_id']) ?>">
                                        <div class="col-8">
                                            <input type="number" step="0.01" min="0" name="bid_amount"
                                                class="form-control form-control-sm" placeholder="Enter bid amount"
                                                required>
                                        </div>
                                        <div class="col-4">
                                            <button class="btn btn-sm btn-dark w-100">Bet</button>
                                        </div>
                                    </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php else: ?>
                            <tr>
                                <td colspan="5" class="text-muted">This member is not assigned to any active group.</td>
                            </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
</body>

</html>