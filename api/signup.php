<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

$phone    = preg_replace('/\D/', '', $_POST['phone_number'] ?? '');
$account  = preg_replace('/\D/', '', $_POST['account_number'] ?? '');
$fullname = trim($_POST['full_name'] ?? ($_POST['account_name'] ?? ''));
$passcode = $_POST['passcode'] ?? ($_POST['pin'] ?? '');
$email    = $_POST['email'] ?? '';

if (empty($phone) || empty($passcode)) {
    echo json_encode(['status' => 'error', 'success' => false, 'message' => 'Phone and passcode required']);
    exit;
}

$conn = pg_connect(getenv('DATABASE_URL'));
if (!$conn) { echo json_encode(['status' => 'error', 'success' => false, 'message' => 'DB fail']); exit; }

$res = pg_query_params($conn, "SELECT id FROM users WHERE phone_number = $1", [$phone]);
if ($res && pg_num_rows($res) > 0) {
    echo json_encode(['status' => 'error', 'success' => false, 'message' => 'Account already exists']);
    exit;
}

$acc_no = $account ?: substr(str_shuffle('1234567890'), 0, 10);
$pin_hash = password_hash($passcode, PASSWORD_BCRYPT);

$res = pg_query_params($conn,
    "INSERT INTO users (phone_number, account_number, full_name, pin, email, trial_start, activated, free_transfers_used, available_balance)
     VALUES ($1, $2, $3, $4, $5, NOW(), 0, 0, 0) RETURNING id",
    [$phone, $acc_no, $fullname, $pin_hash, $email]);

if (!$res || pg_num_rows($res) == 0) {
    echo json_encode(['status' => 'error', 'success' => false, 'message' => 'Signup failed']);
    exit;
}

echo json_encode([
    'status' => 'success',
    'success' => true,
    'message' => 'Account created',
    'data' => [
        'phone_number' => $phone,
        'account_number' => $acc_no,
        'full_name' => $fullname
    ]
]);
