<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

$secret = getenv('PAYSTACK_SECRET') ?: '';
if ($secret === '') {
    echo json_encode(['success' => false, 'status' => 'error', 'data' => [], 'message' => 'Server key not configured']);
    exit;
}

$url = 'https://api.paystack.co/bank?country=nigeria&perPage=200';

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

if ($http !== 200 || empty($data['status']) || !is_array($data['data'] ?? null)) {
    echo json_encode(['success' => false, 'status' => 'error', 'data' => [], 'message' => 'Bank list unavailable']);
    exit;
}

$banks = [];
foreach ($data['data'] as $b) {
    if (!is_array($b)) continue;
    $banks[] = [
        'name' => $b['name'] ?? '',
        'code' => (string)($b['code'] ?? ''),
        'image' => '',
        'ussd' => '',
    ];
}

echo json_encode(['status' => 'success', 'success' => true, 'data' => $banks, 'banks' => $banks]);
