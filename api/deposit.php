<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'status' => 'error', 'error' => 'Method not allowed']);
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
    echo json_encode(['success' => false, 'status' => 'error', 'error' => 'Phone and amount required']);
    exit;
}

$conn = pg_connect(getenv('DATABASE_URL'));
if (!$conn) { echo json_encode(['success' => false, 'status' => 'error', 'error' => 'DB fail']); exit; }

$res = pg_query_params($conn, "SELECT id, available_balance, activated FROM users WHERE phone_number = $1 LIMIT 1", [$phone]);
if (!$res || pg_num_rows($res) == 0) {
    echo json_encode(['success' => false, 'status' => 'error', 'error' => 'Account not found']);
    exit;
}
$u = pg_fetch_assoc($res);

if ((int)$u['activated'] !== 1) {
    echo json_encode(['success' => false, 'status' => 'error', 'error' => 'Account not activated. Contact admin to activate your account.']);
    exit;
}

$newBalance = (float)($u['available_balance'] ?? 0) + $amount;

pg_query_params($conn,
    "UPDATE users SET available_balance = available_balance + $1, money_in = money_in + $1 WHERE phone_number = $2",
    [$amount, $phone]);

$ref = 'DEP|' . strtoupper(bin2hex(random_bytes(5))) . '|' . time();
pg_query_params($conn,
    "INSERT INTO transactions (phone_number, transaction_ref, date, time, name, amount, type, bank, acc_number, status)
     VALUES ($1, $2, CURRENT_DATE, TO_CHAR(NOW(), 'HH24:MI'), $3, $4, 'Deposit', $5, $6, 'success')",
    [$phone, $ref, $sender ?: 'Deposit', $amount, $bank ?: 'Moniepoint', $acc ?: $phone]);

echo json_encode([
    'success' => true,
    'status' => 'success',
    'newBalance' => $newBalance,
    'amount' => $amount,
    'message' => 'Deposit credited',
    'transactionReference' => $ref
]);
