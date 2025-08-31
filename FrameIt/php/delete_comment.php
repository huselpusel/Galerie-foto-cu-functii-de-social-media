<?php
session_start();
require "config.php";

if (!isset($_SESSION['user_id'])) {
    echo json_encode(array("success" => false, "message" => "Trebuie să fii logat."));
    exit();
}

$comment_id = isset($_POST['comment_id']) ? intval($_POST['comment_id']) : 0;
$user_id = $_SESSION['user_id'];


$sql = "SELECT user_id FROM comments WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $comment_id);
$stmt->execute();
$stmt->bind_result($comment_owner);
$stmt->fetch();
$stmt->close();

if ($comment_owner != $user_id) {
    echo json_encode(array("success" => false, "message" => "Nu ai permisiunea să ștergi acest comentariu."));
    exit();
}


$delete_sql = "DELETE FROM comments WHERE id = ?";
$delete_stmt = $conn->prepare($delete_sql);
$delete_stmt->bind_param("i", $comment_id);
$success = $delete_stmt->execute();
$delete_stmt->close();
$conn->close();

echo json_encode(array("success" => $success));
?>
