<!--
//login.php
!-->

<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

include('database_connection.php');

session_start();

$message = '';

if(isset($_SESSION['user_id']))
{
	header('location:index1.php');
}

if(isset($_POST['login']))
{
	$query = "
		SELECT * FROM login
  		WHERE username = :username
	";
	$statement = $connect->prepare($query);
	$statement->execute(
		array(
			':username' => $_POST["username"]
		)
	);
	$count = $statement->rowCount();
	if($count > 0)
	{
		$result = $statement->fetchAll();
		foreach($result as $row)
		{
			if(password_verify($_POST["password"], $row["password"]))
			{
				$_SESSION['user_id'] = $row['user_id'];
				$_SESSION['username'] = $row['username'];
				$sub_query = "
				INSERT INTO login_details
	     		(user_id)
	     		VALUES ('".$row['user_id']."')
				";
				$statement = $connect->prepare($sub_query);
				$statement->execute();
				$_SESSION['login_details_id'] = $connect->lastInsertId();
				header('location:index1.php');
			}
			else
			{
				$message = '<label style="color: green; font-size: 20px; font-family: Arial, sans-serif;">Wrong Password</label>';
			}
		}
	}
	else
	{
		$message = '<label style="color: green; font-size: 20px; font-family: Arial, sans-serif;">Wrong Username</label>';

	}
}


?>


<!DOCTYPE html>
<html>
<head>
    <title>Talk Fast. Talk Free.</title>
    <meta charset="UTF-8">
	<link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Sofia&effect=fire">
    <link rel="stylesheet" href="//code.jquery.com/ui/1.12.1/themes/base/jquery-ui.css">
    <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/3.3.7/css/bootstrap.min.css">
    <script src="https://code.jquery.com/jquery-1.12.4.js"></script>
    <script src="https://code.jquery.com/ui/1.12.1/jquery-ui.js"></script>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
			background: linear-gradient(to right, rgb(196, 75, 136), rgb(175, 248, 202));        }

        h3 {
            color: #333;
        }

        label {
            color: #333;
            font-size: 15px;
        }

        .intro-label {
            color: #0056b3;
            font-size: 18px;
            font-weight: bold;
            display: block;
            margin-bottom: 10px;
        }

        .panel-heading {
            background-color: #337ab7 !important;
            color: white !important;
            font-weight: bold;
        }

        .panel-body {
            background-color:rgb(245, 229, 161);
        }

        .btn-info {
            background-color: #5bc0de;
            border-color: #46b8da;
            color: white;
        }

        .btn-info:hover {
            background-color: #31b0d5;
            border-color: #269abc;
        }

        a {
            color: #337ab7;
        }

        a:hover {
            color: #23527c;
        }

        .text-danger {
            color: #d9534f;
        }
		.custom-btn {
    background-color:rgb(119, 31, 157);
    color: white;
    font-weight: bold;
    border: none;
	width: 110px;
}
.custom-btn:hover {
    background-color:rgb(20, 131, 65);
}
    </style>
</head>

<body>
    <div class="container">
        <br />
        <!-- <h3 align="center" class="font-effect-neon" style=" color:rgb(28, 10, 43); font-weight: bold; font-size: 50px;">Chat Application Login</h3><br /><br /> -->
		<h1 align="center" class="font-effect-fire" style=" font-weight: bold; color:rgb(28, 10, 43); font-size: 60px; font-family: 'Sofia', sans-serif;">Chat Application Login</h1><br /><br />

        <div class="panel panel-default">
            <div class="panel-heading">Chat Application Login</div>
            <div class="panel-body">
                <p class="text-danger"><?php echo $message; ?></p>
                <form method="post">
                    <div class="form-group">
                        <label class="intro-label">Enter Registered Username and Password:</label>

                        <label>Enter Username</label>
						<input type="text" name="username" class="form-control" placeholder="Enter your username" required />
                    </div>
                    <div class="form-group">
                        <label>Enter Password</label>
                       <input type="password" name="password" class="form-control" placeholder="Enter your password" required />
                    </div>
                    <div class="form-group">
                        <input type="submit" name="login" class="btn custom-btn" value="Login" />
                    </div>
                    <div align="left">
                        <a href="register.php">Register</a>
                    </div>
                </form>
                <br /><br /><br /><br />
            </div>
        </div>
    </div>
</body>
</html>





<?php

include('database_connection.php');
session_start();

$message = '';

if (isset($_SESSION['user_id'])) {
    header('location:index1.php');
}

if (isset($_POST["register"])) {
    $username = trim($_POST["username"]);
    $password = trim($_POST["password"]);

    $check_query = "SELECT * FROM login WHERE username = :username";
    $statement = $connect->prepare($check_query);
    $check_data = array(':username' => $username);

    if ($statement->execute($check_data)) {
        if ($statement->rowCount() > 0) {
            $message .= '<p><label style="color: red; font-size: 18px;">Username already taken. Enter a new username.</label></p>';
        } else {
            if (empty($username)) {
                $message .= '<p><label style="color: green; font-size: 13px;">Please Enter Username</label></p>';
            }
            if (empty($password)) {
                $message .= '<p><label style="color: green; font-size: 13px;">Please Enter Password</label></p>';
            } else {
                if ($password != $_POST['confirm_password']) {
                    $message .= '<p><label>Password not match</label></p>';
                }
            }

            if ($message == '') {
                $profile_image_path = null;

                // Handle profile image upload
                if (!empty($_FILES['profile_image']['name'])) {
                    $target_dir = "uploads/";
                    if (!file_exists($target_dir)) {
                        mkdir($target_dir, 0777, true);
                    }

                    $image_name = time() . '_' . basename($_FILES["profile_image"]["name"]);
                    $target_file = $target_dir . $image_name;
                    $image_file_type = strtolower(pathinfo($target_file, PATHINFO_EXTENSION));

                    $allowed_types = ['jpg', 'jpeg', 'png'];
                    if (in_array($image_file_type, $allowed_types)) {
                        if (move_uploaded_file($_FILES["profile_image"]["tmp_name"], $target_file)) {
                            $profile_image_path = $target_file;
                        } else {
                            $message .= '<p><label>Failed to upload image.</label></p>';
                        }
                    } else {
                        $message .= '<p><label>Only JPG, PNG files allowed.</label></p>';
                    }
                }

                if ($message == '') {
                    $data = array(
                        ':username' => $username,
                        ':password' => password_hash($password, PASSWORD_DEFAULT),
                        ':profile_image' => $profile_image_path
                    );

                    $query = "
                        INSERT INTO login (username, password, profile_image)
                        VALUES (:username, :password, :profile_image)
                    ";

                    $statement = $connect->prepare($query);
                    if ($statement->execute($data)) {
                        $message = "<label>Registration Completed</label>";
                        header('Location: login.php');
                        exit;
                    }
                }
            }
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Talk Fast. Talk Free.</title>
    <meta charset="UTF-8">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Sofia&effect=fire">
    <link rel="stylesheet" href="//code.jquery.com/ui/1.12.1/themes/base/jquery-ui.css">
    <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/3.3.7/css/bootstrap.min.css">
    <script src="https://code.jquery.com/jquery-1.12.4.js"></script>
    <script src="https://code.jquery.com/ui/1.12.1/jquery-ui.js"></script>

    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(to right, rgb(94, 184, 220), rgb(218, 166, 248));
        }
        h3 {
            color: #333;
        }
        label {
            color: #333;
            font-size: 15px;
        }
        .intro-label {
            color: #0056b3;
            font-size: 18px;
            font-weight: bold;
            display: block;
            margin-bottom: 10px;
        }
        .panel-heading {
            background-color: #337ab7 !important;
            color: white !important;
            font-weight: bold;
        }
        .panel-body {
            background-color: rgb(250, 222, 177);
        }
        .btn-info {
            background-color: #5bc0de;
            border-color: #46b8da;
            color: white;
        }
        .btn-info:hover {
            background-color: #31b0d5;
            border-color: #269abc;
        }
        a {
            color: #337ab7;
        }
        a:hover {
            color: #23527c;
        }
        .text-danger {
            color: #d9534f;
        }
        .custom-btn {
            background-color: rgb(119, 31, 157);
            color: white;
            font-weight: bold;
            border: none;
            width: 110px;
        }
        .custom-btn:hover {
            background-color: rgba(8, 134, 38, 0.72);
        }
    </style>
</head>

<body>
    <div class="container">
        <br />
        <h1 align="center" class="font-effect-fire" style="font-weight: bold; color:rgb(28, 10, 43); font-size: 53px; font-family: 'Sofia', sans-serif;">Chat Application Registration</h1><br /><br />

        <div class="panel panel-default">
            <div class="panel-heading">Chat Application Register</div>
            <div class="panel-body">
                <form method="post" enctype="multipart/form-data">
                    <span class="text-danger"><?php echo $message; ?></span>
                    <div class="form-group">
                        <label class="intro-label">Create your username and password:</label>
                        <label>Enter Username</label>
                        <input type="text" name="username" class="form-control" placeholder="Enter your Username"/>
                    </div>
                    <div class="form-group">
                        <label>Enter Password</label>
                        <input type="password" name="password" class="form-control" placeholder="Enter your Password" />
                    </div>
                    <div class="form-group">
                        <label>Re-enter Password</label>
                        <input type="password" name="confirm_password" class="form-control" placeholder="Re-enter your Password"/>
                    </div>
                    <div class="form-group">
                        <label>Upload Profile Image (optional)</label>
                        <input type="file" name="profile_image" class="form-control" />
                    </div>
                    <div class="form-group">
                        <input type="submit" name="register" class="btn custom-btn" value="Register" />
                    </div>
                    <div align="left">
                        <a href="login.php">Login</a>
                    </div>
                </form>
                <br /><br /><br /><br />
            </div>
        </div>
    </div>
</body>
</html>









<p align="right">Hi - <?php echo $_SESSION['username']; ?> - <a href="logout.php">Logout</a></p>
