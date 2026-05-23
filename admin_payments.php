<?php 
include 'config/config.php'; 

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Security Check
if(!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true){
    header("Location: login.php"); 
    exit();
}

// --- 1. HANDLE PAYMENT STATUS UPDATE ---
if(isset($_POST['update_payment'])){
    $booking_id = $_POST['booking_id'];
    
    // Update the status to 'Paid'
    $stmt = $conn->prepare("UPDATE bookings SET payment_status = 'Paid' WHERE id = ?");
    $stmt->bind_param("i", $booking_id);
    
    if($stmt->execute()){
        $msg = "Payment status updated successfully!";
        $msg_type = "success";
    }
}

// --- 2. DYNAMIC CALCULATION FOR TOTAL REVENUE ---
$revenue_sql = "SELECT SUM(total_price) as paid_sum FROM bookings WHERE payment_status = 'Paid'";
$revenue_res = $conn->query($revenue_sql);
$total_revenue = $revenue_res->fetch_assoc()['paid_sum'] ?? 0;

// --- 3. DYNAMIC CALCULATION FOR PENDING PAYMENTS ---
$pending_sql = "SELECT SUM(total_price) as unpaid_sum FROM bookings WHERE payment_status != 'Paid'";
$pending_res = $conn->query($pending_sql);
$pending_revenue = $pending_res->fetch_assoc()['unpaid_sum'] ?? 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Payment History | Gir Vrundavan</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
    
    <style>
        :root { 
            --sidebar-width: 280px; 
            --primary-green: #27ae60;
            --dark-forest: #1a2a20;
        }

        body { background-color: #f0f2f5; font-family: 'Poppins', sans-serif; overflow-x: hidden; }

        /* sidebar UI*/
        .sidebar { 
            width: var(--sidebar-width); height: 100vh; position: fixed; left: 0; top: 0;
            background: linear-gradient(180deg, var(--dark-forest) 0%, #2c3e50 100%); 
            color: white; z-index: 1000; overflow-y: auto; display: flex; flex-direction: column;
        }
        .sidebar-brand { padding: 30px 25px; border-bottom: 1px solid rgba(255,255,255,0.05); margin-bottom: 10px; }
        
        .sidebar .nav-link { 
            color: #bdc3c7; padding: 12px 20px; margin: 4px 15px; border-radius: 8px; 
            display: flex; align-items: center; transition: 0.3s all; text-decoration: none; font-size: 0.9rem;
        }
        .sidebar .nav-link:hover { background: rgba(255, 255, 255, 0.1); color: #fff; transform: translateX(5px); }
        
        /* Active Highlight for Manage Bookings */
        .sidebar .nav-link.active { 
            background: var(--primary-green); color: #fff !important; 
            box-shadow: 0 4px 15px rgba(39, 174, 96, 0.3); 
        }
        .sidebar .nav-link i { width: 35px; font-size: 1.1rem; }

        .main-content { margin-left: var(--sidebar-width); padding: 40px; min-height: 100vh; }
        
        /* Content Card Styling */
        .card-custom { border: none; border-radius: 15px; box-shadow: 0 5px 20px rgba(0,0,0,0.05); background: white; }
        .status-paid { background-color: #e8f5e9; color: #2e7d32; padding: 6px 14px; border-radius: 20px; font-size: 0.85rem; font-weight: 600; }
        .status-unpaid { background-color: #fff3e0; color: #ef6c00; padding: 6px 14px; border-radius: 20px; font-size: 0.85rem; font-weight: 600; }
    </style>
</head>
<body>

<div class="sidebar shadow">
    <div class="sidebar-brand">
        <h4 class="text-white fw-bold mb-0"><i class="fas fa-leaf text-success me-2"></i>GIR VRUNDAVAN</h4>
        <small class="text-muted text-uppercase" style="font-size: 0.6rem; letter-spacing: 1px;">Administrator Panel</small>
    </div>
    
    <ul class="nav flex-column mb-auto px-2">
        <li class="nav-item"><a href="admin_dashboard.php" class="nav-link"><i class="fas fa-th-large"></i> Dashboard</a></li>
        <li class="nav-item"><a href="admin_event_requests.php" class="nav-link"><i class="fas fa-list-ul"></i> Manage Bookings</a></li>
        <li class="nav-item"><a href="admin_manage_bookings.php" class="nav-link"><i class="fas fa-list"></i> Show All Bookings</a></li>
        <li class="nav-item"><a href="admin_manage_cottages.php" class="nav-link"><i class="fas fa-hotel"></i> Manage Cottages</a></li>
        <li class="nav-item"><a href="admin_manage_plot.php" class="nav-link"><i class="fas fa-map-marked-alt"></i> Manage Plots</a></li>
        <li class="nav-item"><a href="admin_manage_events.php" class="nav-link"><i class="fas fa-calendar-alt"></i> Manage Events</a></li>
        <li class="nav-item"><a href="admin_gallery.php" class="nav-link"><i class="fas fa-images"></i> Manage Gallery</a></li>
        <li class="nav-item"><a href="admin_inventory.php" class="nav-link"><i class="fas fa-boxes"></i> Manage Inventory</a></li>
        <li class="nav-item"><a href="admin_staff.php" class="nav-link"><i class="fas fa-users"></i> Manage Staff</a></li>
        <li class="nav-item"><a href="admin_amenities.php" class="nav-link"><i class="fas fa-concierge-bell"></i> Extra Amenities</a></li>
        <li class="nav-item"><a href="admin_revenue.php" class="nav-link"><i class="fas fa-chart-line"></i> Revenue Report</a></li>
        <li class="nav-item"><a href="admin_payments.php" class="nav-link active"><i class="fas fa-file-invoice-dollar"></i> Payments</a></li>
    </ul>

    <div class="mt-auto p-3 border-top border-secondary">
        <a href="login.php" class="nav-link text-danger">
            <i class="fas fa-power-off"></i> Logout
        </a>
    </div>
</div>

<div class="main-content">
    <?php if(isset($msg)): ?>
        <div class="alert alert-success alert-dismissible fade show shadow-sm mb-4">
            <i class="fas fa-check-circle me-2"></i> <?php echo $msg; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <h2 class="fw-bold text-dark mb-4">Payment History</h2>

    <div class="row g-4 mb-4">
        <div class="col-md-6">
            <div class="card card-custom p-4 bg-success text-white shadow">
                <h5 class="opacity-75 small text-uppercase fw-bold">Total Revenue Collected</h5>
                <h2 class="fw-bold mb-0">₹ <?php echo number_format($total_revenue, 2); ?></h2>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card card-custom p-4 bg-warning text-dark shadow">
                <h5 class="opacity-75 small text-uppercase fw-bold">Pending Payments</h5>
                <h2 class="fw-bold mb-0">₹ <?php echo number_format($pending_revenue, 2); ?></h2>
            </div>
        </div>
    </div>

    <div class="card card-custom p-0 overflow-hidden">
        <div class="table-responsive">
            <table class="table table-hover mb-0 align-middle">
                <thead class="bg-light">
                    <tr>
                        <th class="ps-4 py-3">Booking ID</th>
                        <th>Customer</th>
                        <th>Amount</th>
                        <th>Date</th>
                        <th>Status</th>
                        <th class="text-end pe-4">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $sql = "SELECT id, customer_name, total_price, booking_date, payment_status FROM bookings ORDER BY id DESC";
                    $res = $conn->query($sql);

                    if($res && $res->num_rows > 0){
                        while($row = $res->fetch_assoc()){
                            $status_class = ($row['payment_status'] == 'Paid') ? 'status-paid' : 'status-unpaid';
                    ?>
                    <tr>
                        <td class="ps-4 fw-bold text-primary">#BK-<?php echo $row['id']; ?></td>
                        <td><div class="fw-bold"><?php echo htmlspecialchars($row['customer_name']); ?></div></td>
                        <td class="fw-bold text-dark">₹ <?php echo number_format($row['total_price'], 2); ?></td>
                        <td><?php echo date('d M, Y', strtotime($row['booking_date'])); ?></td>
                        <td><span class="<?php echo $status_class; ?>"><?php echo $row['payment_status']; ?></span></td>
                        <td class="text-end pe-4">
                            <?php if($row['payment_status'] != 'Paid'): ?>
                                <form method="POST" style="display:inline;">
                                    <input type="hidden" name="booking_id" value="<?php echo $row['id']; ?>">
                                    <button type="submit" name="update_payment" class="btn btn-sm btn-success rounded-pill px-3 shadow-sm" onclick="return confirm('Mark as Paid?')">
                                        <i class="fas fa-check-circle me-1"></i> Mark Paid
                                    </button>
                                </form>
                            <?php else: ?>
                                <span class="text-muted small"><i class="fas fa-shield-alt text-success"></i> Verified</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php 
                        }
                    } else {
                        echo "<tr><td colspan='6' class='text-center py-5 text-muted'>No transaction history found.</td></tr>";
                    }
                    ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>