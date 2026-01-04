<?php
require_once 'db.php';
header('Content-Type: application/json');

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) {
    echo json_encode(['success' => false]);
    exit();
}

$stmt = $pdo->prepare("
    SELECT u.full_name, tp.hourly_rate, tp.rating_avg, tp.total_reviews, tp.teaching_mode
    FROM users u
    JOIN tutor_profiles tp ON u.id = tp.user_id
    WHERE u.id = ? AND u.role = 'tutor' AND u.status = 'verified'
");
$stmt->execute([$id]);
$tutor = $stmt->fetch();

echo json_encode([
    'success' => $tutor ? true : false,
 'tutor' => $tutor ?: null
]);
?>