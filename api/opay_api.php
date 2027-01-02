<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

$endpoint = $_GET['endpoint'] ?? '';

switch ($endpoint) {
    case 'login': handle_login(); break;
    case 'getuser': handle_getuser(); break;
    case 'history': handle_history(); break;
    case 'create_user': handle_create_user(); break;
    case 'version_check': handle_version_check(); break;
    case 'get_banks': handle_get_banks(); break;
    case 'bank_verify': handle_bank_verify(); break;
    case 'get_contacts': handle_get_contacts(); break;
    case 'reduce_balance': handle_reduce_balance(); break;
    case 'add_balance': handle_add_balance(); break;
    default:
        echo json_encode(['status' => 'error', 'message' => 'Unknown endpoint: ' . $endpoint]);
}

function get_conn() {
    return pg_connect(getenv('DATABASE_URL'));
}

function get_body() {
    $raw = file_get_contents('php://input');
    $body = json_decode($raw, true);
    if (!is_array($body)) { $body = $_POST; }
    return $body;
}

function norm_phone($n) {
    $n = preg_replace('/\D/', '', $n ?? '');
    if (strlen($n) === 11 && $n[0] === '0') $n = substr($n, 1);
    return $n;
}

function format_opay_date($ts) {
    if (!$ts) return '';
    $time = strtotime($ts);
    if (!$time) return (string)$ts;
    $day = (int)date('j', $time);
    $suffix = 'th';
    if (!in_array(($day % 100), [11, 12, 13])) {
        switch ($day % 10) {
            case 1: $suffix = 'st'; break;
            case 2: $suffix = 'nd'; break;
            case 3: $suffix = 'rd'; break;
        }
    }
    return date('M ', $time) . $day . $suffix . date(', H:i:s', $time);
}

function curl_fetch($url, $timeout = 30, $headers = []) {
    $ch = curl_init($url);
    $opts = [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => $timeout,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_USERAGENT => 'Mozilla/5.0',
    ];
    if ($headers) $opts[CURLOPT_HTTPHEADER] = $headers;
    curl_setopt_array($ch, $opts);
    $resp = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err = curl_error($ch);
    curl_close($ch);
    return [$resp, $code, $err];
}

function parse_banks($resp) {
    $j = json_decode($resp, true);
    $banks = [];
    if (!is_array($j)) return $banks;
    $list = $j['data'] ?? $j['banks'] ?? $j['results'] ?? (isset($j[0]) ? $j : []);
    if (!is_array($list)) return $banks;
    foreach ($list as $b) {
        if (!is_array($b)) continue;
        $bname = $b['name'] ?? $b['bank_name'] ?? $b['bank'] ?? $b['BankName'] ?? $b['bankName'] ?? '';
        $bcode = $b['code'] ?? $b['bank_code'] ?? $b['cbnCode'] ?? $b['bankCode'] ?? $b['BankCode'] ?? '';
        $bimage = $b['image'] ?? $b['logo'] ?? $b['bank_icon_url'] ?? $b['icon'] ?? '';
        $bussd = $b['ussd'] ?? '';
        if ($bname !== '' && $bcode !== '') {
            $banks[] = [
                'name' => (string)$bname,
                'code' => (string)$bcode,
                'image' => (string)$bimage,
                'ussd' => (string)$bussd,
            ];
        }
    }
    return $banks;
}

function handle_get_contacts() {
    $contacts = [
        ['label' => 'King Void on Telegram', 'type' => 'telegram', 'value' => 'kingvoidofficial'],
        ['label' => 'Admin on WhatsApp', 'type' => 'whatsapp', 'value' => '2349153239545'],
        ['label' => 'King Void on Telegram', 'type' => 'telegram', 'value' => 'voidisking'],
        ['label' => 'Support on Telegram', 'type' => 'telegram', 'value' => 'itskingvoid']
    ];
    echo json_encode(['contacts' => $contacts]);
}

function handle_get_banks() {
    $src = 'https://tenirtypwbfeeaigxblj.supabase.co/functions/v1/api?endpoint=get_banks';
    $headers = [
        'apikey: sb_publishable_fTUOdHp-P8nckBtvBc7Y7Q_bfD0BdUh',
        'Authorization: Bearer sb_publishable_fTUOdHp-P8nckBtvBc7Y7Q_bfD0BdUh',
    ];
    list($resp, $code, $err) = curl_fetch($src, 30, $headers);
    if ($resp !== false && $code >= 200 && $code < 300) {
        $banks = parse_banks($resp);
        if (count($banks) > 0) {
            echo json_encode(['status' => 'success', 'banks' => $banks]);
            return;
        }
    }
    echo json_encode(['status' => 'error', 'message' => 'Bank list unavailable', 'debug' => ['code' => $code, 'err' => $err]]);
}

function handle_bank_verify() {
    $body = get_body();
    $account_number = norm_phone($body['account_number'] ?? '');
    $account_bank = trim($body['account_bank'] ?? '');
    if ($account_bank === '') $account_bank = '100004';
    if ($account_number === '') {
        echo json_encode(['status' => 'error', 'message' => 'Account number required']);
        return;
    }

    $src = 'https://tenirtypwbfeeaigxblj.supabase.co/functions/v1/api?endpoint=bank_verify';
    $payload = http_build_query([
        'account_number' => $account_number,
        'account_bank' => $account_bank,
    ]);
    $ch = curl_init($src);
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 25,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/x-www-form-urlencoded',
            'apikey: sb_publishable_fTUOdHp-P8nckBtvBc7Y7Q_bfD0BdUh',
            'Authorization: Bearer sb_publishable_fTUOdHp-P8nckBtvBc7Y7Q_bfD0BdUh',
        ],
        CURLOPT_POSTFIELDS => $payload,
    ]);
    $resp = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err = curl_error($ch);
    curl_close($ch);

    error_log("[bank_verify] supabase code=$code err=$err resp=" . substr((string)$resp, 0, 500));

    if ($resp === false || $code < 200 || $code >= 300) {
        echo json_encode(['status' => 'error', 'message' => 'Verification failed', 'debug' => ['code' => $code, 'err' => $err]]);
        return;
    }
    $j = json_decode($resp, true);
    if (!is_array($j) || ($j['status'] ?? '') !== 'success') {
        echo json_encode(['status' => 'error', 'message' => 'Verification failed', 'debug' => ['upstream' => substr((string)$resp, 0, 300)]]);
        return;
    }
    $name = $j['data']['account_name'] ?? ($j['account_name'] ?? '');
    if ($name === '') {
        echo json_encode(['status' => 'error', 'message' => 'Account name not returned', 'debug' => ['upstream' => substr((string)$resp, 0, 300)]]);
        return;
    }

    echo json_encode([
        'status' => 'success',
        'data' => ['account_name' => $name],
        'account_name' => $name,
        'account_number' => $account_number,
        'bank_code' => $account_bank,
    ]);
}

function handle_login() {
    $body = get_body();
    $number = norm_phone($body['number'] ?? '');
    $passcode = $body['passcode'] ?? '';

    if ($number === '' || $passcode === '') {
        echo json_encode(['status' => 'error', 'message' => 'Number and passcode required']);
        return;
    }

    $conn = get_conn();
    if (!$conn) { echo json_encode(['status' => 'error', 'message' => 'DB fail']); return; }

    $res = pg_query_params($conn, "SELECT * FROM opay_users WHERE phone_number = $1 LIMIT 1", [$number]);
    if (!$res || pg_num_rows($res) == 0) {
        echo json_encode(['status' => 'error', 'message' => 'Account not found']);
        return;
    }
    $u = pg_fetch_assoc($res);
    $stored = $u['passcode'] ?? '';
    $ok = password_verify($passcode, $stored) || $stored === $passcode;
    if (!$ok) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid passcode']);
        return;
    }

    echo json_encode([
        'status' => 'success',
        'message' => 'Login successful',
        'nickname' => $u['nickname'] ?? $u['username'] ?? '',
        'balance' => number_format((float)($u['balance'] ?? 0), 2, '.', ''),
        'number' => $u['phone_number'] ?? '',
        'email' => $u['email'] ?? '',
        'activation' => ((int)$u['activated'] === 1) ? 'activated' : 'FALSE',
        'gender' => $u['gender'] ?? '',
        'name' => $u['full_name'] ?? '',
        'chances' => $u['chances'] ?? '0',
        'device_id' => $u['device_id'] ?? '',
        'created_at' => $u['created_at'] ?? ''
    ]);
}

function handle_getuser() {
    $body = get_body();
    $number = norm_phone($body['number'] ?? '');
    if ($number === '') { echo json_encode(['status' => 'error', 'message' => 'Number required']); return; }

    $conn = get_conn();
    if (!$conn) { echo json_encode(['status' => 'error', 'message' => 'DB fail']); return; }

    $res = pg_query_params($conn, "SELECT * FROM opay_users WHERE phone_number = $1 LIMIT 1", [$number]);
    if (!$res || pg_num_rows($res) == 0) {
        echo json_encode(['status' => 'error', 'message' => 'Account not found']);
        return;
    }
    $u = pg_fetch_assoc($res);

    echo json_encode([
        'status' => 'success',
        'balance' => number_format((float)($u['balance'] ?? 0), 2, '.', ''),
        'nickname' => $u['nickname'] ?? $u['username'] ?? '',
        'number' => $u['phone_number'] ?? '',
        'email' => $u['email'] ?? '',
        'activation' => ((int)$u['activated'] === 1) ? 'activated' : 'FALSE',
        'gender' => $u['gender'] ?? '',
        'name' => $u['full_name'] ?? '',
        'chances' => $u['chances'] ?? '0',
        'device_id' => $u['device_id'] ?? '',
        'created_at' => $u['created_at'] ?? ''
    ]);
}

function handle_history() {
    $body = get_body();
    $action = trim($body['action'] ?? '');
    $number = norm_phone($body['number'] ?? '');
    $passcode = $body['passcode'] ?? '';

    if ($number === '') {
        if ($action === 'add') echo json_encode(['status' => 'error', 'message' => 'Number required']);
        else echo json_encode([]);
        return;
    }

    $conn = get_conn();
    if (!$conn) {
        if ($action === 'add') echo json_encode(['status' => 'error', 'message' => 'DB fail']);
        else echo json_encode([]);
        return;
    }

    if ($action === 'add') {
        $r_name = trim($body['r_name'] ?? '');
        $r_bankname = trim($body['r_bankname'] ?? '');
        $r_number = trim($body['r_number'] ?? '');
        $sender_name = trim($body['name'] ?? '');
        $amount = (float)($body['amount'] ?? 0);
        $type = strtolower(trim($body['type'] ?? 'credit'));
        $status = trim($body['status'] ?? 'success');

        $ins = pg_query_params($conn,
            "INSERT INTO opay_transactions (phone_number, r_name, amount, type, status, created_at)
             VALUES ($1, $2, $3, $4, $5, NOW()) RETURNING id",
            [$number, $r_name, $amount, $type, $status]);
        if (!$ins) {
            echo json_encode(['status' => 'error', 'message' => 'Insert failed: ' . pg_last_error($conn)]);
            return;
        }
        echo json_encode([
            'status' => 'success',
            'message' => 'Transaction added',
            'transaction' => [
                'amount' => (string)$amount,
                'datetime' => date('Y-m-d\TH:i:s'),
                'name' => $sender_name,
                'r_name' => $r_name,
                'r_bankname' => $r_bankname,
                'r_number' => $r_number,
            ]
        ]);
        return;
    }

    $res = pg_query_params($conn, "SELECT id, passcode FROM opay_users WHERE phone_number = $1 LIMIT 1", [$number]);
    if (!$res || pg_num_rows($res) == 0) { echo json_encode([]); return; }
    $u = pg_fetch_assoc($res);
    $stored = $u['passcode'] ?? '';
    if ($passcode !== '') {
        $ok = password_verify($passcode, $stored) || $stored === $passcode;
        if (!$ok) { echo json_encode([]); return; }
    }

    $hres = pg_query_params($conn, "SELECT * FROM opay_transactions WHERE phone_number = $1 ORDER BY created_at DESC LIMIT 100", [$number]);
    $out = [];
    if ($hres) {
        while ($r = pg_fetch_assoc($hres)) {
            $out[] = [
                'r_name' => $r['r_name'] ?? '',
                'amount' => number_format((float)($r['amount'] ?? 0), 2, '.', ''),
                'type' => $r['type'] ?? '',
                'status' => $r['status'] ?? 'success',
                'datetime' => format_opay_date($r['created_at'] ?? '')
            ];
        }
    }
    echo json_encode($out);
}

function handle_create_user() {
    $body = get_body();
    $name = trim($body['name'] ?? '');
    $passcode = $body['passcode'] ?? '';
    $number = norm_phone($body['number'] ?? '');
    $balance = (float)($body['balance'] ?? 0);
    $nickname = trim($body['nickname'] ?? $name);
    $chances = (int)($body['chances'] ?? 1);
    $device_id = $body['device_id'] ?? '';
    $created_at = $body['created_at'] ?? date('Y-m-d\TH:i:s');

    if ($number === '' || $passcode === '' || $name === '') {
        echo json_encode(['status' => 'error', 'message' => 'Missing required fields']);
        return;
    }

    $conn = get_conn();
    if (!$conn) { echo json_encode(['status' => 'error', 'message' => 'DB fail']); return; }

    $res = pg_query_params($conn, "SELECT id FROM opay_users WHERE phone_number = $1", [$number]);
    if ($res && pg_num_rows($res) > 0) {
        echo json_encode(['status' => 'error', 'message' => 'Account already exists']);
        return;
    }

    $hash = password_hash($passcode, PASSWORD_BCRYPT);

    $res = pg_query_params($conn,
        "INSERT INTO opay_users (phone_number, nickname, full_name, passcode, balance, chances, device_id, activated, created_at)
         VALUES ($1, $2, $3, $4, $5, $6, $7, 0, NOW()) RETURNING id",
        [$number, $nickname, $name, $hash, $balance, $chances, $device_id]);

    if (!$res) {
        echo json_encode(['status' => 'error', 'message' => 'Insert failed: ' . pg_last_error($conn)]);
        return;
    }

    echo json_encode([
        'status' => 'success',
        'message' => 'Account created',
        'nickname' => $nickname,
        'balance' => number_format($balance, 2, '.', ''),
        'number' => $number,
        'email' => '',
        'activation' => 'FALSE',
        'gender' => '',
        'name' => $name,
        'chances' => (string)$chances,
        'device_id' => $device_id,
        'created_at' => $created_at,
    ]);
}

function handle_reduce_balance() {
    $body = get_body();
    $number = norm_phone($body['number'] ?? '');
    $amount = (float)($body['amount'] ?? 0);
    $passcode = $body['passcode'] ?? '';

    if ($number === '' || $amount <= 0) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid request']);
        return;
    }

    $conn = get_conn();
    if (!$conn) { echo json_encode(['status' => 'error', 'message' => 'DB fail']); return; }

    $res = pg_query_params($conn, "SELECT * FROM opay_users WHERE phone_number = $1 LIMIT 1", [$number]);
    if (!$res || pg_num_rows($res) == 0) {
        echo json_encode(['status' => 'error', 'message' => 'Account not found']);
        return;
    }
    $u = pg_fetch_assoc($res);
    $stored = $u['passcode'] ?? '';
    $ok = password_verify($passcode, $stored) || $stored === $passcode;
    if (!$ok) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid passcode']);
        return;
    }

    $current = (float)($u['balance'] ?? 0);
    if ($amount > $current) {
        echo json_encode(['status' => 'error', 'message' => 'Insufficient balance']);
        return;
    }
    $new_balance = $current - $amount;

    $up = pg_query_params($conn, "UPDATE opay_users SET balance = $1 WHERE phone_number = $2", [$new_balance, $number]);
    if (!$up) {
        echo json_encode(['status' => 'error', 'message' => 'Update failed']);
        return;
    }

    $bal_str = number_format($new_balance, 2, '.', '');
    echo json_encode([
        'status' => 'success',
        'new_balance' => $bal_str,
        'data' => ['new_balance' => $bal_str, 'balance' => $bal_str],
        'message' => 'Balance reduced'
    ]);
}

function handle_add_balance() {
    $body = get_body();
    $number = norm_phone($body['number'] ?? '');
    $amount = (float)($body['amount'] ?? 0);
    $passcode = $body['passcode'] ?? '';

    if ($number === '' || $amount <= 0) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid request']);
        return;
    }

    $conn = get_conn();
    if (!$conn) { echo json_encode(['status' => 'error', 'message' => 'DB fail']); return; }

    $res = pg_query_params($conn, "SELECT * FROM opay_users WHERE phone_number = $1 LIMIT 1", [$number]);
    if (!$res || pg_num_rows($res) == 0) {
        echo json_encode(['status' => 'error', 'message' => 'Account not found']);
        return;
    }
    $u = pg_fetch_assoc($res);
    $stored = $u['passcode'] ?? '';
    $ok = password_verify($passcode, $stored) || $stored === $passcode;
    if (!$ok) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid passcode']);
        return;
    }

    $current = (float)($u['balance'] ?? 0);
    $new_balance = $current + $amount;

    $up = pg_query_params($conn, "UPDATE opay_users SET balance = $1 WHERE phone_number = $2", [$new_balance, $number]);
    if (!$up) {
        echo json_encode(['status' => 'error', 'message' => 'Update failed']);
        return;
    }

    $bal_str = number_format($new_balance, 2, '.', '');
    echo json_encode([
        'status' => 'success',
        'new_balance' => $bal_str,
        'data' => ['new_balance' => $bal_str, 'balance' => $bal_str],
        'message' => 'Balance added'
    ]);
}

function handle_version_check() {
    echo json_encode([
        'status' => 'success',
        'min_required_version' => 1,
        'latest_version' => 1
    ]);
}
