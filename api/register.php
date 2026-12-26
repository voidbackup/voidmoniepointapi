<?php
error_reporting(E_ALL);
ini_set('display_errors', 0);
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

$email    = trim($_POST['email'] ?? '');
$username = trim($_POST['username'] ?? '');
$phone    = preg_replace('/\D/', '', $_POST['phone_number'] ?? '');
$passcode = $_POST['passcode'] ?? '';
$pin      = $_POST['pin'] ?? '';
$account  = preg_replace('/\D/', '', $_POST['account_number'] ?? '');

if (strlen($phone) === 11 && $phone[0] === '0') $phone = substr($phone, 1);

if (empty($phone) || empty($passcode)) {
    echo json_encode(['status' => 'error', 'success' => false, 'message' => 'Phone and passcode required']);
    exit;
}

$url = getenv('DATABASE_URL');
$conn = @pg_connect($url);
if (!$conn) { echo json_encode(['status' => 'error', 'success' => false, 'message' => 'DB connection failed']); exit; }

$res = pg_query_params($conn, "SELECT id FROM users WHERE phone_number = $1", [$phone]);
if ($res && pg_num_rows($res) > 0) {
    echo json_encode(['status' => 'error', 'success' => false, 'message' => 'Account already exists']);
    exit;
}

$pass_hash = password_hash($passcode, PASSWORD_BCRYPT);
$pin_hash  = password_hash($pin ?: $passcode, PASSWORD_BCRYPT);

$account_final = $account ?: $phone;
$referral_code = substr($account_final, -5);

$res = pg_query_params($conn,
    "INSERT INTO users (phone_number, account_number, full_name, username, email, passcode, pin, referral_code, trial_start, activated, free_transfers_used, available_balance, money_in, money_out)
     VALUES ($1, $2, $3, $4, $5, $6, $7, $8, NOW(), 0, 0, 25000, 25000, 0) RETURNING id",
    [$phone, $account_final, $username, $username, $email, $pass_hash, $pin_hash, $referral_code]);

if (!$res) {
    echo json_encode(['status' => 'error', 'success' => false, 'message' => 'Insert failed: ' . pg_last_error($conn)]);
    exit;
}

echo json_encode([
    'status' => 'success',
    'success' => true,
    'message' => 'Account created',
    'data' => [
        'phone_number' => $phone,
        'account_number' => $account_final,
        'full_name' => $username,
        'email' => $email,
        'referral_code' => $referral_code
    ]
]);
