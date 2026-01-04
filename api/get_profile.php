<?php
/**
 * api/get_profile.php
 * 
 * This script retrieves profile information and statistics for a specific user.
 * It has been updated to ensure all user data is fetched from the 'users' table,
 * avoiding the "Table 'tuts_db.profiles' doesn't exist" error.
 */

require_once 'db.php';
session_start();

// Standard API Headers for 2025
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *'); // In production, replace * with your specific domain
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Access-Control-Allow-Credentials: true');

// Handle Preflight OPTIONS requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit();
}

// 1. Authentication Check
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized access. Please log in.']);
    exit();
}

$my_id = (int)$_SESSION['user_id'];
$input = json_decode(file_get_contents('php://input'), true);

// If user_id is passed in the JSON body, view that profile; otherwise, view the logged-in user's profile
$target_id = isset($input['user_id']) ? (int)$input['user_id'] : $my_id;

try {
    // 2. Fetch User Basic Info from the 'users' table
    // Ensure you do not reference a 'profiles' table here.
    $stmt = $pdo->prepare("SELECT id, full_name, role, created_at FROM users WHERE id = ?");
    $stmt->execute([$target_id]);
    $user = $stmt->fetch();

    if (!$user) {
        throw new Exception("The requested user profile does not exist in our database.");
    }

    // 3. Security: Authorization Logic
    // Prevent students from viewing private statistics of other students.
    // Students can only view their own profile or a Tutor's profile.
    if ($target_id !== $my_id) {
        if ($user['role'] !== 'tutor') {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Access denied: Student profiles are private.']);
            exit();
        }
    }

    $profileStats = [];

    // 4. Role-Based Statistics Gathering
    if ($user['role'] === 'tutor') {
        /**
         * Tutor Stats:
         * Fetches total confirmed sessions, total earnings (using 'total_price'), 
         * and the count of unique students.
         */
        $statsStmt = $pdo->prepare("
            SELECT 
                COUNT(*) as total_sessions,
                COALESCE(SUM(total_price), 0) as total_earnings, 
                COUNT(DISTINCT student_id) as total_students
            FROM bookings 
            WHERE tutor_id = ? AND status = 'confirmed'
        ");
        $statsStmt->execute([$target_id]);
        $stats = $statsStmt->fetch();

        // Calculate Average Rating from the 'reviews' table
        $ratingStmt = $pdo->prepare("SELECT COALESCE(AVG(rating), 0) FROM reviews WHERE tutor_id = ?");
        $ratingStmt->execute([$target_id]);
        $avgRating = round((float)$ratingStmt->fetchColumn(), 1);

        $profileStats = [
            'total_sessions' => (int)$stats['total_sessions'],
            'total_earnings' => (float)$stats['total_earnings'],
            'total_students' => (int)$stats['total_students'],
            'rating_avg'     => $avgRating
        ];
    } else {
        /**
         * Student Stats:
         * Fetches total bookings made by the student.
         */
        $statsStmt = $pdo->prepare("SELECT COUNT(*) as total_sessions FROM bookings WHERE student_id = ?");
        $statsStmt->execute([$target_id]);
        $stats = $statsStmt->fetch();

        $profileStats = [
            'total_sessions' => (int)$stats['total_sessions'],
            'total_earnings' => 0, // Students don't have earnings
            'rating_avg'     => 0  // Students generally don't have public ratings in this context
        ];
    }

    // 5. Success Response
    echo json_encode([
        'success' => true,
        'user' => [
            'id'        => $user['id'],
            'full_name' => $user['full_name'],
            'role'      => $user['role'],
            'joined'    => date("F Y", strtotime($user['created_at'])) // Format: e.g., "December 2025"
        ],
        'profile' => $profileStats
    ]);

} catch (PDOException $e) {
    // Catch Database-specific errors
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
} catch (Exception $e) {
    // Catch general application logic errors
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>