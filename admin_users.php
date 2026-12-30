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
    $phone = preg_replace('/\D/', '', $body['phone'] ?? '');
    if (strlen($phone) === 11 && $phone[0] === '0') $phone = substr($phone, 1);

    if (!empty($body['delete'])) {
        pg_query_params($conn, "DELETE FROM transactions WHERE phone_number = $1", [$phone]);
        pg_query_params($conn, "DELETE FROM notifications WHERE phone_number = $1", [$phone]);
        pg_query_params($conn, "DELETE FROM users WHERE phone_number = $1", [$phone]);
        echo json_encode(['success' => true]);
        exit;
    }

    $activate = !empty($body['activate']) ? 1 : 0;
    pg_query_params($conn, "UPDATE users SET activated = $1 WHERE phone_number = $2", [$activate, $phone]);
    echo json_encode(['success' => true]);
    exit;
}

$q = $_GET['q'] ?? '';
$phone_filter = preg_replace('/\D/', '', $q);
if (strlen($phone_filter) === 11 && $phone_filter[0] === '0') $phone_filter = substr($phone_filter, 1);

if ($phone_filter !== '') {
    $like = '%' . $phone_filter . '%';
    $res = pg_query_params($conn, "SELECT phone_number, trial_start, activated, available_balance, full_name, email FROM users WHERE phone_number LIKE $1 ORDER BY trial_start DESC", [$like]);
} else {
    $res = pg_query($conn, "SELECT phone_number, trial_start, activated, available_balance, full_name, email FROM users ORDER BY trial_start DESC");
}

$users = [];
while ($row = pg_fetch_assoc($res)) {
    $users[] = [
        'phone_number' => $row['phone_number'],
        'trial_start' => $row['trial_start'],
        'activated' => (int)$row['activated'],
        'available_balance' => number_format((float)($row['available_balance'] ?? 0), 2, '.', ''),
        'full_name' => $row['full_name'] ?? '',
        'email' => $row['email'] ?? ''
    ];
}

echo json_encode(['users' => $users]);
