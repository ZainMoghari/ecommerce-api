<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../auth/middleware.php';
require_once __DIR__ . '/helpers.php';
$user = authenticateUser($conn);
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); echo json_encode(['message' => 'Method not allowed']); exit; }
try {
    $stmt = $conn->prepare('SELECT p.title, p.price, ci.quantity FROM cart_items ci JOIN products p ON ci.product_id = p.id WHERE ci.user_id = ?');
    $stmt->execute([(int)$user['id']]);
    $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
    if (!$items) { http_response_code(400); echo json_encode(['message' => 'Cart is empty']); exit; }
    $total = 0.0;
    foreach ($items as $item) $total += (float)$item['price'] * (int)$item['quantity'];
    $conn->beginTransaction();
    $stmt = $conn->prepare('INSERT INTO orders (user_id, email, total, status) VALUES (?, ?, ?, ?)');
    $stmt->execute([(int)$user['id'], $user['email'], $total, 'Pending']);
    $orderId = (int)$conn->lastInsertId();
    $insertItem = $conn->prepare('INSERT INTO order_items (order_id, name, quantity) VALUES (?, ?, ?)');
    foreach ($items as $item) $insertItem->execute([$orderId, $item['title'], (int)$item['quantity']]);
    $clear = $conn->prepare('DELETE FROM cart_items WHERE user_id = ?');
    $clear->execute([(int)$user['id']]);
    $conn->commit();
    echo json_encode(fetchOrderForUser($conn, $orderId, (int)$user['id']));
} catch (Throwable $e) {
    if ($conn->inTransaction()) $conn->rollBack();
    http_response_code(500); echo json_encode(['message' => 'Failed to create order']);
}
