<?php
// api/book_tutor.php
require_once 'db.php';
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(["success" => false, "message" => "Login required"]);
    exit();
}

$data = json_decode(file_get_contents('php://input'), true);
$tutorId = $data['tutor_id'] ?? 0;
$date    = $data['date'] ?? '';
$time    = $data['time'] ?? '';
$duration = $data['duration'] ?? 60;

if ($tutorId <= 0 || empty($date) || empty($time)) {
    echo json_encode(["success" => false, "message" => "Missing data"]);
    exit();
}

try {
    $stmt = $pdo->prepare("SELECT hourly_rate FROM tutor_profiles WHERE user_id = ?");
    $stmt->execute([$tutorId]);
    $rate = (float)$stmt->fetchColumn();

    $total = ($rate / 60) * $duration;

    $stmt = $pdo->prepare("
        INSERT INTO bookings (student_id, tutor_id, session_date, start_time, duration_mins, total_price, status)
        VALUES (?, ?, ?, ?, ?, ?, 'pending')
    ");
    $stmt->execute([$_SESSION['user_id'], $tutorId, $date, $time, $duration, $total]);

    echo json_encode(["success" => true, "message" => "Booking request sent!"]);
} catch (Exception $e) {
    echo json_encode(["success" => false, "message" => "Booking failed"]);
}
?>