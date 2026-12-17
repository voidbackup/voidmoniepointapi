<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

$phone = $_POST['phoneNumber'] ?? ($_GET['phoneNumber'] ?? '');
$phone = preg_replace('/\D/', '', $phone);
if (empty($phone)) { echo json_encode(['success' => false]); exit; }

$conn = pg_connect(getenv('DATABASE_URL'));
if (!$conn) { echo json_encode(['success' => false]); exit; }

$res = pg_query_params($conn, "SELECT activated FROM users WHERE phone_number = $1", [$phone]);
if (!$res || pg_num_rows($res) == 0) {
    echo json_encode(['success' => false]);
    exit;
}
$u = pg_fetch_assoc($res);
if ($u['activated'] == 1) {
    echo json_encode(['success' => true, 'premium' => true]);
    exit;
}

pg_query_params($conn,
    "UPDATE users SET free_transfers_used = free_transfers_used + 1 WHERE phone_number = $1",
    [$phone]);

echo json_encode(['success' => true, 'premium' => false]);
