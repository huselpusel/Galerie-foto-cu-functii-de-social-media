<?php
if (!isset($_SESSION)) {
    session_start();
}

require "config.php";

if (!isset($_SESSION['user_id'])) exit;

$current_user_id = $_SESSION['user_id'];
$profile_id = isset($_GET['id']) ? intval($_GET['id']) : 0;


if ($profile_id === $current_user_id || $profile_id <= 0) exit;


$stmt = $conn->prepare("SELECT is_approved FROM follows WHERE follower_id = ? AND following_id = ?");
$stmt->bind_param("ii", $current_user_id, $profile_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $row = $result->fetch_assoc();
    
    if ($row['is_approved']) {
        echo '<button class="unfollow-btn" onclick="toggleFollow(' . $profile_id . ')">✔ Urmărești</button>';
    } else {
        echo '<button class="cancel-btn" onclick="toggleFollow(' . $profile_id . ')">❌ Anulează cererea</button>';
    }
} else {
    echo '<button onclick="toggleFollow(' . $profile_id . ')">➕ Urmărește</button>';

}

$stmt->close();
$conn->close();
?>
