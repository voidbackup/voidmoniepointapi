<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status' => 'error', 'success' => false, 'message' => 'Method not allowed']);
    exit;
}

$body = json_decode(file_get_contents('php://input'), true) ?: [];
$id = (int)($body['id'] ?? 0);

if ($id > 0) {
    $conn = @pg_connect(getenv('DATABASE_URL'));
    if ($conn) {
        pg_query_params($conn, "UPDATE notifications SET is_read = 1 WHERE id = $1", [$id]);
    }
}

echo json_encode(['status' => 'success', 'success' => true, 'message' => 'Marked read']);
