<?php require_once 'db.php';
header('Content-Type: application/json');
$stmt = $pdo->query("
    SELECT u.id AS user_id, u.full_name, u.email, u.phone, u.created_at,
           tp.subjects, tp.hourly_rate
    FROM users u
    JOIN tutor_profiles tp ON u.id = tp.user_id
    WHERE u.role = 'tutor' AND u.status = 'pending'
    ORDER BY u.created_at DESC
");
echo json_encode($stmt->fetchAll());
?>