
<?php

require_once __DIR__ . '/../config/database.php';

$data = json_decode(file_get_contents("php://input"), true);

$name = trim($data['name'] ?? '');
$email = strtolower(trim($data['email'] ?? ''));
$address = trim($data['address'] ?? '');
$password = $data['password'] ?? '';

if (!$name || !$email || !$address || !$password) {
    http_response_code(422);
    echo json_encode(["message" => "All fields are required"]);
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(422);
    echo json_encode(["message" => "Invalid email"]);
    exit;
}

if (strlen($password) < 6) {
    http_response_code(422);
    echo json_encode(["message" => "Password must be at least 6 characters"]);
    exit;
}

$hashedPassword = password_hash($password, PASSWORD_DEFAULT);

try {
    $stmt = $conn->prepare(
        "INSERT INTO users (name, email, address, password, role)
         VALUES (?, ?, ?, ?, 'customer')"
    );

    $stmt->execute([
        $name,
        $email,
        $address,
        $hashedPassword
    ]);

    http_response_code(201);

    echo json_encode([
        "id" => (string)$conn->lastInsertId(),
        "name" => $name,
        "email" => $email,
        "role" => "customer",
        "address" => $address
    ]);

} catch (PDOException $e) {
    if ($e->getCode() == '23000') {
        http_response_code(409);
        echo json_encode(["message" => "Email already exists"]);
    } else {
        http_response_code(500);
        echo json_encode(["message" => "Registration failed"]);
    }
}
