<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

// insert_chat.php

include('database_connection.php');
session_start();

// Get the reply_to value if set, otherwise null
$reply_to = !empty($_POST['reply_to']) ? $_POST['reply_to'] : null;

// Build the data array including reply_to
$data = array(
	':to_user_id'    => $_POST['to_user_id'],
	':from_user_id'  => $_SESSION['user_id'],
	':chat_message'  => $_POST['chat_message'],
	':status'        => '1',
	':reply_to'      => $reply_to,
);

// Updated query with reply_to column
$query = "
INSERT INTO chat_message (to_user_id, from_user_id, chat_message, status, reply_to)
VALUES (:to_user_id, :from_user_id, :chat_message, :status, :reply_to)
";

$statement = $connect->prepare($query);

if ($statement->execute($data)) {
	echo fetch_user_chat_history($_SESSION['user_id'], $_POST['to_user_id'], $connect);
}
?>
