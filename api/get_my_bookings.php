<?php
// api/get_my_bookings.php

// 1. Set headers
header('Content-Type: application/json');

// 2. Include Database Connection
require_once 'db.php';

// 3. Start Session
session_start();

// 4. Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized - Please log in']);
    exit;
}

try {
    $student_id = $_SESSION['user_id'];

    // 5. Prepare SQL to fetch ALL bookings for this student
    // We select id, subject, session_date, status, and total_price
    $sql = "SELECT id, subject, session_date, status, total_price 
            FROM bookings 
            WHERE student_id = ? 
            ORDER BY session_date DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([$student_id]);

    // 6. Fetch all rows as an associative array
    $bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // 7. Return success response
    echo json_encode(['success' => true, 'data' => $bookings]);

} catch (PDOException $e) {
    // 8. Handle Database Errors
    echo json_encode(['success' => false, 'message' => 'Database Error: ' . $e->getMessage()]);
}
?>