<?php
session_start();
header('Content-Type: application/json');

if (empty($_SESSION['admin'])) {
    echo json_encode(['error' => 'unauthorized']);
    exit;
}

$conn = pg_connect(getenv('DATABASE_URL'));
if (!$conn) { echo json_encode(['error' => 'db fail']); exit; }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $body = json_decode(file_get_contents('php://input'), true) ?: [];
    $action = $body['action'] ?? '';
    
    if ($action === 'add') {
        $title = trim($body['title'] ?? '');
        $msg = trim($body['body'] ?? '');
        if ($title === '' || $msg === '') {
            echo json_encode(['success' => false, 'error' => 'Title and body required']);
            exit;
        }
        $r = pg_query_params($conn, "INSERT INTO broadcasts (title, body, active) VALUES ($1, $2, 1) RETURNING id", [$title, $msg]);
        if (!$r) {
            echo json_encode(['success' => false, 'error' => pg_last_error($conn)]);
            exit;
        }
        echo json_encode(['success' => true, 'id' => (int)pg_fetch_result($r, 0, 'id')]);
        exit;
    }
    
    if ($action === 'delete') {
        $id = (int)($body['id'] ?? 0);
        if ($id <= 0) {
            echo json_encode(['success' => false, 'error' => 'Invalid id']);
            exit;
        }
        pg_query_params($conn, "DELETE FROM broadcasts WHERE id = $1", [$id]);
        echo json_encode(['success' => true]);
        exit;
    }
    
    if ($action === 'toggle') {
        $id = (int)($body['id'] ?? 0);
        if ($id <= 0) { echo json_encode(['success' => false]); exit; }
        pg_query_params($conn, "UPDATE broadcasts SET active = 1 - active WHERE id = $1", [$id]);
        echo json_encode(['success' => true]);
        exit;
    }
    
    echo json_encode(['success' => false, 'error' => 'Unknown action']);
    exit;
}

$res = pg_query($conn, "SELECT id, title, body, active, created_at FROM broadcasts ORDER BY created_at DESC");
$list = [];
while ($r = pg_fetch_assoc($res)) {
    $list[] = [
        'id' => (int)$r['id'],
        'title' => $r['title'],
        'body' => $r['body'],
        'active' => (int)$r['active'],
        'created_at' => $r['created_at']
    ];
}

echo json_encode(['broadcasts' => $list]);
