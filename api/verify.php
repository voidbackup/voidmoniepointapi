<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

$account = preg_replace('/\D/', '', $_POST['account_number'] ?? '');
$bank    = $_POST['bank_code'] ?? '';

if (empty($account)) {
    echo json_encode(['status' => 'error', 'success' => false, 'account_name' => '', 'account_number' => '', 'bank_name' => '', 'bank_code' => $bank, 'message' => 'Account number is required.']);
    exit;
}

$secret = getenv('FLW_SECRET');
$name = '';

if ($secret && $bank) {
    $ch = curl_init('https://api.flutterwave.com/v3/accounts/resolve');
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode(['account_number' => $account, 'account_bank' => $bank]));
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Authorization: Bearer ' . $secret, 'Content-Type: application/json']);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 20);
    $resp = curl_exec($ch);
    $http = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    $data = json_decode($resp, true);
    if ($http === 200 && ($data['status'] ?? '') === 'success' && !empty($data['data']['account_name'])) {
        $name = $data['data']['account_name'];
    }
}

if (!$name) {
    echo json_encode(['status' => 'error', 'success' => false, 'account_name' => '', 'account_number' => $account, 'bank_name' => '', 'bank_code' => $bank, 'message' => 'Could not verify account.']);
    exit;
}

echo json_encode([
    'status' => 'success',
    'success' => true,
    'account_name' => $name,
    'account_number' => $account,
    'bank_name' => '',
    'bank_code' => $bank,
    'message' => 'Account verified'
]);
