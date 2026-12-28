<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status' => 'error', 'success' => false, 'message' => 'POST method required']);
    exit;
}

$body = file_get_contents('php://input');
error_log("App crash report: " . substr($body, 0, 2000));

echo json_encode(['status' => 'success', 'success' => true, 'message' => 'Logged']);
