<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

echo json_encode([
    'status' => 'success',
    'success' => true,
    'version' => '1.0.0',
    'latest_version' => '1.0.0',
    'store_url' => 'https://voidmoniepointapi.onrender.com/app.apk',
    'message' => 'Up to date'
]);
