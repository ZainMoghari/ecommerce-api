<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../auth/middleware.php';
require_once __DIR__ . '/response.php';
$user = authenticateUser($conn);
if ($_SERVER['REQUEST_METHOD'] !== 'DELETE') { http_response_code(405); echo json_encode(['message' => 'Method not allowed']); exit; }
$data = json_decode(file_get_contents('php://input'), true) ?? [];
$productId = $_GET['id'] ?? $data['productId'] ?? $data['product_id'] ?? 0;
if (!is_numeric($productId) || $productId <= 0 || (int)$productId != $productId) { http_response_code(422); echo json_encode(['message' => 'Invalid product ID']); exit; }
$stmt = $conn->prepare('DELETE FROM cart_items WHERE user_id = ? AND product_id = ?');
$stmt->execute([(int)$user['id'], (int)$productId]);
if ($stmt->rowCount() === 0) { http_response_code(404); echo json_encode(['message' => 'Product not found in cart']); exit; }
sendCartResponse($conn, (int)$user['id']);
