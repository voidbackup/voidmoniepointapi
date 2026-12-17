<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status' => 'error', 'message' => 'Invalid method']);
    exit;
}

$phone = preg_replace('/\D/', '', $_POST['phone_number'] ?? '');
$pin   = $_POST['pin'] ?? '';

if (empty($phone) || empty($pin)) {
    echo json_encode(['status' => 'error', 'message' => 'Missing phone or pin']);
    exit;
}

$url = getenv('DATABASE_URL');
if (!$url) { echo json_encode(['status' => 'error', 'message' => 'DB not configured']); exit; }

$conn = pg_connect($url);
if (!$conn) { echo json_encode(['status' => 'error', 'message' => 'DB connection failed']); exit; }

// check user
$res = pg_query_params($conn, "SELECT activated, trial_start, free_transfers_used FROM users WHERE phone_number = $1 LIMIT 1", [$phone]);
if (!$res || pg_num_rows($res) == 0) {
    echo json_encode(['status' => 'error', 'message' => 'Account not found']);
    exit;
}
$u = pg_fetch_assoc($res);

$activated = (int)$u['activated'] === 1;
$trialActive = (time() - strtotime($u['trial_start'])) < (3 * 86400);
$transfersUsed = (int)$u['free_transfers_used'];

// gating
if (!$activated) {
    if (!$trialActive) {
        echo json_encode(['status' => 'error', 'message' => 'Trial expired. Activate premium to continue.']);
        exit;
    }
    if ($transfersUsed >= 3) {
        echo json_encode(['status' => 'error', 'message' => 'Free transfer limit reached. Activate premium for unlimited transfers.']);
        exit;
    }
}

// verify the user's actual PIN with the upstream system
// NOTE: replace this section with your real PIN check. for now we delegate to sparkytech verify_pin.php:
$ch = curl_init('https://sparkytech.name.ng/api/verify_pin.php');
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query(['phone_number' => $phone, 'pin' => $pin]));
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 30);
$response = curl_exec($ch);
$http = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

$data = json_decode($response, true);

// if upstream succeeded, increment the transfer count for non-activated users
$status = $data['status'] ?? ($data['status '] ?? '');
if ($status === 'success') {
    if (!$activated) {
        pg_query_params($conn, "UPDATE users SET free_transfers_used = free_transfers_used + 1 WHERE phone_number = $1", [$phone]);
    }
}

http_response_code($http ?: 200);
echo $response;
