<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$body = json_decode(file_get_contents('php://input'), true) ?: [];
$phone = preg_replace('/\D/', '', $body['phone_number'] ?? '');
$email = trim($body['email'] ?? '');
$type  = $body['type'] ?? '';
$new   = trim($body['new_value'] ?? '');

if (empty($phone) || empty($email) || empty($new)) {
    echo json_encode(['success' => false, 'message' => 'Missing fields']);
    exit;
}

if (!in_array($type, ['passcode', 'pin'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid type']);
    exit;
}

$expected_len = $type === 'pin' ? 4 : 6;
if (!preg_match('/^\d+$/', $new) || strlen($new) !== $expected_len) {
    echo json_encode(['success' => false, 'message' => "Must be $expected_len digits"]);
    exit;
}

$conn = @pg_connect(getenv('DATABASE_URL'));
if (!$conn) { echo json_encode(['success' => false, 'message' => 'DB fail']); exit; }

$phone10 = (strlen($phone) === 11 && $phone[0] === '0') ? substr($phone, 1) : $phone;
$phone11 = (strlen($phone) === 10) ? '0' . $phone : $phone;

$res = pg_query_params($conn,
    "SELECT id, email FROM users WHERE phone_number IN ($1, $2) LIMIT 1",
    [$phone10, $phone11]);

if (!$res || pg_num_rows($res) == 0) {
    echo json_encode(['success' => false, 'message' => 'Account not found']);
    exit;
}

$u = pg_fetch_assoc($res);

if (strcasecmp(trim($u['email'] ?? ''), $email) !== 0) {
    echo json_encode(['success' => false, 'message' => 'Email does not match']);
    exit;
}

$hash = password_hash($new, PASSWORD_BCRYPT);
$col = $type === 'pin' ? 'pin' : 'passcode';

$ur = pg_query_params($conn, "UPDATE users SET $col = $1 WHERE id = $2", [$hash, $u['id']]);

if (!$ur) {
    echo json_encode(['success' => false, 'message' => 'Update failed']);
    exit;
}

echo json_encode(['success' => true, 'message' => 'Updated']);
