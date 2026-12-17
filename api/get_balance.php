<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

$phone = preg_replace('/\D/', '', $_GET['phone_number'] ?? $_POST['phone_number'] ?? '');
$uid   = $_GET['user_id'] ?? $_POST['user_id'] ?? '';

if (strlen($phone) === 11 && $phone[0] === '0') {
    $phone = substr($phone, 1);
}

if (empty($phone) && empty($uid)) {
    echo json_encode(['success' => false, 'status' => 'error', 'message' => 'Phone number or User ID is required.']);
    exit;
}

$conn = pg_connect(getenv('DATABASE_URL'));
if (!$conn) { echo json_encode(['success' => false, 'status' => 'error', 'message' => 'DB fail']); exit; }

if (!empty($phone)) {
    $res = pg_query_params($conn, "SELECT available_balance, money_in, money_out FROM users WHERE phone_number = $1 LIMIT 1", [$phone]);
} else {
    $res = pg_query_params($conn, "SELECT available_balance, money_in, money_out FROM users WHERE id = $1 LIMIT 1", [$uid]);
}

if (!$res || pg_num_rows($res) == 0) {
    echo json_encode(['success' => false, 'status' => 'error', 'message' => 'Account not found', 'available_balance' => '0.00', 'balance' => '0.00', 'money_in' => '0.00', 'money_out' => '0.00', 'cashback' => '0.00', 'referrals' => '0.00']);
    exit;
}

$u = pg_fetch_assoc($res);
$bal = number_format((float)($u['available_balance'] ?? 0), 2, '.', '');
$in  = number_format((float)($u['money_in'] ?? 0), 2, '.', '');
$out = number_format((float)($u['money_out'] ?? 0), 2, '.', '');

echo json_encode([
    'success' => true,
    'status' => 'success',
    'balance' => $bal,
    'available_balance' => $bal,
    'money_in' => $in,
    'money_out' => $out,
    'cashback' => '0.00',
    'referrals' => '0.00'
]);
