
<?php

function authenticateUser($conn) {

    $headers = getallheaders();

    $authHeader = $headers['Authorization']
        ?? $headers['authorization']
        ?? $_SERVER['HTTP_AUTHORIZATION']
        ?? '';

    if (!preg_match('/Bearer\s+(.+)/i', $authHeader, $matches)) {
        http_response_code(401);
        echo json_encode(["message" => "Unauthorized"]);
        exit;
    }

    $token = trim($matches[1]);
    $tokenHash = hash('sha256', $token);

    $stmt = $conn->prepare(
        "SELECT sessions.id AS session_id,
                users.id,
                users.name,
                users.email,
                users.role,
                users.address
         FROM sessions
         JOIN users ON sessions.user_id = users.id
         WHERE sessions.token_hash = ?
         AND sessions.expires_at > NOW()
         LIMIT 1"
    );

    $stmt->execute([$tokenHash]);

    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        http_response_code(401);
        echo json_encode(["message" => "Invalid or expired token"]);
        exit;
    }

    return $user;
}

function authenticateAdmin($conn) {

    $user = authenticateUser($conn);

    if ($user['role'] !== 'admin') {
        http_response_code(403);
        echo json_encode([
            "success" => false,
            "message" => "Admin access required"
        ]);
        exit;
    }

    return $user;
}
