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

$res = pg_query_params($conn,
    "SELECT DISTINCT ON (acc_number) name, acc_number, bank, transaction_ref, bank_icon_url
     FROM transactions
     WHERE phone_number = $1 AND type = 'Transfer'
     ORDER BY acc_number, created_at DESC
     LIMIT 20",
    [$phone]);

$out = [];
if ($res) {
    while ($r = pg_fetch_assoc($res)) {
        $out[] = [
            'name' => $r['name'],
            'account_number' => $r['acc_number'],
            'bank_name' => $r['bank'],
            'bank_code' => '',
            'bank_icon' => $r['bank_icon_url']
        ];
    }
}

echo json_encode(['success' => true, 'status' => 'success', 'transactions' => $out]);
