<?php 
include 'config/config.php'; 

if (session_status() === PHP_SESSION_NONE) { session_start(); }

if(!isset($_SESSION['admin_logged_in'])){
    header("Location: login.php"); 
    exit();
}

// Handle Approve Action
if (isset($_GET['approve_id'])) {
    $id = intval($_GET['approve_id']);
    $conn->query("UPDATE bookings SET status='Confirmed' WHERE id=$id");
    header("Location: admin_manage_bookings.php");
    exit();
}

// Handle Reject Action
if (isset($_GET['reject_id'])) {
    $id = intval($_GET['reject_id']);
    $conn->query("UPDATE bookings SET status='Rejected' WHERE id=$id");
    header("Location: admin_manage_bookings.php");
    exit();
}

// Handle Cancel Action (Admin can cancel ONLY after acceptance)
if (isset($_GET['cancel_id'])) {
    $id = intval($_GET['cancel_id']);
    $conn->query("UPDATE bookings SET status='Cancelled' WHERE id=$id");
    header("Location: admin_manage_bookings.php");
    exit();
}

// Get current date for past-booking check
$current_date = date('Y-m-d');
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Bookings | Gir Vrundavan</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
    
    <style>
        :root { 
            --sidebar-width: 280px; 
            --primary-green: #27ae60; 
            --dark-forest: #1a2a20; 
        }
        body { background-color: #f0f2f5; font-family: 'Poppins', sans-serif; margin: 0; overflow-x: hidden; }
        
        /* Active Highlight for Manage Bookings */
        .sidebar .nav-link.active { 
            background: var(--primary-green); color: #fff !important; 
            box-shadow: 0 4px 15px rgba(39, 174, 96, 0.3); 
        }
        .sidebar .nav-link i { width: 35px; font-size: 1.1rem; }

        .main-content { margin-left: var(--sidebar-width); padding: 40px; min-height: 100vh; }
        
        /* Table Card UI */
        .table-card { background: white; border-radius: 15px; padding: 25px; box-shadow: 0 5px 20px rgba(0,0,0,0.05); border: 1px solid #eef0f7; }
        .table thead th { background-color: #f8f9fa; border-bottom: 2px solid #dee2e6; color: #495057; font-weight: 600; text-transform: uppercase; font-size: 0.85rem; }
        
        /* Circular Action Buttons */
        .btn-circle {
            width: 35px; height: 35px; border-radius: 50%; display: inline-flex;
            align-items: center; justify-content: center; border: none;
            transition: 0.3s; text-decoration: none; font-size: 0.85rem;
        }
        .btn-approve { background-color: #e8f5e9; color: #2e7d32; }
        .btn-approve:hover { background-color: #2e7d32; color: #fff; }
        .btn-reject { background-color: #fff3e0; color: #ef6c00; }
        .btn-reject:hover { background-color: #ef6c00; color: #fff; }
        .btn-invoice { background-color: #e3f2fd; color: #1565c0; }
        .btn-invoice:hover { background-color: #1565c0; color: #fff; }
        .btn-cancel { background-color: #ffebee; color: #c62828; }
        .btn-cancel:hover { background-color: #c62828; color: #fff; }

        .badge { padding: 8px 12px; border-radius: 6px; font-weight: 500; }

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
    </style>
</head>
<body>

<div class="sidebar shadow">
    <div class="sidebar-brand">
        <h4 class="text-white fw-bold mb-0">
            <i class="fas fa-leaf text-success me-2"></i>GIR VRUNDAVAN
        </h4>
        <small class="text-muted text-uppercase" style="font-size: 0.6rem; letter-spacing: 1px;">Administrator Panel</small>
    </div>
    
    <ul class="nav flex-column mb-auto px-2">
        <li class="nav-item"><a href="admin_dashboard.php" class="nav-link"><i class="fas fa-th-large"></i> Dashboard</a></li>
        <li class="nav-item"><a href="admin_event_requests.php" class="nav-link"><i class="fas fa-list-ul"></i> Manage Bookings</a></li>
        <li class="nav-item"><a href="admin_manage_bookings.php" class="nav-link active"><i class="fas fa-list"></i> Show All Bookings</a></li>
        <li class="nav-item"><a href="admin_manage_cottages.php" class="nav-link"><i class="fas fa-hotel"></i> Manage Cottages</a></li>
        <li class="nav-item"><a href="admin_manage_plot.php" class="nav-link"><i class="fas fa-map-marked-alt"></i> Manage Plots</a></li>
        <li class="nav-item"><a href="admin_manage_events.php" class="nav-link"><i class="fas fa-calendar-alt"></i> Manage Events</a></li>
        <li class="nav-item"><a href="admin_gallery.php" class="nav-link"><i class="fas fa-images"></i> Manage Gallery</a></li>
        <li class="nav-item"><a href="admin_inventory.php" class="nav-link"><i class="fas fa-boxes"></i> Manage Inventory</a></li>
        <li class="nav-item"><a href="admin_staff.php" class="nav-link"><i class="fas fa-users"></i> Manage Staff</a></li>
        <li class="nav-item"><a href="admin_amenities.php" class="nav-link"><i class="fas fa-concierge-bell"></i> Extra Amenities</a></li>
        <li class="nav-item"><a href="admin_revenue.php" class="nav-link"><i class="fas fa-chart-line"></i> Revenue Report</a></li>
        <li class="nav-item"><a href="admin_payments.php" class="nav-link"><i class="fas fa-file-invoice-dollar"></i> Payments</a></li>
    </ul>

    <div class="mt-auto p-3 border-top border-secondary">
        <a href="login.php" class="nav-link text-danger">
            <i class="fas fa-power-off"></i> Logout
        </a>
    </div>
</div>

<div class="main-content">
    <h2 class="fw-bold mb-4 text-dark">Total Bookings</h2>
    <div class="table-card">
        <div class="table-responsive">
            <table class="table align-middle table-hover">
                <thead>
                    <tr>
                        <th>Customer Name</th>
                        <th>Booking Type</th>
                        <th>Booking Date</th>
                        <th>Price</th>
                        <th>Status</th>
                        <th class="text-center">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $sql = "SELECT b.*, p.name as property_name FROM bookings b LEFT JOIN properties p ON b.property_id = p.id ORDER BY b.id DESC";
                    $result = $conn->query($sql);
                    
                    if ($result && $result->num_rows > 0) {
                        while($row = $result->fetch_assoc()):
                            $display_type = "";
                            $amenities_text = strtolower($row['amenities'] ?? '');

                            if (!empty($row['property_name'])) {
                                $display_type = $row['property_name'];
                            } elseif (strpos($amenities_text, 'plot') !== false) {
                                $display_type = "Plot Booking";
                            } else {
                                $display_type = "Events Booking";
                            }

                            $booking_date = $row['booking_date']; 
                            $is_past = ($booking_date < $current_date);
                    ?>
                    <tr>
                        <td>
                            <div class="fw-bold text-dark"><?php echo htmlspecialchars($row['customer_name'] ?? 'Guest'); ?></div>
                            <small class="text-muted"><?php echo htmlspecialchars($row['mobile'] ?? ''); ?></small>
                        </td>
                        <td><span class="text-primary fw-semibold"><?php echo $display_type; ?></span></td>
                        <td><?php echo date('d M Y', strtotime($booking_date)); ?></td>
                        <td class="fw-bold">₹<?php echo number_format($row['total_price']); ?></td>
                        <td>
                            <span class="badge <?php 
                                if($row['status'] == 'Confirmed') echo 'bg-success';
                                elseif($row['status'] == 'Rejected' || $row['status'] == 'Cancelled') echo 'bg-danger';
                                else echo 'bg-warning text-dark'; 
                            ?>">
                                <?php echo $row['status'] ?: 'Pending'; ?>
                            </span>
                        </td>
                        <td class="text-center">
                            <div class="d-flex justify-content-center gap-2">
                                <?php if($row['status'] == 'Pending' || empty($row['status'])): ?>
                                    <a href="?approve_id=<?php echo $row['id']; ?>" class="btn-circle btn-approve" title="Approve"><i class="fas fa-check"></i></a>
                                    <a href="?reject_id=<?php echo $row['id']; ?>" class="btn-circle btn-reject" title="Reject" onclick="return confirm('Reject this booking?')"><i class="fas fa-times"></i></a>

                                <?php elseif($row['status'] == 'Confirmed'): ?>
                                    <a href="generate_invoice.php?id=<?php echo $row['id']; ?>" class="btn-circle btn-invoice" title="Invoice"><i class="fas fa-download"></i></a>
                                    
                                    <?php if(!$is_past): ?>
                                        <a href="?cancel_id=<?php echo $row['id']; ?>" class="btn-circle btn-cancel" title="Cancel Booking" onclick="return confirm('Cancel confirmed booking?')"><i class="fas fa-ban"></i></a>
                                    <?php else: ?>
                                        <span class="btn-circle bg-light text-muted" title="Past Booking - Locked"><i class="fas fa-lock"></i></span>
                                    <?php endif; ?>

                                <?php else: ?>
                                    <span class="text-muted small">Finalized</span>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php endwhile; 
                    } else {
                        echo "<tr><td colspan='6' class='text-center py-4 text-muted'>No bookings found.</td></tr>";
                    } ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>