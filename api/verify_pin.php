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

$activated = (int)$u['activated'] === 1;
$trialActive = (time() - strtotime($u['trial_start'])) < (3 * 86400);
$used = (int)$u['free_transfers_used'];

if (!$activated) {
    if (!$trialActive) {
        echo json_encode(['status' => 'error', 'success' => false, 'message' => 'Trial expired. Activate premium to continue.']);
        exit;
    }
    if ($used >= 3) {
        echo json_encode(['status' => 'error', 'success' => false, 'message' => 'Free transfer limit reached. Activate premium for unlimited transfers.']);
        exit;
    }
}

if (!$activated) {
    pg_query_params($conn, "UPDATE users SET free_transfers_used = free_transfers_used + 1 WHERE phone_number = $1", [$phone]);
}

echo json_encode(['status' => 'success', 'success' => true, 'message' => 'Transfer successful']);
