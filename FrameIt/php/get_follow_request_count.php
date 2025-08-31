<?php
session_start();
header('Content-Type: application/json');
require "config.php";

$response = array("count" => 0); 

if (isset($_SESSION['user_id'])) {
    $current_user_id = intval($_SESSION['user_id']);

    $stmt = $conn->prepare("SELECT COUNT(*) FROM follows WHERE following_id = ? AND is_approved = 0");
    if ($stmt) {
        $stmt->bind_param("i", $current_user_id);
        $stmt->execute();
        $stmt->bind_result($count);
        if ($stmt->fetch()) {
            $response["count"] = intval($count);
        }
        $stmt->close();
    }
}

echo json_encode($response);
?>
