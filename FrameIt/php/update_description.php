<?php
session_start();
require "config.php";


if (!isset($_SESSION['user_id'])) {
    echo json_encode(array("status" => "error", "message" => "Nu ești autentificat."));
    exit;
}

$user_id = $_SESSION['user_id'];
$new_description = isset($_POST['description']) ? trim($_POST['description']) : "";


if (empty($new_description) || strlen($new_description) > 500) {
    echo json_encode(array("status" => "error", "message" => "Descrierea trebuie să aibă între 1 și 500 de caractere."));
    exit;
}


$sql = "UPDATE users SET bio = ? WHERE id = ?";
$stmt = $conn->prepare($sql);

if ($stmt === false) {
    echo json_encode(array("status" => "error", "message" => "Eroare la pregătirea interogării."));
    exit;
}

$stmt->bind_param("si", $new_description, $user_id);

if ($stmt->execute()) {
    echo json_encode(array("status" => "success"));
} else {
    echo json_encode(array("status" => "error", "message" => "Eroare la actualizare."));
}
?>
