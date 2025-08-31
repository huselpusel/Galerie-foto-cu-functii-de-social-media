<?php
require "config.php";

$follower_id = isset($_GET['follower_id']) ? intval($_GET['follower_id']) : 0;
$following_id = isset($_GET['following_id']) ? intval($_GET['following_id']) : 0;

$response = array(
    "status" => "none",        
    "updated_at" => null       
);

if ($follower_id > 0 && $following_id > 0) {
    $stmt = $conn->prepare("SELECT is_approved, updated_at FROM follows WHERE follower_id = ? AND following_id = ?");
    $stmt->bind_param("ii", $follower_id, $following_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result && $result->num_rows > 0) {
        $row = $result->fetch_assoc();

        if ($row['is_approved'] == 1) {
            $response["status"] = "approved";
        } elseif ($row['is_approved'] == -1) {
            $response["status"] = "rejected";
        } elseif ($row['is_approved'] == 0) {
            $response["status"] = "pending";
        }

        $response["updated_at"] = $row['updated_at'];
    }

    $stmt->close();
}

header('Content-Type: application/json');
echo json_encode($response);
?>
