<?php
declare(strict_types=1);
require_once __DIR__ . '/db.php';

final class ChitService {

  public static function createGroup(string $name, string $currency, int $memberCount, string $monthlyAmount, int $durationMonths, string $startDate): int {
    $pdo = db();
    $st = $pdo->prepare("INSERT INTO chit_groups (name, currency, member_count, monthly_amount, duration_months, start_date) VALUES (?,?,?,?,?,?)");
    $st->execute([$name, $currency, $memberCount, $monthlyAmount, $durationMonths, $startDate]);
    return (int)$pdo->lastInsertId();
  }

  private static function generateUniqueMemberCode(string $fullName): string {
    $pdo = db();

    $clean = strtoupper(preg_replace('/[^A-Za-z]/', '', $fullName));
    $prefix = substr($clean, 0, 3);

    if ($prefix === '') {
      $prefix = 'MEM';
    } elseif (strlen($prefix) < 3) {
      $prefix = str_pad($prefix, 3, 'X');
    }

    do {
      $number = str_pad((string) random_int(0, 99999999), 8, '0', STR_PAD_LEFT);
      $code = $prefix . $number;

      $st = $pdo->prepare("SELECT id FROM members WHERE member_code = ? LIMIT 1");
      $st->execute([$code]);
      $exists = $st->fetch();
    } while ($exists);

    return $code;
  }

  public static function placeBidByMemberCode(int $roundId, string $memberCode, string $bidAmount): void {
    $pdo = db();

    $st = $pdo->prepare("
      SELECT 
        r.id AS round_id,
        r.group_id,
        r.status AS round_status,
        r.total_pool,
        gm.id AS group_member_id,
        gm.has_taken_payout,
        m.member_code
      FROM rounds r
      INNER JOIN group_members gm ON gm.group_id = r.group_id AND gm.is_active = 1
      INNER JOIN members m ON m.id = gm.member_id
      WHERE r.id = ? AND m.member_code = ?
      LIMIT 1
    ");
    $st->execute([$roundId, $memberCode]);
    $row = $st->fetch();

    if (!$row) {
      throw new RuntimeException("Invalid member code or you are not part of this round.");
    }

    if ($row['round_status'] !== 'OPEN') {
      throw new RuntimeException("This round is closed.");
    }

    if ((int)$row['has_taken_payout'] === 1) {
      throw new RuntimeException("You already received payout and cannot bid.");
    }

    if (!is_numeric($bidAmount) || (float)$bidAmount <= 0) {
      throw new RuntimeException("Enter a valid bid amount.");
    }

    if ((float)$bidAmount > (float)$row['total_pool']) {
      throw new RuntimeException("Bid cannot be greater than total pool.");
    }

    $check = $pdo->prepare("SELECT id FROM bids WHERE round_id = ? AND group_member_id = ? LIMIT 1");
    $check->execute([$roundId, $row['group_member_id']]);
    if ($check->fetch()) {
      throw new RuntimeException("You have already placed a bid in this round.");
    }

    $ins = $pdo->prepare("INSERT INTO bids (round_id, group_member_id, bid_amount) VALUES (?,?,?)");
    $ins->execute([$roundId, $row['group_member_id'], $bidAmount]);
  }

  public static function createMember(string $fullName, ?string $phone, ?string $email): int {
    $pdo = db();
    $memberCode = self::generateUniqueMemberCode($fullName);

    $st = $pdo->prepare("INSERT INTO members (full_name, member_code, phone, email) VALUES (?,?,?,?)");
    $st->execute([$fullName, $memberCode, $phone, $email]);

    return (int)$pdo->lastInsertId();
  }

  public static function addMemberToGroup(int $groupId, int $memberId, string $joinDate): int {
    $pdo = db();
    $st = $pdo->prepare("INSERT INTO group_members (group_id, member_id, join_date) VALUES (?,?,?)");
    $st->execute([$groupId, $memberId, $joinDate]);
    return (int)$pdo->lastInsertId();
  }

  public static function autoCreateRounds(int $groupId): void {
    $pdo = db();
    $g = $pdo->prepare("SELECT * FROM chit_groups WHERE id=?");
    $g->execute([$groupId]);
    $group = $g->fetch();
    if (!$group) throw new RuntimeException("Group not found");

    $basePool = bcmul((string)$group['member_count'], (string)$group['monthly_amount'], 2);
    $carry = "0.00";

    $pdo->beginTransaction();
    try {
      for ($i=1; $i <= (int)$group['duration_months']; $i++) {
        $due = (new DateTime($group['start_date']))->modify('+' . ($i-1) . ' month')->format('Y-m-d');
        $total = bcadd($basePool, $carry, 2);

        $st = $pdo->prepare("INSERT INTO rounds (group_id, round_no, due_date, base_pool, carry_in, total_pool) VALUES (?,?,?,?,?,?)");
        $st->execute([$groupId, $i, $due, $basePool, $carry, $total]);

        $roundId = (int)$pdo->lastInsertId();

        // create contribution rows (DUE) for all active group members
        $gm = $pdo->prepare("SELECT id FROM group_members WHERE group_id=? AND is_active=1");
        $gm->execute([$groupId]);
        $members = $gm->fetchAll();
        $ins = $pdo->prepare("INSERT INTO contributions (round_id, group_member_id, amount) VALUES (?,?,?)");
        foreach ($members as $m) {
          $ins->execute([$roundId, $m['id'], $group['monthly_amount']]);
        }

        $carry = "0.00"; // will be updated when each round closes
      }
      $pdo->commit();
    } catch(Throwable $e) {
      $pdo->rollBack();
      throw $e;
    }
  }

  public static function markContributionPaid(int $contributionId): void {
    $pdo = db();
    $st = $pdo->prepare("UPDATE contributions SET status='PAID', paid_at=NOW() WHERE id=?");
    $st->execute([$contributionId]);
  }

  public static function markContributionDue(int $contributionId): void {
    $pdo = db();
    $st = $pdo->prepare("UPDATE contributions SET status='DUE', paid_at=NULL WHERE id=?");
    $st->execute([$contributionId]);
  }

  public static function placeBid(int $roundId, int $groupMemberId, string $bidAmount): void {
    $pdo = db();

    $st = $pdo->prepare("
      SELECT 
        r.id AS round_id,
        r.group_id,
        r.status AS round_status,
        r.total_pool,
        gm.id AS group_member_id,
        gm.group_id AS gm_group_id,
        gm.has_taken_payout
      FROM rounds r
      INNER JOIN group_members gm ON gm.id = ?
      WHERE r.id = ?
      LIMIT 1
    ");
    $st->execute([$groupMemberId, $roundId]);
    $row = $st->fetch();

    if (!$row) {
      throw new RuntimeException("Invalid round or member.");
    }

    if ((int)$row['group_id'] !== (int)$row['gm_group_id']) {
      throw new RuntimeException("This member does not belong to this round's group.");
    }

    if ($row['round_status'] !== 'OPEN') {
      throw new RuntimeException("Round is closed.");
    }

    if ((int)$row['has_taken_payout'] === 1) {
      throw new RuntimeException("This member already received payout and cannot bid.");
    }

    if (!is_numeric($bidAmount) || (float)$bidAmount <= 0) {
      throw new RuntimeException("Enter a valid bid amount.");
    }

    if ((float)$bidAmount > (float)$row['total_pool']) {
      throw new RuntimeException("Bid cannot be greater than total pool.");
    }

    $ins = $pdo->prepare("INSERT INTO bids (round_id, group_member_id, bid_amount) VALUES (?,?,?)");
    $ins->execute([$roundId, $groupMemberId, $bidAmount]);
  }

  public static function closeRound(int $roundId): void {
    $pdo = db();
    $pdo->beginTransaction();
    try {
      $r = $pdo->prepare("SELECT * FROM rounds WHERE id=? FOR UPDATE");
      $r->execute([$roundId]);
      $round = $r->fetch();
      if (!$round) throw new RuntimeException("Round not found");
      if ($round['status'] === 'CLOSED') throw new RuntimeException("Round already closed");

      // winner = lowest bid
      $b = $pdo->prepare("SELECT * FROM bids WHERE round_id=? ORDER BY bid_amount ASC, placed_at ASC LIMIT 1 FOR UPDATE");
      $b->execute([$roundId]);
      $bid = $b->fetch();
      if (!$bid) throw new RuntimeException("No bids in this round");

      $totalPool = (string)$round['total_pool'];
      $payoutAmount = (string)$bid['bid_amount'];
      if (bccomp($payoutAmount, $totalPool, 2) === 1) throw new RuntimeException("Bid cannot be greater than total pool");

      $discount = bcsub($totalPool, $payoutAmount, 2);
      $carryForward = $discount; // your rule

      // create payout
      $ins = $pdo->prepare("INSERT INTO payouts (round_id, winner_group_member_id, winning_bid_id, payout_amount, discount_amount, carry_forward, paid_at)
                            VALUES (?,?,?,?,?,?,NOW())");
      $ins->execute([$roundId, $bid['group_member_id'], $bid['id'], $payoutAmount, $discount, $carryForward]);

      // mark winner
      $upd = $pdo->prepare("UPDATE group_members SET has_taken_payout=1, payout_round_no=? WHERE id=?");
      $upd->execute([(int)$round['round_no'], (int)$bid['group_member_id']]);

      // close round
      $updR = $pdo->prepare("UPDATE rounds SET status='CLOSED', carry_out=? WHERE id=?");
      $updR->execute([$carryForward, $roundId]);

      // apply carry to next round
      $next = $pdo->prepare("SELECT id, base_pool FROM rounds WHERE group_id=? AND round_no=? FOR UPDATE");
      $next->execute([(int)$round['group_id'], (int)$round['round_no'] + 1]);
      $nr = $next->fetch();
      if ($nr) {
        $newTotal = bcadd((string)$nr['base_pool'], $carryForward, 2);
        $updN = $pdo->prepare("UPDATE rounds SET carry_in=?, total_pool=? WHERE id=?");
        $updN->execute([$carryForward, $newTotal, (int)$nr['id']]);
      }

      $pdo->commit();
    } catch(Throwable $e) {
      $pdo->rollBack();
      throw $e;
    }
  }
}