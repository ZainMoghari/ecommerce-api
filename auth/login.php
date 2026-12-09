
<?php

require_once __DIR__ . '/../config/database.php';

$data = json_decode(file_get_contents("php://input"), true);

$email = strtolower(trim($data['email'] ?? ''));
$password = $data['password'] ?? '';

if (!$email || !$password) {
    http_response_code(422);
    echo json_encode(["message" => "Email and password are required"]);
    exit;
}

// Find user
$stmt = $conn->prepare(
    "SELECT id, name, email, password, role, address
     FROM users WHERE email = ?"
);

$stmt->execute([$email]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user || !password_verify($password, $user['password'])) {
    http_response_code(401);
    echo json_encode(["message" => "Invalid email or password"]);
    exit;
}

// Generate secure token
$token = bin2hex(random_bytes(32));
$tokenHash = hash('sha256', $token);

$expiresAt = date('Y-m-d H:i:s', time() + (30 * 24 * 60 * 60));

// Save session
$stmt = $conn->prepare(
    "INSERT INTO sessions (user_id, token_hash, expires_at)
     VALUES (?, ?, ?)"
);

$stmt->execute([
    $user['id'],
    $tokenHash,
    $expiresAt
]);

unset($user['password']);

// Return response
echo json_encode([
    "token" => $token,
    "user" => [
        "id" => (string)$user['id'],
        "name" => $user['name'],
        "email" => $user['email'],
        "role" => $user['role'],
        "address" => $user['address']
    ]
]);

