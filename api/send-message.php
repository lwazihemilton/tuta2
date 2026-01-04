<?php
/**
 * api/send-message.php
 */
require_once 'db.php';
session_start();

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

$sender_id = (int)$_SESSION['user_id'];
$input = json_decode(file_get_contents('php://input'), true);

$receiver_id = isset($input['receiver_id']) ? (int)$input['receiver_id'] : null;
$message = isset($input['message']) ? trim($input['message']) : '';

if (!$receiver_id || empty($message)) {
    echo json_encode(['success' => false, 'message' => 'Missing data.']);
    exit();
}

try {
    // Use '?' placeholders to match your get_profile.php style
    $stmt = $pdo->prepare("INSERT INTO messages (sender_id, receiver_id, message) VALUES (?, ?, ?)");
    $stmt->execute([$sender_id, $receiver_id, $message]);

    echo json_encode(['success' => true]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'DB Error: ' . $e->getMessage()]);
}