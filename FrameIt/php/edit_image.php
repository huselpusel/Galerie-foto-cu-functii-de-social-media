<?php
session_start();
require "config.php";

if (!isset($_SESSION['user_id'])) {
    echo json_encode(array("success" => false, "message" => "Trebuie să fii logat pentru a edita această imagine."));
    exit();
}

$user_id = $_SESSION['user_id'];
$image_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

$sql = "SELECT * FROM images WHERE id = ? AND user_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("ii", $image_id, $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    echo json_encode(array("success" => false, "message" => "Nu ai permisiunea să editezi această imagine."));
    exit();
}

$image = $result->fetch_assoc();
$stmt->close();

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $new_name = trim($_POST['name']);
    $new_description = trim($_POST['description']);
    $raw_tags = trim($_POST['tags']);

    
    $tags_array = array_filter(array_map('trim', explode(',', $raw_tags)));
    $new_tags = implode(',', $tags_array);

    $update_sql = "UPDATE images SET name = ?, description = ?, tags = ? WHERE id = ? AND user_id = ?";
    $update_stmt = $conn->prepare($update_sql);
    $update_stmt->bind_param("sssii", $new_name, $new_description, $new_tags, $image_id, $user_id);

    if ($update_stmt->execute()) {
        header("Location: image.php?id=" . $image_id);
        exit();
    } else {
        echo "<p>Eroare la actualizare: " . $conn->error . "</p>";
    }

    $update_stmt->close();
}

$conn->close();
?>


<!DOCTYPE html>
<html lang="ro">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Editează imaginea - FrameIt</title>
    <link rel="stylesheet" href="../styles.css"> 
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

    <style>
        
        .edit-container {
            width: 40%;
            margin: 80px auto;
            padding: 20px;
            background-color: #111;
            border-radius: 10px;
            text-align: center;
        }

        
        .edit-container input,
        .edit-container textarea {
            width: 90%;
            padding: 10px;
            margin-top: 10px;
            border: 1px solid #444;
            background: #222;
            color: white;
            border-radius: 5px;
            font-size: 16px;
        }

        
        .edit-container textarea {
            height: 120px;
            resize: none;
        }

        
        .edit-container button {
            width: 92%;
            padding: 12px;
            margin-top: 15px;
            border: none;
            background-color: #0d6068;
            color: white;
            font-size: 18px;
            border-radius: 5px;
            cursor: pointer;
        }

        .edit-container button:hover {
            background-color: #0a4a51;
        }

        
        .back-btn {
            display: block;
            width: 92%;
            text-align: center;
            margin-top: 15px;
            padding: 12px;
            background-color: #444;
            border-radius: 5px;
            color: white;
            text-decoration: none;
            font-size: 16px;
        }

        .back-btn:hover {
            background-color: #666;
        }
    </style>
</head>

<body>

    
    <?php include("../php/navbar.php"); ?>


    
    <div class="edit-container">
        <h2>Editează imaginea</h2>
        <form method="POST">
            <label for="name">Nume imagine:</label>
            <input type="text" id="name" name="name" value="<?php echo htmlspecialchars($image['name']); ?>" required>

            <label for="description">Descriere:</label>
            <textarea id="description" name="description"><?php echo htmlspecialchars($image['description']); ?></textarea>

            <label for="tags">Tag-uri (separate prin virgulă):</label>
            <input type="text" id="tags" name="tags" value="<?php echo htmlspecialchars($image['tags']); ?>">

            <button type="submit">Salvează modificările</button>
        </form>
        <a href="image.php?id=<?php echo $image_id; ?>" class="back-btn">⬅ Înapoi la imagine</a>
    </div>

</body>
</html>
