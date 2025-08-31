<?php
session_start();
require "config.php";

if (!isset($_SESSION['user_id']) || !isset($_POST['follow_id'])) {
    exit("Acces interzis.");
}

$follower_id = $_SESSION['user_id'];
$following_id = intval($_POST['follow_id']);

if ($follower_id == $following_id) {
    exit("Nu poți să te urmărești pe tine.");
}


$check = $conn->prepare("SELECT * FROM follows WHERE follower_id = ? AND following_id = ?");
$check->bind_param("ii", $follower_id, $following_id);
$check->execute();
$res = $check->get_result();

if ($res->num_rows == 0) {
    $insert = $conn->prepare("INSERT INTO follows (follower_id, following_id) VALUES (?, ?)");
    $insert->bind_param("ii", $follower_id, $following_id);
    $insert->execute();
}

header("Location: profile.php?id=" . $following_id);
exit();
?>
