<?php
session_start();
require "config.php";

if (!isset($_SESSION['user_id'])) {
    exit("Eroare: Trebuie să fii logat pentru a comenta.");
}

$user_id = $_SESSION['user_id'];
$image_id = isset($_POST['image_id']) ? intval($_POST['image_id']) : 0;
$comment = isset($_POST['comment']) ? trim($_POST['comment']) : '';

if ($comment === '') {
    exit("Comentariul nu poate fi gol.");
}

$sql = "INSERT INTO comments (user_id, image_id, comment) VALUES (?, ?, ?)";
$stmt = $conn->prepare($sql);
$stmt->bind_param("iis", $user_id, $image_id, $comment);
$stmt->execute();
$stmt->close();
$conn->close();

echo "Comentariu adăugat!";
?>
