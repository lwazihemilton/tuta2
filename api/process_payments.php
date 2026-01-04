<?php
// api/process_payment.php
require_once 'db.php';
session_start();

header('Content-Type: application/json');

// 1. Authentication check
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized - Please log in']);
    exit;
}

// 2. Get and validate input
$data = json_decode(file_get_contents("php://input"), true);
$booking_id = $data['booking_id'] ?? null;
$method = $data['method'] ?? 'Unknown';

if (!$booking_id || !is_numeric($booking_id)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid or missing booking ID']);
    exit;
}

try {
    // 3. Optional: Check current status before updating (prevent double payment)
    $checkSql = "SELECT status FROM bookings WHERE id = ? AND student_id = ?";
    $checkStmt = $pdo->prepare($checkSql);
    $checkStmt->execute([$booking_id, $_SESSION['user_id']]);
    $booking = $checkStmt->fetch(PDO::FETCH_ASSOC);

    if (!$booking) {
        echo json_encode(['success' => false, 'message' => 'Booking not found or does not belong to you']);
        exit;
    }

    if (in_array($booking['status'], ['paid', 'completed'])) {
        echo json_encode(['success' => false, 'message' => 'This booking has already been paid']);
        exit;
    }

    // 4. In a real app: Here you would call the payment gateway API
    //    (PayFast, Yoco, Peach Payments, etc.) and verify the transaction
    //    For simulation/demo: we assume payment succeeded

    // 5. Update booking to 'paid'
    $updateSql = "UPDATE bookings 
                  SET status = 'paid',
                      payment_method = :method,
                      paid_at = NOW()
                  WHERE id = :id AND student_id = :student_id";

    $stmt = $pdo->prepare($updateSql);
    $stmt->execute([
        ':method'     => $method,
        ':id'         => $booking_id,
        ':student_id' => $_SESSION['user_id']
    ]);

    if ($stmt->rowCount() > 0) {
        echo json_encode([
            'success' => true,
            'message' => 'Payment processed successfully. Booking confirmed & paid.'
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Failed to update booking (may already be processed)'
        ]);
    }

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Database error occurred',
        'error'   => $e->getMessage()  // remove in production!
    ]);
}
?>