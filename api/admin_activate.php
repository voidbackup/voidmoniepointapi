<?php
$phone = $_POST['phone'] ?? '';
$phone = preg_replace('/\D/', '', $phone);

$conn = pg_connect("host=" . getenv('DB_HOST') . " port=" . (getenv('DB_PORT') ?: '5432') . " dbname=" . getenv('DB_NAME') . " user=" . getenv('DB_USER') . " password=" . getenv('DB_PASS'));
if (!$conn) { die("DB connection failed"); }

pg_query_params($conn, "UPDATE users SET activated = 1 WHERE phone_number = $1", [$phone]);
echo "Activated: $phone";
