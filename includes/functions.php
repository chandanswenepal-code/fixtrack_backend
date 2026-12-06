<?php

function response($success, $message, $data = null) {

    header("Content-Type: application/json");

    echo json_encode([
        "success" => $success,
        "message" => $message,
        "data" => $data
    ]);

    exit;
}


// Get JSON request body
function getInput() {

    $input = json_decode(file_get_contents("php://input"), true);

    return $input ?? [];
}


// Verify API token
function requireLogin($pdo, $role = null) {

    $headers = getallheaders();

    $authorization = $headers["X-Authorization"]
        ?? $headers["x-authorization"]
        ?? $_SERVER["HTTP_X_AUTHORIZATION"]
        ?? "";

    if (!preg_match('/^Bearer\s+(.+)$/i', $authorization, $matches)) {
        response(false, "Authorization token is missing.");
    }

    $apiToken = trim($matches[1]);

    $stmt = $pdo->prepare(
        "SELECT * FROM users
         WHERE apiToken = ? AND is_active = 1"
    );

    $stmt->execute([$apiToken]);

    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        response(false, "Invalid or expired API token.");
    }

    if ($role !== null && $user["role"] !== $role) {
        response(false, "Access denied.");
    }

    return $user;
}
