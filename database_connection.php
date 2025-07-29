<?php

//database_connection.php

$connect = new PDO("mysql:host=localhost;dbname=chat;charset=utf8mb4", "root", "");

date_default_timezone_set('Asia/Kolkata');

function fetch_user_last_activity($user_id, $connect)
{
	$query = "
	SELECT * FROM login_details
	WHERE user_id = '$user_id'
	ORDER BY last_activity DESC
	LIMIT 1
	";
	$statement = $connect->prepare($query);
	$statement->execute();
	$result = $statement->fetchAll();
	foreach($result as $row)
	{
		return $row['last_activity'];
	}
}

// function fetch_user_chat_history($from_user_id, $to_user_id, $connect)
// {
//     $query = "
//     SELECT * FROM chat_message
//     WHERE (from_user_id = '".$from_user_id."' AND to_user_id = '".$to_user_id."')
//     OR (from_user_id = '".$to_user_id."' AND to_user_id = '".$from_user_id."')
//     ORDER BY timestamp ASC
//     ";
//     $statement = $connect->prepare($query);
//     $statement->execute();
//     $result = $statement->fetchAll();
//     $output = '<ul class="list-unstyled">';

//     foreach($result as $row)
//     {
//         $user_name = '';
//         $chat_message = '';
//         $style = '';
//         $read_status = '';
//         $profile_image = '';

//         $current_time = time();
//         $message_time = strtotime($row['timestamp']);
//         $can_delete = ($row['status'] == '1'); // Only allow delete if not yet seen

//         if($row["from_user_id"] == $from_user_id)
//         {
//             // Sent message by current user
//             $profile_image = get_user_image($from_user_id, $connect); // 👈 your image

//             if($row["status"] == '2')
//             {
//                 $chat_message = '<em>This message has been removed</em>';
//                 $user_name = '<b class="text-success">You</b>';
//             }
//             else
//             {
//                 // $chat_message = $row['chat_message'];
//                 $chat_message = make_links_clickable($row["chat_message"]);
// 				date_default_timezone_set("Asia/Kolkata");

// 				if ($row["status"] == '0') {
// 					if (!empty($row['seen_time'])) {
// 						$seen_time = date('d M Y, h:i A', strtotime($row['seen_time']));
// 					} else {
// 						$seen_time = date('d M Y, h:i A', strtotime($row['timestamp']));
// 					}

// 					$read_status = '
// 					<div style="float:right; text-align:right;">
// 						<span style="color:blue;" title="Seen at '.$seen_time.'">✔✔</span><br>
// 						<span style="font-size:10px; color:gray;">'.$seen_time.'</span>
// 					</div>';
// 				} else {
// 					$sent_time = date('d M Y, h:i A', strtotime($row['timestamp']));
// 					$read_status = '
// 					<div style="float:right; text-align:right;">
// 						<span style="color:black;" title="Sent at '.$sent_time.'">✔</span><br>
// 					</div>';
// 				}

//                 if ($can_delete) {
//                     $user_name = '<button type="button" class="btn btn-danger btn-xs remove_chat" id="'.$row['chat_message_id'].'">x</button>&nbsp;<b class="text-success">You</b>';
//                 } else {
//                     $user_name = '<b class="text-success">You</b>';
//                 }
//             }
//             $style = 'background-color:#dcf8c6; float:right; text-align:left;';
//         }
//         else
//         {
//             $profile_image = get_user_image($row['from_user_id'], $connect); // ✅ opposite user image
//             // Received message
//             if($row["status"] == '2')
//             {
//                 $chat_message = '<em>This message has been removed</em>';
//             }
//             else
//             {
//            $chat_message = make_links_clickable($row["chat_message"]);
//            }
//             $user_name = '<b class="text-danger">'.get_user_name($row['from_user_id'], $connect).'</b>';
//             $style = 'background-color:#ffffff; float:left; text-align:left;';
//         }

//         $output .= '
//         <li style="clear:both; margin-bottom:10px; padding:10px; border-radius:15px; width:90%; '.$style.'">
//         <img src="'.$profile_image.'" width="40" height="40" style="border-radius:50%; object-fit:cover; float:left; margin-right:10px;border: 2px solid #28a745;">
// <p style="margin:0;">
//   <span style="display:inline-block; margin-top:8px;">'.$user_name.'</span>
//   <br><br>
//   <span style="display:block; text-align: justify;">'.$chat_message.'</span>
//   '.$read_status.'
//   <div style="font-size:11px;"><br>
//     <em>'.date('d M Y, h:i A', strtotime($row['timestamp'])).'</em>
//   </div>
// </p>
//         </li>';
//     }

//     $output .= '</ul>';

//     // ✅ Update seen status AND seen_time only for received messages
//     $query = "
//     UPDATE chat_message
//     SET status = '0',
//         seen_time = NOW()
//     WHERE from_user_id = '".$to_user_id."'
//     AND to_user_id = '".$from_user_id."'
//     AND status = '1'
//     ";
//     $statement = $connect->prepare($query);
//     $statement->execute();

//     return $output;
// }

function fetch_user_chat_history($from_user_id, $to_user_id, $connect)
{
    $query = "
    SELECT * FROM chat_message
    WHERE (from_user_id = '".$from_user_id."' AND to_user_id = '".$to_user_id."')
    OR (from_user_id = '".$to_user_id."' AND to_user_id = '".$from_user_id."')
    ORDER BY timestamp ASC
    ";
    $statement = $connect->prepare($query);
    $statement->execute();
    $result = $statement->fetchAll();
    $output = '<ul class="list-unstyled">';

    $last_message_date = '';

    foreach($result as $row)
    {
        $user_name = '';
        $chat_message = '';
        $style = '';
        $read_status = '';
        $profile_image = '';

        $message_time = strtotime($row['timestamp']);
        $message_date = date('Y-m-d', $message_time);

        // ✅ Add date divider when date changes
        if ($message_date !== $last_message_date) {
            $today = date('Y-m-d');
            $yesterday = date('Y-m-d', strtotime('-1 day'));

            if ($message_date === $today) {
                $formatted_date = 'Today';
            } elseif ($message_date === $yesterday) {
                $formatted_date = 'Yesterday';
            } else {
                $formatted_date = date('d M Y', $message_time);
            }

            $output .= '
            <li style="text-align:center; margin:20px 0;">
                <span style="background:#e2e2e2; color:#333; padding:5px 15px; border-radius:20px; font-size:13px; display:inline-block;">
                    '.$formatted_date.'
                </span>
            </li>';

            $last_message_date = $message_date;
        }

        $can_delete = ($row['status'] == '1');

        if($row["from_user_id"] == $from_user_id)
        {
            $profile_image = get_user_image($from_user_id, $connect);

            if($row["status"] == '2') {
                $chat_message = '<em>This message has been removed</em>';
                $user_name = '<b class="text-success">You</b>';
            } else {
                $chat_message = make_links_clickable($row["chat_message"]);
				date_default_timezone_set("Asia/Kolkata");

				if ($row["status"] == '0') {
					$seen_time = !empty($row['seen_time']) ? date('d M Y, h:i A', strtotime($row['seen_time'])) : date('d M Y, h:i A', strtotime($row['timestamp']));
					$read_status = '
					<div style="float:right; text-align:right;">
						<span style="color:blue;" title="Seen at '.$seen_time.'">✔✔</span><br>
						<span style="font-size:10px; color:gray;">'.$seen_time.'</span>
					</div>';
				} else {
					$sent_time = date('d M Y, h:i A', strtotime($row['timestamp']));
					$read_status = '
					<div style="float:right; text-align:right;">
						<span style="color:black;" title="Sent at '.$sent_time.'">✔</span><br>
					</div>';
				}

                if ($can_delete) {
                    $user_name = '<button type="button" class="btn btn-danger btn-xs remove_chat" id="'.$row['chat_message_id'].'">x</button>&nbsp;<b class="text-success">You</b>';
                } else {
                    $user_name = '<b class="text-success">You</b>';
                }
            }

            $style = 'background-color:#dcf8c6; float:right; text-align:left;';
        }
        else
        {
            $profile_image = get_user_image($row['from_user_id'], $connect);
            if($row["status"] == '2') {
                $chat_message = '<em>This message has been removed</em>';
            } else {
                $chat_message = make_links_clickable($row["chat_message"]);
            }

            $user_name = '<b class="text-danger">'.get_user_name($row['from_user_id'], $connect).'</b>';
            $style = 'background-color:#ffffff; float:left; text-align:left;';
        }

        $output .= '
        <li style="clear:both; margin-bottom:10px; padding:10px; border-radius:15px; width:90%; '.$style.'">
        <img src="'.$profile_image.'" width="40" height="40" style="border-radius:50%; object-fit:cover; float:left; margin-right:10px;border: 2px solid #28a745;">
        <p style="margin:0;">
          <span style="display:inline-block; margin-top:8px;">'.$user_name.'</span>
          <br><br>
          <span style="display:block; text-align: justify;">'.$chat_message.'</span>
          '.$read_status.'
          <div style="font-size:11px;"><br>
            <em>'.date('d M Y, h:i A', strtotime($row['timestamp'])).'</em>
          </div>
        </p>
        </li>';
    }

    $output .= '</ul>';

    // ✅ Update seen status AND seen_time only for received messages
    $query = "
    UPDATE chat_message
    SET status = '0',
        seen_time = NOW()
    WHERE from_user_id = '".$to_user_id."'
    AND to_user_id = '".$from_user_id."'
    AND status = '1'
    ";
    $statement = $connect->prepare($query);
    $statement->execute();

    return $output;
}



function get_user_image($user_id, $connect) {
    $query = "SELECT profile_image FROM login WHERE user_id = ?";
    $statement = $connect->prepare($query);
    $statement->execute([$user_id]);
    $row = $statement->fetch(PDO::FETCH_ASSOC);
    if ($row && !empty($row['profile_image'])) {
        return $row['profile_image'];
    } else {
        return 'uploads/unknown2.jpg';
    }
}


function get_user_name($user_id, $connect)
{
	$query = "SELECT username FROM login WHERE user_id = '$user_id'";
	$statement = $connect->prepare($query);
	$statement->execute();
	$result = $statement->fetchAll();
	foreach($result as $row)
	{
		return $row['username'];
	}
}

function count_unseen_message($from_user_id, $to_user_id, $connect)
{
	$query = "
	SELECT * FROM chat_message
	WHERE from_user_id = '$from_user_id'
	AND to_user_id = '$to_user_id'
	AND status = '1'
	";
	$statement = $connect->prepare($query);
	$statement->execute();
	$count = $statement->rowCount();
	$output = '';
	if($count > 0)
	{
		// echo "<script>console.log(' individual Unseen Count: " . $count . "');</script>";

		$output = '<span class="label label-success">'.$count.'</span>';
	}
	return $output;
}


// function count_unseen_group_message($user_id, $connect)
// {
// 	// Select all group chat messages (to_user_id = 0) that:
// 	// - are not sent by the current user
// 	// - are marked as 'unseen' (status = 1)
// 	$query = "
// 	SELECT * FROM chat_message
// 	WHERE to_user_id = '0'
// 	AND from_user_id != :user_id
// 	AND status = '1'
// 	";

// 	$statement = $connect->prepare($query);
// 	$statement->execute([':user_id' => $user_id]);

// 	$count = $statement->rowCount();
// 	$output = '';

// 	if ($count > 0) {
// 		$output = '<span class="label label-warning">'.$count.'</span>';

// 	}

// 	return $output;
// }

function count_unseen_group_message($user_id, $connect)
{
    $query = "
        SELECT COUNT(*) AS unseen_count
        FROM chat_message
        WHERE to_user_id = '0'
        AND from_user_id != :user_id
        AND status = '1'
        AND chat_message_id NOT IN (
            SELECT chat_message_id FROM chat_seen
            WHERE user_id = :user_id
        )
    ";

    $statement = $connect->prepare($query);
    $statement->execute([
        ':user_id' => $user_id
    ]);

    $result = $statement->fetch(PDO::FETCH_ASSOC);
    $count = (int)$result['unseen_count'];

    return $count > 0 ? '<span class="label label-warning">'.$count.'</span>' : '';
}



function fetch_is_type_status($user_id, $connect)
{
	$query = "
	SELECT is_type FROM login_details
	WHERE user_id = '".$user_id."'
	ORDER BY last_activity DESC
	LIMIT 1
	";
	$statement = $connect->prepare($query);
	$statement->execute();
	$result = $statement->fetchAll();
	$output = '';
	foreach($result as $row)
	{
		if($row["is_type"] == 'yes')
		{
			$output = ' - <small><em><span class="text-muted">Typing...</span></em></small>';
		}
	}
	return $output;
}

function make_links_clickable($text) {

    // Return original if it's an uploaded file/image
    // if (preg_match('#upload/[^<>\s]+\.(jpg|jpeg|png|gif|webp|pdf|docx?|xlsx?|txt|zip)#i', $text)) {
        // echo '<script>console.log("Skipped processing, upload detected.");</script>';
    //     return $text;
    // }
        // if (preg_match('#upload/[^<>\s]+\.(pdf|docx?|xlsx?|txt|zip)#i', $text)) {
    // echo '<script>console.log("make_links_clickable output:", ' . json_encode($text) . ');</script>';

    //     return $text;
    // }

    if (preg_match('#upload/[^<>]+\.(pdf|docx?|xlsx?|txt|zip)#i', $text)) {
        // alert('Type something or select an image');

        return $text;
    }
    if (preg_match('#(upload/[^<>]+\.(jpg|jpeg|png|))#i',$text)) {
        // $image_url = $match[1];
        return $text;
    }


    // Escape + convert line breaks
    $text = nl2br(htmlspecialchars($text, ENT_QUOTES, 'UTF-8'));

    // Convert links to <a> tags
    $text = preg_replace_callback(
        '#(https?://[^\s<]+)\s?#i',
        function ($matches) {
            $url = htmlspecialchars($matches[1], ENT_QUOTES, 'UTF-8');
            return '<a href="' . $url . '" target="_blank" rel="noopener noreferrer" style="color: #007bff;">' . $url . '</a>';
        },
        $text
    );

    // Debug: Final processed output
    // echo '<script>console.log("make_links_clickable output:", ' . json_encode($text) . ');</script>';

    return $text;
}





// function fetch_group_chat_history($connect)
// {
//     $query = "
//         SELECT * FROM chat_message
//         WHERE to_user_id = '0'
//         ORDER BY timestamp ASC
//     ";
//     $statement = $connect->prepare($query);
//     $statement->execute();
//     $result = $statement->fetchAll();

//     $output = '<ul class="list-unstyled">';

//     foreach ($result as $row)
//     {
//         $user_name = '';
//         $chat_message = '';
//         $style = '';
//         $read_status = '';

//         $current_time = time();
//         $message_time = strtotime($row['timestamp']);
//         echo '<script>console.log("Server time: ' . date('Y-m-d H:i:s') . '");</script>';
//         $profile_image = get_user_image($row['from_user_id'], $connect); // ✅ fetch sender's image
//         // ✅ If current user is the sender
//         if ($row["from_user_id"] == $_SESSION["user_id"])
//         {
//             // Removed message
//             if ($row["status"] == '2') {
//                 $chat_message = '<em>This message has been removed</em>';
//                 $user_name = '<b class="text-success">You</b>';
//             } else {
//                 $chat_message = $row["chat_message"];
//                 $chat_message = make_links_clickable($row["chat_message"]); // ✅ link conversion

//                 // echo '<script>console.log("Chat message:", ' . json_encode($chat_message) . ');</script>';                // $chat_message = make_links_clickable($row["chat_message"]);

//                 // ✅ Count how many users have seen it (excluding sender)
//                 $seen_query = "
//                     SELECT COUNT(DISTINCT user_id) AS total_seen
//                     FROM chat_seen
//                     WHERE chat_message_id = '".$row['chat_message_id']."'
//                     AND user_id != '".$_SESSION["user_id"]."'
//                 ";
//                 $seen_stmt = $connect->prepare($seen_query);
//                 $seen_stmt->execute();
//                 $seen_data = $seen_stmt->fetch(PDO::FETCH_ASSOC);
//                 $total_seen = (int) $seen_data['total_seen'];

//                 // ✅ Count total group members (excluding sender)
//                 $members_query = "
//                     SELECT COUNT(*) AS total_members
//                     FROM login
//                     WHERE user_id != '".$_SESSION["user_id"]."'
//                 ";
//                 $members_stmt = $connect->prepare($members_query);
//                 $members_stmt->execute();
//                 $members_data = $members_stmt->fetch(PDO::FETCH_ASSOC);
//                 $total_members = (int) $members_data['total_members'];

//                 if ($total_seen === 0) {
//                     $read_status = '
//                     <div style="float:right; text-align:right;">
//                         <span style="color:black;">✔</span>
//                     </div>';
//                 } elseif ($total_seen < $total_members) {
//                     $read_status = '
//                     <div style="float:right; text-align:right;">
//                         <span style="color:black;">✔✔</span>
//                     </div>';
//                 } else {
//                     // ✅ All members have seen → show blue ✔✔ and latest seen time
//                     $seen_time_query = "
//                         SELECT MAX(seen_time) AS latest_seen_time
//                         FROM chat_seen
//                         WHERE chat_message_id = '".$row['chat_message_id']."'
//                         AND user_id != '".$_SESSION["user_id"]."'
//                     ";
//                     $seen_time_stmt = $connect->prepare($seen_time_query);
//                     $seen_time_stmt->execute();
//                     $seen_time_data = $seen_time_stmt->fetch(PDO::FETCH_ASSOC);
//                     $latest_seen_time = $seen_time_data['latest_seen_time'] ? date('d M Y, h:i A', strtotime($seen_time_data['latest_seen_time'])) : '';

//                     $read_status = '
//                     <div style="float:right; text-align:right;">
//                         <span style="color:blue;" title="Seen by all at '.$latest_seen_time.'">✔✔</span><br>
//                         <span style="font-size:10px; color:gray;">'.$latest_seen_time.'</span>
//                     </div>';
//                 }

//                 // ✅ Delete button if allowed
//                 if ($total_seen === 0) {
//                     // Allow delete if no one has seen it yet
//                     $user_name = '<button type="button" class="btn btn-danger btn-xs remove_chat" id="'.$row['chat_message_id'].'">x</button>&nbsp;<b class="text-success">You</b>';
//                 } else {
//                     // Message seen by at least one person — no delete
//                     $user_name = '<b class="text-success">You</b>';
//                 }
//              }

//             $style = 'background-color:#dcf8c6; float:right; text-align:left;';
//         }
//         else
//         {
//             // ✅ Received message
//             if ($row["status"] == '2') {
//                 $chat_message = '<em>This message has been removed</em>';
//             } else {
//                 // $chat_message = $row["chat_message"];
//                 $chat_message = make_links_clickable($row["chat_message"]); // ✅ link conversion

//                 // ✅ Insert seen record if not already exists
//                 $check_seen = "
//                     SELECT 1 FROM chat_seen
//                     WHERE chat_message_id = '".$row['chat_message_id']."'
//                     AND user_id = '".$_SESSION["user_id"]."'
//                 ";
//                 $check_stmt = $connect->prepare($check_seen);
//                 $check_stmt->execute();

//                 if ($check_stmt->rowCount() === 0) {
//                     $insert_seen = "
//                         INSERT INTO chat_seen (chat_message_id, user_id)
//                         VALUES ('".$row['chat_message_id']."', '".$_SESSION["user_id"]."')
//                     ";
//                     $insert_stmt = $connect->prepare($insert_seen);
//                     $insert_stmt->execute();
//                 }
//             }

//             $user_name = '<b class="text-danger">'.get_user_name($row['from_user_id'], $connect).'</b>';
//             $style = 'background-color:#ffffff; float:left; text-align:left;';
//             $read_status = ''; // ✅ No checkmarks for received messages
//         }

//         $output .= '
//         <li style="clear:both; margin-bottom:10px; padding:10px; border-radius:15px; width:90%; '.$style.'">
//             <img src="'.$profile_image.'" width="40" height="40" style="border-radius:50%; object-fit:cover; float:left; margin-right:10px;border: 2px solid #28a745;">
//             <p style="margin:0;">
//                 <span style="display:inline-block; margin-top:8px;">'.$user_name.'</span>
//                 <br><br>
//                 <span style="display:block; text-align: justify;">'.$chat_message.'</span>
//                 '.$read_status.'
//                 <div style="font-size:11px;">
//                     <em>'.date('d M Y, h:i A', strtotime($row['timestamp'])).'</em>
//                 </div>
//             </p>
//         </li>';
//     }

//     $output .= '</ul>';

//     return $output;
// }

function fetch_group_chat_history($connect)
{
    $query = "
        SELECT * FROM chat_message
        WHERE to_user_id = '0'
        ORDER BY timestamp ASC
    ";
    $statement = $connect->prepare($query);
    $statement->execute();
    $result = $statement->fetchAll();

    $output = '<ul class="list-unstyled">';
    $last_message_date = '';

    foreach ($result as $row)
    {
        $user_name = '';
        $chat_message = '';
        $style = '';
        $read_status = '';

        $current_time = time();
        $message_time = strtotime($row['timestamp']);
        $message_date = date('Y-m-d', $message_time); // ✅ Get just the date

        // ✅ Insert date divider if date has changed
       // ✅ Insert date divider if date has changed
    if ($message_date !== $last_message_date) {
         $today = date('Y-m-d');
         $yesterday = date('Y-m-d', strtotime('-1 day'));

    if ($message_date === $today) {
        $formatted_date = 'Today';
    } elseif ($message_date === $yesterday) {
        $formatted_date = 'Yesterday';
    } else {
        $formatted_date = date('d M Y', $message_time);
    }

    $output .= '
    <li style="text-align:center; margin:20px 0;">
        <span style="background:#e2e2e2; color:#333; padding:5px 15px; border-radius:20px; font-size:13px; display:inline-block;">
            '.$formatted_date.'
        </span>
    </li>';
    $last_message_date = $message_date;
}


        // echo '<script>console.log("Server time: ' . date('Y-m-d H:i:s') . '");</script>';
        $profile_image = get_user_image($row['from_user_id'], $connect); // ✅ fetch sender's image

        if ($row["from_user_id"] == $_SESSION["user_id"])
        {
            if ($row["status"] == '2') {
                $chat_message = '<em>This message has been removed</em>';
                $user_name = '<b class="text-success">You</b>';
            } else {
                $chat_message = make_links_clickable($row["chat_message"]);

                $seen_query = "
                    SELECT COUNT(DISTINCT user_id) AS total_seen
                    FROM chat_seen
                    WHERE chat_message_id = '".$row['chat_message_id']."'
                    AND user_id != '".$_SESSION["user_id"]."'
                ";
                $seen_stmt = $connect->prepare($seen_query);
                $seen_stmt->execute();
                $seen_data = $seen_stmt->fetch(PDO::FETCH_ASSOC);
                $total_seen = (int) $seen_data['total_seen'];

                $members_query = "
                    SELECT COUNT(*) AS total_members
                    FROM login
                    WHERE user_id != '".$_SESSION["user_id"]."'
                ";
                $members_stmt = $connect->prepare($members_query);
                $members_stmt->execute();
                $members_data = $members_stmt->fetch(PDO::FETCH_ASSOC);
                $total_members = (int) $members_data['total_members'];

                if ($total_seen === 0) {
                    $read_status = '<div style="float:right; text-align:right;"><span style="color:black;">✔</span></div>';
                } elseif ($total_seen < $total_members) {
                    $read_status = '<div style="float:right; text-align:right;"><span style="color:black;">✔✔</span></div>';
                } else {
                    $seen_time_query = "
                        SELECT MAX(seen_time) AS latest_seen_time
                        FROM chat_seen
                        WHERE chat_message_id = '".$row['chat_message_id']."'
                        AND user_id != '".$_SESSION["user_id"]."'
                    ";
                    $seen_time_stmt = $connect->prepare($seen_time_query);
                    $seen_time_stmt->execute();
                    $seen_time_data = $seen_time_stmt->fetch(PDO::FETCH_ASSOC);
                    $latest_seen_time = $seen_time_data['latest_seen_time'] ? date('d M Y, h:i A', strtotime($seen_time_data['latest_seen_time'])) : '';

                    $read_status = '
                    <div style="float:right; text-align:right;">
                        <span style="color:blue;" title="Seen by all at '.$latest_seen_time.'">✔✔</span><br>
                        <span style="font-size:10px; color:gray;">'.$latest_seen_time.'</span>
                    </div>';
                }

                if ($total_seen === 0) {
                    $user_name = '<button type="button" class="btn btn-danger btn-xs remove_chat" id="'.$row['chat_message_id'].'">x</button>&nbsp;<b class="text-success">You</b>';
                } else {
                    $user_name = '<b class="text-success">You</b>';
                }
            }

            $style = 'background-color:#dcf8c6; float:right; text-align:left;';
        }
        else
        {
            if ($row["status"] == '2') {
                $chat_message = '<em>This message has been removed</em>';
            } else {
                $chat_message = make_links_clickable($row["chat_message"]);

                $check_seen = "
                    SELECT 1 FROM chat_seen
                    WHERE chat_message_id = '".$row['chat_message_id']."'
                    AND user_id = '".$_SESSION["user_id"]."'
                ";
                $check_stmt = $connect->prepare($check_seen);
                $check_stmt->execute();

                if ($check_stmt->rowCount() === 0) {
                    $insert_seen = "
                        INSERT INTO chat_seen (chat_message_id, user_id)
                        VALUES ('".$row['chat_message_id']."', '".$_SESSION["user_id"]."')
                    ";
                    $insert_stmt = $connect->prepare($insert_seen);
                    $insert_stmt->execute();
                }
            }

            $user_name = '<b class="text-danger">'.get_user_name($row['from_user_id'], $connect).'</b>';
            $style = 'background-color:#ffffff; float:left; text-align:left;';
            $read_status = '';
        }

        $output .= '
        <li style="clear:both; margin-bottom:10px; padding:10px; border-radius:15px; width:90%; '.$style.'">
            <img src="'.$profile_image.'" width="40" height="40" style="border-radius:50%; object-fit:cover; float:left; margin-right:10px;border: 2px solid #28a745;">
            <p style="margin:0;">
                <span style="display:inline-block; margin-top:8px;">'.$user_name.'</span>
                <br><br>
                <span style="display:block; text-align: justify;">'.$chat_message.'</span>
                '.$read_status.'
                <div style="font-size:11px;">
                    <em>'.date('d M Y, h:i A', strtotime($row['timestamp'])).'</em>
                </div>
            </p>
        </li>';
    }

    $output .= '</ul>';
    return $output;
}


function mark_group_messages_read($user_id, $connect)
{
    $query = "
        UPDATE chat_message
        SET status = '0'
        WHERE to_user_id = '0'
        AND from_user_id != :user_id
        AND status = '1'
    ";
	$statement = $connect->prepare($query);
	$statement->execute([
		':user_id' => $_SESSION["user_id"]
	]);
}


?>