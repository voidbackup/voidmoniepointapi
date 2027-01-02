<?php
header('Content-Type: application/json');

$key = $_GET['key'] ?? '';
if ($key !== 'VOID_IS_KING_2026') {
    http_response_code(403);
    echo json_encode(['error' => 'forbidden']);
    exit;
}

$conn = pg_connect(getenv('DATABASE_URL'));
if (!$conn) { die(json_encode(['error' => 'DB fail'])); }

$sql = "
CREATE TABLE IF NOT EXISTS broadcasts (
  id SERIAL PRIMARY KEY,
  title VARCHAR(200),
  body TEXT,
  active INT DEFAULT 1,
  created_at TIMESTAMP DEFAULT NOW()
);
";
$r = pg_query($conn, $sql);
echo json_encode(['done' => (bool)$r, 'error' => $r ? null : pg_last_error($conn)]);
