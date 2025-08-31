<?php
require "config.php";

$search = isset($_GET['q']) ? trim($_GET['q']) : '';

if ($search === '') {
    exit();
}

$sql = "SELECT id, username, profile_picture FROM users WHERE username LIKE ? LIMIT 10";
$stmt = $conn->prepare($sql);
$like = '%' . $search . '%';
$stmt->bind_param("s", $like);
$stmt->execute();
$result = $stmt->get_result();

while ($row = $result->fetch_assoc()) {
    $img = (!empty($row['profile_picture']) && file_exists("../" . $row['profile_picture']))
    ? "/frameit/" . $row['profile_picture']
    : "/frameit/resources/avatar.png";


    echo '<a href="/frameit/php/profile.php?id=' . htmlspecialchars($row['id']) . '" class="search-result-user">';
    echo '<img src="' . htmlspecialchars($img) . '" alt="Avatar">';
    echo '<span>' . htmlspecialchars($row['username']) . '</span>';
    echo '</a>';
}

$stmt->close();
$conn->close();
?>
