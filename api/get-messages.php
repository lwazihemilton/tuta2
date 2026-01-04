<?php
/**
 * api/get-messages.php
 */
require_once 'db.php';
session_start();

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    exit(json_encode(['success' => false]));
}

$my_id = (int)$_SESSION['user_id'];
$other_id = (int)$_GET['other_id'];

try {
    // Fetch all messages between the two users
    $stmt = $pdo->prepare("
        SELECT * FROM messages 
        WHERE (sender_id = :me1 AND receiver_id = :ot1) 
           OR (sender_id = :ot2 AND receiver_id = :me2) 
        ORDER BY created_at ASC
    ");
    $stmt->execute([
        'me1' => $my_id, 'ot1' => $other_id,
        'ot2' => $other_id, 'me2' => $my_id
    ]);
    
    echo json_encode(['success' => true, 'messages' => $stmt->fetchAll()]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}