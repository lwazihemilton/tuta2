<?php
// api/register.php
require_once 'db.php';

header('Content-Type: application/json');

$data = json_decode(file_get_contents("php://input"));

if (!$data || empty($data->email) || empty($data->password) || empty($data->fullName)) {
    echo json_encode(["success" => false, "message" => "All fields are required"]);
    exit();
}

$fullName = trim(htmlspecialchars($data->fullName));
$email    = filter_var($data->email, FILTER_SANITIZE_EMAIL);
$password = $data->password;
$role     = in_array($data->role, ['student', 'tutor']) ? $data->role : 'student';

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(["success" => false, "message" => "Invalid email"]);
    exit();
}
if (strlen($password) < 6) {
    echo json_encode(["success" => false, "message" => "Password too short"]);
    exit();
}

// Check if email exists
$stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
$stmt->execute([$email]);
if ($stmt->fetch()) {
    echo json_encode(["success" => false, "message" => "Email already registered"]);
    exit();
}

try {
    $hash = password_hash($password, PASSWORD_DEFAULT);
    $status = $role === 'tutor' ? 'pending' : 'verified';

    $stmt = $pdo->prepare("INSERT INTO users (full_name, email, password_hash, role, status) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$fullName, $email, $hash, $role, $status]);

    $userId = $pdo->lastInsertId();

    // Auto-create tutor profile if needed
    if ($role === 'tutor') {
        $stmt = $pdo->prepare("INSERT INTO tutor_profiles (user_id) VALUES (?)");
        $stmt->execute([$userId]);
    }

    echo json_encode([
        "success" => true,
        "message" => "Account created!",
        "user" => [
            "id" => $userId,
            "full_name" => $fullName,
            "email" => $email,
            "role" => $role,
            "status" => $status
        ]
    ]);

} catch (Exception $e) {
    error_log("Register error: " . $e->getMessage());
    echo json_encode(["success" => false, "message" => "Server error. Try again."]);
}
?>