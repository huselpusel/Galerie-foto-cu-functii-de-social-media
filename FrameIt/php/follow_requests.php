<?php
session_start();
header('Content-Type: text/html; charset=utf-8');
require "config.php";

if (!isset($_SESSION['user_id'])) {
    die("Trebuie să fii logat.");
}

$current_user_id = $_SESSION['user_id'];

$stmt = $conn->prepare("SELECT follows.id, users.username, users.id AS user_id, users.profile_picture FROM follows JOIN users ON follows.follower_id = users.id WHERE follows.following_id = ? AND follows.is_approved = 0");
$stmt->bind_param("i", $current_user_id);
$stmt->execute();
$result = $stmt->get_result();


?>

<!DOCTYPE html>
<html lang="ro">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cereri de urmărit</title>
    <link rel="stylesheet" href="../styles.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <style>
        .follow-request-card {
            display: flex;
            align-items: center;
            justify-content: space-between;
            max-width: 600px;
            margin: 0 auto 16px auto;
            padding: 12px 20px;
            background-color: #1e1e1e;
            border-radius: 12px;
            box-shadow: 0 4px 8px rgba(0,0,0,0.3);
        }
        .follow-request-card img {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            margin-right: 16px;
        }
        .follow-request-card .user-info {
            display: flex;
            align-items: center;
        }
        .follow-request-card .user-info a {
            color: white;
            font-weight: bold;
            text-decoration: none;
            font-size: 16px;
        }
        .follow-request-card .actions {
            display: flex;
            gap: 10px;
        }
        .follow-request-card .actions button {
            padding: 6px 16px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-weight: bold;
            font-size: 14px;
        }
        .follow-request-card .actions .accept {
            background-color: #0d6068;
            color: white;
        }
        .follow-request-card .actions .reject {
            background-color: #a94442;
            color: white;
        }
    </style>
</head>
<body>

<?php include("../php/navbar.php"); ?>

<div class="gallery-container">
    <h2 style="margin-bottom: 30px; color: white; text-align: center;">Cereri de urmărire:</h2>

    <?php if ($result->num_rows > 0): ?>
        <?php while ($row = $result->fetch_assoc()): 
            $avatar = !empty($row['profile_picture']) && file_exists("../" . $row['profile_picture'])
                ? "/frameit/" . $row['profile_picture']
                : "resources/avatar.png";
        ?>
        <div class="follow-request-card">
            <div class="user-info">
                <a href="profile.php?id=<?php echo $row['user_id']; ?>">
                    <img src="<?php echo htmlspecialchars($avatar); ?>">
                </a>
                <a href="profile.php?id=<?php echo $row['user_id']; ?>">
                    <?php echo htmlspecialchars($row['username']); ?>
                </a>
            </div>
            <div class="actions">
                <button onclick="handleFollowAction(<?php echo $row['id']; ?>, 'accept')" class="accept">Acceptă</button>
                <button onclick="handleFollowAction(<?php echo $row['id']; ?>, 'reject')" class="reject">Respinge</button>
            </div>
        </div>
        <?php endwhile; ?>
    <?php else: ?>
        <p style="text-align:center; color: white;">Nu ai cereri în așteptare.</p>
    <?php endif; ?>
</div>

<script>
function handleFollowAction(followId, action) {
    fetch("approve_follow.php", {
        method: "POST",
        headers: {
            "Content-Type": "application/x-www-form-urlencoded"
        },
        body: "follow_id=" + followId + "&action=" + action
    })
    .then(res => location.reload());
}




let lastCount = document.querySelectorAll('.follow-request-card').length;

setInterval(() => {
    fetch("get_follow_request_count.php")
        .then(res => res.json())
        .then(data => {
            if (data.count !== lastCount) {
                location.reload(); 
            }
        });
}, 10000); 



</script>
</body>
</html>
