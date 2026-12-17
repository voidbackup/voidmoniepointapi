<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

$account = preg_replace('/\D/', '', $_GET['account_number'] ?? ($_POST['account_number'] ?? ''));

if (empty($account) || strlen($account) !== 10) {
    echo json_encode(['status' => 'error', 'success' => false, 'message' => 'Please enter a valid 10-digit Moniepoint account number.', 'account_name' => '', 'account_number' => $account]);
    exit;
}

// forward to sparkytech's working endpoint
$ch = curl_init('https://sparkytech.name.ng/api/verify_moniepoint_account.php');
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query(['account_number' => $account]));
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 20);
$resp = curl_exec($ch);
$http = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

$data = json_decode($resp, true);

if ($http === 200 && isset($data['success']) && $data['success'] && !empty($data['account_name'])) {
    echo json_encode([
        'status' => 'success',
        'success' => true,
        'message' => 'Account verified',
        'account_name' => $data['account_name'],
        'account_number' => $data['account_number'] ?? $account
    ]);
    exit;
}

// forward error message if sparky returned one
echo json_encode([
    'status' => 'error',
    'success' => false,
    'message' => $data['message'] ?? 'Could not verify account.',
    'account_name' => '',
    'account_number' => $account
]);
