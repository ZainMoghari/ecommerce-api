
<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/middleware.php';

$user = authenticateUser($conn);

$stmt = $conn->prepare(
    "DELETE FROM sessions WHERE id = ?"
);

$stmt->execute([$user['session_id']]);

echo json_encode([
    "success" => true,
    "message" => "Logged out successfully"
]);
