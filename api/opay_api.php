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
    default:
        echo json_encode(['status' => 'error', 'message' => 'Unknown endpoint: ' . $endpoint]);
}

function get_conn() {
    return pg_connect(getenv('DATABASE_URL'));
}

function handle_get_banks() {
    $url = 'https://sparkytech.name.ng/api/banks-list.php';
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 15,
        CURLOPT_CONNECTTIMEOUT => 5,
    ]);
    $resp = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($resp === false || $code < 200 || $code >= 300) {
        echo json_encode(['status' => 'error', 'message' => 'Bank list unavailable']);
        return;
    }
    echo $resp;
}

function handle_bank_verify() {
    $account_number = preg_replace('/\D/', '', $_POST['account_number'] ?? '');
    $account_bank = trim($_POST['account_bank'] ?? '');
    if (strlen($account_number) === 11 && $account_number[0] === '0') {
        $account_number = substr($account_number, 1);
    }
    if ($account_bank === '') {
        $account_bank = '100004';
    }
    error_log("[bank_verify] entry post=" . json_encode($_POST));

    if (empty($account_number)) {
        echo json_encode(['status' => 'error', 'message' => 'Account number required', 'debug' => $_POST]);
        return;
    }

    $url = 'https://sparkytech.name.ng/api/verify.php?' . http_build_query([
        'account_number' => $account_number,
        'bank_code' => $account_bank,
    ]);

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 15,
        CURLOPT_CONNECTTIMEOUT => 5,
    ]);
    $resp = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err = curl_error($ch);
    curl_close($ch);

    error_log("[bank_verify] number=$account_number bank=$account_bank http=$code err=$err resp=" . substr((string)$resp, 0, 400));

    if ($resp === false || $code < 200 || $code >= 300) {
        echo json_encode(['status' => 'error', 'message' => 'Verification failed', 'debug' => ['http' => $code, 'err' => $err, 'resp' => substr((string)$resp, 0, 200)]]);
        return;
    }

    $j = json_decode($resp, true);
    if (!is_array($j) || ($j['status'] ?? '') !== 'success') {
        echo json_encode(['status' => 'error', 'message' => 'Verification failed', 'debug' => ['upstream' => $resp]]);
        return;
    }

    $name = $j['account_name'] ?? '';
    if ($name === '') {
        echo json_encode(['status' => 'error', 'message' => 'Account name not returned', 'debug' => ['upstream' => $resp]]);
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
    $number = preg_replace('/\D/', '', $_POST['number'] ?? '');
    $passcode = $_POST['passcode'] ?? '';
    if (strlen($number) === 11 && $number[0] === '0') $number = substr($number, 1);

    if (empty($number) || empty($passcode)) {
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
    $number = preg_replace('/\D/', '', $_POST['number'] ?? '');
    if (strlen($number) === 11 && $number[0] === '0') $number = substr($number, 1);

    if (empty($number)) { echo json_encode(['status' => 'error', 'message' => 'Number required']); return; }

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
    $number = preg_replace('/\D/', '', $_POST['number'] ?? '');
    $passcode = $_POST['passcode'] ?? '';
    if (strlen($number) === 11 && $number[0] === '0') $number = substr($number, 1);

    if (empty($number)) { echo json_encode([]); return; }

    $conn = get_conn();
    if (!$conn) { echo json_encode([]); return; }

    $res = pg_query_params($conn, "SELECT id, passcode FROM opay_users WHERE phone_number = $1 LIMIT 1", [$number]);
    if (!$res || pg_num_rows($res) == 0) { echo json_encode([]); return; }
    $u = pg_fetch_assoc($res);

    $stored = $u['passcode'] ?? '';
    $ok = password_verify($passcode, $stored) || $stored === $passcode;
    if (!$ok) { echo json_encode([]); return; }

    $hres = pg_query_params($conn, "SELECT * FROM opay_transactions WHERE phone_number = $1 ORDER BY created_at DESC LIMIT 100", [$number]);
    $out = [];
    if ($hres) {
        while ($r = pg_fetch_assoc($hres)) {
            $out[] = [
                'r_name' => $r['r_name'] ?? '',
                'amount' => number_format((float)($r['amount'] ?? 0), 2, '.', ''),
                'type' => $r['type'] ?? '',
                'status' => $r['status'] ?? 'success',
                'datetime' => $r['created_at'] ?? ''
            ];
        }
    }
    echo json_encode($out);
}

function handle_create_user() {
    $name = trim($_POST['name'] ?? '');
    $passcode = $_POST['passcode'] ?? '';
    $number = preg_replace('/\D/', '', $_POST['number'] ?? '');
    $balance = (float)($_POST['balance'] ?? 0);
    $nickname = trim($_POST['nickname'] ?? $name);
    $chances = (int)($_POST['chances'] ?? 1);
    $device_id = $_POST['device_id'] ?? '';
    $created_at = $_POST['created_at'] ?? date('Y-m-d\TH:i:s');

    if (strlen($number) === 11 && $number[0] === '0') $number = substr($number, 1);

    if (empty($number) || empty($passcode) || empty($name)) {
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
         VALUES ($1, $2, $3, $4, $5, $6, $7, 0, $8) RETURNING id",
        [$number, $nickname, $name, $hash, $balance, $chances, $device_id, $created_at]);

    if (!$res) {
        echo json_encode(['status' => 'error', 'message' => 'Insert failed: ' . pg_last_error($conn)]);
        return;
    }

    echo json_encode([
        'status' => 'success',
        'message' => 'Account created',
        'number' => $number,
        'name' => $name,
        'nickname' => $nickname
    ]);
}

function handle_version_check() {
    echo json_encode([
        'status' => 'success',
        'min_required_version' => 1,
        'latest_version' => 1
    ]);
}
