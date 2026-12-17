<?php
header('Content-Type: application/json');
$conn = pg_connect(getenv('DATABASE_URL'));
$res = pg_query($conn, "SELECT column_name FROM information_schema.columns WHERE table_name = 'users' ORDER BY ordinal_position");
$cols = [];
while ($r = pg_fetch_assoc($res)) $cols[] = $r['column_name'];
echo json_encode(['columns' => $cols]);
