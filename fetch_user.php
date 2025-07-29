<?php

//fetch_user.php
ini_set('display_errors', 1);
error_reporting(E_ALL);

include('database_connection.php');
session_start();

// $query = "
// SELECT * FROM login
// WHERE user_id != '".$_SESSION['user_id']."'
// ";

// $statement = $connect->prepare($query);
// $statement->execute();

// $result = $statement->fetchAll();

$query = "
SELECT
    l.*,
    ld.last_activity,
    MAX(cm.timestamp) AS last_message_time
FROM
    login l
LEFT JOIN
    login_details ld ON l.user_id = ld.user_id
LEFT JOIN
    chat_message cm ON (
        (l.user_id = cm.from_user_id AND cm.to_user_id = :current_user_id) OR
        (l.user_id = cm.to_user_id AND cm.from_user_id = :current_user_id)
    )
WHERE
    l.user_id != :current_user_id
    AND ld.last_activity IS NOT NULL
GROUP BY
    l.user_id
ORDER BY
    last_message_time DESC
";

$statement = $connect->prepare($query);
$statement->execute([
    ':current_user_id' => $_SESSION['user_id']
]);
$result = $statement->fetchAll();

$output = '

<style>
.blink-button {
  animation: blink 1s infinite;
}

@keyframes blink {
  0%   { opacity: 1; }
  50%  { opacity: 0.6; }
  100% { opacity: 1; }
}

.chat-profile-img {
    width: 50px;
    height: 50px;
    border-radius: 50%;
    object-fit: cover;
    margin-right: 10px;
    vertical-align: middle;
}


.rotating-border {
  position: relative;
  display: inline-block;
  width: 60px;  /* slightly larger than image */
  height: 60px;
  border-radius: 50%;
  overflow: hidden;
}

.rotating-border::before {
  content: "";
  position: absolute;
  top: -3px; /* adjust to show rotating border around image */
  left: -3px;
  width: 66px;
  height: 66px;
  border-radius: 50%;
   background: conic-gradient(#6a11cb,rgb(168, 226, 249), #6a11cb,rgb(45, 212, 98),rgb(246, 206, 8),rgb(131, 18, 251));
  z-index: 0;
  animation: rotate-border 1s linear infinite;
}

.chat-profile-img {
  width: 54px;
  height: 54px;
  border-radius: 50%;
  object-fit: cover;
  position: relative;
  z-index: 1;
  margin: 3px;
}

@keyframes rotate-border {
  0% {
    transform: rotate(0deg);
  }
  100% {
    transform: rotate(360deg);
  }
}

</style>

<table class="table table-bordered">
	<tr style="background-color: #343a40; color: white;">
		<th width="80%">Username</th>
		<th width="10%">Status</th>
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
	if ($user_last_activity > $current_timestamp) {
		$status = '<span style="
			background: linear-gradient(to right, rgb(8, 125, 164), rgba(123, 244, 90, 0.95));
			color: white;
			font-size: 10px;
			font-weight: bold;
			padding: 5px 10px;
			border-radius: 8px;
			line-height: 1;
			display: inline-block;
			width: 70px;
			text-align: center;
			height: 22px;
		">● Online</span>';
	} else {
    if ($user_last_activity !== null) {
      $formatted_last_seen = date("d M Y, h:i A", strtotime($user_last_activity));
      $last_seen_text = 'Last seen: ' . $formatted_last_seen;
  } else {
      $last_seen_text = 'Last seen: Unknown';
  }

  $status = '
  <div style="font-size: 10px; color: #555; margin-bottom: 3px;">
      '.$last_seen_text.'
  </div>
  <span style="
      background: linear-gradient(to right, rgb(22, 6, 239),rgb(224, 8, 8));
      color: white;
      font-size: 10px;
      font-weight: bold;
      padding: 5px 10px;
      border-radius: 8px;
      line-height: 1;
      display: inline-block;
      width: 70px;
      text-align: center;
      height: 22px;
  ">● Offline</span>';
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
  <td>
  <div style="display: flex; align-items: center;">
    <div class="rotating-border" style="margin-right: 10px;">
<img src="'.(!empty($row['profile_image']) ? $row['profile_image'] : 'uploads/unknown2.jpg').'"
     class="chat-profile-img profile-popup-trigger"
     data-img="'.(!empty($row['profile_image']) ? $row['profile_image'] : 'uploads/unknown2.jpg').'"
     alt="Profile Image" />
    </div>
    <div>
  '.(strlen($row['username']) > 9 ? substr($row['username'], 0, 9) . '..' : $row['username']).' '.
      count_unseen_message($row['user_id'], $_SESSION['user_id'], $connect).' '.
      fetch_is_type_status($row['user_id'], $connect).'
    </div>
  </div>
</td>

 <td style="text-align: center; vertical-align: middle;">
    '.$status.'
	</td>
  <td style="text-align: center; vertical-align: middle;">
  <button type="button"
          class="start_chat blink-button"
          data-touserid="'.$row['user_id'].'"
          data-tousername="'.$row['username'].'"
          title="Start chat with '.$row['username'].'"
          data-profileimage="'.(!empty($row['profile_image']) ? $row['profile_image'] : 'uploads/unknown2.jpg').'"
          title="Start chat with '.$row['username'].'"
          style="
            background: linear-gradient(to right, rgb(8, 143, 188), rgba(89, 6, 121, 0.95));
            color: white;
            border: none;
            border-radius: 10px;
            padding: 5px 12px;
            font-size: 12px;
            cursor: pointer;
            transition: 0.3s ease;
          ">
    💬 Start Chat
  </button>
</td>

</tr>
';


}

$output .= '</table>';
echo $output;

?>
