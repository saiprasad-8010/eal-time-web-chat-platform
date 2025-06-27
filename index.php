<!-- index.php -->
<!-- echo "Today is " . date("Y/m/d") . "<br>"; -->
<!DOCTYPE html>
<html>
<head>
    <title>Redirect Example</title>
    <meta charset="UTF-8">
</head>
<body style="text-align: center; margin-top: 100px; font-family: Arial, sans-serif;">

    <h2>Welcome to the Homepage</h2>

    <form action="index1.php" method="get">
        <button type="submit" style="padding: 10px 20px; font-size: 16px;">Go to Index1</button>
    </form>

</body>
</html>
<?php
date_default_timezone_set("Asia/Kolkata");
echo "The time is " . date("h:i:sa");
?>
