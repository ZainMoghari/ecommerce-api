<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../auth/middleware.php';
require_once __DIR__ . '/helpers.php';
$user = authenticateUser($conn);
if ($_SERVER['REQUEST_METHOD'] !== 'GET') { http_response_code(405); echo json_encode(['message' => 'Method not allowed']); exit; }
$stmt = $conn->prepare('SELECT id FROM orders WHERE user_id = ? ORDER BY id DESC');
$stmt->execute([(int)$user['id']]);
$orders = [];
foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $id) $orders[] = fetchOrderForUser($conn, (int)$id, (int)$user['id']);
echo json_encode($orders);
