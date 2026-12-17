<?php
$url = getenv('DATABASE_URL');
$conn = pg_connect($url);
if (!$conn) { die("fail"); }
pg_query($conn, "CREATE TABLE IF NOT EXISTS users (
    phone_number VARCHAR(20) PRIMARY KEY,
    trial_start TIMESTAMP DEFAULT NOW(),
    activated INT DEFAULT 0
)");
echo "Table created";
