<?php
// api/update_booking.php
header('Content-Type: application/json');

// 1. Include Database
require_once 'db.php';
session_start();

// 2. Check Auth (Must be logged in)
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$tutor_id = $_SESSION['user_id'];

// 3. Get JSON Input
$input = json_decode(file_get_contents('php://input'), true);

$booking_id = $input['booking_id'] ?? null;
$status     = $input['status'] ?? null;

// 4. Validate Input
if (!$booking_id || !$status) {
    echo json_encode(['success' => false, 'message' => 'Missing required fields']);
    exit;
}

// Validate status is one of the allowed actions
// Note: In your JS you sent 'confirmed' or 'cancelled'. 
// If you want the student to Pay first, you might want to change 'confirmed' to 'accepted' here.
$allowed_statuses = ['confirmed', 'accepted', 'cancelled', 'rejected'];
if (!in_array($status, $allowed_statuses)) {
    echo json_encode(['success' => false, 'message' => 'Invalid status']);
    exit;
}

try {
    $pdo->beginTransaction();

    // 5. Verify the booking belongs to this Tutor and Update it
    // We check `tutor_id` to ensure one tutor can't update another's booking
    $sql = "UPDATE bookings 
            SET status = ? 
            WHERE id = ? AND tutor_id = ?";
    
    $stmt = $pdo->prepare($sql);
    $result = $stmt->execute([$status, $booking_id, $tutor_id]);

    if ($stmt->rowCount() === 0) {
        $pdo->rollBack();
        echo json_encode(['success' => false, 'message' => 'Booking not found or access denied']);
        exit;
    }

    // 6. Send Notification to the Student
    // First, find out who the student is
    $stmtGet = $pdo->prepare("SELECT student_id, subject, session_date FROM bookings WHERE id = ?");
    $stmtGet->execute([$booking_id]);
    $bookingData = $stmtGet->fetch(PDO::FETCH_ASSOC);

    if ($bookingData) {
        $student_id = $bookingData['student_id'];
        $subject    = $bookingData['subject'];
        
        // Craft the message
        $notifType = ($status === 'confirmed' || $status === 'accepted') ? 'success' : 'warning';
        $message   = "Your booking for '$subject' has been " . strtoupper($status) . ".";

        // Insert into notifications table
        $stmtNotif = $pdo->prepare("INSERT INTO notifications (user_id, message, type) VALUES (?, ?, ?)");
        $stmtNotif->execute([$student_id, $message, $notifType]);
    }

    $pdo->commit();
    echo json_encode(['success' => true, 'message' => 'Booking updated successfully']);

} catch (PDOException $e) {
    $pdo->rollBack();
    echo json_encode(['success' => false, 'message' => 'Database Error: ' . $e->getMessage()]);
}
?>