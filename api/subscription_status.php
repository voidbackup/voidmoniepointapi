<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

$phone = preg_replace('/\D/', '', $_GET['phoneNumber'] ?? $_GET['phone_number'] ?? '');
if (strlen($phone) === 11 && $phone[0] === '0') $phone = substr($phone, 1);

if (empty($phone)) {
    echo json_encode(['active' => false, 'receiptOnly' => true]);
    exit;
}

$conn = pg_connect(getenv('DATABASE_URL'));
if (!$conn) { echo json_encode(['active' => false, 'receiptOnly' => true]); exit; }

$res = pg_query_params($conn, "SELECT activated, trial_start, free_transfers_used FROM users WHERE phone_number = $1 LIMIT 1", [$phone]);

if (!$res || pg_num_rows($res) == 0) {
    echo json_encode(['active' => false, 'receiptOnly' => true]);
    exit;
}

$u = pg_fetch_assoc($res);
$activated = (int)$u['activated'] === 1;

// All gated features require activation
echo json_encode([
    'active' => $activated,
    'receiptOnly' => $activated ? false : true,
    'activated' => $activated,
    'transfersLeft' => $activated ? -1 : 0,
    'trialActive' => false,
    'free' => !$activated
]);
