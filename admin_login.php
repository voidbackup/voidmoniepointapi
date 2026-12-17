<?php
session_start();

$ADMIN_USER = 'admin';
$ADMIN_PASS_HASH = password_hash('YOUR_PASSWORD_HERE', PASSWORD_DEFAULT);
// store the hash you generate once in an env var: ADMIN_PASS_HASH

$ADMIN_USER = getenv('ADMIN_USER') ?: 'admin';
$ADMIN_PASS_HASH = getenv('ADMIN_PASS_HASH');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $u = $_POST['username'] ?? '';
    $p = $_POST['password'] ?? '';
    if ($u === $ADMIN_USER && password_verify($p, $ADMIN_PASS_HASH)) {
        $_SESSION['admin'] = true;
        header('Location: admin_dashboard.php');
        exit;
    }
    $err = 'Invalid credentials';
}
?>
<!DOCTYPE html>
<html><head><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Admin Login</title>
<style>
body{font-family:sans-serif;background:#0b1220;color:#e6e6e6;display:flex;align-items:center;justify-content:center;height:100vh;margin:0}
.box{background:#111a2e;padding:30px;border-radius:12px;width:320px;box-shadow:0 0 40px rgba(0,0,0,.6)}
input{width:100%;padding:12px;margin:8px 0;border-radius:8px;border:1px solid #26324a;background:#0b1220;color:#fff}
button{width:100%;padding:12px;margin-top:12px;border:none;border-radius:8px;background:#f5c518;color:#000;font-weight:700;cursor:pointer}
.err{color:#ff6b6b;font-size:14px}
</style></head><body>
<div class="box">
<h2>Admin</h2>
<?php if (!empty($err)) echo "<p class='err'>$err</p>"; ?>
<form method="post">
<input name="username" placeholder="Username" required>
<input name="password" type="password" placeholder="Password" required>
<button>Login</button>
</form>
</div></body></html>
