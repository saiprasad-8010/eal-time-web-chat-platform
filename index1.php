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
  		<!-- <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script> -->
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

    </body>
</html>

<style>
  .reply-preview.file-layout {
  background-color:rgb(243, 206, 206);
  border-left: 4px solid #4caf50; /* Green bar */
  padding: 8px 12px;
  margin: 6px 0;
  border-radius: 6px;
  font-family: Arial, sans-serif;
  font-size: 14px;
  max-width: 90%;
  word-wrap: break-word;
}

.reply-preview {
  background-color:rgb(207, 154, 229);
  padding: 6px;
  border-left: 3px solid #25D366;
  margin-bottom: 5px;
  font-size: 13px;
  border-radius: 6px;
}

.reply-preview .reply-img img {
  max-height: 50px;
  border-radius: 4px;
}

.reply-preview.image-layout {
  display: flex;
  align-items: center;
  gap: 10px;
}

.reply-author {
  font-weight: bold;
  color: #075E54;
  margin-bottom: 2px;
}

.reply-text {
  color: #333;
  white-space: pre-wrap;
  word-break: break-word;
}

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
  overflow-y: auto;

}
.date-group {
  width: 100%;
  margin-bottom: 5px;
  clear: both;
  position: relative;
}

.sticky-date-header {
  position: sticky;
  top: 0;
  z-index: 10;
  background:rgb(22, 243, 224);
  padding: 8px 15px;
  margin: 30px auto; /* adds space above & below, centers horizontally */
  font-weight: bold;
  color: #333;
  border-radius: 20px;
  box-shadow: 0 2px 5px rgba(0,0,0,0.1);
  width: fit-content;
  max-width: 80%;
  margin: 0 auto; /* ⬅️ center horizontally */
  text-align: center;
}
/* Make sure messages are block-aligned */
.date-group ul.list-unstyled {
  padding-left: 0;
  margin: 0;
  list-style: none;
  overflow: hidden;
  width: 100%;
}

/* Chat message bubble */
.date-group li {
  display: block;
  clear: both;
  margin-bottom: 10px;
  padding: 10px;
  border-radius: 15px;
  width: 90%;
  margin-top: 10px;
  margin-bottom: 10px;
  word-wrap: break-word;
  overflow-wrap: break-word;
}

/* Ensure container scroll doesn't clip */
#chat_history_area {
  overflow-y: auto;
  height: 100%;
  padding-bottom: 50px; /* space for sticky */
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
.profile-popup-trigger {
  cursor: pointer;
  transition: transform 0.2s ease;
}

.profile-popup-trigger:hover {
  transform: scale(1.1);
}
#modalImage {
  width: 100%;
  max-width: 600px;
  height: auto;
  border: 5px solid white;
  border-radius: 10px;
  box-shadow: 0 0 15px #fff;
}
#profileModal {
  display: none;
  position: fixed;
  top: 0; left: 0;
  width: 100%; height: 100%;
  background: rgba(0, 0, 0, 0.8);
  z-index: 9999;

  display: flex;                /* Make it flexbox */
  justify-content: center;     /* Center horizontally */
  align-items: center;         /* Center vertically */
}
.chat-img {
  max-width: 200px;
  cursor: pointer;
  border-radius: 10px;
}
.whatsappimg-popup-trigger4 {
  cursor: pointer;
  transition: transform 0.2s ease;
}
#profileModal4 {
  display: none;
  position: fixed;
  top: 0; left: 0;
  width: 100%; height: 100%;
  background: rgba(0, 0, 0, 0.8);
  z-index: 9999;
  display: flex;
  justify-content: center;
  align-items: center;
}

#modalImage4 {
  width: 100%;
  max-width: 600px;
  height: auto;
  border: 5px solid white;
  border-radius: 10px;
  box-shadow: 0 0 15px #fff;
}
.profile-popup-trigger2 {
  cursor: pointer;
  transition: transform 0.2s ease;
}

.profile-popup-trigger2:hover {
  transform: scale(1.1);
}

#profileModal2 {
  display: none;
  position: fixed;
  top: 0; left: 0;
  width: 100%; height: 100%;
  background: rgba(0, 0, 0, 0.8);
  z-index: 9999;
  display: flex;
  justify-content: center;
  align-items: center;
}

#modalImage2 {
  width: 100%;
  max-width: 600px;
  height: auto;
  border: 5px solid white;
  border-radius: 10px;
  box-shadow: 0 0 15px #fff;
}


/* Outer rotating border container */
.rotating-border2 {
  position: relative;
  display: inline-block;
  width: 74px;   /* 62px image + 6px margin on each side */
  height: 74px;
  border-radius: 50%;
  overflow: hidden;
}

/* Animated rotating border */
.rotating-border2::before {
  content: "";
  position: absolute;
  top: -6px;
  left: -6px;
  width: 86px;   /* 74px + 6px*2 offset */
  height: 86px;
  border-radius: 50%;
  background: conic-gradient(
    rgb(11, 10, 13),
    rgb(170, 221, 243),
    rgb(35, 20, 37),
    rgb(212, 247, 16),
    rgb(49, 47, 37),
    rgb(245, 47, 196)
  );
  z-index: 0;
  animation: rotate-border 2s linear infinite;
}

/* Profile image */
.chat-profile-img2 {
  width: 62px;
  height: 62px;
  border-radius: 50%;
  object-fit: cover;
  position: relative;
  z-index: 1;
  padding: 0; /* no internal padding inside image */
  margin: 6px;
}

/* Animation keyframes */
@keyframes rotate-border {
  0% {
    transform: rotate(0deg);
  }
  100% {
    transform: rotate(360deg);
  }
}
#downloadImageLink:hover {
  background-color: #444;
  color: white;
}
#downloadImageLink2:hover {
  background-color: #444;
  color: white;
}

.profile-popup-trigger3 {
  cursor: pointer;
  transition: transform 0.2s ease;
}

.profile-popup-trigger3:hover {
  transform: scale(1.1);
}

#profileModal3 {
  display: none;
  position: fixed;
  top: 0; left: 0;
  width: 100%; height: 100%;
  background: rgba(0, 0, 0, 0.8);
  z-index: 9999;
  display: flex;
  justify-content: center;
  align-items: center;
}

#modalImage3 {
  width: 100%;
  max-width: 600px;
  height: auto;
  border: 5px solid white;
  border-radius: 10px;
  box-shadow: 0 0 15px #fff;
}

/* Smaller rotating border container */
.rotating-border3 {
  position: relative;
  display: inline-block;
  width: 48px;  /* 40px image + 4px margin on each side */
  height: 48px;
  border-radius: 50%;
  overflow: hidden;
}

/* Animated rotating border */
.rotating-border3::before {
  content: "";
  position: absolute;
  top: -4px;
  left: -4px;
  width: 56px;   /* 48px + 4px*2 offset */
  height: 56px;
  border-radius: 50%;
  background: conic-gradient(
    rgb(11, 10, 13),
    rgb(13, 211, 250),
    rgb(35, 20, 37),
    rgb(184, 252, 141),
    rgb(39, 38, 30),
    rgb(238, 205, 201)
  );
  z-index: 0;
  animation: rotate-border 2s linear infinite;
}

/* Profile image inside minimized border */
.chat-profile-img3 {
  width: 40px;
  height: 40px;
  border-radius: 50%;
  object-fit: cover;
  position: relative;
  z-index: 1;
  margin: 4px;
}
</style>

<div id="group_chat_dialog" style="background-color:#d4edda;" title="Group Chat Window">
  <div id="group_chat_history" style="background-color:#075E54; height:400px; border:3px solid #ccc; overflow-y: scroll; margin-bottom:24px; padding:16px;">
  </div>

  <div class="form-group">
    <div class="chat_message_area">

      <div id="reply_preview_container" style="display: none; background-color: #f0f0f0; border-left: 4px solidrgb(138, 37, 211); padding: 8px; margin-bottom: 5px;">
        <strong id="reply_user"></strong><br>
        <span id="reply_text" style="font-size: 12px;"></span>
        <button onclick="cancelReply()" style="float:right; border:none; background:none; margin-top: -20px; margin-right: -8px;">❌</button>      </div>

      <!-- ✅ contenteditable message input -->
      <div id="group_chat_message" contenteditable class="form-control"></div>

      <!-- ✅ moved hidden input OUTSIDE the contenteditable -->
      <input type="hidden" id="reply_to_id" value="">

      <div class="image_upload">
        <form id="uploadImage" method="post" enctype="multipart/form-data" action="upload.php">
          <label for="uploadFile"><img src="upload.png" /></label>
          <input type="file" name="uploadFile" id="uploadFile" accept=".jpg, .png, .pdf" />
        </form>
      </div>

      <div id="uploading_status" style="display:none; font-size: 20px; color:rgb(2, 93, 6); margin-left: 10px;">
        <img src="https://i.gifer.com/ZZ5H.gif" style="width: 18px; vertical-align: middle; margin-right: 6px;">
        <span style="font-weight: bold;">Uploading...</span>
      </div>

<div id="file_preview_area"></div>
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
// Called when user clicks "Reply" on a message
// Called when user clicks "Reply" on a message
function setReply(id, username, message) {
  const chatBox = $('#group_chat_history');
  // console.log("click sent reply");
  chatBox.scrollTop(chatBox[0].scrollHeight);
  $('#reply_to_id').val(id);
  $('#reply_user').text(username);
  $('#reply_text').text(message.length > 80 ? message.substring(0, 80) + '...' : message);
  $('#reply_preview_container').show();
}

// Cancel reply
function cancelReply() {
  $('#reply_to_id').val('');
  $('#reply_user').text('');
  $('#reply_text').text('');
  $('#reply_preview_container').hide();
}
function setReply2(message_id, user_id, username, message) {
  console.log("Replying to message ID:", message_id);
  var chatBox = $('#chat_history_' + user_id);
	chatBox.scrollTop(chatBox[0].scrollHeight);

  if (typeof message !== "string") {
    message = ''; // Prevent crash
  }
  $('#reply_to_id_' + user_id).val(message_id); // store chat_message_id, not user_id
  $('#reply_user_' + user_id).text(username);
  $('#reply_text_' + user_id).text(message.length > 80 ? message.substring(0, 80) + '...' : message);
  $('#reply_preview_container_' + user_id).show();
}

function cancelReply2(user_id) {
  $('#reply_to_id_' + user_id).val('');
  $('#reply_user_' + user_id).text('');
  $('#reply_text_' + user_id).text('');
  $('#reply_preview_container_' + user_id).hide();
}

  function openProfileModal3(imageSrc) {
  document.getElementById("modalImage3").src = imageSrc || 'upload.png';
  document.getElementById("profileModal3").style.display = "flex";
}

function closeProfileModal3() {
  document.getElementById("profileModal3").style.display = "none";
}
function openProfileModal2(imageSrc) {
  const modalImage = document.getElementById("modalImage2");
  const downloadLink = document.getElementById("downloadImageLink2");

  modalImage.src = imageSrc || 'upload.png';
  downloadLink.href = imageSrc || 'upload.png';
  downloadLink.download = 'profile_image.jpg'; // You can change filename here

  document.getElementById("profileModal2").style.display = "flex";
}

function closeProfileModal2() {
  document.getElementById("profileModal2").style.display = "none";
}
function openProfileModal4(imageSrc) {
  const modalImage = document.getElementById("modalImage4");
  const downloadLink = document.getElementById("downloadImageLink4");

  modalImage.src = imageSrc || 'upload.png';
  downloadLink.href = imageSrc || 'upload.png';
  downloadLink.download = 'whatsappimage.jpg'; // You can change filename here

  document.getElementById("profileModal4").style.display = "flex";
}

function closeProfileModal4() {
  document.getElementById("profileModal4").style.display = "none";
}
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

$(document).ready(function(){

  fetch_user();

  $('#refresh_user_list').on('click', function() {
    fetch_user();
  });

  function fetch_user() {
    $.ajax({
      url: "fetch_user.php",
      method: "POST",
      success: function(data) {
        $('#user_details').html(data);

        // Attach click handler after content is loaded
        $('.profile-popup-trigger').on('click', function() {
          var imgSrc = $(this).data('img');
          $('#modalImage').attr('src', imgSrc);
          $('#profileModal').fadeIn();
        });
      },
      error: function() {
        // $('#user_details').html('<p style="color:red;">Failed to load user list</p>');
      }
    });
  }

  // Close modal when clicking the close button or outside the image
  $('#closeModal, #profileModal').on('click', function(e) {
    if (e.target.id === 'profileModal' || e.target.id === 'closeModal') {
      $('#profileModal').fadeOut();
    }
  });

});


function fetch_user() {
  $.ajax({
    url: "fetch_user.php",
    method: "POST",
    success: function(data) {
      $('#user_details').html(data);

      $('.profile-popup-trigger').on('click', function() {
        var imgSrc = $(this).data('img');
        $('#modalImage').attr('src', imgSrc);
        $('#downloadImageLink').attr('href', imgSrc);
        $('#profileModal').fadeIn();
      });
    },
    error: function() {
      // $('#user_details').html('<p style="color:red;">Failed to load user list</p>');
    }
  });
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

// function make_chat_dialog_box(to_user_id, to_user_name,profile_image)
// {
// var modal_content = '<div style="background-color:#d4edda; color:#075E54;" id="user_dialog_' + to_user_id + '" class="user_dialog" title="">';
// modal_content += '<div style="display: flex; align-items: center; padding: 4px 6px; background-color:rgb(2, 30, 12); color: white; border-bottom: 1px solid #ccc;">';
// modal_content += '<div class="rotating-border2 profile-popup-trigger2" onclick="openProfileModal2(\'' + profile_image + '\')" style="margin-right: 6px;">';
// modal_content += '<img src="' + profile_image + '" onerror="this.src=\'upload.png\'" class="chat-profile-img2" alt="Profile">';
// modal_content += '</div>';
// modal_content += '<span style="font-size: 22px; font-weight: bold; color:rgb(118, 224, 238);">' + to_user_name + '</span>';
// modal_content += '</div>';
// modal_content += '<div style="height:400px; background-color:#075E54; color:#333; border:4px solid #ccc; overflow-y: scroll; margin-bottom:24px; padding:16px;" class="chat_history" data-touserid="'+to_user_id+'" id="chat_history_'+to_user_id+'">';
// modal_content += '</div>';
// modal_content += '<div class="form-group">';
// modal_content += '<textarea name="chat_message_'+to_user_id+'" id="chat_message_'+to_user_id+'" class="form-control chat_message"></textarea>';
// modal_content += '</div><div class="form-group" align="right">';
// modal_content += '<button type="button" name="send_chat" id="' + to_user_id + '" class="btn send_chat" style="background-color:#25D366; border:none;">' +
//                  '<img src="send.png" alt="Send" style="height:40px; width:60px; margin-right:6px;">' +
//                  '</button>';

// 	$('#user_model_details').html(modal_content);

// 	fetch_user_chat_history(to_user_id, function() {
// 		setTimeout(function() {
// 			var chatBox = $('#chat_history_' + to_user_id);
// 			chatBox.scrollTop(chatBox[0].scrollHeight);
// 		}, 10);
// 	});
// }



function make_chat_dialog_box(to_user_id, to_user_name, profile_image) {
  var modal_content = '<div style="background-color:#d4edda; color:#075E54;" id="user_dialog_' + to_user_id + '" class="user_dialog" title="">';
  modal_content += '<div style="display: flex; align-items: center; padding: 4px 6px; background-color:rgb(2, 30, 12); color: white; border-bottom: 1px solid #ccc;">';
  modal_content += '<div class="rotating-border2 profile-popup-trigger2" onclick="openProfileModal2(\'' + profile_image + '\')" style="margin-right: 6px;">';
  modal_content += '<img src="' + profile_image + '" onerror="this.src=\'upload.png\'" class="chat-profile-img2" alt="Profile">';
  modal_content += '</div>';
  modal_content += '<span style="font-size: 22px; font-weight: bold; color:rgb(118, 224, 238);">' + to_user_name + '</span>';
  modal_content += '</div>';

  // ✅ Chat history container
  modal_content += '<div style="height:400px; background-color:#075E54; color:#333; border:4px solid #ccc; overflow-y: scroll; margin-bottom:24px; padding:16px;" class="chat_history" data-touserid="'+to_user_id+'" id="chat_history_'+to_user_id+'">';
  modal_content += '</div>';

  // ✅ Reply preview container
  modal_content += '<div id="reply_preview_container_' + to_user_id + '" style="display: none; background-color: #f0f0f0; border-left: 4px solid rgb(138, 37, 211); padding: 8px; margin-bottom: 5px;">';
  modal_content += '<strong id="reply_user_' + to_user_id + '"></strong><br>';
  modal_content += '<span id="reply_text_' + to_user_id + '" style="font-size: 12px;"></span>';
  modal_content += '<button onclick="cancelReply2(' + to_user_id + ')" style="float:right; border:none; background:none; margin-top: -20px; margin-right: -8px;">❌</button>';
  modal_content += '</div>';

  // ✅ Hidden reply_to input
  modal_content += '<input type="hidden" id="reply_to_id_' + to_user_id + '" value="">';

  // ✅ Message input textarea
  modal_content += '<div class="form-group">';
  modal_content += '<textarea name="chat_message_' + to_user_id + '" id="chat_message_' + to_user_id + '" class="form-control chat_message"></textarea>';
  modal_content += '</div><div class="form-group" align="right">';
  modal_content += '<button type="button" name="send_chat" id="' + to_user_id + '" class="btn send_chat" style="background-color:#25D366; border:none;">' +
                   '<img src="send.png" alt="Send" style="height:40px; width:60px; margin-right:6px;">' +
                   '</button>';

  $('#user_model_details').html(modal_content);

  fetch_user_chat_history(to_user_id, function() {
    setTimeout(function() {
      var chatBox = $('#chat_history_' + to_user_id);
      chatBox.scrollTop(chatBox[0].scrollHeight);
    }, 10);
  });
}





	$(document).on('click', '.start_chat', function(){
		var to_user_id = $(this).data('touserid');
		var to_user_name = $(this).data('tousername');
		var profile_image = $(this).data('profileimage'); // ✅ Get image URL
		if ($("#group_chat_dialog").dialog("isOpen") === true) {
        $("#group_chat_dialog").dialog("close");
        $('#is_active_group_chat_window').val('no');
        }
	  	$(".user_dialog").each(function () {
        $(this).dialog('destroy').remove(); // removes from DOM
       });

		make_chat_dialog_box(to_user_id, to_user_name,profile_image);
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

	// $(document).on('click', '.send_chat', function(){
	// 	var to_user_id = $(this).attr('id');
	// 	var chat_message = $.trim($('#chat_message_'+to_user_id).val());
	// 	if(chat_message != '')
	// 	{
	// 		$.ajax({
	// 			url:"insert_chat.php",
	// 			method:"POST",
	// 			data:{to_user_id:to_user_id, chat_message:chat_message},
	// 			success:function(data)
	// 			{
	// 				//$('#chat_message_'+to_user_id).val('');
	// 				var element = $('#chat_message_'+to_user_id).emojioneArea();
	// 				element[0].emojioneArea.setText('');
	// 				$('#chat_history_'+to_user_id).html(data);
	// 				// $('#chat_history_'+to_user_id).scrollTop($('#chat_history_'+to_user_id)[0].scrollHeight); // scroll to bottom
	// 				var chatBox = $('#chat_history_' + to_user_id);
	// 				chatBox.scrollTop(chatBox[0].scrollHeight);

	// 			}

	// 		})
	// 	}
	// 	else
	// 	{
	// 		alert('Type something');
	// 	}
	// });
  $(document).on('click', '.send_chat', function(){
    var to_user_id = $(this).attr('id');
    var chat_message = $.trim($('#chat_message_'+to_user_id).val());
    var reply_to = $('#reply_to_id_' + to_user_id).val(); // ✅ get reply_to

    if(chat_message != '')
    {
        $.ajax({
            url:"insert_chat.php",
            method:"POST",
            data:{
                to_user_id: to_user_id,
                chat_message: chat_message,
                reply_to: reply_to // ✅ send it
            },
            success:function(data)
            {
                var element = $('#chat_message_'+to_user_id).emojioneArea();
                element[0].emojioneArea.setText('');

                $('#chat_history_'+to_user_id).html(data);

                var chatBox = $('#chat_history_' + to_user_id);
                chatBox.scrollTop(chatBox[0].scrollHeight);

                // ✅ Clear the reply preview after sending
                cancelReply2(to_user_id);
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
  const chatBox = $('#group_chat_history');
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
    console.log("click the group chat");
    chatBox.scrollTop(chatBox[0].scrollHeight);
    });

// Initialize emojioneArea (once)
$(document).ready(function () {
    $("#group_chat_message").emojioneArea({
        pickerPosition: "top",
        tonesStyle: "bullet"
    });
});

// When a file is selected
$('#uploadFile').on('change', function () {
    const fileInput = this;
    const file = fileInput.files[0];

    if (!file) return;

    // Show uploading status and disable send button
    $('#uploading_status').show();
    $('#send_group_chat').prop('disabled', true);

    const reader = new FileReader();

    reader.onload = function (e) {
        const previewArea = $('#file_preview_area');
        let previewHtml = '';

        // Generate preview based on file type
        if (file.type.startsWith('image/')) {
            previewHtml = `<img src="${e.target.result}" alt="${file.name}" style="max-width: 150px; max-height: 150px; margin: 5px 0;">`;
        } else if (file.type === 'application/pdf') {
            previewHtml = `<a href="${e.target.result}" target="_blank" style="display:block; color:#007bff; margin: 5px 0;">📄 ${file.name}</a>`;
        } else {
            previewHtml = `<a href="${e.target.result}" target="_blank" style="display:block; margin: 5px 0;">📁 ${file.name}</a>`;
        }

        // Add remove button
        const removeBtn = `
            <button id="remove_preview_btn" style="
                margin-left: 10px;
                padding: 2px 8px;
                background-color: #dc3545;
                color: white;
                border: none;
                border-radius: 4px;
                cursor: pointer;
            ">❌ Remove</button>
        `;

        previewArea.html(previewHtml + removeBtn);

        // Disable typing area
        $('#group_chat_message').attr('contenteditable', 'false');
        if ($('#group_chat_message')[0].emojioneArea) {
            $('#group_chat_message')[0].emojioneArea.disable();
        }
    };

    reader.readAsDataURL(file);

    // Upload file to server
    $('#uploadImage').ajaxSubmit({
        target: "#group_chat_message", // inject uploaded HTML here
        resetForm: true,
        success: function () {
            $('#uploading_status').hide();
            $('#send_group_chat').prop('disabled', false);
            // Do not clear preview here
        }
    });
});

// Remove Preview Button Handler
$(document).on('click', '#remove_preview_btn', function () {
    $('#file_preview_area').html('');
    $('#uploadFile').val('');
    $('#group_chat_message').attr('contenteditable', 'true');
    if ($('#group_chat_message')[0].emojioneArea) {
        $('#group_chat_message')[0].emojioneArea.enable();
    }
    $('#uploading_status').hide();
    $('#send_group_chat').prop('disabled', false);
});

$('#send_group_chat').click(function () {
    let htmlContent = $.trim($('#group_chat_message').html());
    let textContent = $.trim($('#group_chat_message').data("emojioneArea")?.getText() || '');
    let action = 'insert_data';
    let chat_message = htmlContent !== '' ? htmlContent : textContent;
    let replyTo = $('#reply_to_id').val();

    if (chat_message !== '') {
        $.ajax({
            url: "group_chat.php",
            method: "POST",
            data: {
                chat_message: chat_message,
                action: action,
                reply_to: replyTo
            },
            success: function (data) {
                $('#group_chat_message').html('').attr('contenteditable', 'true');
                if ($('#group_chat_message')[0].emojioneArea) {
                    $('#group_chat_message')[0].emojioneArea.setText('');
                    $('#group_chat_message')[0].emojioneArea.enable();
                }

                $('#file_preview_area').html('');
                $('#uploadFile').val('');
                $('#reply_to_id').val('');
                $('#reply_preview_container').hide();

                $('#group_chat_history').html(data);
                // Optional: Scroll to bottom
                const chatBox = $('#group_chat_history');
                chatBox.scrollTop(chatBox[0].scrollHeight);
            },
            // error: function (xhr, status, error) {
            //     // You may choose to handle error display here
            // }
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
				 chatBox.scrollTop(chatBox[0].scrollHeight);

			}
			//console.log(newScrollHeight);
			// chatBox.scrollTop(newScrollHeight);


			if (isNearBottom) {

			} else if (newScrollHeight > previousScrollHeight) {
				// Size increased and user is NOT at bottom
				console.log("size can increase");
				chatBox.scrollTop(chatBox[0].scrollHeight);
			} else {
				// console.log("scrollDiff");

				// chatBox.scrollTop(previousScrollTop + scrollDiff);
			}

			// Optional callback
			if (typeof callback === 'function') {
				callback();
			}
		}
	});
}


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
