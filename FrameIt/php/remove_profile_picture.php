<?php
session_start();
require "config.php";


header("Content-Type: application/json");


if (!isset($_SESSION['user_id'])) {
    echo json_encode(array("status" => "error", "message" => "Nu ești autentificat."));
    exit();
}

$user_id = $_SESSION['user_id'];


$default_avatar = "resources/avatar.png";
$sql = "UPDATE users SET profile_picture = ? WHERE id = ?";
$stmt = $conn->prepare($sql);

if ($stmt) {
    $stmt->bind_param("si", $default_avatar, $user_id);
    $stmt->execute();
    echo json_encode(array("status" => "success", "image" => "/frameit/" . $default_avatar));
} else {
    echo json_encode(array("status" => "error", "message" => "Eroare la actualizarea bazei de date."));
}
?>
