<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../auth/middleware.php';
$user = authenticateAdmin($conn);
$method = $_SERVER['REQUEST_METHOD'];
$data = json_decode(file_get_contents('php://input'), true) ?? [];
$id = (int)($_GET['id'] ?? $data['id'] ?? 0);
try {
    if ($method === 'GET') {
        $stmt = $conn->query('SELECT id, title, subtitle, price, image FROM products ORDER BY id DESC');
        $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($products as &$p) { $p['id'] = (string)$p['id']; $p['price'] = (float)$p['price']; }
        unset($p);
        echo json_encode($products); exit;
    }
    if ($method === 'POST') {
        $title = trim((string)($data['title'] ?? ''));
        $subtitle = trim((string)($data['subtitle'] ?? ''));
        $price = $data['price'] ?? null;
        $image = trim((string)($data['image'] ?? ''));
        if ($title === '' || $subtitle === '' || !is_numeric($price) || (float)$price < 0) {
            http_response_code(422); echo json_encode(['message' => 'Invalid product data']); exit;
        }
        $stmt = $conn->prepare('INSERT INTO products (title, subtitle, price, image) VALUES (?, ?, ?, ?)');
        $stmt->execute([$title, $subtitle, (float)$price, $image]);
        $newId = (int)$conn->lastInsertId();
        echo json_encode(['id' => (string)$newId, 'title' => $title, 'subtitle' => $subtitle, 'price' => (float)$price, 'image' => $image]);
        exit;
    }
    if (in_array($method, ['PUT', 'PATCH'], true)) {
        if ($id <= 0) { http_response_code(422); echo json_encode(['message' => 'Product ID is required']); exit; }
        $title = trim((string)($data['title'] ?? ''));
        $subtitle = trim((string)($data['subtitle'] ?? ''));
        $price = $data['price'] ?? null;
        if ($title === '' || $subtitle === '' || !is_numeric($price) || (float)$price < 0) {
            http_response_code(422); echo json_encode(['message' => 'Invalid product data']); exit;
        }
        $existing = $conn->prepare('SELECT image FROM products WHERE id = ?');
        $existing->execute([$id]);
        $old = $existing->fetch(PDO::FETCH_ASSOC);
        if (!$old) { http_response_code(404); echo json_encode(['message' => 'Product not found']); exit; }
        $image = array_key_exists('image', $data) ? trim((string)$data['image']) : (string)$old['image'];
        $stmt = $conn->prepare('UPDATE products SET title = ?, subtitle = ?, price = ?, image = ? WHERE id = ?');
        $stmt->execute([$title, $subtitle, (float)$price, $image, $id]);
        echo json_encode(['id' => (string)$id, 'title' => $title, 'subtitle' => $subtitle, 'price' => (float)$price, 'image' => $image]);
        exit;
    }
    if ($method === 'DELETE') {
        if ($id <= 0) { http_response_code(422); echo json_encode(['message' => 'Product ID is required']); exit; }
        $stmt = $conn->prepare('DELETE FROM products WHERE id = ?'); $stmt->execute([$id]);
        if (!$stmt->rowCount()) { http_response_code(404); echo json_encode(['message' => 'Product not found']); exit; }
        echo json_encode(['success' => true, 'message' => 'Product deleted successfully']); exit;
    }
    http_response_code(405); echo json_encode(['message' => 'Method not allowed']);
} catch (PDOException $e) {
    http_response_code(500); echo json_encode(['message' => 'Database operation failed']);
}
