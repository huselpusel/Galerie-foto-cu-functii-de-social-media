<?php
session_start();
require "config.php";

error_reporting(E_ALL);
ini_set('display_errors', 1);


if (!isset($_SESSION['user_id'])) {
    echo json_encode(array("success" => false, "message" => "Trebuie să fii logat."));
    exit();
}

$user_id = $_SESSION['user_id'];
$comment_id = isset($_POST['comment_id']) ? intval($_POST['comment_id']) : 0;
$new_comment = isset($_POST['comment']) ? trim($_POST['comment']) : '';


if (!$conn) {
    echo json_encode(array("success" => false, "message" => "Eroare la conexiunea cu baza de date."));
    exit();
}


if ($comment_id <= 0 || empty($new_comment)) {
    echo json_encode(array("success" => false, "message" => "ID-ul comentariului sau conținutul nou nu sunt valide."));
    exit();
}


$sql = "UPDATE comments SET comment = ? WHERE id = ? AND user_id = ?";
$stmt = $conn->prepare($sql);

if ($stmt === false) {
    echo json_encode(array("success" => false, "message" => "Eroare la pregătirea interogării: " . $conn->error));
    exit();
}

$stmt->bind_param("sii", $new_comment, $comment_id, $user_id);
$stmt->execute();

if ($stmt->affected_rows > 0) {
    echo json_encode(array("success" => true));
} else {
    echo json_encode(array("success" => false, "message" => "Nu ai permisiunea să editezi acest comentariu sau nu s-au făcut modificări."));
}

$stmt->close();
$conn->close();
?>
