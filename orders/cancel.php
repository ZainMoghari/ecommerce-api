<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../auth/middleware.php';
require_once __DIR__ . '/helpers.php';
$user = authenticateUser($conn);
$orderId = (int)($_GET['id'] ?? 0);
if ($orderId <= 0) { http_response_code(422); echo json_encode(['message' => 'Invalid order ID']); exit; }
$stmt = $conn->prepare("UPDATE orders SET status = 'Cancelled' WHERE id = ? AND user_id = ? AND LOWER(status) = 'pending'");
$stmt->execute([$orderId, (int)$user['id']]);
$order = fetchOrderForUser($conn, $orderId, (int)$user['id']);
if (!$order) { http_response_code(404); echo json_encode(['message' => 'Order not found']); exit; }
if (strtolower($order['status']) !== 'cancelled') { http_response_code(409); echo json_encode(['message' => 'This order can no longer be cancelled']); exit; }
echo json_encode($order);
