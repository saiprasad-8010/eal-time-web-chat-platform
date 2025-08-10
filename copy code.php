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










<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

include('database_connection.php');
session_start();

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
?>

<style>
.user-list {
    max-width: 400px;
    font-family: Arial, sans-serif;
}

/* WhatsApp style search box */
.search-box {
    padding: 8px;
    background: #111b21; /* WhatsApp dark background */
    border-bottom: 1px solid #2a2f32;
    position: relative;
}
.search-box input {
    width: 100%;
    padding: 8px 32px; /* space for icon */
    border: none;
    outline: none;
    border-radius: 20px;
    background:rgb(211, 229, 240); /* WhatsApp search field background */
    color:rgb(11, 60, 91);
    font-size: 14px;
}
.search-box input::placeholder {
    color: #8696a0;
}
.search-box::before {
    content: "\1F50D"; /* magnifying glass icon */
    position: absolute;
    left: 20px;
    top: 50%;
    transform: translateY(-50%);
    font-size: 14px;
    color: #8696a0;
}

.user-item {
    display: flex;
    align-items: center;
    padding: 10px;
    border-bottom: 1px solid #ddd;
    cursor: pointer;
    background: rgba(16, 16, 17, 0.96);
}
.user-item:hover {
    background: rgb(59, 33, 76);
}
.user-avatar {
    position: relative;
    margin-right: 15px;
}
.user-avatar img {
    width: 50px;
    height: 50px;
    border-radius: 50%;
    object-fit: cover;
}
.online-dot {
    position: absolute;
    bottom: 3px;
    right: 3px;
    width: 10px;
    height: 10px;
    background: #25D366;
    border: 2px solid white;
    border-radius: 50%;
}
.user-info {
    flex: 1;
}
.user-name {
    font-weight: bold;
    font-size: 14px;
    color: white;
}
.user-lastseen {
    font-size: 12px;
    color: gray;
}
.user-meta {
    text-align: right;
    font-size: 12px;
    color: gray;
}
.unread-badge {
    display: inline-block;
    min-width: 18px;
    height: 18px;
    padding: 0 5px;
    font-size: 12px;
    background: #25D366;
    color: white;
    border-radius: 50%;
    text-align: center;
    line-height: 18px;
    margin-top: 5px;
}
</style>

<div class="user-list">
    <!-- Search bar -->
    <div class="search-box">
        <input type="text" id="userSearch" placeholder="Search or start new chat">
    </div>

    <!-- User list items -->
    <div id="userListContainer">
    <?php
    foreach($result as $row) {
        $current_timestamp = strtotime(date("Y-m-d H:i:s") . '- 10 second');
        $current_timestamp = date('Y-m-d H:i:s', $current_timestamp);
        $user_last_activity = fetch_user_last_activity($row['user_id'], $connect);
        $is_online = ($user_last_activity > $current_timestamp);

        if ($user_last_activity !== null) {
            $formatted_last_seen = date("d M Y, h:i A", strtotime($user_last_activity));
        } else {
            $formatted_last_seen = 'Unknown';
        }

        $unread_count = count_unseen_message($row['user_id'], $_SESSION['user_id'], $connect);
        $last_msg_time = $row['last_message_time'] ? date("h:i A", strtotime($row['last_message_time'])) : "";

        echo '<div class="user-item start_chat"
                data-touserid="'.$row['user_id'].'"
                data-tousername="'.$row['username'].'"
                data-profileimage="'.(!empty($row['profile_image']) ? $row['profile_image'] : 'uploads/unknown2.jpg').'">
                <div class="user-avatar">
                    <img src="'.(!empty($row['profile_image']) ? $row['profile_image'] : 'uploads/unknown2.jpg').'" alt="">
                    '.($is_online ? '<div class="online-dot"></div>' : '').'
                </div>
                <div class="user-info">
                    <div class="user-name">'.htmlspecialchars($row['username']).'</div>
                    <div class="user-lastseen">'.($is_online ? "Online" : "Last seen: $formatted_last_seen").'</div>
                </div>
                <div class="user-meta">
                    <div>'.$last_msg_time.'</div>
                    '.($unread_count ? '<div class="unread-badge">'.$unread_count.'</div>' : '').'
                </div>
            </div>';
    }
    ?>
    </div>
</div>

<script>
// Simple search filter
document.getElementById('userSearch').addEventListener('keyup', function() {
    let filter = this.value.toLowerCase();
    let items = document.querySelectorAll('#userListContainer .user-item');

    items.forEach(function(item) {
        let name = item.querySelector('.user-name').textContent.toLowerCase();
        item.style.display = name.includes(filter) ? '' : 'none';
    });
});
</script>













<div class="container">
			<br />

			<h2 align="center" class="font-effect-fire sofia-fire" style="font-size: 34px; font-weight: bold; color:rgb(5, 83, 126);">
             Talk Fast. Talk Free.
             </h2>
			<div class="row">
				<!-- <div class="col-md-8 col-sm-6">
					<h4 style="font-family: Arial, sans-serif; font-weight: bold; font-size: 15px; color:rgb(179, 8, 142);">Group Chat Here</h4>
				</div> -->

				<!-- <div class="col-md-2 col-sm-3 d-flex align-items-center">
    <input type="hidden" id="is_active_group_chat_window" value="no" />

    <button type="button" name="group_chat" id="group_chat" class="btn btn-primary btn-md">
        Group Chat
    </button>

    <span id="unseen_group_message" style="margin-left: 0px; color: white; padding: 3px 7px; border-radius: 15px; font-size: 25px;"  >
        <?php echo count_unseen_group_message($_SESSION['user_id'],$connect); ?>
    </span>
</div> -->


<div class="col-md-2 col-sm-3" style="text-align: right;">
  <p>
    Hi - <?php echo $_SESSION['username']; ?> -
    <a href="profile.php">👤 Profile</a><br>
    <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
  </p>
</div>

			</div>
      <div class="search-box">
  <input type="text" id="userSearch" placeholder="Search or start new chat">
</div>

<!-- <div class="search-box2"> -->
<div class="search-box2" id="groupChatContainer" style="cursor: pointer;">
<input type="hidden" id="is_active_group_chat_window" value="no" />

<button type="button" name="group_chat" id="group_chat" class="btn btn-primary btn-md"
        style="background-color: rgb(108, 135, 164); ; color: white; font-size: 20px;font-weight: bold;">
    Group Chat
</button>



    <span id="unseen_group_message" style="margin-left: 0px; color: white; padding: 3px 7px; border-radius: 15px; font-size: 25px;"  >
        <?php echo count_unseen_group_message($_SESSION['user_id'],$connect); ?>
    </span>
</div>

<!-- This part gets replaced by fetch_user() -->
<div class="user-list">
<div id="user_details"></div>
</div>
			<div class="table-responsive">

				<div id="user_details"></div>
				<div id="user_model_details"></div>
			</div>
			<br />
			<br />

		</div>

		<div id="profileModal" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%;background:rgba(0,0,0,0.8); z-index:9999; justify-content:center; align-items:center; flex-direction:column;">

    <span id="closeModal" style="position:absolute; top:20px; right:30px; font-size:30px; color:white; cursor:pointer;">&times;</span>

  <img id="modalImage" src="" style="max-width:80%; max-height:80%; border:5px solid white; border-radius:10px;" />

  <a id="downloadImageLink" href="#" download="profile.jpg"
     style="margin-top: 10px; padding: 10px 20px; background-color: white; color: black;
            border-radius: 5px; text-decoration: none; font-weight: bold;">
    ⬇️ Download Profile Photo
  </a>
</div>

<!-- Profile Modal 2 -->
<div id="profileModal2" onclick="closeProfileModal2()" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.8); z-index:9999; justify-content:center; align-items:center; flex-direction: column;">
<span id="closeModal2" onclick="closeProfileModal2()" style="position:absolute; top:20px; right:30px; font-size:30px; color:white; cursor:pointer;">&times;</span>
  <img id="modalImage2" src="" alt="Full Profile Image" style="max-width:80%; max-height:80%; border:5px solid white; border-radius:10px; box-shadow:0 0 15px #fff;" />
  <a id="downloadImageLink2" href="#" download style="margin-top: 10px; padding: 10px 20px; background-color: white; color: black; border-radius: 5px; text-decoration: none; font-weight: bold;">
    ⬇️ Download Profile Photo
  </a>
</div>
<div id="profileModal4" onclick="closeProfileModal4()" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.8); z-index:9999; justify-content:center; align-items:center; flex-direction: column;">
<span id="closeModal4" onclick="closeProfileModal4()" style="position:absolute; top:20px; right:30px; font-size:30px; color:white; cursor:pointer;">&times;</span>
  <img id="modalImage4" src="" alt="Full Profile Image" style="max-width:80%; max-height:80%; border:5px solid white; border-radius:10px; box-shadow:0 0 15px #fff;" />
  <a id="downloadImageLink4" href="#" download style="margin-top: 10px; padding: 10px 20px; background-color: white; color: black; border-radius: 5px; text-decoration: none; font-weight: bold;">
    ⬇️ Download This Image
  </a>
</div>
<div id="profileModal3" onclick="closeProfileModal3()" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.8); z-index:9999; justify-content:center; align-items:center; flex-direction: column;">
<span id="closeModal3" onclick="closeProfileModal3()" style="position:absolute; top:20px; right:30px; font-size:30px; color:white; cursor:pointer;">&times;</span>
  <img id="modalImage3" src="" alt="Full Profile Image" style="max-width:80%; max-height:80%; border:5px solid white; border-radius:10px; box-shadow:0 0 15px #fff;" />
</div>