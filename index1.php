<!--
//index.php
!-->

<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
include('database_connection.php');

if (!isset($_SESSION['user_id']) && isset($_COOKIE['rememberme'])) {
    $token = $_COOKIE['rememberme'];
    $stmt = $connect->prepare("SELECT * FROM login WHERE remember_token = ?");
    $stmt->execute([$token]);
    $user = $stmt->fetch();

    if ($user) {
        $_SESSION['user_id'] = $user['user_id'];
        $_SESSION['username'] = $user['username'];
    }
}

if (!isset($_SESSION['user_id'])) {
    header("location:login.php");
    exit;
}

?>

<html>
    <head>
		<meta http-equiv="content-type" content="text/html; charset=utf-8">
		<meta http-equiv="X-UA-Compatible" content="IE=edge">
		<meta name="viewport" content="width=device-width, initial-scale=1" />
        <title>Talk Fast. Talk Free.</title>
		<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
		<!-- <script src="https://cdn.jsdelivr.net/npm/jquery-textcomplete@1.3.4/dist/jquery.textcomplete.min.js"></script> -->
        <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Sofia&effect=fire">
		<link rel="stylesheet" href="//code.jquery.com/ui/1.12.1/themes/base/jquery-ui.css">
        <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/3.3.7/css/bootstrap.min.css">
        <link rel="stylesheet" href="https://cdn.rawgit.com/mervick/emojionearea/master/dist/emojionearea.min.css">
		<script src="https://code.jquery.com/jquery-1.12.4.js"></script>
  		<script src="https://code.jquery.com/ui/1.12.1/jquery-ui.js"></script>
  		<script src="https://cdn.rawgit.com/mervick/emojionearea/master/dist/emojionearea.min.js"></script>
  		<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery.form/4.2.2/jquery.form.js"></script>
		<script src="https://cdn.jsdelivr.net/npm/jquery-textcomplete@1.3.4/dist/jquery.textcomplete.min.js"></script>
	</head>
	<body style="background-color:rgb(215, 240, 233);">
		       <div class="container">
			<br />

			<h2 align="center" class="font-effect-fire sofia-fire" style="font-size: 34px; font-weight: bold; color:rgb(5, 83, 126);">
             Talk Fast. Talk Free.
             </h2>
			<div class="row">
				<div class="col-md-8 col-sm-6">
					<h4 style="font-family: Arial, sans-serif; font-weight: bold; font-size: 15px; color:rgb(179, 8, 142);">Group Chat Here</h4>
				</div>

				<div class="col-md-2 col-sm-3 d-flex align-items-center">
    <input type="hidden" id="is_active_group_chat_window" value="no" />

    <button type="button" name="group_chat" id="group_chat" class="btn btn-primary btn-md">
        Group Chat
    </button>

    <span id="unseen_group_message" style="margin-left: 0px; color: white; padding: 3px 7px; border-radius: 15px; font-size: 25px;"  >
        <?php echo count_unseen_group_message($_SESSION['user_id'],$connect); ?>
    </span>
</div>


				<div class="col-md-2 col-sm-3">
				<p align="right">
                  Hi - <?php echo $_SESSION['username']; ?> -
                  <!-- <a href="profile.php">Profile</a> |
                  <a href="logout.php">Logout</a> -->
				  <a href="profile.php">👤 Profile</a><br>
                <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>


                </p>

				</div>
			</div>
			<div class="table-responsive">

				<div id="user_details"></div>
				<div id="user_model_details"></div>
			</div>
			<br />
			<br />

		</div>

    </body>
</html>

<style>

.chat_message_area
{
	position: relative;
	width: 100%;
	height: auto;
	background-color: #FFF;
    border: 5px solid #CCC;
    border-radius: 3px;
}

#group_chat_message
{
	width: 100%;
	height: auto;
	min-height: 80px;
	overflow: auto;
	padding:6px 24px 6px 12px;
}
.image_upload
{
	position: absolute;
	top:6px;
	right:30px;
}
.image_upload > form > input
{
    display: none;
}

.image_upload img
{
    width: 24px;
    cursor: pointer;
}
.sofia-fire {
        font-family: "Sofia", sans-serif;
    }

</style>

<div id="group_chat_dialog" style="background-color:#d4edda;"title="Group Chat Window">
	<div id="group_chat_history" style="background-color:#075E54; height:400px; border:3px solid #ccc; overflow-y: scroll; margin-bottom:24px; padding:16px;">

	</div>
	<div class="form-group">
		<!--<textarea name="group_chat_message" id="group_chat_message" class="form-control"></textarea>!-->
		<div class="chat_message_area">
			<div id="group_chat_message" contenteditable class="form-control">
			<!-- <textarea id="group_chat_message" class="form-control"></textarea> -->


			</div>
			<div class="image_upload">
				<form id="uploadImage" method="post" action="upload.php">
					<label for="uploadFile"><img src="upload.png" /></label>
					<input type="file" name="uploadFile" id="uploadFile" accept=".jpg, .png, .pdf" />
				</form>
			</div>


			<div id="uploading_status" style="display:none; color: #555; font-size: 14px; margin-left: 10px;">
  <img src="spinner.gif" style="width: 18px; vertical-align: middle;"> Uploading...
</div>

		</div>
	</div>
	<div class="form-group" align="right">
		<!-- <button type="button" name="send_group_chat" id="send_group_chat" class="btn btn-info">Send o bhai</button> -->
		<button type="button" name="send_group_chat" id="send_group_chat" class="btn btn-info "	style="background-color:#25D366; border:none;">
	<img src="send.png" alt="Send" style="height:40px; width: 60px; margin-right:6px;">
</button>


	</div>
</div>


<script>
$(document).ready(function(){

	$('#group_chat_message').emojioneArea({
        pickerPosition: "top",
        toneStyle: "bullet"
    });

	fetch_user();

	setInterval(function(){
		update_last_activity();
		fetch_user();
		update_chat_history_data();
		fetch_group_chat_history();
	}, 500);

	function fetch_user()
	{
		$.ajax({
			url:"fetch_user.php",
			method:"POST",
			success:function(data){
				$('#user_details').html(data);
			}
		})
	}

	function update_last_activity()
	{
		$.ajax({
			url:"update_last_activity.php",
			success:function()
			{

			}
		})
	}

// 	function update_last_activity() {
//     $.ajax({
//         url: "update_last_activity.php",
//         success: function(response) {
//             console.log("update_last_activity.php executed");
//             console.log("Server response:", response); // Debug server output
//         },
//         error: function(xhr, status, error) {
//             console.error("AJAX error:", error);
//         }
//     });
// }


	function make_chat_dialog_box(to_user_id, to_user_name)
	{
		var modal_content = '<div style="background-color:#d4edda; color:#075E54;" id="user_dialog_'+to_user_id+'" class="user_dialog" title="You have chat with '+to_user_name+'">';

		// var modal_content = '<div style=" background-color:#d4edda; color:#333;" id="user_dialog_'+to_user_id+'" class="user_dialog" title="You have chat with '+to_user_name+'">';
		modal_content += '<div style="height:400px; background-color:#075E54; color:#333; border:4px solid #ccc; overflow-y: scroll; margin-bottom:24px; padding:16px;" class="chat_history" data-touserid="'+to_user_id+'" id="chat_history_'+to_user_id+'">';
		// modal_content += fetch_user_chat_history(to_user_id);
		modal_content += ' class="chat_history" data-touserid="'+to_user_id+'" id="chat_history_'+to_user_id+'">';
		modal_content += '</div>';
		modal_content += '<div class="form-group">';
		modal_content += '<textarea name="chat_message_'+to_user_id+'" id="chat_message_'+to_user_id+'" class="form-control chat_message"></textarea>';
     	modal_content += '</div><div class="form-group" align="right">';
		modal_content += '<button type="button" name="send_chat" id="' + to_user_id + '" class="btn send_chat" style="background-color:#25D366; border:none;">' +
                 '<img src="send.png" alt="Send" style="height:40px; width:60px; margin-right:6px;">' +
                 '</button>';
		$('#user_model_details').html(modal_content);

		fetch_user_chat_history(to_user_id, function() {
		setTimeout(function() {
			var chatBox = $('#chat_history_' + to_user_id);
			chatBox.scrollTop(chatBox[0].scrollHeight);
		}, 10); // 100ms delay
	});
	}

	$(document).on('click', '.start_chat', function(){
		var to_user_id = $(this).data('touserid');
		var to_user_name = $(this).data('tousername');
		if ($("#group_chat_dialog").dialog("isOpen") === true) {
        $("#group_chat_dialog").dialog("close");
        $('#is_active_group_chat_window').val('no');
        }
	  	$(".user_dialog").each(function () {
        $(this).dialog('destroy').remove(); // removes from DOM
       });

		make_chat_dialog_box(to_user_id, to_user_name);
		$("#user_dialog_"+to_user_id).dialog({
			autoOpen:false,
			width:380,
            position: {
		my: "center",
		at: "bottom-80",
		of: window
	}
		});
		$('#user_dialog_'+to_user_id).dialog('open');
		$('#chat_message_'+to_user_id).emojioneArea({
			pickerPosition:"top",
			toneStyle: "bullet"
		});
	});

	$(document).on('click', '.send_chat', function(){
		var to_user_id = $(this).attr('id');
		var chat_message = $.trim($('#chat_message_'+to_user_id).val());
		if(chat_message != '')
		{
			$.ajax({
				url:"insert_chat.php",
				method:"POST",
				data:{to_user_id:to_user_id, chat_message:chat_message},
				success:function(data)
				{
					//$('#chat_message_'+to_user_id).val('');
					var element = $('#chat_message_'+to_user_id).emojioneArea();
					element[0].emojioneArea.setText('');
					$('#chat_history_'+to_user_id).html(data);
					// $('#chat_history_'+to_user_id).scrollTop($('#chat_history_'+to_user_id)[0].scrollHeight); // scroll to bottom
					var chatBox = $('#chat_history_' + to_user_id);
					chatBox.scrollTop(chatBox[0].scrollHeight);

				}

			})
		}
		else
		{
			alert('Type something');
		}
	});

	function update_chat_history_data()
	{
		$('.chat_history').each(function(){
			var to_user_id = $(this).data('touserid');
			fetch_user_chat_history(to_user_id);
		});
	}

	$(document).on('click', '.ui-button-icon', function(){
		$('.user_dialog').dialog('destroy').remove();
		$('#is_active_group_chat_window').val('no');
	});

	$(document).on('focus', '.chat_message', function(){
		var is_type = 'yes';
		$.ajax({
			url:"update_is_type_status.php",
			method:"POST",
			data:{is_type:is_type},
			success:function()
			{

			}
		})
	});

	$(document).on('blur', '.chat_message', function(){
		var is_type = 'no';
		$.ajax({
			url:"update_is_type_status.php",
			method:"POST",
			data:{is_type:is_type},
			success:function()
			{

			}
		})
	});

	$('#group_chat_dialog').dialog({
		autoOpen:false,
		width:380,
		position: {
		my: "center",
		at: "bottom-80",
		of: window
	}
	});

    $('#group_chat').click(function(){
		$(".user_dialog").each(function () {
        $(this).dialog('destroy').remove();
    });

    // ✅ Close group chat if already open, then reopen (optional logic)
    if ($('#group_chat_dialog').dialog("isOpen") === false) {
        $('#group_chat_dialog').dialog('open');
    }
	$('#is_active_group_chat_window').val('yes');

	$('#group_chat_message').emojioneArea({
        pickerPosition: "top",
        toneStyle: "bullet"
    });
});

$('#send_group_chat').click(function () {
	let htmlContent = $.trim($('#group_chat_message').html());
	let textContent = $.trim($('#group_chat_message').data("emojioneArea").getText());
	let action = 'insert_data';

	// Determine which content to send: HTML (possibly containing image) or text
	let chat_message = htmlContent !== '' ? htmlContent : textContent;

	if (chat_message !== '') {
		$.ajax({
			url: "group_chat.php",
			method: "POST",
			data: { chat_message: chat_message, action: action },
			success: function (data) {
				// Clear both HTML and emojioneArea to be safe
				$('#group_chat_message').html('');
				if ($('#group_chat_message')[0].emojioneArea) {
					$('#group_chat_message')[0].emojioneArea.setText('');
				}

				// Update chat history
				$('#group_chat_history').html(data);

				// Scroll to bottom
				var chatBox = $('#group_chat_history');
				chatBox.scrollTop(chatBox[0].scrollHeight);
			}
		});
	} else {
		alert('Type something or select an image');
	}
});


function fetch_user_chat_history(to_user_id, callback = null) {
	const chatBox = $('#chat_history_' + to_user_id);

	// Save current scroll height and scrollTop
	const previousScrollHeight = chatBox[0].scrollHeight;
	const previousScrollTop = chatBox.scrollTop();
	//  console.log(previousScrollHeight);

	// Check if user is near the bottom (within 50px)
	const isNearBottom = (previousScrollHeight - previousScrollTop - chatBox.outerHeight()) < 50;

	$.ajax({
		url: "fetch_user_chat_history.php",
		method: "POST",
		data: { to_user_id: to_user_id },
		success: function(data) {
			// Update chat content
			chatBox.html(data);

			const newScrollHeight = chatBox[0].scrollHeight;
			if (newScrollHeight !== previousScrollHeight) {
				console.log("change previousScrollHeight");
				// chatBox.scrollTop(chatBox[0].scrollHeight);

			}
			//console.log(newScrollHeight);
			// chatBox.scrollTop(newScrollHeight);


			if (isNearBottom) {
				// User was at bottom → keep them at bottom
				// chatBox.scrollTop(newScrollHeight);
			} else if (newScrollHeight > previousScrollHeight) {
				// Size increased and user is NOT at bottom
				console.log("size can increase");
				chatBox.scrollTop(chatBox[0].scrollHeight);

				// Option 1: Scroll to top (your original idea)
				// chatBox.scrollTop(previousScrollTop + scrollDiff);
				// Option 2 (RECOMMENDED): Keep position or show notification
				// chatBox.scrollTop(previousScrollTop + (newScrollHeight - previousScrollHeight));
			} else {
				// Maintain relative scroll position (no major size change)
				// const scrollDiff = newScrollHeight - previousScrollHeight;
				console.log("scrollDiff");

				// chatBox.scrollTop(previousScrollTop + scrollDiff);
			}

			// Optional callback
			if (typeof callback === 'function') {
				callback();
			}
		}
	});
}


	$('#uploadFile').on('change', function(){
		$('#uploadImage').ajaxSubmit({
			target: "#group_chat_message",
			resetForm: true
		});
	});

	$(document).on('click', '.remove_chat', function(){
		var chat_message_id = $(this).attr('id');
		if(confirm("Are you sure you want to remove this chat?"))
		{
			$.ajax({
				url:"remove_chat.php",
				method:"POST",
				data:{chat_message_id:chat_message_id},
				success:function(data)
				{
					update_chat_history_data();
				}
			})
		}
	});

});

let previousScrollHeight = 0;

function fetch_group_chat_history() {
    var group_chat_dialog_active = $('#is_active_group_chat_window').val();
    var action = "fetch_data";

    if (group_chat_dialog_active === 'yes') {
        const chatBox = $('#group_chat_history');
        const previousContent = $.trim(chatBox.html());
		const currentScrollHeight = chatBox[0].scrollHeight;

        $.ajax({
            url: "group_chat.php",
            method: "POST",
            data: { action: action },
            success: function (newData) {
                const trimmedNewData = $.trim(newData);
                if (previousContent !== trimmedNewData) {
                    chatBox.html(trimmedNewData);

					const changeheight=currentScrollHeight !== previousScrollHeight;
					  if(changeheight) {
						setTimeout(() => {
                        console.log("change previousScrollHeight");
						previousScrollHeight = currentScrollHeight;
                        chatBox.scrollTop(chatBox[0].scrollHeight);
                        // previousScrollHeight = currentScrollHeight;
						},50);
                       }

					// $.ajax({
                    //     url: 'mark_group_messages_read.php',
                    //     method: 'POST'
                    // });
                }
            }
        });
    }
}


function fetch_unseen_group_message() {
    $.ajax({
        url: 'fetch_unseen_group.php',
        method: 'POST',
        success: function(data) {
            $('#unseen_group_message').html(data);
        }
    });
}

// Update group chat badge every 5 seconds
setInterval(function() {
    fetch_unseen_group_message();
}, 500);

  // Disable right-click context menu
//   document.addEventListener('contextmenu', event => event.preventDefault());

//   // Disable keyboard shortcuts
//   document.onkeydown = function(e) {
//     // F12
//     if (e.keyCode === 123) {
//       return false;
//     }

//     // Ctrl+Shift+I (Windows)
//     if (e.ctrlKey && e.shiftKey && e.keyCode === 'I'.charCodeAt(0)) {
//       return false;
//     }

//     // Ctrl+U (Windows)
//     if (e.ctrlKey && e.keyCode === 'U'.charCodeAt(0)) {
//       return false;
//     }

//     // Cmd+Option+I (Mac)
//     if (e.metaKey && e.altKey && e.keyCode === 'I'.charCodeAt(0)) {
//       return false;
//     }

//     // Cmd+U (Mac)
//     if (e.metaKey && e.keyCode === 'U'.charCodeAt(0)) {
//       return false;
//     }

//     // Cmd+Shift+C (Mac Inspect)
//     if (e.metaKey && e.shiftKey && e.keyCode === 'C'.charCodeAt(0)) {
//       return false;
//     }

// //   Cmd+Option+C (Mac Console)
//     if (e.metaKey && e.altKey && e.keyCode === 'C'.charCodeAt(0)) {
//       return false;
//     }
//   };
</script>
