<?php
// api/get_stats.php
header('Content-Type: application/json');
require_once 'db.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$student_id = $_SESSION['user_id'];

try {
    // 1. Get Total Sessions (Confirmed/Paid bookings)
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM bookings WHERE student_id = ? AND status = 'confirmed'");
    $stmt->execute([$student_id]);
    $total_sessions = $stmt->fetch()['count'];

    // 2. Get Weekly Activity (Last 7 Days)
    // We select the day name (e.g., 'Mon') and count sessions per day
    $sql = "SELECT DATE_FORMAT(session_date, '%a') as day_name, COUNT(*) as session_count 
            FROM bookings 
            WHERE student_id = ? 
            AND status = 'confirmed' 
            AND session_date >= DATE(NOW() - INTERVAL 7 DAY)
            GROUP BY day_name";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$student_id]);
    $raw_data = $stmt->fetchAll(PDO::FETCH_KEY_PAIR); // ['Mon' => 2, 'Fri' => 1]

    // 3. Prepare Chart Data (Ensure all days have values, even if 0)
    // We want the chart to show the last 5 weekdays or just the data we have. 
    // Let's standardize to [Mon, Tue, Wed, Thu, Fri] for the UI you designed.
    $days_of_week = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri'];
    $chart_data = [];
    
    foreach ($days_of_week as $day) {
        $chart_data[] = isset($raw_data[$day]) ? $raw_data[$day] : 0;
    }

    echo json_encode([
        'success' => true,
        'data' => [
            'total_hours' => $total_sessions * 1.5, // Assuming avg 1.5h per session
            'total_sessions' => $total_sessions,
            'chart_labels' => $days_of_week,
            'chart_counts' => $chart_data
        ]
    ]);

} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>