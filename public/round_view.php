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
$roundId = (int)($_GET['id'] ?? 0);

$r = $pdo->prepare("SELECT r.*, g.name AS group_name, g.currency, g.monthly_amount, g.id AS group_id
                    FROM rounds r JOIN chit_groups g ON g.id=r.group_id
                    WHERE r.id=?");
$r->execute([$roundId]);
$round = $r->fetch();
if (!$round) { http_response_code(404); echo "Round not found"; exit; }

$groupId = (int)$round['group_id'];

$contrib = $pdo->prepare("
  SELECT c.*, v.full_name, v.group_member_id
  FROM contributions c
  JOIN v_group_members v ON v.group_member_id=c.group_member_id
  WHERE c.round_id=?
  ORDER BY v.full_name ASC
");
$contrib->execute([$roundId]);
$contribRows = $contrib->fetchAll();

$bids = $pdo->prepare("
  SELECT b.*, v.full_name
  FROM bids b
  JOIN v_group_members v ON v.group_member_id=b.group_member_id
  WHERE b.round_id=?
  ORDER BY b.bid_amount ASC, b.placed_at ASC
");
$bids->execute([$roundId]);
$bidRows = $bids->fetchAll();

$payout = $pdo->prepare("
  SELECT p.*, v.full_name AS winner_name
  FROM payouts p
  JOIN v_group_members v ON v.group_member_id=p.winner_group_member_id
  WHERE p.round_id=?
");
$payout->execute([$roundId]);
$payoutRow = $payout->fetch();

$eligible = $pdo->prepare("SELECT * FROM v_group_members WHERE group_id=? AND has_taken_payout=0 AND is_active=1 ORDER BY full_name ASC");
$eligible->execute([$groupId]);
$eligibleMembers = $eligible->fetchAll();

include __DIR__ . '/../views/header.php';
?>
<div class="d-flex justify-content-between align-items-center">
  <div>
    <h4 class="mb-1"><?= h($round['group_name']) ?> · Round <?= h((string)$round['round_no']) ?></h4>
    <div class="text-muted">
      Due: <?= h((string)$round['due_date']) ?> · Pool: <?= h($round['currency']) ?> <?= h((string)$round['total_pool']) ?>
      (Carry-in <?= h((string)$round['carry_in']) ?>)
      · Status: <?= h($round['status']) ?>
    </div>
  </div>
  <div class="d-flex gap-2">
    <a class="btn btn-outline-secondary" href="group_view.php?id=<?= h((string)$groupId) ?>">Back</a>
    <?php if ($round['status'] === 'OPEN'): ?>
      <form method="post" action="round_close.php" class="m-0">
        <input type="hidden" name="round_id" value="<?= h((string)$roundId) ?>">
        <button class="btn btn-danger" type="submit" onclick="return confirm('Close this round? Winner will be lowest bid.');">Close round</button>
      </form>
    <?php endif; ?>
  </div>
</div>

<hr class="my-4">

<?php if ($payoutRow): ?>
  <div class="alert alert-success">
    <b>Winner:</b> <?= h($payoutRow['winner_name']) ?>
    · Payout: <?= h($round['currency']) ?> <?= h((string)$payoutRow['payout_amount']) ?>
    · Discount/Carry-forward: <?= h($round['currency']) ?> <?= h((string)$payoutRow['carry_forward']) ?>
  </div>
<?php endif; ?>

<div class="row g-3">
  <div class="col-lg-6">
    <div class="d-flex justify-content-between align-items-center mb-2">
      <h5 class="mb-0">Payments</h5>
    </div>
    <div class="card shadow-sm">
      <div class="table-responsive">
        <table class="table table-sm table-striped mb-0">
          <thead><tr><th>Member</th><th>Amount</th><th>Status</th><th></th></tr></thead>
          <tbody>
            <?php foreach ($contribRows as $c): ?>
              <tr>
                <td><?= h($c['full_name']) ?></td>
                <td><?= h($round['currency']) ?> <?= h((string)$c['amount']) ?></td>
                <td><?= $c['status']==='PAID' ? '<span class="badge text-bg-success">PAID</span>' : '<span class="badge text-bg-secondary">DUE</span>' ?></td>
                <td class="text-end">
                  <?php if ($round['status'] === 'OPEN'): ?>
                    <?php if ($c['status'] === 'PAID'): ?>
                      <form method="post" action="payment_toggle.php" class="d-inline">
                        <input type="hidden" name="contribution_id" value="<?= h((string)$c['id']) ?>">
                        <input type="hidden" name="set" value="DUE">
                        <input type="hidden" name="round_id" value="<?= h((string)$roundId) ?>">
                        <button class="btn btn-sm btn-outline-secondary">Mark DUE</button>
                      </form>
                    <?php else: ?>
                      <form method="post" action="payment_toggle.php" class="d-inline">
                        <input type="hidden" name="contribution_id" value="<?= h((string)$c['id']) ?>">
                        <input type="hidden" name="set" value="PAID">
                        <input type="hidden" name="round_id" value="<?= h((string)$roundId) ?>">
                        <button class="btn btn-sm btn-dark">Mark PAID</button>
                      </form>
                    <?php endif; ?>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
            <?php if (!$contribRows): ?>
              <tr><td colspan="4" class="text-muted">No contribution rows (did you auto-create rounds?).</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <div class="col-lg-6">
    <div class="d-flex justify-content-between align-items-center mb-2">
      <h5 class="mb-0">Bids</h5>
    </div>

    <?php if ($round['status'] === 'OPEN'): ?>
      <div class="card shadow-sm mb-3">
        <div class="card-body">
          <form method="post" action="bid_place.php" class="row g-2 align-items-end">
            <input type="hidden" name="round_id" value="<?= h((string)$roundId) ?>">
            <div class="col-md-6">
              <label class="form-label">Eligible member</label>
              <select class="form-select" name="group_member_id" required>
                <option value="">-- Select --</option>
                <?php foreach ($eligibleMembers as $m): ?>
                  <option value="<?= h((string)$m['group_member_id']) ?>"><?= h($m['full_name']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-4">
              <label class="form-label">Bid amount</label>
              <input class="form-control" name="bid_amount" placeholder="e.g. 980000" required>
            </div>
            <div class="col-md-2">
              <button class="btn btn-dark w-100">Place</button>
            </div>
            <div class="form-text">Lowest bid wins. Member who already took payout cannot bid.</div>
          </form>
        </div>
      </div>
    <?php endif; ?>

    <div class="card shadow-sm">
      <div class="table-responsive">
        <table class="table table-sm table-striped mb-0">
          <thead><tr><th>Bidder</th><th>Bid</th><th>Placed</th></tr></thead>
          <tbody>
            <?php foreach ($bidRows as $b): ?>
              <tr>
                <td><?= h($b['full_name']) ?></td>
                <td><?= h($round['currency']) ?> <?= h((string)$b['bid_amount']) ?></td>
                <td><?= h((string)$b['placed_at']) ?></td>
              </tr>
            <?php endforeach; ?>
            <?php if (!$bidRows): ?>
              <tr><td colspan="3" class="text-muted">No bids yet.</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>

  </div>
</div>

<?php include __DIR__ . '/../views/footer.php'; ?>
