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

// active broadcasts — visible to everyone
$bres = pg_query($conn, "SELECT id, title, body, created_at FROM broadcasts WHERE active = 1 ORDER BY created_at DESC LIMIT 20");
if ($bres) {
    while ($r = pg_fetch_assoc($bres)) {
        $out[] = [
            'id' => -1 * (int)$r['id'], // negative id to avoid collision with user notifications
            'title' => $r['title'],
            'body' => $r['body'],
            'created_at' => $r['created_at'],
            'is_broadcast' => true
        ];
    }
}

echo json_encode(['status' => 'success', 'success' => true, 'data' => $out]);
