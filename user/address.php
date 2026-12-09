<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../auth/middleware.php';
$user = authenticateUser($conn);
if ($_SERVER['REQUEST_METHOD'] !== 'PUT') { http_response_code(405); echo json_encode(['message' => 'Method not allowed']); exit; }
$data = json_decode(file_get_contents('php://input'), true) ?? [];
$address = trim((string)($data['address'] ?? ''));
if ($address === '') { http_response_code(422); echo json_encode(['message' => 'Address is required']); exit; }
$stmt = $conn->prepare('UPDATE users SET address = ? WHERE id = ?');
$stmt->execute([$address, (int)$user['id']]);
$stmt = $conn->prepare('SELECT id, name, email, role, address FROM users WHERE id = ?');
$stmt->execute([(int)$user['id']]);
$row = $stmt->fetch(PDO::FETCH_ASSOC); $row['id'] = (string)$row['id'];
echo json_encode($row);
