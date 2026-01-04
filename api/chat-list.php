<?php
/**
 * api/chat-list.php
 */
require_once 'db.php';
session_start();

// Standard API Headers for 2026
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *'); 
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Access-Control-Allow-Credentials: true');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit();
}

// 1. Authentication Check
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized. Please log in.']);
    exit();
}

$my_id = (int)$_SESSION['user_id'];

try {
    /**
     * FIX: We use :id1 through :id5 because PDO with EMULATE_PREPARES => false 
     * does not allow reusing the same named placeholder in one query.
     */
    $sql = "SELECT 
                u.id AS other_user_id, 
                u.full_name, 
                u.role,
                m.message AS last_message, 
                m.created_at AS message_time
            FROM messages m
            INNER JOIN users u ON (
                (u.id = m.sender_id AND m.receiver_id = :id1) OR 
                (u.id = m.receiver_id AND m.sender_id = :id2)
            )
            WHERE m.id IN (
                SELECT MAX(id) 
                FROM messages 
                WHERE sender_id = :id3 OR receiver_id = :id4 
                GROUP BY LEAST(sender_id, receiver_id), GREATEST(sender_id, receiver_id)
            )
            AND u.id != :id5
            ORDER BY m.created_at DESC";

    $stmt = $pdo->prepare($sql);
    
    // Bind the session ID to all 5 unique placeholders
    $stmt->execute([
        'id1' => $my_id,
        'id2' => $my_id,
        'id3' => $my_id,
        'id4' => $my_id,
        'id5' => $my_id
    ]);
    
    $chats = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Format the time for the UI
    foreach ($chats as &$chat) {
        $chat['formatted_time'] = date("d M, H:i", strtotime($chat['message_time']));
    }

    echo json_encode([
        'success' => true,
        'chats' => $chats
    ]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?>