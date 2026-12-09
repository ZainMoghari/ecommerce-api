<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../auth/middleware.php';
require_once __DIR__ . '/../orders/helpers.php';
$user = authenticateAdmin($conn);
$method = $_SERVER['REQUEST_METHOD'];
$data = json_decode(file_get_contents('php://input'), true) ?? [];
try {
    if ($method === 'GET') {
        $stmt = $conn->query('SELECT id FROM orders ORDER BY id DESC');
        $orders = [];
        foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $id) {
            $order = fetchOrderForUser($conn, (int)$id);
            if ($order) $orders[] = $order;
        }
        echo json_encode($orders); exit;
    }
    if (in_array($method, ['PUT', 'PATCH'], true)) {
        $orderId = (int)($_GET['id'] ?? $data['order_id'] ?? $data['id'] ?? 0);
        $status = trim((string)($data['status'] ?? ''));
        $allowed = ['Pending', 'Processing', 'Completed', 'Shipped', 'Delivered', 'Cancelled'];
        if ($orderId <= 0 || !in_array($status, $allowed, true)) {
            http_response_code(422); echo json_encode(['message' => 'Invalid order ID or status']); exit;
        }
        $check = $conn->prepare('SELECT id FROM orders WHERE id = ?'); $check->execute([$orderId]);
        if (!$check->fetch()) { http_response_code(404); echo json_encode(['message' => 'Order not found']); exit; }
        $stmt = $conn->prepare('UPDATE orders SET status = ? WHERE id = ?'); $stmt->execute([$status, $orderId]);
        echo json_encode(fetchOrderForUser($conn, $orderId)); exit;
    }
    http_response_code(405); echo json_encode(['message' => 'Method not allowed']);
} catch (PDOException $e) {
    http_response_code(500); echo json_encode(['message' => 'Failed to process orders']);
}
