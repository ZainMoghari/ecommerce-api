<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../auth/middleware.php';
require_once __DIR__ . '/response.php';
$user = authenticateUser($conn);
if ($_SERVER['REQUEST_METHOD'] !== 'DELETE') { http_response_code(405); echo json_encode(['message' => 'Method not allowed']); exit; }
$stmt = $conn->prepare('DELETE FROM cart_items WHERE user_id = ?');
$stmt->execute([(int)$user['id']]);
sendCartResponse($conn, (int)$user['id']);
