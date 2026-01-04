<?php require_once 'db.php';
header('Content-Type: application/json');
echo json_encode([
    "totalStudents" => $pdo->query("SELECT COUNT(*) FROM users WHERE role='student'")->fetchColumn(),
    "activeTutors" => $pdo->query("SELECT COUNT(*) FROM users WHERE role='tutor' AND status='verified'")->fetchColumn(),
    "pendingTutors" => $pdo->query("SELECT COUNT(*) FROM users WHERE role='tutor' AND status='pending'")->fetchColumn(),
    "monthlyEarnings" => 0 // you can calculate real earnings later
]);
?>