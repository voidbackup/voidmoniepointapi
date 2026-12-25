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
if (!$url) { echo json_encode(['status' => 'error', 'success' => false, 'message' => 'DATABASE_URL not set']); exit; }

$conn = @pg_connect($url);
if (!$conn) {
    echo json_encode(['status' => 'error', 'success' => false, 'message' => 'DB connection failed: ' . pg_last_error()]);
    exit;
}

$res = pg_query_params($conn, "SELECT id FROM users WHERE phone_number = $1", [$phone]);
if (!$res) {
    echo json_encode(['status' => 'error', 'success' => false, 'message' => 'SELECT failed: ' . pg_last_error($conn)]);
    exit;
}
if (pg_num_rows($res) > 0) {
    echo json_encode(['status' => 'error', 'success' => false, 'message' => 'Account already exists']);
    exit;
}

$pass_hash = password_hash($passcode, PASSWORD_BCRYPT);
$pin_hash  = password_hash($pin ?: $passcode, PASSWORD_BCRYPT);

$res = pg_query_params($conn,
    "INSERT INTO users (phone_number, account_number, full_name, username, email, passcode, pin, trial_start, activated, free_transfers_used, available_balance, money_in, money_out)
     VALUES ($1, $2, $3, $4, $5, $6, $7, NOW(), 0, 0, 25000, 25000, 0) RETURNING id",
    [$phone, $account ?: $phone, $username, $username, $email, $pass_hash, $pin_hash]);

if (!$res) {
    echo json_encode(['status' => 'error', 'success' => false, 'message' => 'INSERT failed: ' . pg_last_error($conn)]);
    exit;
}

// mirror to sparkytech (best-effort, don't block signup if it fails)
$sparky_payload = [
    'email' => $email,
    'username' => $username,
    'phone_number' => '0' . $phone,   // sparky expects the 11-digit form
    'passcode' => $passcode,
    'pin' => $pin ?: $passcode,
    'account_number' => $account ?: $phone
];

$ch = curl_init('https://sparkytech.name.ng/api/register.php');
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($sparky_payload));
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 15);
$sparky_resp = curl_exec($ch);
$sparky_http = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);
$sparky_data = json_decode($sparky_resp, true);
error_log("Sparky register for $phone: HTTP $sparky_http -> $sparky_resp");

echo json_encode([
    'status' => 'success',
    'success' => true,
    'message' => 'Account created',
    'data' => [
        'phone_number' => $phone,
        'account_number' => $account ?: $phone,
        'full_name' => $username,
        'email' => $email
    ],
    'mirrored_to_sparky' => ($sparky_http === 200 && !empty($sparky_data['success']))
]);
