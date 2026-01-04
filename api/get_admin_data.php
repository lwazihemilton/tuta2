<?php
/**
 * PROJECT_TUTS: CORE_OPERATOR_UPLINK
 * Version: 2.5 (Resilient Schema Edition)
 * Purpose: Aggregates system metrics for the Matrix Admin Console
 */

require_once 'db.php';

// Disable standard HTML error reporting to ensure a clean JSON stream
error_reporting(E_ALL);
ini_set('display_errors', 0);

header('Content-Type: application/json');
header('Cache-Control: no-cache, no-store, must-revalidate');

try {
    // ---------------------------------------------------------
    // SECTOR 1: SYSTEM COEFFICIENTS (Config)
    // ---------------------------------------------------------
    $commission_rate = 20; // Default extraction protocol
    try {
        $checkSettings = $pdo->query("SHOW TABLES LIKE 'settings'");
        if ($checkSettings->rowCount() > 0) {
            $stmt = $pdo->query("SELECT setting_value FROM settings WHERE setting_key = 'commission_rate' LIMIT 1");
            if ($row = $stmt->fetch()) {
                $commission_rate = (float)$row['setting_value'];
            }
        }
    } catch (Exception $e) { /* Fallback to default if table missing */ }

    // ---------------------------------------------------------
    // SECTOR 2: AGGREGATE STATS
    // ---------------------------------------------------------
    // 2.1 Gross Revenue (Completed Bookings)
    $gross_stmt = $pdo->query("SELECT COALESCE(SUM(total_price), 0) FROM bookings WHERE status = 'completed'");
    $gross_val = (float)$gross_stmt->fetchColumn();

    // 2.2 Pending Tutor Nodes
    $pending_val = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'tutor' AND status = 'pending'")->fetchColumn();

    // 2.3 Total System Nodes
    $total_users = (int)$pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();

    // 2.4 Active Node Uplinks (Adaptive Schema Check)
    // We check if 'last_login' exists to avoid SQLSTATE[42S22]
    $columnCheck = $pdo->query("SHOW COLUMNS FROM users LIKE 'last_login'");
    $hasLastLogin = $columnCheck->rowCount() > 0;

    if ($hasLastLogin) {
        // Protocol A: Count via login timestamps
        $active_val = (int)$pdo->query("
            SELECT COUNT(*) FROM users 
            WHERE last_login >= DATE_SUB(NOW(), INTERVAL 30 DAY)
        ")->fetchColumn();
    } else {
        // Protocol B: Fallback - Count via recent booking activity
        $active_val = (int)$pdo->query("
            SELECT COUNT(DISTINCT u.id) 
            FROM users u
            INNER JOIN bookings b ON (u.id = b.student_id OR u.id = b.tutor_id)
            WHERE b.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
        ")->fetchColumn();
    }

    $stats = [
        "revenue"        => $gross_val,
        "platform_fee"   => $gross_val * ($commission_rate / 100),
        "pending_users"  => $pending_val,
        "active_users"   => $active_val,
        "total_users"    => $total_users,
        "commission_rate"=> $commission_rate
    ];

    // ---------------------------------------------------------
    // SECTOR 3: VECTOR ANALYSIS (12-Month Chart)
    // ---------------------------------------------------------
    $labels = [];
    $values = [];
    $chart_sql = "
        SELECT 
            DATE_FORMAT(created_at, '%b %y') as label, 
            SUM(total_price) as val,
            DATE_FORMAT(created_at, '%Y-%m') as sort_key
        FROM bookings 
        WHERE status = 'completed' 
          AND created_at >= DATE_SUB(NOW(), INTERVAL 12 MONTH)
        GROUP BY sort_key 
        ORDER BY sort_key ASC
    ";
    $chart_stmt = $pdo->query($chart_sql);
    while ($row = $chart_stmt->fetch(PDO::FETCH_ASSOC)) {
        $labels[] = strtoupper($row['label']);
        $values[] = (float)$row['val'];
    }

    // ---------------------------------------------------------
    // SECTOR 4: NODE DIRECTORY (Users)
    // ---------------------------------------------------------
    $users = $pdo->query("
        SELECT id, full_name, email, role, 
               COALESCE(status, 'active') as status 
        FROM users 
        ORDER BY id DESC LIMIT 50
    ")->fetchAll(PDO::FETCH_ASSOC);

    // ---------------------------------------------------------
    // SECTOR 5: SESSION LOGS (Bookings)
    // ---------------------------------------------------------
    $sessions = $pdo->query("
        SELECT 
            b.id, b.total_price as amount, b.status, 
            DATE_FORMAT(b.created_at, '%Y-%m-%d %H:%i') as date_time,
            u1.full_name as student_name,
            u2.full_name as tutor_name,
            COALESCE(b.subject, 'GENERAL') as subject
        FROM bookings b
        JOIN users u1 ON b.student_id = u1.id
        JOIN users u2 ON b.tutor_id = u2.id
        ORDER BY b.id DESC LIMIT 50
    ")->fetchAll(PDO::FETCH_ASSOC);

    // ---------------------------------------------------------
    // SECTOR 6: FINANCIAL LEDGER (Transactions)
    // ---------------------------------------------------------
    $transactions = $pdo->query("
        SELECT 
            b.id, b.total_price as amount, b.status, 
            DATE_FORMAT(b.created_at, '%Y-%m-%d %H:%i') as created_at,
            u.full_name as user_name,
            'STRIPE_UPLINK' as method
        FROM bookings b
        JOIN users u ON b.student_id = u.id
        WHERE b.status = 'completed'
        ORDER BY b.id DESC LIMIT 50
    ")->fetchAll(PDO::FETCH_ASSOC);

    // ---------------------------------------------------------
    // SECTOR 7: FEEDBACK ARRAY (Reviews)
    // ---------------------------------------------------------
    $reviews = [];
    $checkReviews = $pdo->query("SHOW TABLES LIKE 'reviews'");
    if ($checkReviews->rowCount() > 0) {
        $reviews = $pdo->query("
            SELECT r.*, u1.full_name as student_name, u2.full_name as tutor_name 
            FROM reviews r
            JOIN users u1 ON r.student_id = u1.id
            JOIN users u2 ON r.tutor_id = u2.id
            ORDER BY r.id DESC LIMIT 20
        ")->fetchAll(PDO::FETCH_ASSOC);
    }

    // ---------------------------------------------------------
    // FINAL UPLINK BROADCAST
    // ---------------------------------------------------------
    echo json_encode([
        "success" => true,
        "stats" => $stats,
        "users" => $users,
        "sessions" => $sessions,
        "transactions" => $transactions,
        "reviews" => $reviews,
        "chart_data" => [
            "labels" => $labels,
            "values" => $values
        ]
    ], JSON_NUMERIC_CHECK);

} catch (Throwable $e) {
    // Sector Failure Protocol
    http_response_code(500);
    echo json_encode([
        "success" => false,
        "error" => "UPLINK_FAILURE: " . $e->getMessage()
    ]);
    error_log("Matrix API Error: " . $e->getMessage());
}