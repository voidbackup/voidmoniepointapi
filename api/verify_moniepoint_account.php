<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

$account = preg_replace('/\D/', '', $_GET['account_number'] ?? $_POST['account_number'] ?? '');

if ($account === '') {
    echo json_encode(['status' => 'error', 'success' => false, 'message' => 'Please enter your Moniepoint account number to sign up.', 'account_name' => '', 'account_number' => '']);
    exit;
}

if (strlen($account) === 11 && $account[0] === '0') {
    $account = substr($account, 1);
}

$src = 'https://tenirtypwbfeeaigxblj.supabase.co/functions/v1/api?endpoint=bank_verify';
$payload = http_build_query([
    'account_number' => $account,
    'account_bank' => '50515',
]);

$ch = curl_init($src);
curl_setopt_array($ch, [
    CURLOPT_POST => true,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT => 25,
    CURLOPT_CONNECTTIMEOUT => 10,
    CURLOPT_SSL_VERIFYPEER => false,
    CURLOPT_HTTPHEADER => [
        'Content-Type: application/x-www-form-urlencoded',
        'apikey: sb_publishable_fTUOdHp-P8nckBtvBc7Y7Q_bfD0BdUh',
        'Authorization: Bearer sb_publishable_fTUOdHp-P8nckBtvBc7Y7Q_bfD0BdUh',
    ],
    CURLOPT_POSTFIELDS => $payload,
]);
$resp = curl_exec($ch);
$http = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$err = curl_error($ch);
curl_close($ch);

error_log("[verify_moniepoint] supabase http=$http err=$err resp=" . substr((string)$resp, 0, 400));

$data = json_decode($resp, true);
$name = $data['data']['account_name'] ?? ($data['account_name'] ?? '');

if ($name !== '') {
    echo json_encode([
        'status' => 'success',
        'success' => true,
        'message' => 'Account verified',
        'account_name' => $name,
        'account_number' => $account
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
