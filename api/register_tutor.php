<?php
// api/register_tutor.php → 100% WORKING VERSION 
require_once 'db.php';
header('Content-Type: application/json');

// Create upload folder
$uploadDir = '../uploads/tutors/';
if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);

function uploadFile($file, $prefix, $userId) {
    if (empty($file) || $file['error'] !== 0) return null;
    $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = $prefix . '_' . $userId . '_' . time() . '.' . strtolower($ext);
    $path = "../uploads/tutors/$filename";
    if (move_uploaded_file($file['tmp_name'], $path)) {
        return "uploads/tutors/$filename";
    }
    return null;
}

// Get POST data safely
$fullName       = trim($_POST['fullName'] ?? '');
$email          = trim($_POST['email'] ?? '');
$password       = $_POST['password'] ?? '';
$phone          = $_POST['phone'] ?? '';
$idNumber       = $_POST['idNumber'] ?? '';
$province       = $_POST['province'] ?? '';
$city           = $_POST['city'] ?? '';
$subjects       = $_POST['subjects'] ?? '';
$hourlyRate     = $_POST['hourlyRate'] ?? '';
$experience     = $_POST['experience'] ?? '';
$bankName       = $_POST['bankName'] ?? '';
$accountHolder  = $_POST['accountHolder'] ?? '';
$accountNumber  = $_POST['accountNumber'] ?? '';
$branchCode     = $_POST['branchCode'] ?? '';

// Basic validation
if (empty($fullName) || empty($email) || empty($password) || strlen($password) < 8) {
    echo json_encode(["success" => false, "message" => "Invalid data"]);
    exit();
}

// Check email exists
$stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
$stmt->execute([$email]);
if ($stmt->fetch()) {
    echo json_encode(["success" => false, "message" => "Email already exists"]);
    exit();
}

$pdo->beginTransaction();
try {
    // 1. Create user (pending tutor)
    $hash = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $pdo->prepare("INSERT INTO users (full_name, email, password_hash, phone, role, status) VALUES (?, ?, ?, ?, 'tutor', 'pending')");
    $stmt->execute([$fullName, $email, $hash, $phone]);
    $userId = $pdo->lastInsertId();

    // 2. Upload files
    $idDoc      = uploadFile($_FILES['idDocument'], 'id', $userId);
    $matric     = uploadFile($_FILES['matricCert'], 'matric', $userId);
    $transcript = uploadFile($_FILES['transcript'], 'transcript', $userId);

    // 3. Handle grades (now comes as grades[])
    $grades = '';
    if (!empty($_POST['grades']) && is_array($_POST['grades'])) {
        $grades = implode(',', array_map('trim', $_POST['grades']));
    }

    // 4. Insert tutor profile
    $stmt = $pdo->prepare("
        INSERT INTO tutor_profiles 
        (user_id, id_number, province, city, subjects, grades, teaching_mode, hourly_rate, experience_bio,
         id_document, matric_certificate, transcript)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([
        $userId, $idNumber, $province, $city, $subjects, $grades,
        $_POST['mode'] ?? 'both', $hourlyRate, $experience,
        $idDoc, $matric, $transcript
    ]);

    // 5. Insert bank details
    $stmt = $pdo->prepare("INSERT INTO bank_details (user_id, bank_name, account_holder, account_number, branch_code) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$userId, $bankName, $accountHolder, $accountNumber, $branchCode]);

    $pdo->commit();

    echo json_encode([
        "success" => true,
        "message" => "Application submitted! Awaiting approval.",
        "email" => $email
    ]);

} catch (Exception $e) {
    $pdo->rollBack();
    error_log("Tutor reg error: " . $e->getMessage());
    echo json_encode(["success" => false, "message" => "Server error: " . $e->getMessage()]);
}
?>