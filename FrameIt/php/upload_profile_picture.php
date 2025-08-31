<?php
session_start();
require "config.php"; 


header("Content-Type: application/json");


if (!isset($_SESSION['user_id'])) {
    echo json_encode(array("status" => "error", "message" => "Nu ești autentificat."));
    exit();
}

$user_id = $_SESSION['user_id'];

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_FILES["profile_picture"])) {
    $target_dir = "../uploads/profiles/"; 
    
    if (!is_dir($target_dir)) {
        mkdir($target_dir, 0777, true); 
    }

    $file_name = basename($_FILES["profile_picture"]["name"]);
    $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
    $allowed_exts = array("jpg", "jpeg", "png", "gif");

    if (!in_array($file_ext, $allowed_exts)) {
        echo json_encode(array("status" => "error", "message" => "Format invalid. Acceptăm doar JPG, PNG, GIF."));
        exit();
    }

    $new_file_name = "profile_" . $user_id . "." . $file_ext;
    $target_file = $target_dir . $new_file_name;

    if (isset($_FILES["profile_picture"]["tmp_name"]) && move_uploaded_file($_FILES["profile_picture"]["tmp_name"], $target_file)) {
        
        $db_path = "uploads/profiles/" . $new_file_name;
        $sql = "UPDATE users SET profile_picture = ? WHERE id = ?";
        $stmt = $conn->prepare($sql);
        
        if ($stmt) {
            $stmt->bind_param("si", $db_path, $user_id);
            $stmt->execute();
            echo json_encode(array("status" => "success", "image" => "/frameit/" . $db_path));
        } else {
            echo json_encode(array("status" => "error", "message" => "Eroare la actualizarea bazei de date."));
        }
    } else {
        echo json_encode(array("status" => "error", "message" => "Eroare la încărcare."));
    }
} else {
    echo json_encode(array("status" => "error", "message" => "Cerere invalidă."));
}
?>
