
<?php

header("Content-Type: application/json");

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../auth/middleware.php';

$user = authenticateAdmin($conn);

try {

    // Total products
    $products = $conn->query(
        "SELECT COUNT(*) FROM products"
    )->fetchColumn();

    // Total customers (excluding admins)
    $customers = $conn->query(
        "SELECT COUNT(*) FROM users WHERE role = 'customer'"
    )->fetchColumn();

    // Total orders
    $orders = $conn->query(
        "SELECT COUNT(*) FROM orders"
    )->fetchColumn();

    // Total sales (excluding cancelled orders)
    $sales = $conn->query(
        "SELECT COALESCE(SUM(total), 0)
         FROM orders
         WHERE LOWER(status) != 'cancelled'"
    )->fetchColumn();

    echo json_encode([
        "success" => true,
        "dashboard" => [
            "total_products" => (int)$products,
            "total_customers" => (int)$customers,
            "total_orders" => (int)$orders,
            "total_sales" => (float)$sales
        ]
    ]);

} catch (PDOException $e) {

    http_response_code(500);

    echo json_encode([
        "message" => "Failed to load dashboard"
    ]);
}
