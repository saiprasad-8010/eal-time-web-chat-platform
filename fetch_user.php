<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);
include('database_connection.php');
session_start();

// same query logic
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
    // $last_msg_time = $row['last_message_time'] ? date("h:i A", strtotime($row['last_message_time'])) : "";
    $last_msg_time = '';
if (!empty($row['last_message_time'])) {
    $last_msg_datetime = new DateTime($row['last_message_time']);
    $now = new DateTime();
    $today = new DateTime('today');
    $yesterday = new DateTime('yesterday');

    if ($last_msg_datetime >= $today) {
        // Message is today, show time
        $last_msg_time = $last_msg_datetime->format("h:i A");
    } elseif ($last_msg_datetime >= $yesterday && $last_msg_datetime < $today) {
        // Message is yesterday
        $last_msg_time = "Yesterday";
    } else {
        // Older message, show date maybe
        $last_msg_time = $last_msg_datetime->format("M d, Y");
    }
} else {
    $last_msg_time = "";
}

    echo '<div class="user-item start_chat"
    data-touserid="'.$row['user_id'].'"
    data-tousername="'.$row['username'].'"
    data-profileimage="'.(!empty($row['profile_image']) ? $row['profile_image'] : 'uploads/unknown2.jpg').'">
    <div class="user-avatar">
      <img src="'.(!empty($row['profile_image']) ? $row['profile_image'] : 'uploads/unknown2.jpg').'"
     alt=""
     class=""
     onclick="event.stopPropagation(); openProfileModal2(\''.(!empty($row['profile_image']) ? $row['profile_image'] : 'uploads/unknown2.jpg').'\')">

        '.($is_online ? '<div class="online-dot"></div>' : '').'
    </div>
    <div class="user-info">
        <div class="user-name">'.htmlspecialchars($row['username']).'</div>
        <div class="user-lastseen">'.($is_online ? "Online" : "Last seen: $formatted_last_seen").'</div>
         '.fetch_is_type_status($row['user_id'], $connect).'
    </div>
    <div class="user-meta">
        <div class="user-info">
        <div>'.$last_msg_time.'</div>
        </div>
        '.($unread_count ? '<div class="unread-badge">'.$unread_count.'</div>' : '').'
    </div>
</div>';

}
?>
