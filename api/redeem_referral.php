<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'status' => 'error', 'message' => 'Method not allowed']);
    exit;
}

$body = json_decode(file_get_contents('php://input'), true) ?: [];

$phone = preg_replace('/\D/', '', $body['phone_number'] ?? '');
$code  = trim($body['referral_code'] ?? '');

if (strlen($phone) === 11 && $phone[0] === '0') $phone = substr($phone, 1);

if (empty($phone) || empty($code)) {
    echo json_encode(['success' => false, 'status' => 'error', 'message' => 'Phone and code required']);
    exit;
}

$conn = @pg_connect(getenv('DATABASE_URL'));
if (!$conn) { echo json_encode(['success' => false, 'status' => 'error', 'message' => 'DB fail']); exit; }

$res = pg_query_params($conn, "SELECT id, referred_by, referral_code FROM users WHERE phone_number = $1 LIMIT 1", [$phone]);
if (!$res || pg_num_rows($res) == 0) {
    echo json_encode(['success' => false, 'status' => 'error', 'message' => 'Account not found']);
    exit;
}
$u = pg_fetch_assoc($res);

if (!empty($u['referred_by'])) {
    echo json_encode(['success' => false, 'status' => 'error', 'message' => 'Referral code already used on this account']);
    exit;
}

if ($code === $u['referral_code']) {
    echo json_encode(['success' => false, 'status' => 'error', 'message' => 'You cannot refer yourself']);
    exit;
}

$res = pg_query_params($conn, "SELECT id, referral_count FROM users WHERE referral_code = $1 LIMIT 1", [$code]);
if (!$res || pg_num_rows($res) == 0) {
    echo json_encode(['success' => false, 'status' => 'error', 'message' => 'Invalid referral code']);
    exit;
}
$referrer = pg_fetch_assoc($res);

pg_query_params($conn, "UPDATE users SET referred_by = $1 WHERE phone_number = $2", [$code, $phone]);

$new_count = (int)$referrer['referral_count'] + 1;
pg_query_params($conn, "UPDATE users SET referral_count = $1 WHERE id = $2", [$new_count, $referrer['id']]);

$activated_month = false;
if ($new_count >= 3 && $new_count % 3 === 0) {
    pg_query_params($conn, "UPDATE users SET activated = 1, referral_count = 0 WHERE id = $1", [$referrer['id']]);
    $activated_month = true;
}

echo json_encode([
    'success' => true,
    'status' => 'success',
    'message' => $activated_month ? 'Referrer activated for 1 month' : 'Referral applied',
    'referrer_count' => $new_count,
    'referrer_activated' => $activated_month
]);
