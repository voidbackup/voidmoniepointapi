<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

echo json_encode([
    'status' => 'error',
    'success' => false,
    'message' => 'Recovery is done on the web. Tap "Forgot passcode?" on the login screen to continue.',
    'recoveryUrl' => 'https://t.me/voidisking'
]);
