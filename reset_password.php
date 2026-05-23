<?php 
include 'config/config.php'; 

$message = "";
$email = "";

if (isset($_GET['email'])) {
    $email = htmlspecialchars($_GET['email']);
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = $_POST['email'];
    $new_pass = $_POST['new_password'];
    $confirm_pass = $_POST['confirm_password'];

    if ($new_pass === $confirm_pass) {
        $hashed_password = password_hash($new_pass, PASSWORD_DEFAULT);
        
        $sql = "UPDATE users SET password='$hashed_password' WHERE email='$email'";
        if ($conn->query($sql) === TRUE) {
            echo "<script>alert('Password Reset Successfully! Login now.'); window.location.href='login.php';</script>";
        } else {
            $message = "<div class='alert alert-danger'>Error updating password.</div>";
        }
    } else {
        $message = "<div class='alert alert-danger'>Passwords do not match!</div>";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Reset Password</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(rgba(0,0,0,0.6), rgba(0,0,0,0.6)), url('assets/images/banner.jpeg');
            background-size: cover; height: 100vh; display: flex; align-items: center; justify-content: center;
        }
        .card { width: 400px; border-radius: 15px; padding: 30px; box-shadow: 0 10px 30px rgba(0,0,0,0.5); }
        .btn-reset { background-color: #e74c3c; color: white; width: 100%; border: none; padding: 10px; border-radius: 5px; }
        .btn-reset:hover { background-color: #c0392b; color: white; }
    </style>
</head>
<body>
    <div class="card bg-white">
        <h3 class="text-center text-danger fw-bold mb-3">Reset Password</h3>
        <p class="text-center text-muted small">Create a new password for <strong><?php echo $email; ?></strong></p>
        <?php echo $message; ?>
        
        <form method="POST">
            <input type="hidden" name="email" value="<?php echo $email; ?>">
            <div class="mb-3">
                <label class="form-label small fw-bold">New Password</label>
                <input type="password" name="new_password" class="form-control" required>
            </div>
            <div class="mb-3">
                <label class="form-label small fw-bold">Confirm Password</label>
                <input type="password" name="confirm_password" class="form-control" required>
            </div>
            <button type="submit" class="btn-reset">Update Password</button>
        </form>
    </div>
</body>
</html>