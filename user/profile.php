<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../auth/middleware.php';
$user = authenticateUser($conn);
$stmt = $conn->prepare('SELECT id, name, email, role, address FROM users WHERE id = ?');
$stmt->execute([(int)$user['id']]);
$row = $stmt->fetch(PDO::FETCH_ASSOC);
$row['id'] = (string)$row['id'];
echo json_encode($row);
