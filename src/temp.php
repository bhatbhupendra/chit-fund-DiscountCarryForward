<?php 
public static function createMember(string $fullName, ?string $phone, ?string $email): int {
  $pdo = db();
  $memberCode = self::generateUniqueMemberCode($fullName);

  $st = $pdo->prepare("INSERT INTO members (full_name, member_code, phone, email) VALUES (?,?,?,?)");
  $st->execute([$fullName, $memberCode, $phone, $email]);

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
?>