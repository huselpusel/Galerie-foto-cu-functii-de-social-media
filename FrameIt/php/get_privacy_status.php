<?php
session_start();
require "config.php";

header("Content-Type: application/json");

if (!isset($_SESSION['user_id'])) {
    echo json_encode(array("status" => "error", "message" => "Neautorizat"));
    exit();
}

$user_id = $_SESSION['user_id'];
$sql = "SELECT is_private FROM users WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 1) {
    $row = $result->fetch_assoc();
    echo json_encode(array("status" => "success", "is_private" => $row['is_private']));
} else {
    echo json_encode(array("status" => "error", "message" => "Utilizator negăsit"));
}

$stmt->close();
$conn->close();
?>
