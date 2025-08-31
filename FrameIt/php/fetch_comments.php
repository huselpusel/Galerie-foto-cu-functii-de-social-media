<?php
require "config.php";
session_start();

$user_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : null;
$image_id = isset($_GET['image_id']) ? intval($_GET['image_id']) : 0;

$sql = "SELECT comments.id, comments.comment, users.username, users.profile_picture, comments.created_at, comments.user_id 
        FROM comments
        JOIN users ON comments.user_id = users.id
        WHERE comments.image_id = ? 
        ORDER BY comments.created_at DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $image_id);
$stmt->execute();
$result = $stmt->get_result();

while ($row = $result->fetch_assoc()) {
    
    $profile_picture = !empty($row['profile_picture']) && file_exists("../" . $row['profile_picture']) 
        ? $row['profile_picture'] 
        : 'resources/avatar.png';

    
    $clean_comment = htmlspecialchars($row['comment'], ENT_QUOTES, 'UTF-8');
    $clean_comment = preg_replace('/[\x00-\x1F\x7F]/u', '', $clean_comment); 
    $clean_comment = preg_replace('/\s+/', ' ', $clean_comment); 

    echo '<div class="comment-container" id="comment-' . $row["id"] . '">
        <a href="profile.php?id=' . $row["user_id"] . '">
            <img src="/frameit/' . htmlspecialchars($profile_picture) . '" alt="Poza profil" class="comment-profile-pic">
        </a>
        <div class="comment-content">
            <a href="profile.php?id=' . $row["user_id"] . '" class="comment-username">' . htmlspecialchars($row['username']) . '</a>
            <p><span id="comment-text-' . $row["id"] . '">' . $clean_comment . '</span> <em>(' . $row['created_at'] . ')</em></p>';
    
    if ($row["user_id"] == $user_id) {
        echo '
        <div class="comment-options">
            <button class="options-btn" onclick="openCommentPopup(' . $row["id"] . ', \'' . addslashes($clean_comment) . '\')">⋮</button>
            <div id="menu-' . $row["id"] . '" class="options-menu" style="display: none;">
                <button onclick="openEditPopup(' . $row["id"] . ', \'' . addslashes($clean_comment) . '\')">✏️ Editează</button>
                <button onclick="confirmDeleteComment(' . $row["id"] . ')">🗑️ Șterge</button>
            </div>
        </div>';
    }

    echo '</div></div>'; 
}

$stmt->close();
$conn->close();
?>
