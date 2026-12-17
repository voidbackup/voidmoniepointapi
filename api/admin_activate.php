<?php
$phone = $_POST['phone'] ?? '';
$phone = preg_replace('/\D/', '', $phone);
$url = getenv('DATABASE_URL');
if (!$url) { die("DATABASE_URL missing"); }

$conn = pg_connect($url);
if (!$conn) { die("DB fail"); }

pg_query_params($conn, "UPDATE users SET activated = 1 WHERE phone_number = $1", [$phone]);
echo "Activated: $phone";
