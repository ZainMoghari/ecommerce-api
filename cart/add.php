<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../auth/middleware.php';
require_once __DIR__ . '/response.php';
$user = authenticateUser($conn);
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405); echo json_encode(['message' => 'Method not allowed']); exit;
}
$data = json_decode(file_get_contents('php://input'), true) ?? [];
$productId = $data['productId'] ?? $data['product_id'] ?? 0;
$quantity = $data['quantity'] ?? 1;
if (!is_numeric($productId) || !is_numeric($quantity) || $productId <= 0 || $quantity <= 0 || (int)$productId != $productId || (int)$quantity != $quantity) {
    http_response_code(422); echo json_encode(['message' => 'Invalid product or quantity']); exit;
}
$check = $conn->prepare('SELECT id FROM products WHERE id = ?');
$check->execute([(int)$productId]);
if (!$check->fetch()) { http_response_code(404); echo json_encode(['message' => 'Product not found']); exit; }
$stmt = $conn->prepare('SELECT quantity FROM cart_items WHERE user_id = ? AND product_id = ?');
$stmt->execute([(int)$user['id'], (int)$productId]);
if ($stmt->fetch()) {
    $stmt = $conn->prepare('UPDATE cart_items SET quantity = quantity + ? WHERE user_id = ? AND product_id = ?');
    $stmt->execute([(int)$quantity, (int)$user['id'], (int)$productId]);
} else {
    $stmt = $conn->prepare('INSERT INTO cart_items (user_id, product_id, quantity) VALUES (?, ?, ?)');
    $stmt->execute([(int)$user['id'], (int)$productId, (int)$quantity]);
}
sendCartResponse($conn, (int)$user['id']);
