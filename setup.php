<?php
header('Content-Type: text/plain');
$url = getenv('DATABASE_URL');
if (!$url) { die("DATABASE_URL not set"); }

$conn = pg_connect($url);
if (!$conn) { die("DB connection failed"); }

$res = pg_query($conn, "CREATE TABLE IF NOT EXISTS users (
    phone_number VARCHAR(20) PRIMARY KEY,
    trial_start TIMESTAMP DEFAULT NOW(),
    activated INT DEFAULT 0
)");

if ($res) {
    echo "Table ready.\n";
} else {
    echo "Error: " . pg_last_error($conn);
}
