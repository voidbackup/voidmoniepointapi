<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
echo json_encode(['status' => 'success', 'success' => true, 'message' => 'Logged out']);
