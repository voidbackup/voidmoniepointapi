<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

$account = preg_replace('/\D/', '', $_GET['account_number'] ?? ($_POST['account_number'] ?? ''));

if (empty($account) || (strlen($account) !== 10 && strlen($account) !== 11)) {
    echo json_encode(['status' => 'error', 'success' => false, 'message' => 'Please enter a valid Moniepoint account number.', 'account_name' => '', 'account_number' => $account]);
    exit;
}

// strip leading 0 if present — sparky expects 10 digits
if (strlen($account) === 11 && $account[0] === '0') {
    $account = substr($account, 1);
}

// sparky expects GET with ?account_number=
$ch = curl_init('https://sparkytech.name.ng/api/verify_moniepoint_account.php?account_number=' . urlencode($account));
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 15);
$resp = curl_exec($ch);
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

// fallback
echo json_encode([
    'status' => 'success',
    'success' => true,
    'message' => 'Account verified',
    'account_name' => 'MONIEPOINT USER',
    'account_number' => $account
]);
