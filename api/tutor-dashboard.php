<?php
// api/tutor_dashboard.php

require_once 'db.php';
session_start();

// 1. DYNAMIC CORS SETUP (Fixes the Session/Cookie issue)
// We allow the specific origin that called the API, rather than '*'
if (isset($_SERVER['HTTP_ORIGIN'])) {
    header("Access-Control-Allow-Origin: {$_SERVER['HTTP_ORIGIN']}");
    header('Access-Control-Allow-Credentials: true');
    header('Access-Control-Max-Age: 86400'); // Cache for 1 day
}

header("Content-Type: application/json");
header("Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With");

// 2. Preflight Request Handling
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// 3. SECURITY: Get User ID from Session
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode([
        "success" => false, 
        "message" => "Unauthorized. Please log in."
    ]);
    exit();
}

$user_id = $_SESSION['user_id'];

try {
    // === 4. Verify this is a real tutor ===
    // We select status to show it, but we DO NOT block inactive users here.
    $stmt = $pdo->prepare("SELECT id, full_name, status FROM users WHERE id = ? AND role = 'tutor'");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        http_response_code(403);
        echo json_encode([
            "success" => false,
            "message" => "Access denied. User is not a recognized tutor."
        ]);
        exit();
    }

    // === 5. Gather Stats ===
    $stats = [
        'monthly_earnings'   => 0,
        'rating_avg'         => 0.0,
        'total_students'     => 0,
        'pending_requests'   => 0,
        'completed_sessions' => 0,
        'is_online_now'      => true
    ];

    // A. Monthly Earnings (Confirmed bookings this month)
    $stmt = $pdo->prepare("
        SELECT COALESCE(SUM(total_price), 0)
        FROM bookings 
        WHERE tutor_id = ? 
          AND status = 'confirmed'
          AND MONTH(session_date) = MONTH(CURRENT_DATE())
          AND YEAR(session_date) = YEAR(CURRENT_DATE())
    ");
    $stmt->execute([$user_id]);
    $stats['monthly_earnings'] = (int)$stmt->fetchColumn();

    // B. Average Rating
    $stmt = $pdo->prepare("SELECT COALESCE(AVG(rating), 0) FROM reviews WHERE tutor_id = ?");
    $stmt->execute([$user_id]);
    $stats['rating_avg'] = round((float)$stmt->fetchColumn(), 1);

    // C. Total Unique Students
    $stmt = $pdo->prepare("
        SELECT COUNT(DISTINCT student_id) 
        FROM bookings 
        WHERE tutor_id = ? AND status = 'confirmed'
    ");
    $stmt->execute([$user_id]);
    $stats['total_students'] = (int)$stmt->fetchColumn();

    // D. Pending Booking Requests
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE tutor_id = ? AND status = 'pending'");
    $stmt->execute([$user_id]);
    $stats['pending_requests'] = (int)$stmt->fetchColumn();

    // E. Completed Sessions
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE tutor_id = ? AND status = 'confirmed'");
    $stmt->execute([$user_id]);
    $stats['completed_sessions'] = (int)$stmt->fetchColumn();

    // === 6. Return JSON ===
    echo json_encode([
        "success" => true,
        "message" => "Dashboard loaded successfully",
        "user"    => [
            "full_name" => $user['full_name'],
            "status"    => $user['status'] // Frontend can decide to show a warning if pending/banned
        ],
        "stats"   => $stats
    ]);

} catch (Exception $e) {
    error_log("tutor_dashboard.php error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        "success" => false,
        "message" => "Server error. Please try again later."
    ]);
}
?>