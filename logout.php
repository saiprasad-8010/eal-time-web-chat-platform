<?php

//logout.php

session_start();

session_destroy();
setcookie("rememberme", "", time() - 3600, "/"); // delete cookie

header('location:login.php');

?>