<?php
require_once 'db.php';
$id = $_GET['id'] ?? 0;
$user = $pdo->prepare("SELECT * FROM users WHERE id = ?")->execute([$id]) ? $pdo->lastInsertId() : null;
$user = $pdo->query("SELECT * FROM users WHERE id = $id")->fetch();
$profile = $pdo->query("SELECT * FROM tutor_profiles WHERE user_id = $id")->fetch();
$bank = $pdo->query("SELECT * FROM bank_details WHERE user_id = $id")->fetch();
echo json_encode(["user" => $user, "profile" => $profile, "bank" => $bank]);
?>