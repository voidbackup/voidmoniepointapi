<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

$secret = getenv('PAYSTACK_SECRET') ?: '';
if ($secret === '') {
    echo json_encode(['success' => false, 'status' => 'error', 'data' => [], 'banks' => [], 'message' => 'Server key not configured']);
    exit;
}

$url = 'https://api.paystack.co/bank?country=nigeria&perPage=200';

$ch = curl_init($url);
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT => 25,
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
    echo json_encode(['success' => false, 'status' => 'error', 'data' => [], 'banks' => [], 'message' => 'Bank list unavailable']);
    exit;
}

$banks = [];
foreach ($data['data'] as $b) {
    if (!is_array($b)) continue;
    if (isset($b['active']) && $b['active'] === false) continue;
    $code = (string)($b['code'] ?? '');
    $name = $b['name'] ?? '';
    if ($code === '' || $name === '') continue;
    $banks[] = [
        'name' => $name,
        'code' => $code,
        'image' => $b['icon'] ?? '',
        'ussd' => '',
    ];
}

echo json_encode(['status' => 'success', 'success' => true, 'data' => $banks, 'banks' => $banks]);
