<?php 
include 'config/config.php'; 

// --- FIX: Only start session if none exists ---
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = $conn->real_escape_string($_POST['email']);
    $password = $_POST['password'];

    // =========================================================
    // 1. HARDCODED ADMIN CHECK (Added this block)
    // =========================================================
    if ($email === 'admin@gmail.com' && $password === '1') {
        // Set Admin Session Variables
        $_SESSION['admin_logged_in'] = true;
        $_SESSION['user_name'] = "Administrator";
        
        // Redirect to Admin Dashboard
        header("Location: admin_dashboard.php");
        exit();
    }
    // =========================================================

    // 2. Check Regular User in Database
    $sql = "SELECT * FROM users WHERE email = '$email'";
    $result = $conn->query($sql);

    if ($result && $result->num_rows > 0) {
        $user = $result->fetch_assoc();
        
        // 3. Verify Password
        if (password_verify($password, $user['password'])) {
            // Set User Session Variables
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_mobile'] = $user['mobile'];
            $_SESSION['user_name'] = $user['first_name'] . " " . $user['last_name'];
            
            // Redirect to User Dashboard
            header("Location: user_dashboard.php");
            exit();
        } else {
            $message = "<div class='alert alert-danger py-2 text-center'>Invalid Password!</div>";
        }
    } else {
        $message = "<div class='alert alert-danger py-2 text-center'>User not found! Please Register.</div>";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - The Gir Vrundavan</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        body {
            /* Full screen background with centering */
            background: linear-gradient(rgba(0, 0, 0, 0.6), rgba(0, 0, 0, 0.6)), url('assets/images/banner.jpeg');
            background-size: cover;
            background-position: center;
            height: 100vh; /* Force full height */
            width: 100vw;
            margin: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Segoe UI', sans-serif;
            overflow: hidden; /* Prevent scrollbars */
        }

        .login-card {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.5);
            overflow: hidden;
            width: 90%;
            max-width: 900px;
            display: flex;
            min-height: 550px; /* Consistent height */
            position: relative;
            z-index: 10;
        }

        /* --- Left Side: Branding --- */
        .brand-side {
            background: linear-gradient(135deg, #c0392b, #e74c3c);
            color: white;
            width: 50%;
            padding: 50px;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }
        
        .brand-title { 
            font-weight: 900; 
            font-size: 2.5rem; 
            text-transform: uppercase; 
            line-height: 1.1; 
            margin-bottom: 15px; 
        }
        .brand-tagline { 
            font-family: 'Georgia', serif; 
            font-style: italic; 
            opacity: 0.9; 
            margin-bottom: 30px; 
            font-size: 1.1rem;
        }
        
        .facility-list { list-style: none; padding: 0; margin-top: 20px; }
        .facility-list li { margin-bottom: 15px; font-size: 1rem; display: flex; align-items: center; font-weight: 500; }
        .facility-list li i { width: 35px; font-size: 1.2rem; }

        /* --- Right Side: Login Form --- */
        .form-side { 
            width: 50%; 
            padding: 50px; 
            background-color: #fff; 
            display: flex; 
            flex-direction: column; 
            justify-content: center; 
        }
        
        .form-title { 
            color: #c0392b; 
            font-weight: 800; 
            font-size: 2.2rem; 
            margin-bottom: 30px; 
            text-align: center; 
        }

        .form-control {
            background-color: #f8f9fa; 
            border: 1px solid #eee; 
            border-radius: 8px; 
            font-size: 1rem; 
            padding: 15px; 
            margin-bottom: 20px;
        }
        .form-control:focus {
            border-color: #e74c3c; 
            box-shadow: 0 0 0 4px rgba(231, 76, 60, 0.1); 
            background: #fff;
        }

        .btn-login {
            background-color: #e74c3c; 
            color: white; 
            font-weight: 800; 
            padding: 15px;
            border-radius: 8px; 
            width: 100%; 
            border: none; 
            transition: 0.3s;
            text-transform: uppercase; 
            letter-spacing: 1px;
            font-size: 1rem;
            margin-top: 10px;
        }
        .btn-login:hover { background-color: #a93226; transform: translateY(-2px); }

        .links-container { text-align: center; margin-top: 25px; font-size: 0.9rem; color: #666; }
        .links-container a { color: #e74c3c; text-decoration: none; font-weight: 700; }
        .links-container a:hover { text-decoration: underline; }

        /* Mobile Responsive */
        @media (max-width: 900px) {
            .login-card { flex-direction: column; max-width: 500px; min-height: auto; }
            .brand-side { width: 100%; padding: 30px; text-align: center; display: none; }
            .form-side { width: 100%; padding: 40px 30px; }
        }
    </style>
</head>
<body>

    <div class="login-card">
        
        <div class="brand-side">
            <h1 class="brand-title">The Gir<br>Vrundavan</h1>
            <p class="brand-tagline">"It's the Simple Pleasures in Life."</p>
            
            <p class="mt-3" style="opacity: 0.9;">Welcome back! Please login to access your luxury stay details.</p>
            <ul class="facility-list">
                <li><i class="fas fa-parking"></i> Parking Lot</li>
                <li><i class="fas fa-dumbbell"></i> Private Gym</li>
                <li><i class="fas fa-swimming-pool"></i> Swimming Pool</li>
                <li><i class="fas fa-utensils"></i> Restaurants & Bars</li>
            </ul>
        </div>

        <div class="form-side">
            <h2 class="form-title">Login</h2>
            
            <?php echo $message; ?>

            <form method="POST">
                
                <input type="email" name="email" class="form-control" placeholder="Email Address" required>
                
                <input type="password" name="password" class="form-control" placeholder="Password" required>
                
                <button type="submit" class="btn-login">Login</button>

                <div class="links-container">
                    <a href="forgot_password.php" class="d-block mb-2 text-muted fw-normal">Forgot Password?</a>
                    New user? <a href="register.php">Register Here</a>
                </div>
            </form>
        </div>
    </div>

</body>
</html>