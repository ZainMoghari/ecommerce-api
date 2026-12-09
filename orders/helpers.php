<?php
function fetchOrderForUser(PDO $conn, int $orderId, ?int $userId = null): ?array {
    $sql = 'SELECT id, email, total, status FROM orders WHERE id = ?';
    $params = [$orderId];
    if ($userId !== null) { $sql .= ' AND user_id = ?'; $params[] = $userId; }
    $stmt = $conn->prepare($sql); $stmt->execute($params);
    $order = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$order) return null;
    $itemsStmt = $conn->prepare('SELECT name, quantity FROM order_items WHERE order_id = ?');
    $itemsStmt->execute([$orderId]);
    $items = $itemsStmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($items as &$item) $item['quantity'] = (int)$item['quantity'];
    unset($item);
    $status = (string)$order['status'];
    return [
        'id' => (string)$order['id'],
        'email' => $order['email'],
        'items' => $items,
        'total' => (float)$order['total'],
        'status' => $status,
        'canCancel' => in_array(strtolower($status), ['pending'], true)
    ];
}
