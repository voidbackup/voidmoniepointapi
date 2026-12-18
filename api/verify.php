<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

$account = preg_replace('/\D/', '', $_POST['account_number'] ?? $_GET['account_number'] ?? '');
$bank    = trim($_POST['bank_code'] ?? $_GET['bank_code'] ?? '');

if (empty($account)) {
    echo json_encode(['status' => 'error', 'success' => false, 'account_name' => '', 'account_number' => '', 'bank_name' => '', 'bank_code' => $bank, 'message' => 'Account number is required.']);
    exit;
}

$ch = curl_init('https://sparkytech.name.ng/api/verify.php');
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query(['account_number' => $account, 'bank_code' => $bank]));
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 20);
$resp = curl_exec($ch);
curl_close($ch);

$data = json_decode($resp, true);

if (!empty($data['account_name'])) {
    echo json_encode([
        'status' => 'success',
        'success' => true,
        'account_name' => $data['account_name'],
        'account_number' => $data['account_number'] ?? $account,
        'bank_name' => $data['bank_name'] ?? '',
        'bank_code' => $bank,
        'message' => 'Account verified'
    ]);
    exit;
}

echo json_encode([
    'status' => 'error',
    'success' => false,
    'account_name' => '',
    'account_number' => $account,
    'bank_name' => '',
    'bank_code' => $bank,
    'message' => $data['message'] ?? 'Could not verify account.'
]);
