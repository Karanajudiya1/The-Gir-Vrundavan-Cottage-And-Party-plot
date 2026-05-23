<?php 
include 'config/config.php'; 

// --- FIX: Only start session if it is not already active ---
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 1. Check Login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$message = "";

// 2. HANDLE PROFILE UPDATE
if (isset($_POST['update_profile'])) {
    $fname = $conn->real_escape_string($_POST['first_name']);
    $lname = $conn->real_escape_string($_POST['last_name']);
    $email = $conn->real_escape_string($_POST['email']);
    $gender = $conn->real_escape_string($_POST['gender']);
    $dob = $conn->real_escape_string($_POST['dob']);
    $city = $conn->real_escape_string($_POST['city']);
    $pincode = $conn->real_escape_string($_POST['pincode']);

    $sql = "UPDATE users SET first_name='$fname', last_name='$lname', email='$email', gender='$gender', dob='$dob', city='$city', pincode='$pincode' WHERE id='$user_id'";

    if ($conn->query($sql) === TRUE) {
        $_SESSION['user_name'] = $fname . " " . $lname; // Update session name immediately
        $message = "<div class='alert alert-success'>Profile details updated successfully!</div>";
    } else {
        $message = "<div class='alert alert-danger'>Error updating profile: " . $conn->error . "</div>";
    }
}

// 3. HANDLE PASSWORD CHANGE
if (isset($_POST['change_password'])) {
    $new_pass = $_POST['new_password'];
    $confirm_pass = $_POST['confirm_password'];

    if (!empty($new_pass) && ($new_pass === $confirm_pass)) {
        $hashed_password = password_hash($new_pass, PASSWORD_DEFAULT);
        $sql = "UPDATE users SET password='$hashed_password' WHERE id='$user_id'";
        
        if ($conn->query($sql) === TRUE) {
            $message = "<div class='alert alert-success'>Password changed successfully!</div>";
        } else {
            $message = "<div class='alert alert-danger'>Error changing password.</div>";
        }
    } else {
        $message = "<div class='alert alert-danger'>Passwords do not match or are empty!</div>";
    }
}

// 4. FETCH USER DATA
$sql = "SELECT * FROM users WHERE id='$user_id'";
$result = $conn->query($sql);
$user = $result->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Profile - The Gir Vrundavan</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { background-color: #f4f6f9; font-family: 'Segoe UI', sans-serif; padding-bottom: 50px; }
        .edit-container { max-width: 900px; margin: 40px auto; }
        
        .back-btn {
            background-color: #2c3e50; color: white; padding: 8px 20px; 
            border-radius: 30px; text-decoration: none; font-weight: 600; font-size: 0.9rem;
            display: inline-flex; align-items: center; gap: 8px; margin-bottom: 20px;
        }
        .back-btn:hover { background-color: #1a252f; color: white; }

        .form-card {
            background: white; border-radius: 12px; padding: 35px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.05); margin-bottom: 25px;
        }
        
        .section-header {
            display: flex; align-items: center; margin-bottom: 25px;
            font-weight: 700; font-size: 1.3rem; color: #333;
        }
        .section-header::before {
            content: ''; display: inline-block; width: 5px; height: 25px;
            background-color: #e74c3c; margin-right: 15px; border-radius: 5px;
        }

        .form-label { font-weight: 600; font-size: 0.85rem; color: #555; margin-bottom: 5px; }
        .form-control, .form-select {
            background-color: #f8f9fa; border: 1px solid #e9ecef; padding: 12px; font-size: 0.95rem; border-radius: 8px;
        }
        .form-control:focus { border-color: #e74c3c; box-shadow: none; background: white; }

        .btn-update {
            background-color: #e74c3c; color: white; font-weight: 700; border: none;
            width: 100%; padding: 12px; border-radius: 8px; transition: 0.3s; margin-top: 10px;
        }
        .btn-update:hover { background-color: #c0392b; }

        .btn-password {
            background-color: #2c3e50; color: white; font-weight: 700; border: none;
            width: 100%; padding: 12px; border-radius: 8px; transition: 0.3s; margin-top: 10px;
        }
        .btn-password:hover { background-color: #1a252f; }
    </style>
</head>
<body>

<div class="container edit-container">
    <a href="user_dashboard.php" class="back-btn"><i class="fas fa-arrow-left"></i> Back to Dashboard</a>
    
    <?php echo $message; ?>

    <div class="form-card">
        <div class="section-header">Basic Information</div>
        <form method="POST">
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">First Name</label>
                    <input type="text" name="first_name" class="form-control" value="<?php echo htmlspecialchars($user['first_name']); ?>" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Last Name</label>
                    <input type="text" name="last_name" class="form-control" value="<?php echo htmlspecialchars($user['last_name']); ?>" required>
                </div>

                <div class="col-md-6">
                    <label class="form-label">Email Address</label>
                    <input type="email" name="email" class="form-control" value="<?php echo htmlspecialchars($user['email']); ?>" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Mobile Number</label>
                    <input type="text" class="form-control" value="<?php echo htmlspecialchars($user['mobile']); ?>" readonly style="background-color: #e9ecef;">
                </div>

                <div class="col-md-6">
                    <label class="form-label">Gender</label>
                    <select name="gender" class="form-select">
                        <option value="Male" <?php if($user['gender'] == 'Male') echo 'selected'; ?>>Male</option>
                        <option value="Female" <?php if($user['gender'] == 'Female') echo 'selected'; ?>>Female</option>
                        <option value="Other" <?php if($user['gender'] == 'Other') echo 'selected'; ?>>Other</option>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Date of Birth</label>
                    <input type="date" name="dob" class="form-control" value="<?php echo $user['dob']; ?>">
                </div>

                <div class="col-md-6">
                    <label class="form-label">City</label>
                    <input type="text" name="city" class="form-control" value="<?php echo htmlspecialchars($user['city']); ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Pincode</label>
                    <input type="text" name="pincode" class="form-control" value="<?php echo htmlspecialchars($user['pincode']); ?>">
                </div>

                <div class="col-12">
                    <button type="submit" name="update_profile" class="btn-update">Update Profile</button>
                </div>
            </div>
        </form>
    </div>

    <div class="form-card">
        <div class="section-header"><i class="fas fa-key me-2"></i> Security Settings</div>
        <form method="POST">
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">New Password</label>
                    <input type="password" name="new_password" class="form-control" placeholder="Enter new password" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Confirm Password</label>
                    <input type="password" name="confirm_password" class="form-control" placeholder="Repeat new password" required>
                </div>
                <div class="col-12">
                    <button type="submit" name="change_password" class="btn-password">Change Password</button>
                </div>
            </div>
        </form>
    </div>

</div>

</body>
</html>