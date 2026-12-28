<?php
error_reporting(E_ALL);
ini_set('display_errors', 0);
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

$email     = trim($_POST['email'] ?? '');
$username  = trim($_POST['username'] ?? '');
$phone     = preg_replace('/\D/', '', $_POST['phone_number'] ?? '');
$passcode  = $_POST['passcode'] ?? '';
$pin       = $_POST['pin'] ?? '';
$account   = preg_replace('/\D/', '', $_POST['account_number'] ?? '');
$ref_code  = trim($_POST['referral_code'] ?? '');

if (strlen($phone) === 11 && $phone[0] === '0') $phone = substr($phone, 1);

if (empty($phone) || empty($passcode)) {
    echo json_encode(['status' => 'error', 'success' => false, 'message' => 'Phone and passcode required']);
    exit;
}

$conn = @pg_connect(getenv('DATABASE_URL'));
if (!$conn) {
    echo json_encode(['status' => 'error', 'success' => false, 'message' => 'DB connection failed']);
    exit;
}

$res = pg_query_params($conn, "SELECT id FROM users WHERE phone_number = $1", [$phone]);
if ($res && pg_num_rows($res) > 0) {
    echo json_encode(['status' => 'error', 'success' => false, 'message' => 'Account already exists']);
    exit;
}

$referrer = null;
$ref_invalid = false;
if ($ref_code !== '') {
    $rres = pg_query_params($conn, "SELECT id, referral_count FROM users WHERE referral_code = $1 LIMIT 1", [$ref_code]);
    if ($rres && pg_num_rows($rres) > 0) {
        $referrer = pg_fetch_assoc($rres);
    } else {
        $ref_invalid = true;
    }
}

$pass_hash = password_hash($passcode, PASSWORD_BCRYPT);
$pin_hash  = password_hash($pin ?: $passcode, PASSWORD_BCRYPT);

$account_final = $account ?: $phone;
$my_code = substr($account_final, -5);

$referred_by = $referrer ? $ref_code : null;

$res = pg_query_params($conn,
    "INSERT INTO users (phone_number, account_number, full_name, username, email, passcode, pin, referral_code, referred_by, trial_start, activated, free_transfers_used, available_balance, money_in, money_out)
     VALUES ($1, $2, $3, $4, $5, $6, $7, $8, $9, NOW(), 0, 0, 25000, 25000, 0) RETURNING id",
    [$phone, $account_final, $username, $username, $email, $pass_hash, $pin_hash, $my_code, $referred_by]);

if (!$res) {
    echo json_encode(['status' => 'error', 'success' => false, 'message' => 'Insert failed: ' . pg_last_error($conn)]);
    exit;
}

$referrer_activated = false;
if ($referrer) {
    $new_count = (int)$referrer['referral_count'] + 1;
    pg_query_params($conn, "UPDATE users SET referral_count = $1 WHERE id = $2", [$new_count, $referrer['id']]);

    if ($new_count >= 3 && $new_count % 3 === 0) {
        pg_query_params($conn, "UPDATE users SET activated = 1, referral_count = 0 WHERE id = $1", [$referrer['id']]);
        $referrer_activated = true;
    }
}

echo json_encode([
    'status' => 'success',
    'success' => true,
    'message' => 'Account created',
    'referral_applied' => (bool)$referrer,
    'referral_invalid' => $ref_invalid,
    'referrer_activated' => $referrer_activated,
    'data' => [
        'phone_number' => $phone,
        'account_number' => $account_final,
        'full_name' => $username,
        'email' => $email,
        'referral_code' => $my_code
    ]
]);
