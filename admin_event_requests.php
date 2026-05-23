<?php 
include 'config/config.php'; 

// --- FIX: Only start session if NOT already active ---
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// --- SECURITY CHECK ---
if(!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true){
    header("Location: login.php"); 
    exit();
}

// --- HANDLE ACTIONS (Approve / Reject / Delete / Cancel) ---
if (isset($_GET['action']) && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $action = $_GET['action'];
    
    if ($action == 'approve') {
        $conn->query("UPDATE bookings SET status='Confirmed' WHERE id=$id");
    } elseif ($action == 'reject')  {
        $conn->query("UPDATE bookings SET status='Rejected' WHERE id=$id");
    }
    elseif ( $action == 'cancel') {
        $conn->query("UPDATE bookings SET status='Cancelled' WHERE id=$id");
    }
         elseif ($action == 'delete') {
        $conn->query("DELETE FROM bookings WHERE id=$id");
    }
    
    // Redirect to remove query params
    header("Location: admin_event_requests.php");
    exit();
}

// --- ADDED: FILTER LOGIC ---
$status_filter = isset($_GET['status']) ? mysqli_real_escape_string($conn, $_GET['status']) : '';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Event Requests | Gir Vrundavan</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
    
    <style>
        :root { 
            --sidebar-width: 280px; 
            --primary-green: #27ae60;
            --dark-forest: #1a2a20;
        }

        body { background-color: #f0f2f5; font-family: 'Poppins', sans-serif; overflow-x: hidden; margin: 0; }

        /* Modern Sidebar UI */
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
        
        /* Active Link Highlight */
        .sidebar .nav-link.active { background: var(--primary-green); color: #fff !important; box-shadow: 0 4px 15px rgba(39, 174, 96, 0.3); }

        .sidebar .nav-link i { width: 35px; font-size: 1.1rem; }

        .main-content { margin-left: var(--sidebar-width); padding: 40px; min-height: 100vh; }

        /* Table Card and UI */
        .table-card {
            background: white; border-radius: 20px; box-shadow: 0 10px 30px rgba(0,0,0,0.05);
            padding: 30px; border: none;
        }
        
        .table th { background-color: #f8f9fa; font-size: 0.8rem; color: #888; font-weight: 700; text-transform: uppercase; border-bottom: 2px solid #f1f1f1; letter-spacing: 0.5px; }
        .table td { vertical-align: middle; font-size: 0.9rem; color: #333; padding: 15px; }

        .amenity-badge { background: #eef2f7; color: #2c3e50; padding: 3px 8px; border-radius: 4px; font-size: 0.75rem; margin-right: 3px; display: inline-block; margin-bottom: 3px; }
        
        .btn-circle { width: 35px; height: 35px; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; border: none; transition: 0.3s; text-decoration: none; font-size: 0.85rem; }
        .btn-approve { background: #e8f5e9; color: #2e7d32; }
        .btn-approve:hover { background: #2e7d32; color: white; }
        .btn-reject { background: #fff3e0; color: #ef6c00; }
        .btn-reject:hover { background: #ef6c00; color: white; }
        .btn-delete { background: #ffebee; color: #c62828; }
        .btn-delete:hover { background: #c62828; color: white; }
        .btn-download { background: #e3f2fd; color: #1565c0; }
        .btn-download:hover { background: #1565c0; color: white; }

        .status-badge { padding: 5px 12px; border-radius: 20px; font-size: 0.75rem; font-weight: 700; text-transform: uppercase; }
        .status-Pending { background-color: #fff3cd; color: #856404; }
        .status-Confirmed { background-color: #d4edda; color: #155724; }
        .status-Cancelled { background-color: #f8d7da; color: #721c24; }
        .status-Rejected { background-color: #ffd8d8; color: #c0392b; }

        .filter-group .btn { font-size: 0.85rem; font-weight: 600; border-radius: 50px; padding: 6px 15px; }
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
        <li class="nav-item"><a href="admin_event_requests.php" class="nav-link active"><i class="fas fa-list-ul"></i> Manage Bookings</a></li>
        <li class="nav-item"><a href="admin_manage_bookings.php" class="nav-link"><i class="fas fa-list"></i> Show All Bookings</a></li>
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
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
        <div>
            <h2 class="fw-bold text-dark mb-0">Event Booking Requests</h2>
            <p class="text-muted small">Manage incoming booking requests from customers.</p>
        </div>
        
        <div class="d-flex align-items-center gap-3">
            <a href="export_bookings.php?type=excel" class="btn btn-success btn-sm rounded-pill px-3 shadow-sm">
                <i class="fas fa-file-excel me-1"></i> Excel
            </a>
            <a href="export_bookings.php?type=pdf" target="_blank" class="btn btn-danger btn-sm rounded-pill px-3 shadow-sm">
                <i class="fas fa-file-pdf me-1"></i> PDF
            </a>

            <?php
            $count_sql = "SELECT COUNT(*) as cnt FROM bookings WHERE status='Pending'";
            $count = $conn->query($count_sql)->fetch_assoc()['cnt'];
            ?>
            <div class="badge bg-warning text-dark p-2 px-3 rounded-pill shadow-sm">
                Pending: <strong><?php echo $count; ?></strong>
            </div>
        </div>
    </div>

    <div class="filter-group mb-4 d-flex flex-wrap gap-2 p-3 bg-white rounded-4 shadow-sm">
        <a href="admin_event_requests.php" class="btn <?php echo empty($status_filter) ? 'btn-dark' : 'btn-outline-dark'; ?> rounded-pill">All Requests</a>
        <a href="admin_event_requests.php?status=Pending" class="btn <?php echo $status_filter == 'Pending' ? 'btn-warning' : 'btn-outline-warning text-dark'; ?> rounded-pill">Pending</a>
        <a href="admin_event_requests.php?status=Confirmed" class="btn <?php echo $status_filter == 'Confirmed' ? 'btn-success' : 'btn-outline-success'; ?> rounded-pill">Approved</a>
        <a href="admin_event_requests.php?status=Rejected" class="btn <?php echo $status_filter == 'Rejected' ? 'btn-danger' : 'btn-outline-danger'; ?> rounded-pill">Rejected</a>
        <a href="admin_event_requests.php?status=CanCelled" class="btn <?php echo $status_filter == 'CanCelled' ? 'btn-secondary' : 'btn-outline-secondary'; ?> rounded-pill">Cancelled</a>
    </div>

    <div class="table-card">
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Customer</th>
                        <th>Event & Venue</th>
                        <th>Date & Guests</th>
                        <th style="width: 20%;">Add-ons</th>
                        <th>Total</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $where_clause = !empty($status_filter) ? "WHERE b.status LIKE '$status_filter'" : "";
                    $sql = "SELECT b.*, p.name as property_name 
                            FROM bookings b 
                            LEFT JOIN properties p ON b.property_id = p.id 
                            $where_clause 
                            ORDER BY b.booking_date DESC";
                    $result = $conn->query($sql);

                    if ($result->num_rows > 0) {
                        while($row = $result->fetch_assoc()) {
                            $amenities = json_decode($row['amenities'], true);
                            $venue_name = $row['property_name'] ?: "Plot Booking";
                            $guest_count = $amenities['total_guests'] ?? 'N/A';
                    ?>
                    <tr>
                        <td class="fw-bold text-muted">#<?php echo $row['id']; ?></td>
                        <td>
                            <div class="fw-bold text-dark"><?php echo htmlspecialchars($row['customer_name']); ?></div>
                            <div class="small text-muted"><?php echo $row['mobile']; ?></div>
                        </td>
                        <td><span class="text-primary fw-semibold"><?php echo htmlspecialchars($venue_name); ?></span></td>
                        <td>
                            <div class="fw-bold small"><?php echo date('d M, Y', strtotime($row['booking_date'])); ?></div>
                            <div class="small text-muted"><?php echo $guest_count; ?> Guests</div>
                        </td>
                        <td>
                            <?php 
                            if(isset($amenities['name']) && is_array($amenities['name'])) {
                                foreach($amenities['name'] as $idx => $name) {
                                    if(!empty($name)) echo '<span class="amenity-badge">' . $name . ' (' . $amenities['qty'][$idx] . ')</span>';
                                }
                            } else { echo '<span class="text-muted small">No add-ons</span>'; }
                            ?>
                        </td>
                        <td class="fw-bold text-success">₹<?php echo number_format($row['total_price']); ?></td>
                        <td><span class="status-badge status-<?php echo $row['status']; ?>"><?php echo $row['status']; ?></span></td>
                        <td class="text-end">
                            <div class="d-flex justify-content-end gap-1">
                                <a href="generate_invoice.php?id=<?php echo $row['id']; ?>" class="btn-circle btn-download" title="Invoice"><i class="fas fa-file-download"></i></a>
                                <?php if($row['status'] == 'Pending'): ?>
                                    <a href="?action=approve&id=<?php echo $row['id']; ?>" class="btn-circle btn-approve" title="Approve"><i class="fas fa-check"></i></a>
                                    <a href="?action=reject&id=<?php echo $row['id']; ?>" class="btn-circle btn-reject" title="Reject"><i class="fas fa-times"></i></a>
                                <?php elseif($row['status'] == 'Confirmed'): ?>
                                    <a href="?action=cancel&id=<?php echo $row['id']; ?>" class="btn-circle btn-reject" title="Cancel" onclick="return confirm('Cancel this approved booking?');"><i class="fas fa-ban"></i></a>
                                <?php endif; ?>
                                <a href="?action=delete&id=<?php echo $row['id']; ?>" class="btn-circle btn-delete" onclick="return confirm('Delete permanently?');"><i class="fas fa-trash-alt"></i></a>
                            </div>
                        </td>
                    </tr>
                    <?php } } else { echo '<tr><td colspan="8" class="text-center py-5 text-muted">No records found.</td></tr>'; } ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>