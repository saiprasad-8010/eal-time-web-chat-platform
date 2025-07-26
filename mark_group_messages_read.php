<?php
// mark_group_messages_read.php
session_start();
include('database_connection.php');

if(isset($_SESSION['user_id'])) {
    $user_id = $_SESSION['user_id'];

    $query = "
        UPDATE chat_message
        SET status = '0'
        WHERE to_user_id = '0'
        AND from_user_id != :user_id
        AND status = '1'
    ";

    $statement = $connect->prepare($query);
    $statement->execute([':user_id' => $user_id]);

    echo 'success';
} else {
    echo 'not_logged_in';
}
?>
