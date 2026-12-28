<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

echo json_encode([
    'status' => 'error',
    'success' => false,
    'message' => 'Open the link below to reset your passcode on the web.',
    'recoveryUrl' => 'https://voidmoniepointapi.onrender.com/recovery.html'
]);
