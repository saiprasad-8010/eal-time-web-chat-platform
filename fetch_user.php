<?php

//fetch_user.php
// ini_set('display_errors', 1);
// error_reporting(E_ALL);

include('database_connection.php');
session_start();

$query = "
SELECT * FROM login
WHERE user_id != '".$_SESSION['user_id']."'
";

$statement = $connect->prepare($query);
$statement->execute();

$result = $statement->fetchAll();

$output = '
<table class="table table-bordered">
	<tr style="background-color: #343a40; color: white;">
		<th width="70%">Username</th>
		<th width="20%">Status</th>
		<th width="10%">Action</th>
	</tr>
';

$row_index = 0;

foreach($result as $row)
{
	$row_index++;

	$status = '';
	$current_timestamp = strtotime(date("Y-m-d H:i:s") . '- 10 second');
	$current_timestamp = date('Y-m-d H:i:s', $current_timestamp);
	$user_last_activity = fetch_user_last_activity($row['user_id'], $connect);
	// $output .= '<script>';
	// $output .= 'console.log("User ID: '.$row['user_id'].'");';
	// $output .= 'console.log("Username: '.$row['username'].'");';
	// $output .= 'console.log("user_last_activity: '.$user_last_activity.'");';
	// $output .= 'console.log("current_timestamp: '.$current_timestamp.'");';
	// $output .= '</script>';
	if($user_last_activity > $current_timestamp)
	{
		$status = '<span class="label label-success">Online</span>';
		// $output .= '<script>console.log("User '.$row['user_id'].' is Online");</script>';
	}
	else
	{
		$status = '<span class="label label-danger">Offline</span>';
		// $output .= '<script>console.log("User '.$row['user_id'].' is Offline");</script>';
	}

	// Custom row colors
	if ($row_index % 2 == 0) {
		$bg_color = '#ffeeba'; // First row: light yellow
	}
	else {
		$bg_color = '#e6f7ff'; // Odd rows: light blue
	}

	$output .= '
	<tr style="background-color: '.$bg_color.';">
	  <td>'.$row['username'].' '.count_unseen_message($row['user_id'], $_SESSION['user_id'], $connect).' '.fetch_is_type_status($row['user_id'], $connect).'</td>
      <td>'.$status.'</td>
	  <td><button type="button" class="btn btn-info btn-xs start_chat" data-touserid="'.$row['user_id'].'" data-tousername="'.$row['username'].'">Start Chat</button></td>
	</tr>
	';
}

$output .= '</table>';
echo $output;

?>
