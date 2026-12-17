<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

$phone = $_GET['phoneNumber'] ?? '';
if (empty($phone)) {
    echo json_encode(['active' => false, 'receiptOnly' => true]);
    exit;
}

$phone = preg_replace('/\D/', '', $phone);

// Render Postgres/MySQL env vars
$host = getenv('DB_HOST');
$port = getenv('DB_PORT') ?: '5432';
$db   = getenv('DB_NAME');
$user = getenv('DB_USER');
$pass = getenv('DB_PASS');

$conn = new mysqli($host, $user, $pass, $db, (int)$port);
if ($conn->connect_error) {
    echo json_encode(['active' => false, 'receiptOnly' => true]);
    exit;
}

$stmt = $conn->prepare("SELECT trial_start, activated FROM users WHERE phone_number = ? LIMIT 1");
$stmt->bind_param('s', $phone);
$stmt->execute();
$res = $stmt->get_result();
$u = $res->fetch_assoc();

if (!$u) {
    echo json_encode(['active' => false, 'receiptOnly' => true]);
    exit;
}

$trialActive = (time() - strtotime($u['trial_start'])) < (3 * 86400);
$isActive = $u['activated'] == 1 || $trialActive;

echo json_encode([
    'active' => $isActive,
    'receiptOnly' => $isActive ? false : true
]);
