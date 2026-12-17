<?php
$phone = $_POST['phone'] ?? '';
$phone = preg_replace('/\D/', '', $phone);

$conn = new mysqli(getenv('DB_HOST'), getenv('DB_USER'), getenv('DB_PASS'), getenv('DB_NAME'), (int)(getenv('DB_PORT') ?: 5432));
$stmt = $conn->prepare("UPDATE users SET activated = 1 WHERE phone_number = ?");
$stmt->bind_param('s', $phone);
$stmt->execute();
echo "Activated: $phone";
