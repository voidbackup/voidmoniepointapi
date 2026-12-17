<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

$phone = $_POST['phoneNumber'] ?? ($_GET['phoneNumber'] ?? '');
$phone = preg_replace('/\D/', '', $phone);
if (empty($phone)) { echo json_encode(['success'=>false,'msg'=>'missing phone']); exit; }

$url = getenv('DATABASE_URL');
$conn = pg_connect($url);
if (!$conn) { echo json_encode(['success'=>false,'msg'=>'db fail']); exit; }

pg_query_params($conn,
  "INSERT INTO users (phone_number) VALUES ($1) ON CONFLICT (phone_number) DO NOTHING",
  [$phone]);

echo json_encode(['success'=>true]);
