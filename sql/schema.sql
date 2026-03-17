CREATE DATABASE IF NOT EXISTS chit_fund CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE chit_fund;

-- Users for admin login
CREATE TABLE IF NOT EXISTS users (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(60) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  full_name VARCHAR(120) NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 1) chit group
CREATE TABLE IF NOT EXISTS chit_groups (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  currency VARCHAR(10) NOT NULL DEFAULT 'NPR',
  member_count INT NOT NULL,
  monthly_amount DECIMAL(14,2) NOT NULL,
  duration_months INT NOT NULL,
  start_date DATE NOT NULL,
  status ENUM('ACTIVE','CLOSED') NOT NULL DEFAULT 'ACTIVE',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 2) members
CREATE TABLE IF NOT EXISTS members (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  full_name VARCHAR(120) NOT NULL,
  phone VARCHAR(30) NULL,
  email VARCHAR(120) NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 3) members in group
CREATE TABLE IF NOT EXISTS group_members (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  group_id BIGINT UNSIGNED NOT NULL,
  member_id BIGINT UNSIGNED NOT NULL,
  join_date DATE NOT NULL,
  has_taken_payout TINYINT(1) NOT NULL DEFAULT 0,
  payout_round_no INT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  UNIQUE KEY uq_group_member (group_id, member_id),
  CONSTRAINT fk_gm_group FOREIGN KEY (group_id) REFERENCES chit_groups(id) ON DELETE CASCADE,
  CONSTRAINT fk_gm_member FOREIGN KEY (member_id) REFERENCES members(id) ON DELETE RESTRICT
);

-- 4) monthly rounds
CREATE TABLE IF NOT EXISTS rounds (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  group_id BIGINT UNSIGNED NOT NULL,
  round_no INT NOT NULL,
  due_date DATE NOT NULL,
  base_pool DECIMAL(14,2) NOT NULL,
  carry_in DECIMAL(14,2) NOT NULL DEFAULT 0,
  total_pool DECIMAL(14,2) NOT NULL,
  carry_out DECIMAL(14,2) NOT NULL DEFAULT 0,
  status ENUM('OPEN','CLOSED') NOT NULL DEFAULT 'OPEN',
  UNIQUE KEY uq_group_round (group_id, round_no),
  CONSTRAINT fk_round_group FOREIGN KEY (group_id) REFERENCES chit_groups(id) ON DELETE CASCADE
);

-- 5) contributions per round
CREATE TABLE IF NOT EXISTS contributions (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  round_id BIGINT UNSIGNED NOT NULL,
  group_member_id BIGINT UNSIGNED NOT NULL,
  amount DECIMAL(14,2) NOT NULL,
  status ENUM('DUE','PAID') NOT NULL DEFAULT 'DUE',
  paid_at DATETIME NULL,
  UNIQUE KEY uq_round_payer (round_id, group_member_id),
  CONSTRAINT fk_contrib_round FOREIGN KEY (round_id) REFERENCES rounds(id) ON DELETE CASCADE,
  CONSTRAINT fk_contrib_gm FOREIGN KEY (group_member_id) REFERENCES group_members(id) ON DELETE CASCADE
);

-- 6) bids per round
CREATE TABLE IF NOT EXISTS bids (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  round_id BIGINT UNSIGNED NOT NULL,
  group_member_id BIGINT UNSIGNED NOT NULL,
  bid_amount DECIMAL(14,2) NOT NULL,
  placed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_round_bidder (round_id, group_member_id),
  CONSTRAINT fk_bid_round FOREIGN KEY (round_id) REFERENCES rounds(id) ON DELETE CASCADE,
  CONSTRAINT fk_bid_gm FOREIGN KEY (group_member_id) REFERENCES group_members(id) ON DELETE CASCADE
);

-- 7) payout result (1 winner per round)
CREATE TABLE IF NOT EXISTS payouts (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  round_id BIGINT UNSIGNED NOT NULL UNIQUE,
  winner_group_member_id BIGINT UNSIGNED NOT NULL,
  winning_bid_id BIGINT UNSIGNED NOT NULL,
  payout_amount DECIMAL(14,2) NOT NULL,
  discount_amount DECIMAL(14,2) NOT NULL,
  carry_forward DECIMAL(14,2) NOT NULL,
  paid_at DATETIME NULL,
  CONSTRAINT fk_payout_round FOREIGN KEY (round_id) REFERENCES rounds(id) ON DELETE CASCADE,
  CONSTRAINT fk_payout_winner FOREIGN KEY (winner_group_member_id) REFERENCES group_members(id) ON DELETE RESTRICT,
  CONSTRAINT fk_payout_bid FOREIGN KEY (winning_bid_id) REFERENCES bids(id) ON DELETE RESTRICT
);

-- Helpful view: group member display name
CREATE OR REPLACE VIEW v_group_members AS
SELECT gm.id AS group_member_id, gm.group_id, gm.member_id, m.full_name, m.phone, m.email,
       gm.has_taken_payout, gm.payout_round_no, gm.is_active, gm.join_date
FROM group_members gm
JOIN members m ON m.id = gm.member_id;
