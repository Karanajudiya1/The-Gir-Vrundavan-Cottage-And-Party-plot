<?php 
include 'config/config.php'; 

// --- FIX: Start Session safely ---
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 1. CHECK LOGIN STATUS
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// 2. FETCH USER DETAILS (Fresh from DB to ensure name/mobile is up to date)
$user_sql = "SELECT * FROM users WHERE id = '$user_id'";
$user_result = $conn->query($user_sql);

// Defaults
$user_name = "Guest";
$user_mobile = "";

if ($user_result->num_rows > 0) {
    $user_data = $user_result->fetch_assoc();
    $user_name = $user_data['first_name'] . " " . $user_data['last_name'];
    $user_mobile = $user_data['mobile'];
}

// 3. HANDLE LOGOUT
if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: login.php");
    exit();
}

// 4. FETCH BOOKINGS FOR THIS USER
// 4. FETCH BOOKINGS FOR THIS USER
$bookings = [];
$real_spent = 0;
$return_amount = 0;

if (!empty($user_mobile)) {
    $sql = "SELECT b.*, p.name as property_name FROM bookings b LEFT JOIN properties p ON b.property_id = p.id WHERE b.mobile = '$user_mobile' ORDER BY b.booking_date DESC";
    $result = $conn->query($sql);

    if ($result && $result->num_rows > 0) {
        while($row = $result->fetch_assoc()) {
            $bookings[] = $row;
            if($row['status'] == 'Cancelled' || $row['status'] == 'Rejected') {
                $return_amount += $row['total_price']; // This now includes the 80% or 100% logic from user_cancel_logic
            } else {
                $real_spent += $row['total_price'];
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Dashboard - The Gir Vrundavan</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        /* ADDED: Background Image with Fixed Transparency */
        body { 
            position: relative;
            min-height: 100vh;
            margin: 0;
            font-family: 'Segoe UI', sans-serif;
            background: url('assets/images/bg2.jpg') no-repeat center center fixed; 
            background-size: cover;
        }

        /* Transparent Overlay to make text readable */
        body::before {
            content: "";
            position: fixed;
            top: 0; left: 0; width: 100%; height: 100%;
            background: rgba(255, 255, 255, 0.45); 
            z-index: -1;
        }

        .navbar { background: rgba(255, 255, 255, 0.9) !important; }
        .dashboard-wrapper { max-width: 1200px; margin: 30px auto; padding: 0 15px; }
        
        /* 1. Welcome Card - Semi-Transparent Gradient */
        .welcome-card {
            background: linear-gradient(135deg, rgba(231, 76, 60, 0.9) 0%, rgba(192, 57, 43, 0.9) 100%);
            color: white;
            border-radius: 15px;
            padding: 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            box-shadow: 0 8px 32px rgba(231, 76, 60, 0.2);
            backdrop-filter: blur(5px); 
        }
        .welcome-text h2 { font-weight: 800; margin: 0; font-size: 1.8rem; }
        .welcome-text p { margin: 5px 0 0; opacity: 0.9; }
        
        .btn-new-booking {
            background: white; color: #c0392b; font-weight: 700; border: none;
            padding: 10px 20px; border-radius: 30px; text-decoration: none; transition: 0.3s;
            display: inline-flex; align-items: center; gap: 8px;
        }
        .btn-new-booking:hover { background: #f8f9fa; transform: translateY(-2px); color: #c0392b; }

        /* 2. Stats Cards - Semi-Transparent White */
        .stats-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; margin-bottom: 30px; }
        .stat-card {
            background: rgba(255, 255, 255, 0.8); 
            padding: 20px; border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05); position: relative;
            backdrop-filter: blur(3px);
            border: 1px solid rgba(255, 255, 255, 0.3);
        }
        .stat-label { font-size: 0.85rem; color: #555; font-weight: 700; text-transform: uppercase; margin-bottom: 5px; }
        .stat-value { font-size: 1.5rem; font-weight: 800; color: #2c3e50; }
        
        .user-avatar-placeholder {
            width: 50px; height: 50px; background: rgba(0, 0, 0, 0.05); border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            font-weight: bold; color: #c0392b; font-size: 1.2rem;
            margin-bottom: 10px;
        }

        .btn-edit-link {
            display: block; width: 100%; background: #2c3e50; color: white;
            text-align: center; padding: 8px; border-radius: 6px; text-decoration: none;
            font-size: 0.85rem; margin-top: 10px; transition: 0.3s;
        }
        .btn-edit-link:hover { background: #1a252f; color: white; }

        /* 3. Table Card - Semi-Transparent White */
        .table-card { 
            background: rgba(255, 255, 255, 0.8); 
            border-radius: 12px; 
            box-shadow: 0 8px 32px rgba(0,0,0,0.05); 
            overflow: hidden;
            backdrop-filter: blur(3px);
            border: 1px solid rgba(255, 255, 255, 0.3);
        }
        .table-header { padding: 20px; border-bottom: 1px solid rgba(0,0,0,0.1); font-weight: 800; color: #333; font-size: 1.1rem; }
        .table { margin-bottom: 0; background: transparent; }
        .table th { background-color: rgba(0, 0, 0, 0.03); font-size: 0.85rem; color: #444; font-weight: 700; }
        .table td { vertical-align: middle; font-size: 0.9rem; color: #222; padding: 15px; border-bottom: 1px solid rgba(0,0,0,0.05); }
        
        .badge-status { padding: 6px 12px; border-radius: 20px; font-size: 0.75rem; font-weight: 700; }
        .status-Pending { background-color: #fff3cd; color: #856404; }
        .status-Confirmed { background-color: #d4edda; color: #155724; }
        .status-Rejected { background-color: #ffd8d8; color: #c0392b; } 
        .status-Paid { background-color: #d1e7dd; color: #0f5132; }
        .status-Cancelled { background-color: #f8d7da; color: #721c24; }

        .action-btn { color: #555; font-size: 1.1rem; margin: 0 5px; transition: 0.2s; text-decoration: none; }
        .action-btn:hover { color: #e74c3c; transform: scale(1.1); }
        .btn-cancel { color: #dc3545; }

        @media (max-width: 768px) {
            .stats-grid { grid-template-columns: 1fr; }
            .welcome-card { flex-direction: column; text-align: center; gap: 15px; }
        }
    </style>
</head>
<body>

    <nav class="navbar navbar-light shadow-sm px-4 justify-content-between">
        <a class="navbar-brand fw-bold text-danger" href="#">THE GIR VRUNDAVAN</a>
        <div class="d-flex align-items-center gap-3">
             <span class="fw-semibold text-secondary d-none d-md-block">Hello, <?php echo htmlspecialchars($user_name); ?></span>
             <a href="?logout=true" class="btn btn-outline-danger btn-sm">Logout</a>
        </div>
    </nav>

    <div class="dashboard-wrapper">
        
        <div class="welcome-card">
            <div class="welcome-text">
                <h2>Welcome back, <?php echo htmlspecialchars($user_name); ?>!</h2>
                <p>Explore your bookings and plan your next luxury event.</p>
            </div>
            <a href="booking.php" class="btn-new-booking">
                <i class="fas fa-plus-circle"></i> Create New Booking
            </a>
        </div>

        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-label">Total Bookings</div>
                <div class="stat-value"><?php echo count($bookings); ?></div>
            </div>

            <div class="stat-card">
                <div class="stat-label">My Profile</div>
                <div class="d-flex align-items-center gap-3">
                    <div class="user-avatar-placeholder">
                        <?php echo strtoupper(substr($user_name, 0, 1)); ?>
                    </div>
                    <div>
                        <div style="font-weight: 700; color: #333; line-height: 1.2;"><?php echo htmlspecialchars($user_name); ?></div>
                        <div style="font-size: 0.85rem; color: #777;"><?php echo htmlspecialchars($user_mobile); ?></div>
                    </div>
                </div>
                <a href="edit_profile.php" class="btn-edit-link">
                    <i class="fas fa-pen small me-1"></i> Edit Details
                </a>
            </div>

            <div class="stat-card">
                <div class="stat-label">Total Spent</div>
                <div class="stat-value">₹<?php echo number_format($real_spent); ?></div>
                
                <?php if($return_amount > 0): ?>
                <div style="margin-top: 10px; padding-top: 10px; border-top: 1px dashed rgba(0,0,0,0.1);">
                    <div style="font-size: 0.8rem; font-weight: 600; color: #c0392b;">
                        <i class="fas fa-undo me-1"></i> Return Amount:
                    </div>
                    <div style="font-size: 1.1rem; font-weight: 700; color: #e74c3c;">
                        ₹<?php echo number_format($return_amount); ?>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="table-card">
            <div class="table-header"><i class="fas fa-history me-2"></i> Booking History</div>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Booking ID</th>
                            <th>Event Detail</th>
                            <th>Event Date</th>
                            <th>Amount</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($bookings) > 0): ?>
                            <?php foreach ($bookings as $book): 
                                $amenities = json_decode($book['amenities'], true);
                                $event_name = $book['property_name'];
                                if(empty($event_name)) {
                                    $code = isset($amenities['selected_plot_type']) ? $amenities['selected_plot_type'] : '';
                                    if($code == 'small_plot') $event_name = "Small Event Plot";
                                    elseif($code == 'medium_plot') $event_name = "Medium Royal Plot";
                                    elseif($code == 'large_plot') $event_name = "Grand Vrundavan Ground";
                                    else $event_name = "Plot Booking";
                                }
                            ?>
                            <tr>
                                <td class="fw-bold text-danger">#<?php echo $book['id']; ?></td>
                                <td><?php echo htmlspecialchars($event_name); ?></td>
                                <td><?php echo date("d M, Y", strtotime($book['booking_date'])); ?></td>
                                <td class="fw-bold">₹<?php echo number_format($book['total_price']); ?></td>
                                <td><span class="badge-status status-<?php echo $book['status']; ?>"><?php echo $book['status']; ?></span></td>
                                <td>
                                    <a href="generate_invoice.php?id=<?php echo $book['id']; ?>" target="_blank" class="action-btn" title="Download Invoice">
                                        <i class="fas fa-file-invoice"></i>
                                    </a>
                                    
                                    <a href="booking.php?edit_id=<?php echo $book['id']; ?>" class="action-btn" title="Edit Booking">
                                        <i class="fas fa-edit"></i>
                                    </a>

                                    <?php 
                                    $event_time = strtotime($book['booking_date']);
                                    $hours_diff = ($event_time - time()) / 3600;

                                    if($book['status'] == 'Pending' || $book['status'] == 'Confirmed'): 
                                        if($hours_diff > 24): ?>
                                            <a href="user_cancel_logic.php?id=<?php echo $book['id']; ?>" class="action-btn btn-cancel" onclick="return confirm('Cancel this booking? Refund will be calculated based on time remaining.');">
                                                <i class="fas fa-times-circle"></i>
                                            </a>
                                        <?php else: ?>
                                            <span class="text-muted small" title="Cannot cancel within 24hrs"><i class="fas fa-lock"></i></span>
                                        <?php endif; 
                                    endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="6" class="text-center py-4 text-muted">No bookings found.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>