<?php
header('Content-Type: application/json');

$key = $_GET['key'] ?? '';
if ($key !== 'VOID_IS_KING_2026') {
    http_response_code(403);
    echo json_encode(['error' => 'forbidden']);
    exit;
}

$conn = pg_connect(getenv('DATABASE_URL'));
if (!$conn) { die(json_encode(['error' => 'DB fail'])); }

$sql = "
CREATE TABLE IF NOT EXISTS users (
  id SERIAL PRIMARY KEY,
  phone_number VARCHAR(20) UNIQUE NOT NULL,
  account_number VARCHAR(20),
  full_name VARCHAR(200),
  username VARCHAR(100),
  email VARCHAR(200),
  passcode VARCHAR(200),
  pin VARCHAR(200),
  referral_code VARCHAR(10),
  referred_by VARCHAR(20),
  referral_count INT DEFAULT 0,
  available_balance NUMERIC(14,2) DEFAULT 0,
  money_in NUMERIC(14,2) DEFAULT 0,
  money_out NUMERIC(14,2) DEFAULT 0,
  profile_image TEXT,
  trial_start TIMESTAMP DEFAULT NOW(),
  activated INT DEFAULT 0,
  free_transfers_used INT DEFAULT 0,
  created_at TIMESTAMP DEFAULT NOW()
);

CREATE TABLE IF NOT EXISTS transactions (
  id SERIAL PRIMARY KEY,
  phone_number VARCHAR(20) NOT NULL,
  transaction_ref VARCHAR(64),
  session_id VARCHAR(64),
  date DATE,
  time VARCHAR(30),
  name VARCHAR(200),
  amount NUMERIC(14,2),
  type VARCHAR(20),
  bank VARCHAR(100),
  acc_number VARCHAR(30),
  bank_icon_url TEXT,
  status VARCHAR(20) DEFAULT 'success',
  created_at TIMESTAMP DEFAULT NOW()
);

CREATE TABLE IF NOT EXISTS notifications (
  id SERIAL PRIMARY KEY,
  phone_number VARCHAR(20),
  title VARCHAR(200),
  body TEXT,
  is_read INT DEFAULT 0,
  created_at TIMESTAMP DEFAULT NOW()
);

CREATE INDEX IF NOT EXISTS idx_tx_phone ON transactions(phone_number, type);
CREATE INDEX IF NOT EXISTS idx_notif_phone ON notifications(phone_number, is_read);
";

$r = pg_query($conn, $sql);

$alters = [
  "ALTER TABLE users ADD COLUMN IF NOT EXISTS referral_code VARCHAR(10)",
  "ALTER TABLE users ADD COLUMN IF NOT EXISTS referred_by VARCHAR(20)",
  "ALTER TABLE users ADD COLUMN IF NOT EXISTS referral_count INT DEFAULT 0",
];
$alter_results = [];
foreach ($alters as $a) {
  $ar = @pg_query($conn, $a);
  $alter_results[] = $ar ? 'OK' : 'FAIL: ' . pg_last_error($conn);
}

// backfill referral codes for existing users (last 5 of account_number or phone_number)
$backfill_count = 0;
$res = pg_query($conn, "SELECT id, account_number, phone_number FROM users WHERE referral_code IS NULL OR referral_code = ''");
if ($res) {
    while ($row = pg_fetch_assoc($res)) {
        $src = $row['account_number'] ?: $row['phone_number'];
        $code = substr($src, -5);
        $ur = pg_query_params($conn, "UPDATE users SET referral_code = $1 WHERE id = $2", [$code, $row['id']]);
        if ($ur) $backfill_count++;
    }
}

echo json_encode([
  'done' => (bool)$r,
  'error' => $r ? null : pg_last_error($conn),
  'alters' => $alter_results,
  'backfilled_referral_codes' => $backfill_count
]);
