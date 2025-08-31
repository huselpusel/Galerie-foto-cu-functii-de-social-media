<?php
session_start();
require "config.php";

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(array("status" => "error", "message" => "Neautorizat"));
    exit;
}

$user_id = intval($_SESSION['user_id']);
$is_private = isset($_POST['is_private']) ? intval($_POST['is_private']) : 0;

$stmt = $conn->prepare("UPDATE users SET is_private = ? WHERE id = ?");
if ($stmt) {
    $stmt->bind_param("ii", $is_private, $user_id);
    if ($stmt->execute()) {
        echo json_encode(array("status" => "success"));
    } else {
        echo json_encode(array("status" => "error", "message" => "Eroare la execuție"));
    }
    $stmt->close();
} else {
    echo json_encode(array("status" => "error", "message" => "Eroare la pregătirea query-ului"));
}

$conn->close();
?>
