<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../auth/middleware.php';
require_once __DIR__ . '/response.php';
$user = authenticateUser($conn);
if ($_SERVER['REQUEST_METHOD'] !== 'PUT') { http_response_code(405); echo json_encode(['message' => 'Method not allowed']); exit; }
$data = json_decode(file_get_contents('php://input'), true) ?? [];
$productId = $_GET['id'] ?? $data['productId'] ?? $data['product_id'] ?? 0;
$quantity = $data['quantity'] ?? 0;
if (!is_numeric($productId) || !is_numeric($quantity) || $productId <= 0 || $quantity <= 0 || (int)$productId != $productId || (int)$quantity != $quantity) {
    http_response_code(422); echo json_encode(['message' => 'Invalid product or quantity']); exit;
}
$stmt = $conn->prepare('UPDATE cart_items SET quantity = ? WHERE user_id = ? AND product_id = ?');
$stmt->execute([(int)$quantity, (int)$user['id'], (int)$productId]);
$check = $conn->prepare('SELECT product_id FROM cart_items WHERE user_id = ? AND product_id = ?');
$check->execute([(int)$user['id'], (int)$productId]);
if (!$check->fetch()) { http_response_code(404); echo json_encode(['message' => 'Product not found in cart']); exit; }
sendCartResponse($conn, (int)$user['id']);
