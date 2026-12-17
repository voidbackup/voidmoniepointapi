<?php
header('Content-Type: application/json');

$conn = pg_connect(getenv('DATABASE_URL'));
if (!$conn) { die(json_encode(['error' => 'DB fail'])); }

$statements = [
  "CREATE TABLE IF NOT EXISTS users (
    id SERIAL PRIMARY KEY,
    phone_number VARCHAR(20) UNIQUE NOT NULL,
    account_number VARCHAR(20),
    full_name VARCHAR(200),
    username VARCHAR(100),
    email VARCHAR(200),
    passcode VARCHAR(200),
    pin VARCHAR(200),
    available_balance NUMERIC(14,2) DEFAULT 0,
    money_in NUMERIC(14,2) DEFAULT 0,
    money_out NUMERIC(14,2) DEFAULT 0,
    profile_image TEXT,
    trial_start TIMESTAMP DEFAULT NOW(),
    activated INT DEFAULT 0,
    free_transfers_used INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT NOW()
  )",
  "ALTER TABLE users ADD COLUMN IF NOT EXISTS passcode VARCHAR(200)",
  "ALTER TABLE users ADD COLUMN IF NOT EXISTS pin VARCHAR(200)",
  "ALTER TABLE users ADD COLUMN IF NOT EXISTS username VARCHAR(100)",
  "ALTER TABLE users ADD COLUMN IF NOT EXISTS full_name VARCHAR(200)",
  "ALTER TABLE users ADD COLUMN IF NOT EXISTS email VARCHAR(200)",
  "ALTER TABLE users ADD COLUMN IF NOT EXISTS account_number VARCHAR(20)",
  "ALTER TABLE users ADD COLUMN IF NOT EXISTS available_balance NUMERIC(14,2) DEFAULT 0",
  "ALTER TABLE users ADD COLUMN IF NOT EXISTS money_in NUMERIC(14,2) DEFAULT 0",
  "ALTER TABLE users ADD COLUMN IF NOT EXISTS money_out NUMERIC(14,2) DEFAULT 0",
  "ALTER TABLE users ADD COLUMN IF NOT EXISTS trial_start TIMESTAMP DEFAULT NOW()",
  "ALTER TABLE users ADD COLUMN IF NOT EXISTS activated INT DEFAULT 0",
  "ALTER TABLE users ADD COLUMN IF NOT EXISTS free_transfers_used INT DEFAULT 0",
  "ALTER TABLE users ADD COLUMN IF NOT EXISTS profile_image TEXT",
  "CREATE TABLE IF NOT EXISTS transactions (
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
  )",
  "CREATE TABLE IF NOT EXISTS notifications (
    id SERIAL PRIMARY KEY,
    phone_number VARCHAR(20),
    title VARCHAR(200),
    body TEXT,
    is_read INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT NOW()
  )",
  "CREATE INDEX IF NOT EXISTS idx_tx_phone ON transactions(phone_number, type)",
  "CREATE INDEX IF NOT EXISTS idx_notif_phone ON notifications(phone_number, is_read)",
];

$results = [];
foreach ($statements as $sql) {
  $r = @pg_query($conn, $sql);
  $results[] = $r ? 'OK' : 'FAIL: ' . pg_last_error($conn);
}

echo json_encode(['done' => true, 'results' => $results]);
