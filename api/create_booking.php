<?php
// api/create_booking.php
require_once 'db.php';

header('Content-Type: application/json');

// 1. Start Session to get the logged-in Student ID
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    // FOR TESTING ONLY: If no session exists, hardcode ID 1 (Remove this in production!)
    // $student_id = 1; 
    
    // PRODUCTION CODE:
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized. Please log in.']);
    exit;
}

$student_id = $_SESSION['user_id'];

// 2. Get JSON Input
$data = json_decode(file_get_contents("php://input"), true);

// 3. Validate Inputs
$tutor_id = $data['tutor_id'] ?? null;
$date     = $data['date'] ?? null;
$time     = $data['time'] ?? null; // e.g., "14:00"
$topic    = $data['topic'] ?? null;

if (!$tutor_id || !$date || !$time || !$topic) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Missing required fields.']);
    exit;
}

try {
    // 4. Validate Tutor & Get Price
    // We need the hourly_rate to calculate the total_price for the booking table
    $stmt = $pdo->prepare("SELECT id, price FROM users WHERE id = ? AND role = 'tutor'");
    $stmt->execute([$tutor_id]);
    $tutor = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$tutor) {
        throw new Exception("Tutor not found.");
    }

    $price = $tutor['price'];

    // 5. Format Date string (YYYY-MM-DD HH:MM:00)
    $session_datetime = "$date $time:00";

    // 6. Check for Conflicts (Optional but recommended)
    // Check if this tutor already has a booking at this specific time
    $checkStmt = $pdo->prepare("SELECT id FROM bookings WHERE tutor_id = ? AND session_date = ? AND status != 'cancelled'");
    $checkStmt->execute([$tutor_id, $session_datetime]);
    
    if ($checkStmt->rowCount() > 0) {
        throw new Exception("This time slot has already been taken.");
    }

    // 7. Insert Booking
    $sql = "INSERT INTO bookings (student_id, tutor_id, subject, session_date, total_price, status, created_at) 
            VALUES (?, ?, ?, ?, ?, 'pending', NOW())";
    
    $insertStmt = $pdo->prepare($sql);
    $insertStmt->execute([
        $student_id,
        $tutor_id,
        $topic, // Mapping 'topic' input to 'subject' column
        $session_datetime,
        $price
    ]);

    // Get the ID of the new booking (for redirection to payment)
    $booking_id = $pdo->lastInsertId();

    // 8. Return Success
    echo json_encode([
        'success' => true,
        'booking_id' => $booking_id,
        'message' => 'Booking created successfully!'
    ]);

} catch (Exception $e) {
    // Handle Logic Errors
    http_response_code(400); // Bad Request
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
} catch (PDOException $e) {
    // Handle Database Errors
    http_response_code(500); // Server Error
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?>