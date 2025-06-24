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
        $can_delete = ($current_time - $message_time <= 10);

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
                        $seen_time = date('h:i A', strtotime($row['seen_time']));
                    } else {
                        $seen_time = date('h:i A', strtotime($row['timestamp']));
                    }
                    $read_status = '
                    <div style="float:right; text-align:right;">
                        <span style="color:blue;" title="Seen at '.$seen_time.'">✔✔</span><br>
                        <span style="font-size:10px; color:gray;">'.$seen_time.'</span>
                    </div>';
                } else {
                    // ✅ Sent but not seen
                    $sent_time = date('h:i A', strtotime($row['timestamp']));
                    $read_status = '
                    <div style="float:right; text-align:right;">
                        <span style="color:black;" title="Sent at '.$sent_time.'">✔</span>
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
                    <em>'.$row['timestamp'].'</em>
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
	foreach($result as $row)
	{
		$user_name = '';
		$chat_message = '';
		$style = '';

		$current_time = time();
		$message_time = strtotime($row['timestamp']);
		$can_delete = ($current_time - $message_time <= 10); // Allow delete within 2 seconds

		if($row["from_user_id"] == $_SESSION["user_id"])
		{
			// Sent message (own)
			if($row["status"] == '2')
			{
				$chat_message = '<em>This message has been removed</em>';
				$user_name = '<b class="text-success">You</b>';
			}
			else
			{
				$chat_message = $row["chat_message"];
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
			// Received message (others)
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
				<div style="font-size:11px;">
					<em>'.$row['timestamp'].'</em>
				</div>
			</p>
		</li>';
	}
	$output .= '</ul>';

	// ✅ Mark group messages as read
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