<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

$phone = preg_replace('/\D/', '', $_GET['phone_number'] ?? '');
$uid   = $_GET['user_id'] ?? '';
if (empty($phone) && empty($uid)) {
    echo json_encode(['success' => false, 'status' => 'error', 'message' => 'Phone number or User ID is required.']);
    exit;
}

$conn = pg_connect(getenv('DATABASE_URL'));
if (!$conn) { echo json_encode(['success' => false, 'status' => 'error', 'message' => 'DB fail']); exit; }

if (!empty($phone)) {
    $res = pg_query_params($conn, "SELECT available_balance FROM users WHERE phone_number = $1 LIMIT 1", [$phone]);
} else {
    $res = pg_query_params($conn, "SELECT available_balance FROM users WHERE id = $1 LIMIT 1", [$uid]);
}

if (!$res || pg_num_rows($res) == 0) {
    echo json_encode(['success' => false, 'status' => 'error', 'message' => 'Account not found']);
    exit;
}

$u = pg_fetch_assoc($res);
echo json_encode([
    'success' => true,
    'status' => 'success',
    'balance' => number_format((float)$u['available_balance'], 2, '.', ''),
    'available_balance' => number_format((float)$u['available_balance'], 2, '.', '')
]);
