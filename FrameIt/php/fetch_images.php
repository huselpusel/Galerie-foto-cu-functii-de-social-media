<?php
session_start();
require "config.php";

if (!isset($_SESSION['user_id'])) {
    exit("<p>Trebuie să fii logat pentru a vedea galeria.</p>");
}

if (isset($_GET['id']) && is_numeric($_GET['id'])) {
    $user_id = intval($_GET['id']); 
} else {
    $user_id = $_SESSION['user_id']; 
}

$galleryType = isset($_GET['galleryType']) ? $_GET['galleryType'] : 'public';
$tag = isset($_GET['tag']) ? $_GET['tag'] : '';
$sort = isset($_GET['sort']) ? $_GET['sort'] : 'recent';
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

$sql = "SELECT images.* FROM images JOIN users ON images.user_id = users.id";
$conditions = array();
$params = array();
$types = "";


if ($galleryType === 'private') {
    $conditions[] = "images.user_id = ?";
    $params[] = $user_id;
    $types .= "i";
} else {
    $conditions[] = "images.is_public = 1";
    $conditions[] = "users.is_private = 0";
}


if (!empty($tag)) {
    $conditions[] = "CONCAT(',', REPLACE(images.tags, ' ', ''), ',') LIKE ?";
    $params[] = "%," . $tag . ",%";
    $types .= "s";
}


if (!empty($search)) {
    $conditions[] = "(images.name LIKE ? OR images.description LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $types .= "ss";
}

if (count($conditions) > 0) {
    $sql .= " WHERE " . implode(" AND ", $conditions);
}

if ($sort === 'likes') {
    $sql .= " ORDER BY (SELECT COUNT(*) FROM likes WHERE likes.image_id = images.id) DESC";
} elseif ($sort === 'comments') {
    $sql .= " ORDER BY (SELECT COUNT(*) FROM comments WHERE comments.image_id = images.id) DESC";
} elseif ($sort === 'oldest') {
    $sql .= " ORDER BY upload_date ASC";
} else {
    $sql .= " ORDER BY upload_date DESC";
}

$stmt = $conn->prepare($sql);
if ($stmt) {
    if (!empty($params)) {
        $bind_params = array();
        $bind_params[] = & $types;
        for ($i = 0; $i < count($params); $i++) {
            $bind_params[] = & $params[$i];
        }
        call_user_func_array(array($stmt, 'bind_param'), $bind_params);
    }

    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            echo '<div class="image-card">';
            echo '<a href="/frameit/php/image.php?id=' . htmlspecialchars($row['id']) . '">';
            echo '<img src="/frameit/uploads/' . htmlspecialchars($row['image_path']) . '" alt="Imagine">';
            echo '<p>' . htmlspecialchars($row['name']) . '</p>';
            echo '</a>';
            echo '</div>';
        }
    } else {
        echo "<p>Nicio imagine găsită.</p>";
    }

    $stmt->close();
} else {
    echo "<p>Eroare la pregătirea interogării: " . $conn->error . "</p>";
}

$conn->close();
?>
