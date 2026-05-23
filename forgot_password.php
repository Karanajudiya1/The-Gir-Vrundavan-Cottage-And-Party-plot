<?php 
include 'config/config.php'; 

$message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = $conn->real_escape_string($_POST['email']);

    // Check if email exists
    $sql = "SELECT * FROM users WHERE email = '$email'";
    $result = $conn->query($sql);

    if ($result->num_rows > 0) {
        // Email found! Redirect to Reset Password page
        // In a real live app, you would send an email here. 
        // For this project, we redirect directly to allow password change.
        header("Location: reset_password.php?email=" . urlencode($email));
        exit();
    } else {
        $message = "<div class='alert alert-danger text-center'>Email address not found!</div>";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password - The Gir Vrundavan</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        body {
            background: linear-gradient(rgba(0, 0, 0, 0.6), rgba(0, 0, 0, 0.6)), url('assets/images/banner.jpeg');
            background-size: cover;
            background-position: center;
            height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Segoe UI', sans-serif;
        }

        .auth-card {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.5);
            overflow: hidden;
            width: 90%;
            max-width: 900px;
            display: flex;
            min-height: 500px;
        }

        /* --- Left Side: Branding --- */
        .brand-side {
            background: linear-gradient(135deg, #e74c3c, #c0392b);
            color: white;
            width: 50%;
            padding: 50px;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }
        
        .brand-title { 
            font-weight: 800; font-size: 2.2rem; text-transform: uppercase; line-height: 1.1; margin-bottom: 10px; 
        }
        .brand-tagline { font-family: 'Georgia', serif; font-style: italic; opacity: 0.9; margin-bottom: 25px; }
        .brand-desc { opacity: 0.85; line-height: 1.6; margin-bottom: 30px; font-size: 0.95rem; }

        .facility-list { list-style: none; padding: 0; }
        .facility-list li { margin-bottom: 12px; font-size: 0.95rem; display: flex; align-items: center; font-weight: 500; }
        .facility-list li i { width: 30px; font-size: 1.1rem; }

        /* --- Right Side: Form --- */
        .form-side { 
            width: 50%; padding: 50px; background-color: #fff; 
            display: flex; flex-direction: column; justify-content: center; 
        }
        
        .form-title { color: #c0392b; font-weight: 700; font-size: 1.8rem; margin-bottom: 15px; text-align: center; }
        .form-subtitle { text-align: center; color: #666; font-size: 0.9rem; margin-bottom: 30px; }

        .form-control {
            background-color: #f8f9fa; border: 1px solid #e9ecef; border-radius: 8px; font-size: 0.95rem; padding: 12px; margin-bottom: 20px;
        }
        .form-control:focus { border-color: #e74c3c; box-shadow: 0 0 0 3px rgba(231, 76, 60, 0.1); background: #fff; }

        .btn-verify {
            background-color: #e74c3c; color: white; font-weight: 700; padding: 12px;
            border-radius: 8px; width: 100%; border: none; transition: 0.3s;
        }
        .btn-verify:hover { background-color: #c0392b; transform: translateY(-2px); }

        .back-link { text-align: center; margin-top: 20px; font-size: 0.9rem; }
        .back-link a { color: #555; text-decoration: none; font-weight: 600; }
        .back-link a:hover { color: #e74c3c; }

        @media (max-width: 768px) {
            .auth-card { flex-direction: column; max-width: 450px; }
            .brand-side { display: none; }
            .form-side { width: 100%; padding: 30px; }
        }
    </style>
</head>
<body>

    <div class="auth-card">
        
        <div class="brand-side">
            <h1 class="brand-title">The Gir<br>Vrundavan</h1>
            <p class="brand-tagline">"It's the Simple Pleasures in Life."</p>
            
            <p class="brand-desc">Don't worry! It happens to the best of us. Let's get you back into your account.</p>
            
            <ul class="facility-list">
                <li><i class="fas fa-parking"></i> Parking Lot</li>
                <li><i class="fas fa-dumbbell"></i> Private Gym</li>
                <li><i class="fas fa-swimming-pool"></i> Swimming Pool</li>
                <li><i class="fas fa-utensils"></i> Restaurants & Bars</li>
            </ul>
        </div>

        <div class="form-side">
            <h2 class="form-title">Forgot Password</h2>
            <p class="form-subtitle">Enter your registered email address to verify your identity.</p>
            
            <?php echo $message; ?>

            <form method="POST">
                <label class="form-label fw-bold small text-muted">Enter Registered Email</label>
                <input type="email" name="email" class="form-control" placeholder="example@gmail.com" required>
                
                <button type="submit" class="btn-verify">Verify Email</button>

                <div class="back-link">
                    <a href="login.php">← Back to Login</a>
                </div>
            </form>
        </div>
    </div>

</body>
</html>