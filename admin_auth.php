<?php
session_start();
header('Content-Type: application/json');

$ADMIN_USER = getenv('ADMIN_USER') ?: 'admin';
$ADMIN_PASS = getenv('ADMIN_PASS') ?: 'VOIDISKING';

$action = $_GET['action'] ?? '';

if ($action === 'check') {
    echo json_encode(['loggedIn' => !empty($_SESSION['admin'])]);
    exit;
}

if ($action === 'login') {
    $body = json_decode(file_get_contents('php://input'), true) ?: [];
    $u = $body['username'] ?? '';
    $p = $body['password'] ?? '';
    if ($u === $ADMIN_USER && $p === $ADMIN_PASS) {
        $_SESSION['admin'] = true;
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'error' => 'Invalid username or password']);
    }
    exit;
}

if ($action === 'logout') {
    $_SESSION = [];
    session_destroy();
    echo json_encode(['success' => true]);
    exit;
}

echo json_encode(['error' => 'bad action']);
