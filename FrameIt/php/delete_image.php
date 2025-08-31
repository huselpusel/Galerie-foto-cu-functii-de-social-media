<?php
session_start();
require "config.php";

if (!isset($_SESSION['user_id'])) {
    echo json_encode(array("success" => false, "message" => "Trebuie să fii logat."));
    exit();
}

$image_id = isset($_POST['image_id']) ? intval($_POST['image_id']) : 0;
$user_id = $_SESSION['user_id'];


$sql = "SELECT user_id, image_path FROM images WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $image_id);
$stmt->execute();
$stmt->bind_result($image_owner, $image_path);
$stmt->fetch();
$stmt->close();

if ($image_owner != $user_id) {
    echo json_encode(array("success" => false, "message" => "Nu ai permisiunea să ștergi această imagine."));
    exit();
}


$delete_sql = "DELETE FROM images WHERE id = ?";
$delete_stmt = $conn->prepare($delete_sql);
$delete_stmt->bind_param("i", $image_id);
$success = $delete_stmt->execute();
$delete_stmt->close();


if ($success && file_exists("../uploads/" . $image_path)) {
    unlink("../uploads/" . $image_path);
}

$conn->close();
echo json_encode(array("success" => $success));
?>
