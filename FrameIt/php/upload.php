<?php
session_start();
require "config.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: ../upload.html?error=Trebuie+să+fii+logat+pentru+a+încărca+imagini");
    exit();
}

$user_id = $_SESSION['user_id'];
$image_name = isset($_POST['image_name']) ? trim($_POST['image_name']) : "";
$description = isset($_POST['description']) ? $_POST['description'] : "";
$raw_tags = isset($_POST['tags']) ? $_POST['tags'] : "";

$tag_array = array_filter(array_map('trim', explode(',', $raw_tags)));
$tags = implode(',', $tag_array);

if (empty($image_name)) {
    header("Location: ../upload.html?error=Trebuie+să+adaugi+un+nume+pentru+imagine");
    exit();
}

if (!isset($_FILES['image']) || $_FILES['image']['error'] != 0) {
    switch ($_FILES['image']['error']) {
        case UPLOAD_ERR_INI_SIZE:
            $msg = "Fișierul+este+prea+mare+(php.ini)";
            break;
        case UPLOAD_ERR_FORM_SIZE:
            $msg = "Fișierul+este+prea+mare+(formular)";
            break;
        case UPLOAD_ERR_PARTIAL:
            $msg = "Fișierul+nu+a+fost+încărcat+complet";
            break;
        case UPLOAD_ERR_NO_FILE:
            $msg = "Nicio+imagine+selectată";
            break;
        default:
            $msg = "Eroare+necunoscută+la+încărcare";
    }
    header("Location: ../upload.html?error=" . $msg);
    exit();
}

$target_dir = "../uploads/";
$image_ext = strtolower(pathinfo($_FILES["image"]["name"], PATHINFO_EXTENSION));

$allowed_types = array("jpg", "jpeg", "png", "gif");
if (!in_array($image_ext, $allowed_types)) {
    header("Location: ../upload.html?error=Doar+fișiere+JPG,+JPEG,+PNG+și+GIF+sunt+permise");
    exit();
}

$file_name = uniqid("img_") . "." . $image_ext;
$target_file = $target_dir . $file_name;

if (!is_writable($target_dir)) {
    header("Location: ../upload.html?error=Folderul+uploads+nu+are+permisiuni+de+scriere");
    exit();
}

if (move_uploaded_file($_FILES["image"]["tmp_name"], $target_file)) {
    $stmt = $conn->prepare("INSERT INTO images (user_id, name, image_path, description, tags) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("issss", $user_id, $image_name, $file_name, $description, $tags);

    if ($stmt->execute()) {
        header("Location: ../upload.html?success=Imaginea+a+fost+încărcată+cu+succes");
        exit();
    } else {
        header("Location: ../upload.html?error=Eroare+la+salvarea+în+baza+de+date");
        exit();
    }

    $stmt->close();
} else {
    header("Location: ../upload.html?error=Eroare+la+mutarea+fișierului");
    exit();
}

$conn->close();
