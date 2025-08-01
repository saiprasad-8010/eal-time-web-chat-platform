<?php

// group_chat.php
ini_set('display_errors', 1);
error_reporting(E_ALL);

include('database_connection.php');
session_start();

if ($_POST["action"] == "insert_data") {

    // Check if reply_to is present, else set null
    $reply_to = !empty($_POST['reply_to']) ? $_POST['reply_to'] : null;

    // Build data array
    $data = array(
        ':from_user_id' => $_SESSION["user_id"],
        ':chat_message' => $_POST['chat_message'],
        ':status'       => '1',
        ':reply_to'     => $reply_to,
    );

    // Query includes reply_to field
    $query = "
    INSERT INTO chat_message (from_user_id, chat_message, status, reply_to)
    VALUES (:from_user_id, :chat_message, :status, :reply_to)
    ";

    $statement = $connect->prepare($query);

    if ($statement->execute($data)) {
        echo fetch_group_chat_history($connect);
    }

}

if ($_POST["action"] == "fetch_data") {
    echo fetch_group_chat_history($connect);
}

?>
