<?php


// $connect = new PDO("mysql:host=localhost;dbname=chat;charset=utf8mb4", "root", "");
// $connect = new PDO("mysql:host=sql306.infinityfree.com;dbname=if0_39177110_sample;charset=utf8mb4", "if0_39177110", "DR8eVmLLLa9");
//$connect = new PDO("mysql:host=sql101.infinityfree.com;dbname=if0_39581870_sai;charset=utf8mb4", "if0_39581870", "3RqRYPkUSr3W");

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
    $output = '';

    $last_message_date = '';

    foreach($result as $row)
    {
        $user_name = '';
        $chat_message = '';
        $style = '';
        $read_status = '';
        $profile_image = '';
        $reply_preview = '';

        $message_time = strtotime($row['timestamp']);
        $message_date = date('Y-m-d', $message_time);

        // ✅ Add date divider when date changes
        if ($message_date !== $last_message_date) {
            if ($last_message_date !== '') {
                $output .= '</ul></div>';
            }
            $today = date('Y-m-d');
            $yesterday = date('Y-m-d', strtotime('-1 day'));

            if ($message_date === $today) {
                $formatted_date = 'Today';
            } elseif ($message_date === $yesterday) {
                $formatted_date = 'Yesterday';
            } else {
                $formatted_date = date('d M Y', $message_time);
            }

            // $output .= '
            // <li style="text-align:center; margin:20px 0;">
            //     <span style="background:#e2e2e2; color:#333; padding:5px 15px; border-radius:20px; font-size:13px; display:inline-block;">
            //         '.$formatted_date.'
            //     </span>
            // </li>';
            $output .= '<div class="date-group">
            <div class="sticky-date-header">'.$formatted_date.'</div>
                <ul class="list-unstyled">';

            $last_message_date = $message_date;
        }
        if (!empty($row['reply_to'])) {
            $reply_query = "
                SELECT chat_message, from_user_id
                FROM chat_message
                WHERE chat_message_id = '".$row['reply_to']."'
                LIMIT 1
            ";
            $reply_stmt = $connect->prepare($reply_query);
            $reply_stmt->execute();
            $reply_data = $reply_stmt->fetch(PDO::FETCH_ASSOC);

            if ($reply_data) {
                $reply_author = get_user_name($reply_data['from_user_id'], $connect);
                $reply_html = $reply_data['chat_message'];
                $reply_text = strip_tags($reply_html);

                preg_match('/<img[^>]+src=["\']([^"\']+)["\']/', $reply_html, $image_matches);
                $image_src = $image_matches[1] ?? '';

                $is_image = false;
                $is_pdf = false;

                if (!empty($image_src) && preg_match('/\.(jpg|jpeg|png|gif)$/i', $image_src)) {
                    $is_image = true;
                } elseif (preg_match('/\.pdf$/i', $reply_text)) {
                    $is_pdf = true;
                }

                if ($is_image) {
                    $reply_preview = '
                        <div class="reply-preview image-layout" style="margin-bottom:5px;">
                            <div class="reply-img" style="float:left; margin-right:10px;">
                                <img src="'.$image_src.'" alt="image" style="max-width:50px; max-height:50px;">
                            </div>
                            <div class="reply-content">
                                <div class="reply-author">Reply to: '.$reply_author.'</div>
                                <div class="reply-text">📷 Photo</div>
                            </div>
                        </div><div style="clear:both;"></div>';
                } else {
                    $reply_text = (strlen($reply_text) > 80) ? substr($reply_text, 0, 80) . '...' : $reply_text;
                    $reply_preview = '
                        <div class="reply-preview" style="background:rgba(233, 148, 246, 0.96); border-left:3px solid #888; padding:5px 10px; margin-bottom:5px;">
                            <div class="reply-author" style="font-weight:bold;">📌 Reply to: '.$reply_author.'</div>
                            <div class="reply-text">'.$reply_text.'</div>
                        </div>';
                }
            }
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

        // $output .= '
        // <li style="clear:both; margin-bottom:10px; padding:10px; border-radius:15px; width:90%; '.$style.'">
        //   <div class="rotating-border3 profile-popup-trigger3" onclick="openProfileModal3(\''.$profile_image.'\')" style="float:left; margin-right:10px;">
        //     <img src="'.$profile_image.'" onerror="this.src=\'upload.png\'" class="chat-profile-img3" alt="Profile">
        //   </div>
        //   <p style="margin:0;">
        //     <span style="display:inline-block; margin-top:8px;">'.$user_name.'</span>
        //     <br><br>
        //     '.$reply_preview.'
        //     <span style="display:block; text-align: justify;">'.$chat_message.'</span>
        //     '.$read_status.'
        //     <div style="font-size:11px;"><br>
        //       <em>'.date('d M Y, h:i A', strtotime($row['timestamp'])).'</em>
        //     </div>
        //   </p>
        // </li>';
//         $output .= '
// <li style="clear:both; margin-bottom:10px; padding:10px; border-radius:15px; width:90%; '.$style.'">
//   <div class="rotating-border3 profile-popup-trigger3" onclick="openProfileModal3(\''.$profile_image.'\')" style="float:left; margin-right:10px;">
//     <img src="'.$profile_image.'" onerror="this.src=\'upload.png\'" class="chat-profile-img3" alt="Profile">
//   </div>
//   <p style="margin:0;">
//     <span style="display:inline-block; margin-top:8px;">'.$user_name.'</span>
//     <br><br>
//     '.$reply_preview.'
//     <span style="display:block; text-align: justify;">'.$chat_message.'</span>
//     <br>
//     <a href="javascript:void(0);" onclick="setReply2(' . $row['chat_message_id'] . ', \'' .
//   $to_user_id . '\', \'' .
//   htmlspecialchars(get_user_name($row['from_user_id'], $connect), ENT_QUOTES) . '\', \'' .
//   htmlspecialchars(strip_tags($row['chat_message']), ENT_QUOTES) . '\')">
// 🔁 Reply</a>
//     '.$read_status.'
//     <div style="font-size:11px; margin-top:5px;">
//       <em>'.date('d M Y, h:i A', strtotime($row['timestamp'])).'</em>
//     </div>
//   </p>
// </li>';
$output .= '
<li style="clear:both; margin-bottom:10px; padding:10px; border-radius:15px; width:90%; '.$style.'">
  <div class="rotating-border3 profile-popup-trigger3" onclick="openProfileModal3(\''.$profile_image.'\')" style="float:left; margin-right:10px;">
    <img src="'.$profile_image.'" onerror="this.src=\'upload.png\'" class="chat-profile-img3" alt="Profile">
  </div>
  <p style="margin:0;">
    <span style="display:inline-block; margin-top:8px;">'.$user_name.'</span>
    <br><br>
    '.$reply_preview.'
    <span style="display:block; text-align: justify;">'.$chat_message.'</span>
    <br>';

if ($row["status"] != '2') {
    $output .= '
    <a href="javascript:void(0);" onclick="setReply2(' . $row['chat_message_id'] . ', \'' .
      $to_user_id . '\', \'' .
      htmlspecialchars(get_user_name($row['from_user_id'], $connect), ENT_QUOTES) . '\', \'' .
      htmlspecialchars(strip_tags($row['chat_message']), ENT_QUOTES) . '\')">
    🔁 Reply</a>';
}

$output .= '
    '.$read_status.'
    <div style="font-size:11px; margin-top:5px;">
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
    if ($last_message_date !== '') {
        $output .= '</ul></div>';
    }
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
			// $output = ' - <small><em><span class="text-muted">Typing...</span></em></small>';
            $output = '<small><em><span style="color: #25D366; font-weight: bold;">Typing...</span></em></small>';
		}
	}
	return $output;
}

// function make_links_clickable($text) {

//     if (preg_match('#upload/[^<>]+\.(pdf|docx?|xlsx?|txt|zip)#i', $text)) {
//         // alert('Type something or select an image');

//         return $text;
//     }
//     if (preg_match('#(upload/[^<>]+\.(jpg|jpeg|png|))#i',$text)) {
//         // $image_url = $match[1];
//         // return $text;
//         $img = htmlspecialchars($match[1], ENT_QUOTES, 'UTF-8');
//         return '<img src="'.$img.'" class="chat-img profile-popup-trigger2" onclick="openProfileModal(\''.$img.'\')" style="max-width:200px; cursor:pointer; border-radius:10px;" alt="Imagess">';
//     }


//     // Escape + convert line breaks
//     $text = nl2br(htmlspecialchars($text, ENT_QUOTES, 'UTF-8'));

//     // Convert links to <a> tags
//     $text = preg_replace_callback(
//         '#(https?://[^\s<]+)\s?#i',
//         function ($matches) {
//             $url = htmlspecialchars($matches[1], ENT_QUOTES, 'UTF-8');
//             return '<a href="' . $url . '" target="_blank" rel="noopener noreferrer" style="color: #007bff;">' . $url . '</a>';
//         },
//         $text
//     );

//     // Debug: Final processed output
//     // echo '<script>console.log("make_links_clickable output:", ' . json_encode($text) . ');</script>';

//     return $text;
// }

function make_links_clickable($text) {
    // If it's a file (not image), just return plain text
    if (preg_match('#upload/[^<>]+\.(pdf|docx?|xlsx?|txt|zip)#i', $text)) {
        return $text;
    }

    // If it's an image, return image with modal view
    if (preg_match('#(upload/[^<>]+\.(jpg|jpeg|png))#i', $text, $match)) {
        $img = htmlspecialchars($match[1], ENT_QUOTES, 'UTF-8');
        return '<img src="'.$img.'" class="chat-img whatsappimg-popup-trigger4" onclick="openProfileModal4(\''.$img.'\')" style="max-width:200px; cursor:pointer; border-radius:10px;" alt="Image">';
    }

    // Convert text safely and make URLs clickable
    $text = nl2br(htmlspecialchars($text, ENT_QUOTES, 'UTF-8'));

    $text = preg_replace_callback(
        '#(https?://[^\s<]+)#i',
        function ($matches) {
            $url = htmlspecialchars($matches[1], ENT_QUOTES, 'UTF-8');
            return '<a href="' . $url . '" target="_blank" rel="noopener noreferrer" style="color: #007bff;">' . $url . '</a>';
        },
        $text
    );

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

    $output = '';
    $last_message_date = '';

    foreach ($result as $row)
    {
        $user_name = '';
        $chat_message = '';
        $style = '';
        $read_status = '';
        $reply_preview = '';

        if (!empty($row['reply_to'])) {
            $reply_query = "
                SELECT chat_message, from_user_id
                FROM chat_message
                WHERE chat_message_id = '".$row['reply_to']."'
                LIMIT 1
            ";
            $reply_stmt = $connect->prepare($reply_query);
            $reply_stmt->execute();
            $reply_data = $reply_stmt->fetch(PDO::FETCH_ASSOC);

            if ($reply_data) {
                $reply_author = get_user_name($reply_data['from_user_id'], $connect);
                $reply_html = $reply_data['chat_message'];
                $reply_text = strip_tags($reply_html);

                // Try to extract image src from HTML
                preg_match('/<img[^>]+src=["\']([^"\']+)["\']/', $reply_html, $image_matches);
                $image_src = $image_matches[1] ?? '';

                // File detection
                $is_image = false;
                $is_pdf = false;

                if (!empty($image_src) && preg_match('/\.(jpg|jpeg|png|gif)$/i', $image_src)) {
                    $is_image = true;
                } elseif (preg_match('/\.pdf$/i', $reply_text)) {
                    $is_pdf = true;
                }

                // Build preview
                if ($is_image) {
                    $reply_preview = '
                        <div class="reply-preview image-layout">
                            <div class="reply-img">
                                <img src="'.$image_src.'" alt="image">
                            </div>
                            <div class="reply-content">
                                <div class="reply-author"> Reply to: '.$reply_author.'</div>
                                <div class="reply-text">Photo</div>
                            </div>
                        </div>';
                }
                else {
                    // Regular text
                    $reply_text = (strlen($reply_text) > 80) ? substr($reply_text, 0, 80) . '...' : $reply_text;
                    $reply_preview = '
                        <div class="reply-preview">
                            <div class="reply-author">📌 Reply to: '.$reply_author.'</div>
                            <div class="reply-text">'.$reply_text.'</div>
                        </div>';
                }
            }
        }

        $current_time = time();
        $message_time = strtotime($row['timestamp']);
        $message_date = date('Y-m-d', $message_time); // ✅ Get just the date

        // ✅ Insert date divider if date has changed
       // ✅ Insert date divider if date has changed
    if ($message_date !== $last_message_date) {
        if ($last_message_date !== '') {
            $output .= '</ul></div>';
        }

         $today = date('Y-m-d');
         $yesterday = date('Y-m-d', strtotime('-1 day'));

    if ($message_date === $today) {
        $formatted_date = 'Today';
    } elseif ($message_date === $yesterday) {
        $formatted_date = 'Yesterday';
    } else {
        $formatted_date = date('d M Y', $message_time);
    }

    $output .= '<div class="date-group">
        <div class="sticky-date-header">'.$formatted_date.'</div>
            <ul class="list-unstyled">';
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
        <div class="rotating-border3 profile-popup-trigger3" onclick="openProfileModal3(\''.$profile_image.'\')" style="float:left; margin-right:10px;">
            <img src="'.$profile_image.'" onerror="this.src=\'upload.png\'" class="chat-profile-img3" alt="Profile">
        </div>
        <p style="margin:0;">
            <span style="display:inline-block; margin-top:8px;">'.$user_name.'</span>
            <br><br>
            '.$reply_preview.'
            <span style="display:block; text-align: justify;">'.$chat_message.'</span>
            <br>';

if ($row['status'] != '2') {
    $output .= '<a href="javascript:void(0);" onclick="setReply(' . $row['chat_message_id'] . ', \'' .
        htmlspecialchars(get_user_name($row['from_user_id'], $connect), ENT_QUOTES) . '\', \'' .
        htmlspecialchars(strip_tags($row['chat_message']), ENT_QUOTES) . '\')">🔁 Reply</a>';
}

$output .= '
            '.$read_status.'
            <div style="font-size:11px;">
                <em>'.date('d M Y, h:i A', strtotime($row['timestamp'])).'</em>
            </div>
        </p>
    </li>';

    }
    if ($last_message_date !== '') {
        $output .= '</ul></div>';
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