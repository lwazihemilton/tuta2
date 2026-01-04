<?php
// api/update_profile.php
header('Content-Type: application/json');
require_once 'db.php';
session_start();

// 1. Check Auth
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$user_id = $_SESSION['user_id'];

// 2. Collect POST Data (Matching your HTML name attributes)
$full_name = $_POST['full_name'] ?? '';
$bio       = $_POST['bio'] ?? '';
$phone     = $_POST['phone'] ?? '';
$province  = $_POST['province'] ?? '';
$city      = $_POST['city'] ?? '';
$suburb    = $_POST['suburb'] ?? '';

// Tutor Specific Fields
$hourly_rate   = $_POST['hourly_rate'] ?? 0;
$subjects      = $_POST['subjects'] ?? ''; // JS sends this as a comma-separated string
$grades        = $_POST['grades'] ?? '';   // JS sends this as a comma-separated string
$teaching_mode = $_POST['teaching_mode'] ?? 'both';

// 3. Validation (Basic)
if (empty($full_name)) {
    echo json_encode(['success' => false, 'message' => 'Full Name is required']);
    exit;
}

try {
    $pdo->beginTransaction();

    // ---------------------------------------------------------
    // A. Handle Avatar Upload
    // ---------------------------------------------------------
    $avatarPath = null;
    
    if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] === UPLOAD_ERR_OK) {
        // Define upload directory relative to this API file
        // We go up one level (../) to the root, then into 'uploads/avatars/'
        $uploadDir = '../uploads/avatars/';
        
        // Create directory if it doesn't exist
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }

        // Validate File Type
        $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($_FILES['avatar']['tmp_name']);

        if (!in_array($mime, $allowedTypes)) {
            throw new Exception("Invalid file type. Only JPG, PNG, GIF, and WEBP are allowed.");
        }

        // Generate unique filename
        $ext = pathinfo($_FILES['avatar']['name'], PATHINFO_EXTENSION);
        $filename = 'user_' . $user_id . '_' . time() . '.' . $ext;
        $targetFilePath = $uploadDir . $filename;
        
        if (move_uploaded_file($_FILES['avatar']['tmp_name'], $targetFilePath)) {
            // Store path in DB. 
            // Note: We store it as '../uploads/...' or 'uploads/...' depending on how your frontend loads it.
            // Your JS logic handles removing '../', so we can store it safely here.
            $avatarPath = 'uploads/avatars/' . $filename; 
        } else {
            throw new Exception("Failed to upload image.");
        }
    }

    // ---------------------------------------------------------
    // B. Update Users Table (Name & Avatar)
    // ---------------------------------------------------------
    $sqlUser = "UPDATE users SET full_name = ?";
    $paramsUser = [$full_name];

    if ($avatarPath) {
        $sqlUser .= ", avatar = ?";
        $paramsUser[] = $avatarPath;
    }
    
    $sqlUser .= " WHERE id = ?";
    $paramsUser[] = $user_id;

    $stmtUser = $pdo->prepare($sqlUser);
    $stmtUser->execute($paramsUser);

    // ---------------------------------------------------------
    // C. Update Profiles Table
    // ---------------------------------------------------------
    
    // 1. Check if a profile record exists for this user
    $stmtCheck = $pdo->prepare("SELECT id FROM profiles WHERE user_id = ?");
    $stmtCheck->execute([$user_id]);
    $exists = $stmtCheck->fetchColumn();

    if ($exists) {
        // Update existing
        $sqlProfile = "UPDATE profiles SET 
            bio = ?, 
            phone = ?, 
            province = ?, 
            city = ?, 
            suburb = ?, 
            hourly_rate = ?, 
            subjects = ?, 
            grades = ?, 
            teaching_mode = ? 
            WHERE user_id = ?";
    } else {
        // Insert new
        $sqlProfile = "INSERT INTO profiles 
            (bio, phone, province, city, suburb, hourly_rate, subjects, grades, teaching_mode, user_id) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
    }

    $stmtProfile = $pdo->prepare($sqlProfile);
    $stmtProfile->execute([
        $bio, 
        $phone, 
        $province, 
        $city, 
        $suburb, 
        $hourly_rate, 
        $subjects, 
        $grades, 
        $teaching_mode, 
        $user_id
    ]);

    // ---------------------------------------------------------
    // D. Commit
    // ---------------------------------------------------------
    $pdo->commit();
    echo json_encode(['success' => true, 'message' => 'Profile updated successfully']);

} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    // Delete uploaded file if DB update failed to prevent clutter
    if (isset($targetFilePath) && file_exists($targetFilePath)) {
        unlink($targetFilePath);
    }
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
?>