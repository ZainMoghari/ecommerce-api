<?php
require_once __DIR__ . '/../config/database.php';
if ($_SERVER['REQUEST_METHOD'] !== 'GET') { http_response_code(405); echo json_encode(['message' => 'Method not allowed']); exit; }
try {
    $search = trim((string)($_GET['search'] ?? ''));
    if ($search !== '') {
        $stmt = $conn->prepare('SELECT id, title, subtitle, price, image FROM products WHERE title LIKE ? OR subtitle LIKE ? ORDER BY id DESC');
        $term = '%' . $search . '%'; $stmt->execute([$term, $term]);
    } else {
        $stmt = $conn->query('SELECT id, title, subtitle, price, image FROM products ORDER BY id DESC');
    }
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($products as &$product) { $product['id'] = (string)$product['id']; $product['price'] = (float)$product['price']; }
    unset($product);
    echo json_encode($products);
} catch (PDOException $e) { http_response_code(500); echo json_encode(['message' => 'Failed to load products']); }
