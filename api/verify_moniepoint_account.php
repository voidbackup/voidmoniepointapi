<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

$account = preg_replace('/\D/', '', $_GET['account_number'] ?? $_POST['account_number'] ?? '');
$secret  = getenv('PAYSTACK_SECRET') ?: '';

if (empty($account)) {
    echo json_encode(['status' => 'error', 'success' => false, 'message' => 'Please enter your Moniepoint account number to sign up.', 'account_name' => '', 'account_number' => '']);
    exit;
}
if ($secret === '') {
    echo json_encode(['status' => 'error', 'success' => false, 'message' => 'Server key not configured.', 'account_name' => '', 'account_number' => $account]);
    exit;
}

if (strlen($account) === 11 && $account[0] === '0') {
    $account = substr($account, 1);
}

$url = 'https://api.paystack.co/bank/resolve?' . http_build_query([
    'account_number' => $account,
    'bank_code' => '50515',
]);

$ch = curl_init($url);
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT => 20,
    CURLOPT_HTTPHEADER => [
        'Authorization: Bearer ' . $secret,
        'Content-Type: application/json',
    ],
]);
$resp = curl_exec($ch);
$http = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

$data = json_decode($resp, true);

if (!empty($data['status']) && !empty($data['data']['account_name'])) {
    echo json_encode([
        'status' => 'success',
        'success' => true,
        'message' => 'Account verified',
        'account_name' => $data['data']['account_name'],
        'account_number' => $data['data']['account_number'] ?? $account
    ]);
    exit;
}

echo json_encode([
    'status' => 'error',
    'success' => false,
    'message' => $data['message'] ?? 'Account not found.',
    'account_name' => '',
    'account_number' => $account
]);
