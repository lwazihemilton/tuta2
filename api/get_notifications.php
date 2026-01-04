<?php
// api/get_notifications.php
header('Content-Type: application/json');
require_once 'db.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$user_id = $_SESSION['user_id'];

try {
    // 1. Fetch notifications
    $stmt = $pdo->prepare("SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 10");
    $stmt->execute([$user_id]);
    $notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // 2. Count unread
    $stmtCount = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
    $stmtCount->execute([$user_id]);
    $unread_count = $stmtCount->fetchColumn();

    echo json_encode([
        'success' => true,
        'data' => $notifications,
        'unread_count' => $unread_count
    ]);

    // Optional: Mark all as read immediately after fetching (or you can do this via a separate API call on click)
    // $update = $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ?");
    // $update->execute([$user_id]);

} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>