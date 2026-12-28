<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

$account = preg_replace('/\D/', '', $_GET['account_number'] ?? $_POST['account_number'] ?? '');

if (empty($account)) {
    echo json_encode(['status' => 'error', 'success' => false, 'message' => 'Please enter your Moniepoint account number to sign up.', 'account_name' => '', 'account_number' => '']);
    exit;
}

// sparky expects 10-digit form for lookup
if (strlen($account) === 11 && $account[0] === '0') {
    $account = substr($account, 1);
}

$url = 'https://sparkytech.name.ng/api/verify_moniepoint_account.php?account_number=' . urlencode($account);

$ch = curl_init($url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 20);
$resp = curl_exec($ch);
$http = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

$data = json_decode($resp, true);

if (!empty($data['account_name'])) {
    echo json_encode([
        'status' => 'success',
        'success' => true,
        'message' => 'Account verified',
        'account_name' => $data['account_name'],
        'account_number' => $data['account_number'] ?? $account
    ]);
    exit;
}

// real error from sparky — pass through
echo json_encode([
    'status' => 'error',
    'success' => false,
    'message' => $data['message'] ?? 'Account not found.',
    'account_name' => '',
    'account_number' => $account
]);
