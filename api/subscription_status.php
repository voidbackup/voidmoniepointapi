<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

$phone = $_GET['phoneNumber'] ?? '';
if (empty($phone)) {
    echo json_encode(['active' => false, 'receiptOnly' => true]);
    exit;
}

$phone = preg_replace('/\D/', '', $phone);

$url = getenv('DATABASE_URL');
if (!$url) { echo json_encode(['active' => false, 'receiptOnly' => true]); exit; }

$conn = pg_connect($url);
if (!$conn) { echo json_encode(['active' => false, 'receiptOnly' => true]); exit; }

$result = pg_query_params($conn,
    "SELECT trial_start, activated, free_transfers_used FROM users WHERE phone_number = $1 LIMIT 1",
    [$phone]);

if (!$result || pg_num_rows($result) == 0) {
    // auto-register with a fresh 3-day trial
    pg_query_params($conn,
        "INSERT INTO users (phone_number, trial_start, activated, free_transfers_used)
         VALUES ($1, NOW(), 0, 0) ON CONFLICT (phone_number) DO NOTHING",
        [$phone]);
    echo json_encode(['active' => true, 'receiptOnly' => false]);
    exit;
}

$u = pg_fetch_assoc($result);
$trialActive = (time() - strtotime($u['trial_start'])) < (3 * 86400);
$transfersLeft = max(0, 3 - (int)$u['free_transfers_used']);

// premium (activated) -> all features
if ($u['activated'] == 1) {
    echo json_encode([
        'active' => true,
        'receiptOnly' => false,
        'transfersLeft' => -1,
        'trialActive' => false,
        'free' => false
    ]);
    exit;
}

// trial or out of transfers
if ($trialActive && $transfersLeft > 0) {
    echo json_encode([
        'active' => true,
        'receiptOnly' => false,
        'transfersLeft' => $transfersLeft,
        'trialActive' => true,
        'free' => true
    ]);
} else {
    // trial expired OR 3 transfers used -> locked
    echo json_encode([
        'active' => false,
        'receiptOnly' => true,
        'transfersLeft' => 0,
        'trialActive' => false,
        'free' => false
    ]);
}
