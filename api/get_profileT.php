<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
require_once 'db.php';

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id) {
    echo json_encode(["success" => false, "message" => "Invalid ID"]);
    exit;
}

$stmt = $pdo->prepare("
    SELECT u.id, u.full_name, tp.* 
    FROM users u 
    JOIN tutor_profiles tp ON u.id = tp.user_id 
    WHERE u.id = ?
");
$stmt->execute([$id]);
$t = $stmt->fetch();

if (!$t) {
    echo json_encode(["success" => false, "message" => "Not found"]);
    exit;
}

// Format
$sub = !empty($t['subjects']) ? explode(',', $t['subjects'])[0] : 'Private';
$response = [
    'id'          => $t['id'],
    'full_name'   => $t['full_name'],
    'headline'    => trim($sub) . " Tutor",
    'hourly_rate' => (float)$t['hourly_rate'],
    'location'    => $t['city'] . ', ' . $t['province'],
    'bio'         => nl2br(htmlspecialchars($t['experience_bio'])),
    'rating'      => (float)$t['rating_avg'],
    'reviews'     => (int)$t['total_reviews'],
    'subjects'    => !empty($t['subjects']) ? explode(',', $t['subjects']) : [],
    'grades'      => !empty($t['grades']) ? explode(',', $t['grades']) : [],
    'modes'       => ($t['teaching_mode'] === 'both') ? ['Online', 'In-Person'] : [$t['teaching_mode']]
];

echo json_encode(["success" => true, "data" => $response]);
?>