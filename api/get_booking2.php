<?php
// api/get_bookings.php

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
    // We assume the logged-in user is the TUTOR for this page
    $tutor_id = $_SESSION['user_id'];

    // 5. Prepare SQL to fetch bookings
    // We join 'users' to get the student_name because the HTML needs to display who the class is with.
    // We assume your table now uses 'subject' and 'session_date' based on your snippet.
    $sql = "
        SELECT 
            b.id, 
            b.subject, 
            b.session_date, 
            b.status, 
            COALESCE(u.full_name, 'Guest') as student_name
        FROM bookings b
        LEFT JOIN users u ON b.student_id = u.id
        WHERE b.tutor_id = ? 
        AND b.status = 'confirmed'
        ORDER BY b.session_date ASC
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([$tutor_id]);

    // 6. Fetch all rows
    $bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // 7. Return success response
    echo json_encode(['success' => true, 'data' => $bookings]);

} catch (PDOException $e) {
    // 8. Handle Database Errors
    echo json_encode(['success' => false, 'message' => 'Database Error: ' . $e->getMessage()]);
}
?>