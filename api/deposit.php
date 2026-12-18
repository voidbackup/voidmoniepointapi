<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'status' => 'error', 'message' => 'Method not allowed']);
    exit;
}

$body = json_decode(file_get_contents('php://input'), true) ?: [];

$phone  = preg_replace('/\D/', '', $body['phoneNumber'] ?? '');
$amount = (float)($body['amount'] ?? 0);
$bank   = trim($body['bankName'] ?? '');
$sender = trim($body['senderName'] ?? '');
$acc    = trim($body['senderAccountNumber'] ?? '');

if (strlen($phone) === 11 && $phone[0] === '0') $phone = substr($phone, 1);

if (empty($phone) || $amount <= 0) {
    echo json_encode(['success' => false, 'status' => 'error', 'message' => 'Phone and amount required']);
    exit;
}

$conn = pg_connect(getenv('DATABASE_URL'));
if (!$conn) { echo json_encode(['success' => false, 'status' => 'error', 'message' => 'DB fail']); exit; }

$res = pg_query_params($conn, "SELECT id, available_balance FROM users WHERE phone_number = $1 LIMIT 1", [$phone]);
if (!$res || pg_num_rows($res) == 0) {
    echo json_encode(['success' => false, 'status' => 'error', 'message' => 'Account not found']);
    exit;
}

// credit balance + money_in
pg_query_params($conn,
    "UPDATE users SET available_balance = available_balance + $1, money_in = money_in + $1 WHERE phone_number = $2",
    [$amount, $phone]);

// log deposit transaction
$ref = 'DEP|' . strtoupper(bin2hex(random_bytes(5))) . '|' . time();
$time_str = date('H:i');
$date_str = date('Y-m-d');

pg_query_params($conn,
    "INSERT INTO transactions (phone_number, transaction_ref, date, time, name, amount, type, bank, acc_number, status)
     VALUES ($1, $2, $3, $4, $5, $6, 'Deposit', $7, $8, 'success')",
    [$phone, $ref, $date_str, $time_str, $sender ?: 'Deposit', $amount, $bank ?: 'Moniepoint', $acc ?: $phone]);

echo json_encode([
    'success' => true,
    'status' => 'success',
    'message' => 'Deposit credited',
    'amount' => $amount,
    'balance' => number_format((float)($u['available_balance'] ?? 0) + $amount, 2, '.', ''),
    'transactionReference' => $ref
]);
