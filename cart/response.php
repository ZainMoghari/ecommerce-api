<?php
function sendCartResponse(PDO $conn, int $userId): void {
    $stmt = $conn->prepare(
        "SELECT p.id, p.title, p.subtitle, p.price, p.image, ci.quantity
         FROM cart_items ci
         JOIN products p ON p.id = ci.product_id
         WHERE ci.user_id = ? ORDER BY p.id DESC"
    );
    $stmt->execute([$userId]);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $items = [];
    $totalItems = 0;
    $total = 0.0;
    foreach ($rows as $row) {
        $quantity = (int)$row['quantity'];
        $price = (float)$row['price'];
        $totalItems += $quantity;
        $total += $price * $quantity;
        $items[] = [
            'product' => [
                'id' => (string)$row['id'],
                'title' => $row['title'],
                'subtitle' => $row['subtitle'],
                'price' => $price,
                'image' => $row['image']
            ],
            'quantity' => $quantity
        ];
    }
    echo json_encode(['items' => $items, 'totalItems' => $totalItems, 'total' => $total]);
}
