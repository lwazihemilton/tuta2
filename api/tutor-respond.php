<?php
// api/tutor_dashboard.php
header('Content-Type: application/json');
require_once 'db.php';
session_start();

// 1. Check Auth
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$tutor_id = $_SESSION['user_id'];

try {
    // 2. Get Tutor Profile Info (Name, Status, Online Mode)
    $stmt = $pdo->prepare("SELECT full_name, status, is_online FROM users WHERE id = ?");
    $stmt->execute([$tutor_id]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        echo json_encode(['success' => false, 'message' => 'User not found']);
        exit;
    }

    // 3. Calculate Monthly Earnings (Confirmed bookings in current month)
    $sqlEarnings = "SELECT COALESCE(SUM(total_price), 0) as total 
                    FROM bookings 
                    WHERE tutor_id = ? 
                    AND status = 'confirmed' 
                    AND MONTH(session_date) = MONTH(CURRENT_DATE())
                    AND YEAR(session_date) = YEAR(CURRENT_DATE())";
    $stmt = $pdo->prepare($sqlEarnings);
    $stmt->execute([$tutor_id]);
    $earnings = $stmt->fetchColumn();

    // 4. Count Total Unique Students
    $sqlStudents = "SELECT COUNT(DISTINCT student_id) FROM bookings WHERE tutor_id = ? AND status = 'confirmed'";
    $stmt = $pdo->prepare($sqlStudents);
    $stmt->execute([$tutor_id]);
    $total_students = $stmt->fetchColumn();

    // 5. Count Pending Requests
    $sqlPending = "SELECT COUNT(*) FROM bookings WHERE tutor_id = ? AND status = 'pending'";
    $stmt = $pdo->prepare($sqlPending);
    $stmt->execute([$tutor_id]);
    $pending_requests = $stmt->fetchColumn();

    // 6. Get Rating (Mocked if no table, or real query)
    // For now, we return 5.0 or a random number if you don't have reviews yet
    // To make it real: SELECT AVG(rating) FROM reviews WHERE tutor_id = ?
    $rating = 5.0; 

    // 7. Send Response
    echo json_encode([
        'success' => true,
        'user' => [
            'full_name' => $user['full_name'],
            'status' => $user['status'] // 'approved' or 'pending'
        ],
        'stats' => [
            'monthly_earnings' => $earnings,
            'rating_avg' => $rating,
            'total_students' => $total_students,
            'pending_requests' => $pending_requests,
            'is_online_now' => (bool)$user['is_online']
        ]
    ]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>
