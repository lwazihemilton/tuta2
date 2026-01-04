<?php
// api/get_requests.php

// 1. Headers
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *'); // In production, replace * with your domain
header('Access-Control-Allow-Credentials: true');
header('Access-Control-Allow-Methods: POST, OPTIONS');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

session_start();
require_once 'db.php';

// 2. Auth Check
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$tutor_id = $_SESSION['user_id'];

try {
    // 3. Fetch Requests
    // We join the 'users' table to get the student's name based on student_id
    // We only fetch 'pending' requests
    $stmt = $pdo->prepare("
        SELECT 
            b.id, 
            b.subject, 
            b.total_price, 
            b.session_date, 
            u.full_name AS student_name 
        FROM bookings b
        JOIN users u ON b.student_id = u.id
        WHERE b.tutor_id = ? 
        AND b.status = 'pending'
        ORDER BY b.session_date ASC
    ");

    $stmt->execute([$tutor_id]);
    $requests = $stmt->fetchAll();

    // 4. Return Data
    echo json_encode([
        'success' => true, 
        'requests' => $requests
    ]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?>