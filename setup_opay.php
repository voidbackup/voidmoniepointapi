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
CREATE TABLE IF NOT EXISTS opay_users (
  id SERIAL PRIMARY KEY,
  phone_number VARCHAR(20) UNIQUE NOT NULL,
  nickname VARCHAR(100),
  full_name VARCHAR(200),
  email VARCHAR(200),
  passcode VARCHAR(200),
  pin VARCHAR(200),
  balance NUMERIC(14,2) DEFAULT 0,
  gender VARCHAR(20),
  chances INT DEFAULT 0,
  device_id VARCHAR(200),
  activated INT DEFAULT 0,
  created_at TIMESTAMP DEFAULT NOW()
);

CREATE TABLE IF NOT EXISTS opay_transactions (
  id SERIAL PRIMARY KEY,
  phone_number VARCHAR(20) NOT NULL,
  r_name VARCHAR(200),
  amount NUMERIC(14,2),
  type VARCHAR(20),
  status VARCHAR(20) DEFAULT 'success',
  created_at TIMESTAMP DEFAULT NOW()
);

CREATE INDEX IF NOT EXISTS idx_opay_tx_phone ON opay_transactions(phone_number);
";

$r = pg_query($conn, $sql);

$alters = [
  "ALTER TABLE opay_users ADD COLUMN IF NOT EXISTS nickname VARCHAR(100)",
  "ALTER TABLE opay_users ADD COLUMN IF NOT EXISTS full_name VARCHAR(200)",
  "ALTER TABLE opay_users ADD COLUMN IF NOT EXISTS email VARCHAR(200)",
  "ALTER TABLE opay_users ADD COLUMN IF NOT EXISTS passcode VARCHAR(200)",
  "ALTER TABLE opay_users ADD COLUMN IF NOT EXISTS pin VARCHAR(200)",
  "ALTER TABLE opay_users ADD COLUMN IF NOT EXISTS balance NUMERIC(14,2) DEFAULT 0",
  "ALTER TABLE opay_users ADD COLUMN IF NOT EXISTS gender VARCHAR(20)",
  "ALTER TABLE opay_users ADD COLUMN IF NOT EXISTS chances INT DEFAULT 0",
  "ALTER TABLE opay_users ADD COLUMN IF NOT EXISTS device_id VARCHAR(200)",
  "ALTER TABLE opay_users ADD COLUMN IF NOT EXISTS activated INT DEFAULT 0",
  "ALTER TABLE opay_users ADD COLUMN IF NOT EXISTS created_at TIMESTAMP DEFAULT NOW()",
];
$alter_results = [];
foreach ($alters as $a) {
  $ar = @pg_query($conn, $a);
  $alter_results[] = $ar ? 'OK' : 'FAIL: ' . pg_last_error($conn);
}

echo json_encode([
  'done' => (bool)$r,
  'error' => $r ? null : pg_last_error($conn),
  'alters' => $alter_results
]);
