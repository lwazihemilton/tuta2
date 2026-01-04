<?php
// api/tutor_online.php
header('Content-Type: application/json');
require_once 'db.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    exit;
}

$data = json_decode(file_get_contents("php://input"), true);
$is_online = $data['online'] ? 1 : 0;
$tutor_id = $_SESSION['user_id'];

try {
    $stmt = $pdo->prepare("UPDATE users SET is_online = ? WHERE id = ?");
    $success = $stmt->execute([$is_online, $tutor_id]);

    echo json_encode(['success' => $success]);
} catch (Exception $e) {
    echo json_encode(['success' => false]);
}
?>