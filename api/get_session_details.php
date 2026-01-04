<?php
// api/get_session_details.php
header('Content-Type: application/json');
require_once 'db.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$roomParam = $_GET['room'] ?? '';

// Check if this is a Database Booking (format starts with "session_")
if (strpos($roomParam, 'session_') === 0) {
    $bookingId = str_replace('session_', '', $roomParam);
    $tutorId = $_SESSION['user_id'];
    
    try {
        // Fetch booking details
        // Note: We use 'subject_topic' or 'subject' depending on your DB column name.
        // If your column is named 'subject', change 'b.subject_topic' to 'b.subject' below.
        $stmt = $pdo->prepare("
            SELECT 
                b.id, 
                b.subject_topic, 
                b.session_notes, 
                COALESCE(u.full_name, b.student_email, 'Guest') as student_name
            FROM bookings b
            LEFT JOIN users u ON b.student_id = u.id
            WHERE b.id = ? AND b.tutor_id = ?
        ");
        $stmt->execute([$bookingId, $tutorId]);
        $session = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($session) {
            echo json_encode(['success' => true, 'type' => 'booked', 'data' => $session]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Session not found']);
        }
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
} else {
    // It is an Instant Session (Random Code)
    echo json_encode([
        'success' => true, 
        'type' => 'instant', 
        'data' => [
            'student_name' => 'Guest Student',
            'subject_topic' => 'Instant Session',
            'session_notes' => ''
        ]
    ]);
}
?>