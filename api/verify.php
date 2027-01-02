<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

$account = preg_replace('/\D/', '', $_POST['account_number'] ?? $_GET['account_number'] ?? '');
$bank    = trim($_POST['bank_code'] ?? $_GET['bank_code'] ?? '');

if ($account === '') {
    echo json_encode(['status' => 'error', 'success' => false, 'account_name' => '', 'account_number' => '', 'bank_name' => '', 'bank_code' => $bank, 'message' => 'Account number is required.']);
    exit;
}

if (strlen($account) === 11 && $account[0] === '0') {
    $account = substr($account, 1);
}

$src = 'https://tenirtypwbfeeaigxblj.supabase.co/functions/v1/api?endpoint=bank_verify';
$payload = http_build_query([
    'account_number' => $account,
    'account_bank' => $bank,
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

error_log("[verify.php] supabase http=$http err=$err resp=" . substr((string)$resp, 0, 400));

$data = json_decode($resp, true);
$name = $data['data']['account_name'] ?? ($data['account_name'] ?? '');

if ($name !== '') {
    echo json_encode([
        'status' => 'success',
        'success' => true,
        'account_name' => $name,
        'account_number' => $account,
        'bank_name' => $data['data']['bank_name'] ?? ($data['bank_name'] ?? ''),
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
