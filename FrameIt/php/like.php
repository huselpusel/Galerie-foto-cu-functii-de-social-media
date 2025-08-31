<?php
session_start();
require "config.php";

header('Content-Type: application/json');


if (!isset($_SESSION['user_id'])) {
    echo json_encode(array("success" => false, "message" => "Trebuie să fii logat pentru a da like."));
    exit();
}

$user_id = $_SESSION['user_id'];
$image_id = isset($_POST['image_id']) ? intval($_POST['image_id']) : 0;

if ($image_id <= 0) {
    echo json_encode(array("success" => false, "message" => "ID-ul imaginii nu este valid."));
    exit();
}


$check_like_sql = "SELECT COUNT(*) FROM likes WHERE image_id = ? AND user_id = ?";
$check_like_stmt = $conn->prepare($check_like_sql);
$check_like_stmt->bind_param("ii", $image_id, $user_id);
$check_like_stmt->execute();
$check_like_stmt->bind_result($like_exists);
$check_like_stmt->fetch();
$check_like_stmt->close();

if ($like_exists > 0) {
    
    $delete_like_sql = "DELETE FROM likes WHERE image_id = ? AND user_id = ?";
    $delete_like_stmt = $conn->prepare($delete_like_sql);
    $delete_like_stmt->bind_param("ii", $image_id, $user_id);
    $delete_like_stmt->execute();
    $delete_like_stmt->close();
    $liked = false;
} else {
    
    $add_like_sql = "INSERT INTO likes (image_id, user_id) VALUES (?, ?)";
    $add_like_stmt = $conn->prepare($add_like_sql);
    $add_like_stmt->bind_param("ii", $image_id, $user_id);
    $add_like_stmt->execute();
    $add_like_stmt->close();
    $liked = true;
}


$get_likes_sql = "SELECT COUNT(*) FROM likes WHERE image_id = ?";
$get_likes_stmt = $conn->prepare($get_likes_sql);
$get_likes_stmt->bind_param("i", $image_id);
$get_likes_stmt->execute();
$get_likes_stmt->bind_result($like_count);
$get_likes_stmt->fetch();
$get_likes_stmt->close();

$conn->close();


echo json_encode(array("success" => true, "likes" => $like_count, "liked" => $liked));
?>
