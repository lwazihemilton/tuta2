<?php
// api/get_tutor_profile.php?id=123
require_once 'db.php';
header('Content-Type: application/json');

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) {
    echo json_encode(["success" => false, "message" => "Invalid ID"]);
    exit();
}

$stmt = $pdo->prepare("
    SELECT u.*, tp.*, bd.*
    FROM users u
    JOIN tutor_profiles tp ON u.id = tp.user_id
    LEFT JOIN bank_details bd ON u.id = bd.user_id
    WHERE u.id = ? AND u.role = 'tutor' AND u.status = 'verified'
");
$stmt->execute([$id]);
$tutor = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$tutor) {
    echo json_encode(["success" => false, "message" => "Tutor not found"]);
    exit();
}

echo json_encode([
    "success" => true,
    "tutor" => $tutor
]);
?>