<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

$phone = $_GET['phoneNumber'] ?? '';
if (empty($phone)) {
    echo json_encode(['active' => false, 'receiptOnly' => true]);
    exit;
}

$phone = preg_replace('/\D/', '', $phone);

$host = getenv('DB_HOST');
$port = getenv('DB_PORT') ?: '5432';
$db   = getenv('DB_NAME');
$user = getenv('DB_USER');
$pass = getenv('DB_PASS');

$conn = pg_connect("host=$host port=$port dbname=$db user=$user password=$pass");
if (!$conn) {
    echo json_encode(['active' => false, 'receiptOnly' => true]);
    exit;
}

$result = pg_query_params($conn, "SELECT trial_start, activated FROM users WHERE phone_number = $1 LIMIT 1", [$phone]);
if (!$result || pg_num_rows($result) == 0) {
    echo json_encode(['active' => false, 'receiptOnly' => true]);
    exit;
}

$u = pg_fetch_assoc($result);
$trialActive = (time() - strtotime($u['trial_start'])) < (3 * 86400);
$isActive = $u['activated'] == 1 || $trialActive;

echo json_encode([
    'active' => $isActive,
    'receiptOnly' => $isActive ? false : true
]);
