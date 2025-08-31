<?php
session_start();
require "config.php";

if (!isset($_SESSION['user_id']) || !isset($_POST['follow_id'], $_POST['action'])) {
    http_response_code(400);
    echo "Cerere invalidă.";
    exit;
}

$follow_id = intval($_POST['follow_id']);
$action = $_POST['action'];

if ($action === "accept") {
    $stmt = $conn->prepare("UPDATE follows SET is_approved = 1 WHERE id = ?");
    $stmt->bind_param("i", $follow_id);
    $stmt->execute();
    $stmt->close();
} elseif ($action === "reject") {
    $stmt = $conn->prepare("DELETE FROM follows WHERE id = ?");
    $stmt->bind_param("i", $follow_id);
    $stmt->execute();
    $stmt->close();
} else {
    http_response_code(400);
    echo "Acțiune necunoscută.";
    exit;
}

echo "OK";
?>
