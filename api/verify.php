<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status' => 'error', 'success' => false, 'message' => 'Method not allowed']);
    exit;
}

$phone = preg_replace('/\D/', '', $_POST['phone_number'] ?? '');
if (strlen($phone) === 11 && $phone[0] === '0') $phone = substr($phone, 1);

$pin = $_POST['pin'] ?? '';
if (empty($phone) || empty($pin)) {
    echo json_encode(['status' => 'error', 'success' => false, 'message' => 'Missing phone or pin']);
    exit;
}

$conn = pg_connect(getenv('DATABASE_URL'));
if (!$conn) { echo json_encode(['status' => 'error', 'success' => false, 'message' => 'DB fail']); exit; }

$res = pg_query_params($conn, "SELECT * FROM users WHERE phone_number = $1 LIMIT 1", [$phone]);
if (!$res || pg_num_rows($res) == 0) {
    echo json_encode(['status' => 'error', 'success' => false, 'message' => 'Account not found']);
    exit;
}
$u = pg_fetch_assoc($res);

$ok = password_verify($pin, $u['pin'] ?? '') || ($u['pin'] ?? '') === $pin;
if (!$ok) {
    echo json_encode(['status' => 'error', 'success' => false, 'message' => 'Incorrect PIN']);
    exit;
}

if ((int)$u['activated'] !== 1) {
    echo json_encode(['status' => 'error', 'success' => false, 'message' => 'Your account is not activated. Contact admin to activate your account.']);
    exit;
}

echo json_encode(['status' => 'success', 'success' => true, 'message' => 'Transfer successful']);
