<?php
// Start session and enable errors
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

include('database_connection.php');

// Optional: only needed if not already in database_connection.php
$connect = new PDO("mysql:host=localhost;dbname=chat;charset=utf8mb4", "root", "");

// Profile image function
function get_user_image($user_id, $connect) {
    $query = "SELECT profile_image FROM login WHERE user_id = ?";
    $statement = $connect->prepare($query);
    $statement->execute([$user_id]);
    $row = $statement->fetch(PDO::FETCH_ASSOC);
    if ($row && !empty($row['profile_image'])) {
        return $row['profile_image'];
    } else {
        return 'uploads/default.png'; // fallback image
    }
}

// Get current user from session
if (isset($_SESSION['user_id'])) {
    $current_user_id = $_SESSION['user_id'];
    $image_path = get_user_image($current_user_id, $connect);
    echo "<img src='$image_path' width='100'>";
    echo "<p>Image path: $image_path</p>";
} else {
    echo "User not logged in.";
}
?>
