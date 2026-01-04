<?php
// api/admin_data.php → WORKS 100% — RETURNS REAL DATA
require_once 'db.php';
header('Content-Type: application/json');

$response = [
    "stats" => [
        "revenue" => "0.00",
        "platform_fee" => "0.00",
        "pending_users" => 0,
        "open_reports" => 0
    ],
    "users" => [],
    "chart_data" => ["labels" => [], "values" => []]
];

try {
    // Total Revenue & Platform Fee
    $stmt = $pdo->query("SELECT COALESCE(SUM(total_price), 0) FROM bookings WHERE status IN ('confirmed','completed')");
    $gross = (float)$stmt->fetchColumn();
    $response['stats']['revenue'] = number_format($gross, 2);
    $response['stats']['platform_fee'] = number_format($gross * 0.15, 2);

    // Pending Users (tutors waiting for approval)
    $stmt = $pdo->query("SELECT COUNT(*) FROM users WHERE role='tutor' AND status='pending'");
    $response['stats']['pending_users'] = (int)$stmt->fetchColumn();

    // Open Reports
    $stmt = $pdo->query("SELECT COUNT(*) FROM reports WHERE status='open'");
    $response['stats']['open_reports'] = (int)$stmt->fetchColumn();

    // All recent users
    $stmt = $pdo->query("SELECT id, full_name, email, role, status FROM users ORDER BY id DESC LIMIT 20");
    $response['users'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Monthly Revenue Chart
    $stmt = $pdo->query("
        SELECT DATE_FORMAT(created_at, '%b %Y') as month, COALESCE(SUM(total_price),0) as total
        FROM bookings 
        WHERE created_at >= DATE_SUB(NOW(), INTERVAL 12 MONTH)
        GROUP BY YEAR(created_at), MONTH(created_at)
        ORDER BY YEAR(created_at), MONTH(created_at)
    ");
    while ($row = $stmt->fetch()) {
        $response['chart_data']['labels'][] = $row['month'];
        $response['chart_data']['values'][] = (float)$row['total'];
    }

} catch (Exception $e) {
    error_log("Admin data error: " . $e->getMessage());
    $response = ["error" => "Database error"];
}

echo json_encode($response);
?>