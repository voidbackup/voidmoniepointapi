<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

$account = preg_replace('/\D/', '', $_POST['account_number'] ?? '');
$phone   = preg_replace('/\D/', '', $_POST['phone_number'] ?? '');
$pass    = $_POST['passcode'] ?? ($_POST['pin'] ?? '');

if (strlen($phone) === 11 && $phone[0] === '0') $phone = substr($phone, 1);

if (empty($pass) || (empty($account) && empty($phone))) {
    echo json_encode(['status' => 'error', 'success' => false, 'message' => 'Missing credentials']);
    exit;
}

$conn = pg_connect(getenv('DATABASE_URL'));
if (!$conn) { echo json_encode(['status' => 'error', 'success' => false, 'message' => 'DB fail']); exit; }

if (!empty($account)) {
    $res = pg_query_params($conn, "SELECT * FROM users WHERE account_number = $1 LIMIT 1", [$account]);
} else {
    $res = pg_query_params($conn, "SELECT * FROM users WHERE phone_number = $1 LIMIT 1", [$phone]);
}

if (!$res || pg_num_rows($res) == 0) {
    echo json_encode(['status' => 'error', 'success' => false, 'message' => 'Account not found']);
    exit;
}

$u = pg_fetch_assoc($res);
$stored = $u['passcode'] ?? '';
$ok = password_verify($pass, $stored) || $stored === $pass;

if (!$ok) {
    echo json_encode(['status' => 'error', 'success' => false, 'message' => 'Invalid passcode']);
    exit;
}

echo json_encode([
    'status' => 'success',
    'success' => true,
    'data' => [
        'account_number' => $u['account_number'] ?? '',
        'phone_number' => $u['phone_number'] ?? '',
        'full_name' => $u['full_name'] ?? '',
        'username' => $u['username'] ?? '',
        'available_balance' => number_format((float)($u['available_balance'] ?? 0), 2, '.', ''),
        'money_in' => number_format((float)($u['money_in'] ?? 0), 2, '.', ''),
        'money_out' => number_format((float)($u['money_out'] ?? 0), 2, '.', ''),
        'email' => $u['email'] ?? '',
        'profile_image' => $u['profile_image'] ?? '',
        'activated' => ((int)$u['activated'] === 1) ? 'true' : 'false'
    ]
]);
