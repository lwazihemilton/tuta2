<?php
// api/session.php
session_start();
$data = json_decode(file_get_contents("php://input"));

if ($data->success) {
    $_SESSION['user'] = $data->user;
    echo json_encode(["success" => true]);
}
?>