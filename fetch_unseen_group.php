<!--
//fetck_unseen_group.php
!-->
<?php

session_start();
include('database_connection.php');

if(isset($_SESSION['user_id'])) {
    echo count_unseen_group_message($_SESSION['user_id'], $connect);
}
?>
