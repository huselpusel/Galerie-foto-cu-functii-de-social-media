<?php
session_start();
require "config.php";

if (!isset($_SESSION['user_id'])) exit;

$current_user_id = $_SESSION['user_id'];
$profile_id = isset($_POST['profile_id']) ? intval($_POST['profile_id']) : 0;

if ($profile_id === $current_user_id || $profile_id <= 0) exit;


$stmt = $conn->prepare("SELECT * FROM follows WHERE follower_id = ? AND following_id = ?");
$stmt->bind_param("ii", $current_user_id, $profile_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    
    $delete = $conn->prepare("DELETE FROM follows WHERE follower_id = ? AND following_id = ?");
    $delete->bind_param("ii", $current_user_id, $profile_id);
    $delete->execute();
    $delete->close();
} else {
    
    $insert = $conn->prepare("INSERT INTO follows (follower_id, following_id, is_approved, requested_at) VALUES (?, ?, 0, NOW())");
    $insert->bind_param("ii", $current_user_id, $profile_id);
    $insert->execute();
    $insert->close();
}

$stmt->close();
$conn->close();


$_GET['id'] = $profile_id; 
include "follow_button.php";
?>
