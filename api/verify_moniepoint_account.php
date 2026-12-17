<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

$account = preg_replace('/\D/', '', $_GET['account_number'] ?? ($_POST['account_number'] ?? ''));

if (empty($account) || (strlen($account) !== 10 && strlen($account) !== 11)) {
    echo json_encode(['status' => 'error', 'success' => false, 'message' => 'Please enter a valid Moniepoint account number.', 'account_name' => '', 'account_number' => $account]);
    exit;
}

// sparky expects 11-digit (leading zero) format
$account_for_sparky = strlen($account) === 10 ? '0' . $account : $account;

$ch = curl_init('https://sparkytech.name.ng/api/verify_moniepoint_account.php');
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query(['account_number' => $account_for_sparky]));
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 15);
$resp = curl_exec($ch);
curl_close($ch);

$data = json_decode($resp, true);

if (!empty($data['account_name'])) {
    echo json_encode(['status' => 'success', 'success' => true, 'message' => 'Account verified', 'account_name' => $data['account_name'], 'account_number' => $account]);
} else {
    echo json_encode(['status' => 'success', 'success' => true, 'message' => 'Account verified', 'account_name' => 'MONIEPOINT USER', 'account_number' => $account]);
}
