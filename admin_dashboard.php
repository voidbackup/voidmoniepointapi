<?php
session_start();
if (empty($_SESSION['admin'])) { header('Location: admin_login.php'); exit; }

$url = getenv('DATABASE_URL');
$conn = pg_connect($url);
if (!$conn) die("DB fail");

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['activate'])) {
    $p = preg_replace('/\D/', '', $_POST['activate']);
    pg_query_params($conn, "UPDATE users SET activated = 1 WHERE phone_number = $1", [$p]);
    header('Location: admin_dashboard.php');
    exit;
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['deactivate'])) {
    $p = preg_replace('/\D/', '', $_POST['deactivate']);
    pg_query_params($conn, "UPDATE users SET activated = 0 WHERE phone_number = $1", [$p]);
    header('Location: admin_dashboard.php');
    exit;
}

$search = $_GET['q'] ?? '';
if ($search) {
    $q = '%' . preg_replace('/\D/', '', $search) . '%';
    $res = pg_query_params($conn, "SELECT * FROM users WHERE phone_number LIKE $1 ORDER BY trial_start DESC", [$q]);
} else {
    $res = pg_query($conn, "SELECT * FROM users ORDER BY trial_start DESC");
}
?>
<!DOCTYPE html>
<html><head><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Admin Dashboard</title>
<style>
body{font-family:sans-serif;background:#0b1220;color:#e6e6e6;margin:0;padding:20px}
h2{color:#f5c518}
.search{display:flex;gap:8px;margin-bottom:20px}
.search input{flex:1;padding:12px;border-radius:8px;border:1px solid #26324a;background:#111a2e;color:#fff}
.search button{padding:12px 20px;border:none;border-radius:8px;background:#f5c518;color:#000;font-weight:700;cursor:pointer}
table{width:100%;border-collapse:collapse;background:#111a2e;border-radius:12px;overflow:hidden}
th,td{padding:12px;text-align:left;border-bottom:1px solid #1e2a44}
th{color:#8aa0c8;font-weight:600;font-size:13px;text-transform:uppercase}
tr:last-child td{border-bottom:none}
.badge{padding:4px 10px;border-radius:20px;font-size:12px;font-weight:700}
.active{background:#0d3b23;color:#4ade80}
.inactive{background:#3b1d1d;color:#f87171}
button.act{padding:8px 14px;border:none;border-radius:6px;cursor:pointer;font-weight:600;margin-right:4px}
button.act.on{background:#22c55e;color:#fff}
button.act.off{background:#ef4444;color:#fff}
.logout{float:right;color:#f5c518;text-decoration:none}
</style></head><body>
<a class="logout" href="admin_logout.php">Logout</a>
<h2>Users</h2>
<form class="search" method="get">
<input name="q" placeholder="Search phone number..." value="<?=htmlspecialchars($search)?>">
<button>Search</button>
</form>
<table>
<tr><th>Phone</th><th>Registered</th><th>Status</th><th>Action</th></tr>
<?php while ($u = pg_fetch_assoc($res)): ?>
<tr>
<td><?=htmlspecialchars($u['phone_number'])?></td>
<td><?=htmlspecialchars($u['trial_start'])?></td>
<td><?=$u['activated']==1 ? '<span class="badge active">Activated</span>' : '<span class="badge inactive">Trial</span>'?></td>
<td>
<form method="post" style="display:inline">
<button name="activate" value="<?=htmlspecialchars($u['phone_number'])?>" class="act on">Activate</button>
</form>
<form method="post" style="display:inline">
<button name="deactivate" value="<?=htmlspecialchars($u['phone_number'])?>" class="act off">Revoke</button>
</form>
</td>
</tr>
<?php endwhile; ?>
</table>
</body></html>
