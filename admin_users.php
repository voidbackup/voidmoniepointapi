
<?php
session_start();
header('Content-Type: application/json');

if (empty($_SESSION['admin'])) {
    echo json_encode(['error' => 'unauthorized']);
    exit;
}

$url = getenv('DATABASE_URL');
$conn = pg_connect($url);
if (!$conn) { echo json_encode(['error' => 'db fail']); exit; }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $body = json_decode(file_get_contents('php://input'), true) ?: [];
    $phone = preg_replace('/\D/', '', $body['phone'] ?? '');
    $activate = !empty($body['activate']) ? 1 : 0;
    pg_query_params($conn, "UPDATE users SET activated = $1 WHERE phone_number = $2", [$activate, $phone]);
    echo json_encode(['success' => true]);
    exit;
}

$q = $_GET['q'] ?? '';
if ($q) {
    $like = '%' . preg_replace('/\D/', '', $q) . '%';
    $res = pg_query_params($conn, "SELECT phone_number, trial_start, activated FROM users WHERE phone_number LIKE $1 ORDER BY trial_start DESC", [$like]);
} else {
    $res = pg_query($conn, "SELECT phone_number, trial_start, activated FROM users ORDER BY trial_start DESC");
}

$users = [];
while ($row = pg_fetch_assoc($res)) $users[] = $row;
echo json_encode(['users' => $users]);
