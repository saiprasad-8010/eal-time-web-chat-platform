<?php
session_start();
include('database_connection.php');

if (!isset($_SESSION['user_id'])) {
    header("location:login.php");
    exit;
}

$message = '';
$user_id = $_SESSION['user_id'];

// Enable error reporting for PDO
$connect->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// Fetch user data for display and password validation
$stmt = $connect->prepare("SELECT * FROM login WHERE user_id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = trim($_POST['username']);
    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $image_path = '';
    $password_updated = false;

    $original_username = $user['username'];
    $original_image = $user['profile_image'];

    // Handle profile image upload
    if (!empty($_FILES["profile_image"]["name"])) {
        $target_dir = "uploads/";
        $image_name = basename($_FILES["profile_image"]["name"]);
        $image_ext = pathinfo($image_name, PATHINFO_EXTENSION);
        $allowed_ext = ['jpg', 'jpeg', 'png', 'gif'];

        if (in_array(strtolower($image_ext), $allowed_ext)) {
            $unique_name = time() . "_" . uniqid() . "." . $image_ext;
            $target_file = $target_dir . $unique_name;

            if (!is_dir($target_dir)) {
                mkdir($target_dir, 0755, true);
            }

            if (move_uploaded_file($_FILES["profile_image"]["tmp_name"], $target_file)) {
                $image_path = $target_file;
            } else {
                $message .= "<div class='alert alert-danger'>Failed to upload image.</div>";
            }
        } else {
            $message .= "<div class='alert alert-warning'>Invalid image file type.</div>";
        }
    }

    // Check and update password only if new password is provided
    $hashed_new_password = '';
    if (!empty($new_password)) {
        if (empty($current_password)) {
            $message .= "<div class='alert alert-warning'>Please enter your current password.</div>";
        } elseif (!password_verify($current_password, $user['password'])) {
            $message .= "<div class='alert alert-danger'>Current password is incorrect.</div>";
        } elseif ($new_password !== $confirm_password) {
            $message .= "<div class='alert alert-danger'>New password and confirm password do not match.</div>";
        } else {
            $hashed_new_password = password_hash($new_password, PASSWORD_DEFAULT);
            $password_updated = true;
        }
    }

    // Check if anything was actually changed
    $username_changed = $username !== $original_username;
    $image_changed = !empty($image_path);
    $can_update = $username_changed || $image_changed || $password_updated;

    if ($can_update) {
        // Build update query dynamically
        $query = "UPDATE login SET username = ?";
        $params = [$username];

        if ($image_changed) {
            $query .= ", profile_image = ?";
            $params[] = $image_path;
        }

        if ($password_updated) {
            $query .= ", password = ?";
            $params[] = $hashed_new_password;
        }

        $query .= " WHERE user_id = ?";
        $params[] = $user_id;

        $stmt = $connect->prepare($query);
        if ($stmt->execute($params)) {
            if (empty($message)) {
                $message .= "<div class='alert alert-success'>Profile updated successfully.</div>";
            }
            $_SESSION['username'] = $username;

            // Refresh user data
            $stmt = $connect->prepare("SELECT * FROM login WHERE user_id = ?");
            $stmt->execute([$user_id]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
        } else {
            $message .= "<div class='alert alert-danger'>Failed to update profile.</div>";
        }
    } elseif (empty($message)) {
        $message .= "<div class='alert alert-warning'>Cannot update any field. No changes detected.</div>";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Edit Profile</title>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />

    <!-- Bootstrap CSS -->
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.0/css/bootstrap.min.css" />

    <!-- Bootstrap Icons -->
    <link
      rel="stylesheet"
      href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css"
    />

    <style>
        body {
            background: linear-gradient(to right, rgba(145, 186, 212, 0.98), rgba(146, 98, 194, 0.8));
        }
        .card {
            border: none;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.05);
            border-radius: 12px;
        }
        .profile-img {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid #ddd;
            max-width: 100%;
            height: auto;
        }
        .btn-success {
            background-color: #28a745;
            border: none;
        }
        .btn-success:hover {
            background-color: #218838;
        }
        .form-section-title {
            margin-top: 30px;
            font-size: 1.2rem;
            color: #495057;
            border-bottom: 1px solid #dee2e6;
            padding-bottom: 5px;
        }
        .password-toggle {
            position: absolute;
            right: 10px;
            top: 50%;
            transform: translateY(-50%);
            cursor: pointer;
            color: #666;
        }
        .position-relative {
            position: relative;
        }
    </style>
</head>
<body>
<div class="container mt-5">
    <div class="row justify-content-center">
        <!-- Add col-12 to ensure full width on small devices -->
        <div class="col-12 col-md-8">
            <div class="card p-4">
                <h3 class="mb-4 text-center text-primary">Edit Profile</h3>

                <?php echo $message ?? ''; ?>

                <form method="post" enctype="multipart/form-data">
                    <div class="form-group">
                        <label class="font-weight-bold">Username</label>
                        <input
                          type="text"
                          name="username"
                          class="form-control"
                          required
                          value="<?php echo htmlspecialchars($user['username'] ?? ''); ?>"
                        />
                    </div>

                    <div class="form-group">
                        <label class="font-weight-bold">Profile Image</label><br />
                        <img
                          src="<?php echo !empty($user['profile_image']) && file_exists($user['profile_image']) ? $user['profile_image'] : 'uploads/unknown2.jpg'; ?>"
                          alt="Profile"
                          class="profile-img img-fluid mb-2"
                        /><br />
                        <input type="file" name="profile_image" class="form-control-file mt-2" />
                        <small class="form-text text-muted">Leave blank to keep current image.</small>
                    </div>

                    <div class="form-section-title">Change Password</div>

                    <!-- Current Password -->
                    <div class="form-group">
                        <label class="font-weight-bold">Current Password</label>
                        <div class="position-relative">
                            <input
                              type="password"
                              name="current_password"
                              class="form-control password-field"
                              placeholder="Enter current password"
                            />
                            <i class="bi bi-eye-slash password-toggle" onclick="togglePassword(this)"></i>
                        </div>
                    </div>

                    <!-- New Password -->
                    <div class="form-group">
                        <label class="font-weight-bold">New Password</label>
                        <div class="position-relative">
                            <input
                              type="password"
                              name="new_password"
                              class="form-control password-field"
                              placeholder="Enter new password"
                            />
                            <i class="bi bi-eye-slash password-toggle" onclick="togglePassword(this)"></i>
                        </div>
                    </div>

                    <!-- Confirm New Password -->
                    <div class="form-group">
                        <label class="font-weight-bold">Confirm New Password</label>
                        <div class="position-relative">
                            <input
                              type="password"
                              name="confirm_password"
                              class="form-control password-field"
                              placeholder="Re-enter new password"
                            />
                            <i class="bi bi-eye-slash password-toggle" onclick="togglePassword(this)"></i>
                        </div>
                        <small class="form-text text-muted">Leave blank if you don't want to change password.</small>
                    </div>

                    <button type="submit" class="btn btn-success">Update Profile</button>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- JavaScript for toggling password visibility -->
<script>
    function togglePassword(icon) {
        const input = icon.previousElementSibling;
        const isPassword = input.type === "password";
        input.type = isPassword ? "text" : "password";
        icon.classList.toggle("bi-eye");
        icon.classList.toggle("bi-eye-slash");
    }
</script>
</body>
</html>
