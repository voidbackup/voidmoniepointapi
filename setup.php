<?php
header('Content-Type: application/json');
$conn = pg_connect(getenv('DATABASE_URL'));
if (!$conn) { die(json_encode(['error' => 'DB fail'])); }

$statements = [
  "ALTER TABLE users ADD COLUMN IF NOT EXISTS id SERIAL PRIMARY KEY",
  "ALTER TABLE users ADD COLUMN IF NOT EXISTS username VARCHAR(100)",
  "ALTER TABLE users ADD COLUMN IF NOT EXISTS full_name VARCHAR(200)",
  "ALTER TABLE users ADD COLUMN IF NOT EXISTS email VARCHAR(200)",
  "ALTER TABLE users ADD COLUMN IF NOT EXISTS account_number VARCHAR(20)",
  "ALTER TABLE users ADD COLUMN IF NOT EXISTS passcode VARCHAR(200)",
  "ALTER TABLE users ADD COLUMN IF NOT EXISTS pin VARCHAR(200)",
  "ALTER TABLE users ADD COLUMN IF NOT EXISTS available_balance NUMERIC(14,2) DEFAULT 0",
  "ALTER TABLE users ADD COLUMN IF NOT EXISTS money_in NUMERIC(14,2) DEFAULT 0",
  "ALTER TABLE users ADD COLUMN IF NOT EXISTS money_out NUMERIC(14,2) DEFAULT 0",
  "ALTER TABLE users ADD COLUMN IF NOT EXISTS trial_start TIMESTAMP DEFAULT NOW()",
  "ALTER TABLE users ADD COLUMN IF NOT EXISTS activated INT DEFAULT 0",
  "ALTER TABLE users ADD COLUMN IF NOT EXISTS free_transfers_used INT DEFAULT 0",
  "ALTER TABLE users ADD COLUMN IF NOT EXISTS profile_image TEXT",
];

$results = [];
foreach ($statements as $sql) {
  $r = @pg_query($conn, $sql);
  $results[] = $r ? 'OK' : 'FAIL: ' . pg_last_error($conn);
}

echo json_encode(['done' => true, 'results' => $results]);
