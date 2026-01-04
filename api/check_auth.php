<?php
// api/check_auth.php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(["authenticated" => false]);
    exit();
}

echo json_encode([
    "authenticated" => true,
    "user" => [
        "id" => $_SESSION['user_id'],
        "role" => $_SESSION['role'] ?? 'student'
    ]
]);
?>