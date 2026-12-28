<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'status' => 'error', 'message' => 'Method not allowed']);
    exit;
}

$body = json_decode(file_get_contents('php://input'), true) ?: [];

$phone          = preg_replace('/\D/', '', $body['phone_number'] ?? '');
$recipient_acc  = trim($body['recipient_account'] ?? '');
$recipient_name = trim($body['recipient_name'] ?? '');
$bank_name      = trim($body['bank_name'] ?? '');
$amount         = (float)($body['amount'] ?? 0);

if (strlen($phone) === 11 && $phone[0] === '0') $phone = substr($phone, 1);

if (empty($phone) || $amount <= 0) {
    echo json_encode(['success' => false, 'status' => 'error', 'message' => 'Phone and amount required']);
    exit;
}

$conn = pg_connect(getenv('DATABASE_URL'));
if (!$conn) { echo json_encode(['success' => false, 'status' => 'error', 'message' => 'DB fail']); exit; }

$res = pg_query_params($conn, "SELECT id, available_balance, activated FROM users WHERE phone_number = $1 LIMIT 1", [$phone]);
if (!$res || pg_num_rows($res) == 0) {
    echo json_encode(['success' => false, 'status' => 'error', 'message' => 'Account not found']);
    exit;
}
$u = pg_fetch_assoc($res);

if ((int)$u['activated'] !== 1) {
    echo json_encode(['success' => false, 'status' => 'error', 'message' => 'Account not activated']);
    exit;
}

$new_balance = (float)($u['available_balance'] ?? 0) - $amount;

pg_query_params($conn,
    "UPDATE users SET available_balance = available_balance - $1, money_out = money_out + $1 WHERE phone_number = $2",
    [$amount, $phone]);

$session_id = strtoupper(bin2hex(random_bytes(8)));
$transaction_ref = 'TRF|' . strtoupper(bin2hex(random_bytes(5))) . '|' . time();

pg_query_params($conn,
    "INSERT INTO transactions (phone_number, transaction_ref, session_id, date, time, name, amount, type, bank, acc_number, status)
     VALUES ($1, $2, $3, CURRENT_DATE, TO_CHAR(NOW(), 'HH24:MI'), $4, $5, 'Transfer', $6, $7, 'success')",
    [$phone, $transaction_ref, $session_id, $recipient_name ?: 'Transfer', $amount, $bank_name ?: 'Moniepoint', $recipient_acc ?: $phone]);

echo json_encode([
    'success' => true,
    'status' => 'success',
    'new_balance' => $new_balance,
    'transaction_reference' => $transaction_ref,
    'session_id' => $session_id,
    'message' => 'Debit successful'
]);
