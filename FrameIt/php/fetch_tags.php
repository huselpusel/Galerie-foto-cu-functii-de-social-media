<?php
require "config.php";


if (!$conn) {
    die("Eroare la conectarea la baza de date: " . mysqli_connect_error());
}

session_start();
$logged_in_user_id = isset($_SESSION['user_id']) ? intval($_SESSION['user_id']) : 0;

$tags = array();

if (isset($_GET['user_id']) && is_numeric($_GET['user_id'])) {
    $user_id = intval($_GET['user_id']);
    $is_own_profile = $logged_in_user_id === $user_id;

    if ($is_own_profile) {
        
        $stmt = $conn->prepare("SELECT tags FROM images WHERE user_id = ? AND tags IS NOT NULL AND tags <> ''");
        $stmt->bind_param("i", $user_id);
    } else {
        
        $check_stmt = $conn->prepare("SELECT is_private FROM users WHERE id = ?");
        $check_stmt->bind_param("i", $user_id);
        $check_stmt->execute();
        $result = $check_stmt->get_result();
        $user_data = $result->fetch_assoc();
        $check_stmt->close();

        $is_private = $user_data ? intval($user_data['is_private']) : 1;

        if ($is_private) {
            
            $follow_stmt = $conn->prepare("SELECT is_approved FROM follows WHERE follower_id = ? AND following_id = ? AND is_approved = 1");
            $follow_stmt->bind_param("ii", $logged_in_user_id, $user_id);
            $follow_stmt->execute();
            $follow_result = $follow_stmt->get_result();
            $has_access = $follow_result->num_rows > 0;
            $follow_stmt->close();

            if (!$has_access) {
                echo '';
                $conn->close();
                exit();
            }
        }

        
        $stmt = $conn->prepare("SELECT tags FROM images WHERE user_id = ? AND tags IS NOT NULL AND tags <> ''");
        $stmt->bind_param("i", $user_id);
    }
} else {
    
    $stmt = $conn->prepare("SELECT i.tags FROM images i JOIN users u ON i.user_id = u.id WHERE i.is_public = 1 AND u.is_private = 0 AND i.tags IS NOT NULL AND i.tags <> ''");
}

$stmt->execute();
$result = $stmt->get_result();

if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $rowTags = explode(",", $row['tags']);
        foreach ($rowTags as $tag) {
            $tag = trim($tag);
            if (!in_array($tag, $tags)) {
                $tags[] = $tag;
            }
        }
    }
}

sort($tags);

foreach ($tags as $tag) {
    echo '<option value="' . htmlspecialchars($tag) . '">' . htmlspecialchars($tag) . '</option>';
}

$stmt->close();
$conn->close();
?>
