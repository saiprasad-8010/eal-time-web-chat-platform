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

    foreach($result as $row)
    {
        $user_name = '';
        $chat_message = '';
        $style = '';
        $read_status = '';

        $current_time = time();
        $message_time = strtotime($row['timestamp']);
        // $can_delete = ($current_time - $message_time <= 2);
        $can_delete = ($row['status'] == '1'); // Only allow delete if not yet seen

        if($row["from_user_id"] == $from_user_id)
        {
            // Sent message
            if($row["status"] == '2')
            {
                $chat_message = '<em>This message has been removed</em>';
                $user_name = '<b class="text-success">You</b>';
            }
            else
            {
                $chat_message = $row['chat_message'];
				date_default_timezone_set("Asia/Kolkata"); // Set timezone

				if ($row["status"] == '0') {
					// ✅ Seen
					if (!empty($row['seen_time'])) {
						$seen_time = date('d M Y, h:i A', strtotime($row['seen_time']));
					} else {
						$seen_time = date('d M Y, h:i A', strtotime($row['timestamp']));
					}

					$read_status = '
					<div style="float:right; text-align:right;">
						<span style="color:blue;" title="Seen at '.$seen_time.'">✔✔</span><br>
						<span style="font-size:10px; color:gray;">'.$seen_time.'</span>
					</div>';
				} else {
					// ✅ Sent but not seen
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
            // Received message
            if($row["status"] == '2')
            {
                $chat_message = '<em>This message has been removed</em>';
            }
            else
            {
                $chat_message = $row["chat_message"];
            }
            $user_name = '<b class="text-danger">'.get_user_name($row['from_user_id'], $connect).'</b>';
            $style = 'background-color:#ffffff; float:left; text-align:left;';
        }

        $output .= '
        <li style="clear:both; margin-bottom:10px; padding:10px; border-radius:15px; width:90%; '.$style.'">
            <p style="margin:0;">'.$user_name.'<br>'.$chat_message.'
                '.$read_status.'
                <div style="font-size:11px;">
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
		echo "<script>console.log(' individual Unseen Count: " . $count . "');</script>";

		$output = '<span class="label label-success">'.$count.'</span>';
	}
	return $output;
}


function count_unseen_group_message($user_id, $connect)
{
	// Select all group chat messages (to_user_id = 0) that:
	// - are not sent by the current user
	// - are marked as 'unseen' (status = 1)
	$query = "
	SELECT * FROM chat_message
	WHERE to_user_id = '0'
	AND from_user_id != :user_id
	AND status = '1'
	";

	$statement = $connect->prepare($query);
	$statement->execute([':user_id' => $user_id]);

	$count = $statement->rowCount();
	$output = '';

	if ($count > 0) {
		$output = '<span class="label label-warning">'.$count.'</span>';

	}

	return $output;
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
//         $read_status = ''; // Removed logic that assigns check marks

//         $current_time = time();
//         $message_time = strtotime($row['timestamp']);
//         $can_delete = ($current_time - $message_time <= 10);

//         if ($row["from_user_id"] == $_SESSION["user_id"])
//         {
//             // Sent group message
//             if ($row["status"] == '2') {
//                 $chat_message = '<em>This message has been removed</em>';
//                 $user_name = '<b class="text-success">You</b>';
//             } else {
//                 $chat_message = $row["chat_message"];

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
//             // Received message
//             if ($row["status"] == '2') {
//                 $chat_message = '<em>This message has been removed</em>';
//             } else {
//                 $chat_message = $row["chat_message"];
//             }

//             $user_name = '<b class="text-danger">'.get_user_name($row['from_user_id'], $connect).'</b>';
//             $style = 'background-color:#ffffff; float:left; text-align:left;';
//         }

//         $output .= '
//         <li style="clear:both; margin-bottom:10px; padding:10px; border-radius:15px; width:90%; '.$style.'">
//             <p style="margin:0;">'.$user_name.'<br>'.$chat_message.'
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

    foreach ($result as $row)
    {
        $user_name = '';
        $chat_message = '';
        $style = '';
        $read_status = '';

        $current_time = time();
        $message_time = strtotime($row['timestamp']);
        // ✅ If current user is the sender
        if ($row["from_user_id"] == $_SESSION["user_id"])
        {
            // Removed message
            if ($row["status"] == '2') {
                $chat_message = '<em>This message has been removed</em>';
                $user_name = '<b class="text-success">You</b>';
            } else {
                $chat_message = $row["chat_message"];

                // ✅ Count how many users have seen it (excluding sender)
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

                // ✅ Count total group members (excluding sender)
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
                    $read_status = '
                    <div style="float:right; text-align:right;">
                        <span style="color:black;">✔</span>
                    </div>';
                } elseif ($total_seen < $total_members) {
                    $read_status = '
                    <div style="float:right; text-align:right;">
                        <span style="color:black;">✔✔</span>
                    </div>';
                } else {
                    // ✅ All members have seen → show blue ✔✔ and latest seen time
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

                // ✅ Delete button if allowed
                if ($total_seen === 0) {
                    // Allow delete if no one has seen it yet
                    $user_name = '<button type="button" class="btn btn-danger btn-xs remove_chat" id="'.$row['chat_message_id'].'">x</button>&nbsp;<b class="text-success">You</b>';
                } else {
                    // Message seen by at least one person — no delete
                    $user_name = '<b class="text-success">You</b>';
                }
             }

            $style = 'background-color:#dcf8c6; float:right; text-align:left;';
        }
        else
        {
            // ✅ Received message
            if ($row["status"] == '2') {
                $chat_message = '<em>This message has been removed</em>';
            } else {
                $chat_message = $row["chat_message"];

                // ✅ Insert seen record if not already exists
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
            $read_status = ''; // ✅ No checkmarks for received messages
        }

        // ✅ Render message row
        $output .= '
        <li style="clear:both; margin-bottom:10px; padding:10px; border-radius:15px; width:90%; '.$style.'">
            <p style="margin:0;">'.$user_name.'<br>'.$chat_message.'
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