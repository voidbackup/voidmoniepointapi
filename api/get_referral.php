<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

$phone = preg_replace('/\D/', '', $_GET['phone_number'] ?? $_POST['phone_number'] ?? '');
if (strlen($phone) === 11 && $phone[0] === '0') $phone = substr($phone, 1);

if (empty($phone)) {
    echo json_encode(['success' => false, 'status' => 'error', 'message' => 'Phone required']);
    exit;
}

$conn = @pg_connect(getenv('DATABASE_URL'));
if (!$conn) { echo json_encode(['success' => false, 'status' => 'error', 'message' => 'DB fail']); exit; }

$res = pg_query_params($conn, "SELECT referral_code, referral_count, activated FROM users WHERE phone_number = $1 LIMIT 1", [$phone]);
if (!$res || pg_num_rows($res) == 0) {
    echo json_encode(['success' => false, 'status' => 'error', 'message' => 'Account not found']);
    exit;
}

$u = pg_fetch_assoc($res);

echo json_encode([
    'success' => true,
    'status' => 'success',
    'referral_code' => $u['referral_code'] ?? substr($phone, -5),
    'referral_count' => (int)($u['referral_count'] ?? 0),
    'activated' => (int)$u['activated'] === 1,
    'max_referrals' => 3,
    'message' => '3 referrals = 1 month activation'
]);
