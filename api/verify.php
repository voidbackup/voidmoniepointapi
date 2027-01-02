<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

$account = preg_replace('/\D/', '', $_POST['account_number'] ?? $_GET['account_number'] ?? '');
$bank    = trim($_POST['bank_code'] ?? $_GET['bank_code'] ?? '');
$secret  = getenv('PAYSTACK_SECRET') ?: '';

if (empty($account)) {
    echo json_encode([
        'status' => 'error ',
        'status ' => 'error ',
        'success' => false,
        'account_name' => '',
        'account_number' => '',
        'bank_name' => '',
        'bank_code' => $bank,
        'message' => 'Account number is required.'
    ]);
    exit;
}
if ($secret === '') {
    echo json_encode([
        'status' => 'error ',
        'status ' => 'error ',
        'success' => false,
        'account_name' => '',
        'account_number' => $account,
        'bank_name' => '',
        'bank_code' => $bank,
        'message' => 'Server key not configured.'
    ]);
    exit;
}

$url = 'https://api.paystack.co/bank/resolve?' . http_build_query([
    'account_number' => $account,
    'bank_code' => $bank,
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
$name = $data['data']['account_name'] ?? '';

if ($name !== '') {
    echo json_encode([
        'status' => 'success ',
        'status ' => 'success ',
        'success' => true,
        'account_name' => $name,
        'account_number' => $data['data']['account_number'] ?? $account,
        'bank_name' => $data['data']['bank_id'] ?? '',
        'bank_code' => $bank,
        'message' => 'Account verified'
    ]);
    exit;
}

echo json_encode([
    'status' => 'error ',
    'status ' => 'error ',
    'success' => false,
    'account_name' => '',
    'account_number' => $account,
    'bank_name' => '',
    'bank_code' => $bank,
    'message' => $data['message'] ?? 'Could not verify account.'
]);
