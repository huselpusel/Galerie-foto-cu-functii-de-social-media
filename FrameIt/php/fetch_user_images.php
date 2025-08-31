<?php
require "config.php";

$user_id = isset($_GET['user_id']) ? intval($_GET['user_id']) : 0;

if ($user_id <= 0) {
    echo "<p>Utilizator invalid.</p>";
    exit;
}


$image_sql = "SELECT * FROM images WHERE user_id = ? ORDER BY upload_date DESC";
$stmt = $conn->prepare($image_sql);
if (!$stmt) {
    echo "<p>Eroare SQL la interogarea imaginilor.</p>";
    exit;
}

$stmt->bind_param("i", $user_id);
$stmt->execute();
$image_result = $stmt->get_result();


if ($image_result->num_rows > 0) {
    while ($image = $image_result->fetch_assoc()) {
        echo '<div class="image-card">';
        echo '<a href="image.php?id=' . $image['id'] . '">';
        echo '<img src="../uploads/' . htmlspecialchars($image['image_path']) . '" alt="Imagine">';
        echo '</a>';
        echo '</div>';
    }
} else {
    echo "<p>Acest utilizator nu a încărcat nicio imagine.</p>";
}
?>
