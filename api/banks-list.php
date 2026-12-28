<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

// Forward the full query string (e.g. ?search=, ?country=, etc.)
$qs = $_SERVER['QUERY_STRING'] ?? '';
$url = 'https://sparkytech.name.ng/api/banks-list.php' . ($qs ? '?' . $qs : '');

$ch = curl_init($url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 20);
$resp = curl_exec($ch);
$http = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($resp !== false && $http === 200) {
    echo $resp;
    exit;
}

// fallback: empty list
echo json_encode(['success' => false, 'status' => 'error', 'data' => [], 'message' => 'Bank list unavailable']);
