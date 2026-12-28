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

if (empty($phone) || empty($email)) {
    echo json_encode(['success' => false, 'message' => 'Phone and email required']);
    exit;
}

if (!in_array($type, ['passcode', 'pin'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid reset type']);
    exit;
}

$conn = @pg_connect(getenv('DATABASE_URL'));
if (!$conn) { echo json_encode(['success' => false, 'message' => 'DB fail']); exit; }

// normalize: accept both 10-digit and 11-digit forms
$phone10 = (strlen($phone) === 11 && $phone[0] === '0') ? substr($phone, 1) : $phone;
$phone11 = (strlen($phone) === 10) ? '0' . $phone : $phone;

$res = pg_query_params($conn,
    "SELECT id, email FROM users WHERE phone_number IN ($1, $2) LIMIT 1",
    [$phone10, $phone11]);

if (!$res || pg_num_rows($res) == 0) {
    echo json_encode(['success' => false, 'message' => 'No account found with that number.']);
    exit;
}

$u = pg_fetch_assoc($res);

if (strcasecmp(trim($u['email'] ?? ''), $email) !== 0) {
    echo json_encode(['success' => false, 'message' => 'Email does not match our records.']);
    exit;
}

echo json_encode(['success' => true, 'message' => 'Verified']);
