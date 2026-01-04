<?php
declare(strict_types=1);

// -------------------------------------------------------------------------
// API: SEARCH TUTORS (FIXED - Minimal Schema)
// -------------------------------------------------------------------------

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *'); 
header('Access-Control-Allow-Methods: GET');

require_once 'db.php';

try {
    // 1. Input Sanitization & Defaults
    $subject   = trim($_GET['subject'] ?? '');
    $grade     = trim($_GET['grade'] ?? '');
    $province  = trim($_GET['province'] ?? '');
    $mode      = trim($_GET['mode'] ?? '');
    
    // Pagination inputs
    $page      = filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT) ?: 1;
    $limit     = 12; 
    $offset    = ($page - 1) * $limit;

    $maxPrice  = filter_input(INPUT_GET, 'maxPrice', FILTER_VALIDATE_INT) ?: 10000;

    // 2. Query Construction
    // REMOVED: u.avatar_url, tp.headline, u.last_login
    $sql = "
        SELECT 
            u.id, 
            u.full_name, 
            tp.hourly_rate, 
            tp.subjects, 
            tp.grades, 
            tp.teaching_mode, 
            tp.city, 
            tp.province, 
            tp.experience_bio,
            COALESCE(tp.rating_avg, 0) as rating_avg,
            COALESCE(tp.total_reviews, 0) as total_reviews,
            -- Hardcoded to 0 since 'last_login' column doesn't exist
            0 as is_online_now
        FROM users u
        JOIN tutor_profiles tp ON u.id = tp.user_id
        WHERE u.role = 'tutor' 
          AND u.status = 'verified'
          AND tp.hourly_rate <= :maxPrice
    ";

    $params = [':maxPrice' => $maxPrice];

    // --- Dynamic Filters ---

    if (!empty($subject)) {
        $sql .= " AND tp.subjects LIKE :subject";
        $params[':subject'] = "%$subject%";
    }

    if (!empty($grade)) {
        // Robust CSV matching
        $sql .= " AND (
            tp.grades = :exact OR
            tp.grades LIKE :starts_with OR
            tp.grades LIKE :ends_with OR
            tp.grades LIKE :in_middle
        )";
        $params[':exact']       = $grade;
        $params[':starts_with'] = "$grade,%";
        $params[':ends_with']   = "%,$grade";
        $params[':in_middle']   = "%,$grade,%";
    }

    if (!empty($province) && $province !== 'All Locations') {
        $sql .= " AND tp.province = :province";
        $params[':province'] = $province;
    }

    if (!empty($mode)) {
        if ($mode === 'online') {
            $sql .= " AND (tp.teaching_mode LIKE '%online%' OR tp.teaching_mode = 'both')";
        } elseif ($mode === 'in-person') {
            $sql .= " AND (tp.teaching_mode LIKE '%in-person%' OR tp.teaching_mode = 'both')";
        }
    }

    // --- Sorting ---
    // Removed is_online_now from sort since it's always 0
    $sql .= " ORDER BY tp.rating_avg DESC, tp.hourly_rate ASC";
    $sql .= " LIMIT :limit OFFSET :offset";

    // Prepare Statement
    $stmt = $pdo->prepare($sql);
    
    // Bind dynamic params
    foreach ($params as $key => $val) {
        $stmt->bindValue($key, $val);
    }
    // Bind int params strictly
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);

    $stmt->execute();
    $tutors = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // 3. Data Processing
    $formattedTutors = array_map(function($t) {
        // Generate a headline fallback
        $subjectsArr = !empty($t['subjects']) ? explode(',', $t['subjects']) : [];
        $firstSubject = $subjectsArr[0] ?? 'Tutor';
        $generatedHeadline = trim($firstSubject) . " Tutor";

        return [
            'id'            => (int)$t['id'],
            'full_name'     => htmlspecialchars($t['full_name']),
            'headline'      => $generatedHeadline, 
            'hourly_rate'   => (float)$t['hourly_rate'],
            'rating_avg'    => (float)$t['rating_avg'],
            'total_reviews' => (int)$t['total_reviews'],
            'is_online'     => false, // Always false now
            'location'      => $t['city'] . ', ' . $t['province'],
            // Convert CSVs to Arrays safely
            'subjects'      => !empty($t['subjects']) ? array_map('trim', explode(',', $t['subjects'])) : [],
            'modes'         => ($t['teaching_mode'] === 'both') 
                                ? ['Online', 'In-Person'] 
                                : array_map('ucfirst', array_map('trim', explode(',', $t['teaching_mode']))),
            'bio_short'     => mb_strimwidth($t['experience_bio'] ?? '', 0, 100, "...")
        ];
    }, $tutors);

    // 4. Response
    echo json_encode([
        "success" => true,
        "page"    => $page,
        "count"   => count($formattedTutors),
        "data"    => $formattedTutors
    ], JSON_THROW_ON_ERROR);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        "success" => false, 
        "message" => "An error occurred while fetching tutors.",
        "debug"   => $e->getMessage() 
    ]);
}
?>