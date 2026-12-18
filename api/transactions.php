<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

$phone = preg_replace('/\D/', '', $_GET['phone_number'] ?? '');
if (strlen($phone) === 11 && $phone[0] === '0') $phone = substr($phone, 1);

if (empty($phone)) {
    echo json_encode(['success' => false, 'status' => 'error', 'message' => 'Phone number is required', 'transactions' => []]);
    exit;
}

$conn = pg_connect(getenv('DATABASE_URL'));
if (!$conn) { echo json_encode(['success' => false, 'status' => 'error', 'message' => 'DB fail', 'transactions' => []]); exit; }

$limit = (int)($_GET['limit'] ?? 200);
if ($limit <= 0 || $limit > 200) $limit = 200;

$res = pg_query_params($conn,
    "SELECT * FROM transactions WHERE phone_number = $1 AND type = 'Transfer' ORDER BY created_at DESC LIMIT $2",
    [$phone, $limit]);

$out = [];
if ($res) {
    while ($r = pg_fetch_assoc($res)) {
        $out[] = [
            'date' => $r['date'],
            'name' => $r['name'],
            'amount' => number_format((float)$r['amount'], 2, '.', ''),
            'type' => $r['type'],
            'time' => $r['time'],
            'bank' => $r['bank'],
            'accNumber' => $r['acc_number'],
            'transactionReference' => $r['transaction_ref'],
            'sessionId' => $r['session_id'],
            'bankIconUrl' => $r['bank_icon_url']
        ];
    }
}

echo json_encode(['success' => true, 'status' => 'success', 'transactions' => $out]);
