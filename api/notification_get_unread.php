<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

$phone = preg_replace('/\D/', '', $_GET['phone_number'] ?? $_POST['phone_number'] ?? '');
if (strlen($phone) === 11 && $phone[0] === '0') $phone = substr($phone, 1);

$conn = pg_connect(getenv('DATABASE_URL'));
if (!$conn) { echo json_encode(['status' => 'error', 'success' => false, 'data' => []]); exit; }

$out = [];
if (!empty($phone)) {
    $res = pg_query_params($conn, "SELECT id, title, body, created_at FROM notifications WHERE phone_number = $1 AND is_read = 0 ORDER BY created_at DESC LIMIT 100", [$phone]);
    if ($res) {
        while ($r = pg_fetch_assoc($res)) $out[] = $r;
    }
}
echo json_encode(['status' => 'success', 'success' => true, 'data' => $out]);
