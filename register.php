<?php 
include 'config/config.php'; 

$message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // 1. Sanitize Inputs
    $first_name = $conn->real_escape_string($_POST['first_name']);
    $last_name = $conn->real_escape_string($_POST['last_name']);
    $email = $conn->real_escape_string($_POST['email']);
    $mobile = $conn->real_escape_string($_POST['mobile']);
    $dob = $conn->real_escape_string($_POST['dob']);
    $gender = $conn->real_escape_string($_POST['gender']);
    $city = $conn->real_escape_string($_POST['city']);
    $pincode = $conn->real_escape_string($_POST['pincode']);
    
    // Hash Password for Security
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);

    // 2. Check Duplicate
    $check_sql = "SELECT id FROM users WHERE mobile = '$mobile' OR email = '$email'";
    $check = $conn->query($check_sql);

    if ($check->num_rows > 0) {
        $message = "<div class='alert alert-warning'>User with this Email or Mobile already exists!</div>";
    } else {
        // 3. Insert Data
        $sql = "INSERT INTO users (first_name, last_name, email, mobile, dob, gender, city, pincode, password) 
                VALUES ('$first_name', '$last_name', '$email', '$mobile', '$dob', '$gender', '$city', '$pincode', '$password')";

        if ($conn->query($sql) === TRUE) {
            echo "<script>alert('Registration Successful! Please Login.'); window.location.href='user_dashboard.php';</script>";
        } else {
            $message = "<div class='alert alert-danger'>Error: " . $conn->error . "</div>";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - The Gir Vrundavan</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        body {
            /* Background Image */
            background: linear-gradient(rgba(0, 0, 0, 0.6), rgba(0, 0, 0, 0.6)), url('assets/images/banner.jpeg');
            background-size: cover;
            background-position: center;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Segoe UI', sans-serif;
            padding: 20px;
        }

        .register-card {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.4);
            overflow: hidden;
            width: 100%;
            max-width: 950px;
            display: flex;
            min-height: 550px;
        }

        /* --- Left Side: Branding (Orange Gradient) --- */
        .brand-side {
            background: linear-gradient(135deg, #e74c3c, #c0392b);
            color: white;
            width: 35%;
            padding: 40px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            position: relative;
        }
        
        .brand-title { font-weight: 800; font-size: 2.2rem; text-transform: uppercase; line-height: 1.2; margin-bottom: 10px; }
        .brand-tagline { font-family: 'Georgia', serif; font-style: italic; opacity: 0.9; margin-bottom: 30px; }
        
        .facility-list { list-style: none; padding: 0; margin-top: 20px; }
        .facility-list li { margin-bottom: 15px; font-size: 0.95rem; display: flex; align-items: center; font-weight: 500; }
        .facility-list li i { width: 30px; font-size: 1.2rem; }

        /* --- Right Side: Form --- */
        .form-side { width: 65%; padding: 40px; background-color: #fff; display: flex; flex-direction: column; justify-content: center; }
        .section-title { color: #c0392b; font-weight: 700; font-size: 1.5rem; margin-bottom: 20px; text-align: left; }

        .form-label { font-size: 0.75rem; font-weight: 700; color: #666; text-transform: uppercase; margin-bottom: 4px; }
        .form-control, .form-select {
            background-color: #f8f9fa; border: 1px solid #e9ecef; border-radius: 8px; font-size: 0.9rem; padding: 10px; margin-bottom: 5px;
        }
        .form-control:focus, .form-select:focus {
            border-color: #e74c3c; box-shadow: 0 0 0 3px rgba(231, 76, 60, 0.1); background: #fff;
        }

        .btn-register {
            background-color: #e74c3c; color: white; font-weight: 700; padding: 12px;
            border-radius: 8px; width: 100%; border: none; margin-top: 25px; transition: 0.3s;
            text-transform: uppercase; letter-spacing: 1px;
        }
        .btn-register:hover { background-color: #a93226; transform: translateY(-2px); }

        .login-link { text-align: center; margin-top: 15px; font-size: 0.9rem; color: #555; }
        .login-link a { color: #e74c3c; text-decoration: none; font-weight: 700; }
        .login-link a:hover { text-decoration: underline; }

        /* Responsive Design */
        @media (max-width: 992px) {
            .register-card { flex-direction: column; max-width: 500px; }
            .brand-side { width: 100%; padding: 30px; text-align: center; }
            .facility-list { display: none; } /* Hide list on mobile to save space */
            .form-side { width: 100%; padding: 30px; }
        }
    </style>
</head>
<body>

    <div class="register-card">
        
        <div class="brand-side">
            <h1 class="brand-title">The Gir<br>Vrundavan</h1>
            <p class="brand-tagline">"It's the Simple Pleasures in Life."</p>
            
            <p class="mt-3" style="opacity: 0.85;">Welcome to our world. Create an account to explore premium facilities:</p>
            <ul class="facility-list">
                <li><i class="fas fa-parking"></i> Ample Parking Area</li>
                <li><i class="fas fa-leaf"></i> Lush Green Lawns</li>
                <li><i class="fas fa-swimming-pool"></i> Luxury Swimming Pool</li>
                <li><i class="fas fa-glass-cheers"></i> Premium Event Hosting</li>
            </ul>
        </div>

        <div class="form-side">
            <h2 class="section-title">Personal Info</h2>
            <?php echo $message; ?>

            <form method="POST">
                <div class="row g-2">
                    <div class="col-md-6">
                        <label class="form-label">First Name</label>
                        <input type="text" name="first_name" class="form-control" placeholder="John" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Last Name</label>
                        <input type="text" name="last_name" class="form-control" placeholder="Doe" required>
                    </div>

                    <div class="col-12 mt-3">
                        <label class="form-label">Email Address</label>
                        <input type="email" name="email" class="form-control" placeholder="john@example.com" required>
                    </div>
                    <div class="col-12 mt-3">
                        <label class="form-label">Mobile Number</label>
                        <input type="text" name="mobile" class="form-control" placeholder="10-digit number" maxlength="10" pattern="[0-9]{10}" required >
                    </div>

                    <div class="col-md-6 mt-3">
                        <label class="form-label">Date of Birth</label>
                        <input type="date" name="dob" class="form-control" required>
                    </div>
                    <div class="col-md-6 mt-3">
                        <label class="form-label">Gender</label>
                        <select name="gender" class="form-select" required>
                            <option value="">Select</option>
                            <option value="Male">Male</option>
                            <option value="Female">Female</option>
                            <option value="Other">Other</option>
                        </select>
                    </div>

                    <div class="col-md-6 mt-3">
                        <label class="form-label">City</label>
                        <input type="text" name="city" class="form-control" placeholder="City Name" required>
                    </div>
                    <div class="col-md-6 mt-3">
                        <label class="form-label">Pincode</label>
                        <input type="text" name="pincode" class="form-control" placeholder="Zip Code" maxlength="6" pattern="[0-5]{6}" required >
                    </div>

                    <div class="col-12 mt-3">
                        <label class="form-label">Create Password</label>
                        <input type="password" name="password" class="form-control" placeholder="********" required>
                    </div>
                </div>

                <button type="submit" class="btn-register">Submit Registration</button>

                <div class="login-link">
                    Already have an account? <a href="user_dashboard.php">Login here</a>
                </div>
            </form>
        </div>
    </div>

</body>
</html>