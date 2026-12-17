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

$res = pg_query_params($conn, "SELECT trial_start, activated, free_transfers_used FROM users WHERE phone_number = $1 LIMIT 1", [$phone]);

if (!$res || pg_num_rows($res) == 0) {
    pg_query_params($conn,
        "INSERT INTO users (phone_number, trial_start, activated, free_transfers_used, available_balance, money_in, money_out)
         VALUES ($1, NOW(), 0, 0, 0, 0, 0) ON CONFLICT (phone_number) DO NOTHING",
        [$phone]);
    echo json_encode(['active' => true, 'receiptOnly' => false, 'transfersLeft' => 3, 'trialActive' => true, 'free' => true]);
    exit;
}

$u = pg_fetch_assoc($res);
$trialActive = (time() - strtotime($u['trial_start'])) < (3 * 86400);
$transfersLeft = max(0, 3 - (int)$u['free_transfers_used']);

if ((int)$u['activated'] === 1) {
    echo json_encode(['active' => true, 'receiptOnly' => false, 'transfersLeft' => -1, 'trialActive' => false, 'free' => false]);
    exit;
}

if ($trialActive && $transfersLeft > 0) {
    echo json_encode(['active' => true, 'receiptOnly' => false, 'transfersLeft' => $transfersLeft, 'trialActive' => true, 'free' => true]);
} else {
    echo json_encode(['active' => false, 'receiptOnly' => true, 'transfersLeft' => 0, 'trialActive' => false, 'free' => false]);
}
