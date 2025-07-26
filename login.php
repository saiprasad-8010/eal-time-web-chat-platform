<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

include('database_connection.php');

session_start();

$message = '';

if (isset($_SESSION['user_id'])) {
    header('location:index1.php');
}

if (isset($_POST['login'])) {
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
    if ($count > 0) {
        $result = $statement->fetchAll();
        foreach ($result as $row) {
            if (password_verify($_POST["password"], $row["password"])) {

                // ==== START: Updated Logic for Persistent Login ====
                $_SESSION['user_id'] = $row['user_id'];
                $_SESSION['username'] = $row['username'];

                // Set persistent login cookie for 1 year
                $token = bin2hex(random_bytes(32)); // secure token
                setcookie("rememberme", $token, time() + (365 * 24 * 60 * 60), "/", "", false, true); // 1 year HTTPOnly
                // setcookie("rememberme", $token, time() + 60, "/", "", false, true); // 1 minute HTTPOnly
                // Save token in DB
                $stmt = $connect->prepare("UPDATE login SET remember_token = ? WHERE user_id = ?");
                $stmt->execute([$token, $row['user_id']]);

                // Log login_details
                $sub_query = "INSERT INTO login_details (user_id) VALUES (?)";
                $statement = $connect->prepare($sub_query);
                $statement->execute([$row['user_id']]);
                $_SESSION['login_details_id'] = $connect->lastInsertId();

                header('location:index1.php');
                exit;
                // ==== END: Updated Logic for Persistent Login ====

            } else {
                $message = '<label style="color: green; font-size: 20px; font-family: Arial, sans-serif;">Wrong Password</label>';
            }
        }
    } else {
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
            background: linear-gradient(to right, rgb(196, 75, 136), rgb(175, 248, 202));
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
            background-color: rgb(245, 229, 161);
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
            background-color: rgb(20, 131, 65);
        }
    </style>
</head>

<body>
    <div class="container">
        <br />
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
