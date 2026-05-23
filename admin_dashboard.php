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

// --- 1. FETCH REAL BOOKING DATA ---
$total_b = $conn->query("SELECT COUNT(*) as cnt FROM bookings")->fetch_assoc()['cnt'];
$pending_b = $conn->query("SELECT COUNT(*) as cnt FROM bookings WHERE status='Pending'")->fetch_assoc()['cnt'];
$approved_b = $conn->query("SELECT COUNT(*) as cnt FROM bookings WHERE status='Confirmed'")->fetch_assoc()['cnt'];
$cancelled_b = $conn->query("SELECT COUNT(*) as cnt FROM bookings WHERE status='Cancelled'")->fetch_assoc()['cnt'];

$revenue_res = $conn->query("SELECT SUM(total_price) as total FROM bookings WHERE status='Confirmed'");
$revenue = $revenue_res->fetch_assoc()['total'] ?? 0;

// --- 2. DYNAMIC STAFF EXPENSE CALCULATION ---
$staff_expense = 0;

// Check if staff table exists to prevent crash on first run
$check_table = $conn->query("SHOW TABLES LIKE 'staff'");
if($check_table->num_rows > 0) {
    // Fetch salary and leaves for all staff
    $staff_query = "SELECT salary, leaves FROM staff";
    $staff_res = $conn->query($staff_query);

    if ($staff_res) {
        while ($emp = $staff_res->fetch_assoc()) {
            $base_salary = $emp['salary'];
            $leave_days = $emp['leaves'];

            // Logic: Subtract 1 day salary for every leave day
            // Assuming 30 days in a month
            $one_day_salary = ($base_salary > 0) ? ($base_salary / 30) : 0;
            
            $deduction = $one_day_salary * $leave_days;
            $final_payout = $base_salary - $deduction;

            // Add to total expense
            $staff_expense += $final_payout;
        }
    }
}

// --- 3. DYNAMIC INVENTORY DATA ---
$in_stock = 0;
$low_stock = 0;
$check_inv = $conn->query("SHOW TABLES LIKE 'inventory'");
if($check_inv->num_rows > 0) {
    // Count total items
    $in_stock = $conn->query("SELECT COUNT(*) FROM inventory")->fetch_row()[0] ?? 0;
    // Count low stock items (qty <= 5)
    $low_stock = $conn->query("SELECT COUNT(*) FROM inventory WHERE quantity <= 5")->fetch_row()[0] ?? 0;
}

// --- 4. DYNAMIC AMENITY INCOME CALCULATION ---
$amenity_income = 0;
// We fetch the 'amenities' JSON column for all confirmed bookings
$amenity_query = "SELECT amenities FROM bookings WHERE status='Confirmed'";
$amenity_res = $conn->query($amenity_query);

if($amenity_res) {
    while($row = $amenity_res->fetch_assoc()) {
        $data = json_decode($row['amenities'], true);
        // Check if names and quantities exist in the stored JSON
        if(isset($data['name']) && is_array($data['name'])) {
            foreach($data['name'] as $index => $name) {
                // To get the price, we match the name against the 'amenities' table
                $clean_name = $conn->real_escape_string($name);
                $price_res = $conn->query("SELECT price FROM amenities WHERE name='$clean_name'");
                if($price_row = $price_res->fetch_assoc()) {
                    $qty = isset($data['qty'][$index]) ? (int)$data['qty'][$index] : 1;
                    $amenity_income += ($price_row['price'] * $qty);
                }
            }
        }
    }
}

// --- 5. FIXED PIE CHART DATA (DYNAMIC & AGGREGATED) ---
// --- 5. FINAL PIE CHART DATA (Cottage / Plot / Events) ---
$cottage_total = 0;
$plot_total = 0;
$event_total = 0;

$pie_sql = "SELECT p.category 
            FROM bookings b
            JOIN properties p ON b.property_id = p.id
            WHERE b.status != 'Cancelled' AND b.status != 'Rejected'";

$pie_res = $conn->query($pie_sql);

if ($pie_res && $pie_res->num_rows > 0) {
    while($row = $pie_res->fetch_assoc()){
        
        if ($row['category'] == 'Cottage') {
            $cottage_total++;
        } 
        elseif ($row['category'] == 'Plot') {
            $plot_total++;
        } 
        elseif ($row['category'] == 'Events') {
            $event_total++;
        }
    }
}

$chart_labels = ['Cottage Booking', 'Plot Booking', 'Events Booking'];
$chart_values = [$cottage_total, $plot_total, $event_total];

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard | Gir Vrundavan</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    
    <style>
        :root { 
            --sidebar-width: 280px; 
            --primary-green: #27ae60;
            --dark-forest: #1a2a20;
            --bg-color: #ecf0f5;
            --dark-sidebar: #222d32;
        }

        body { 
            background-color: var(--bg-color); 
            font-family: 'Poppins', sans-serif;
            overflow-x: hidden;
        }

        .sidebar {
            width: var(--sidebar-width); height: 100vh; position: fixed;
            background: linear-gradient(180deg, var(--dark-forest) 0%, #2c3e50 100%);
            z-index: 1000;
        }

        .main-content {
            margin-left: var(--sidebar-width); 
            padding: 40px;
            min-height: 100vh;
        }

        .page-header { font-size: 1.5rem; color: #333; margin-bottom: 20px; font-weight: 600; }

        .info-box {
            background: #fff; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            margin-bottom: 20px; padding: 20px 15px; text-align: center; border-top: 4px solid #d2d6de;
            transition: all 0.3s cubic-bezier(0.25, 0.8, 0.25, 1); cursor: pointer; position: relative;
        }
        .info-box-title { text-transform: uppercase; font-size: 0.75rem; color: #888; font-weight: 700; margin-bottom: 5px; transition: color 0.3s; }
        .info-box-number { font-size: 1.8rem; font-weight: 700; color: #333; transition: color 0.3s; }

        .hover-blue:hover { transform: scale(1.1); background-color: #3498db; border-color: #3498db; z-index: 10; box-shadow: 0 15px 30px rgba(52, 152, 219, 0.3); }
        .hover-orange:hover { transform: scale(1.1); background-color: #f39c12; border-color: #f39c12; z-index: 10; box-shadow: 0 15px 30px rgba(243, 156, 18, 0.3); }
        .hover-green:hover { transform: scale(1.1); background-color: #2ecc71; border-color: #2ecc71; z-index: 10; box-shadow: 0 15px 30px rgba(46, 204, 113, 0.3); }
        .hover-red:hover { transform: scale(1.1); background-color: #e74c3c; border-color: #e74c3c; z-index: 10; box-shadow: 0 15px 30px rgba(231, 76, 60, 0.3); }

        .info-box:hover .info-box-title, .info-box:hover .info-box-number { color: white !important; }

        .text-blue { color: #0073b7 !important; }
        .text-orange { color: #f39c12 !important; }
        .text-green { color: #00a65a !important; }
        .text-red { color: #dd4b39 !important; }

        .finance-box {
            background: #fff; border-radius: 5px; padding: 20px; text-align: center;
            box-shadow: 0 2px 5px rgba(0,0,0,0.05); border-left: 5px solid transparent;
            transition: transform 0.3s;
        }
        .finance-box:hover { transform: translateY(-5px); }
        .finance-box.income { border-left-color: #00c0ef; }
        .finance-box.expense { border-left-color: #dd4b39; }
        .finance-box.profit { border-left-color: #00a65a; }

        .btn-app {
            border-radius: 8px; position: relative; padding: 15px; margin-bottom: 10px;
            width: 100%; text-align: center; color: white; font-size: 0.95rem; font-weight: 500;
            display: flex; align-items: center; justify-content: center; text-decoration: none;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1); transition: all 0.3s ease; border: none;
        }
        .btn-app:hover { transform: scale(1.05) translateY(-3px); box-shadow: 0 10px 20px rgba(0,0,0,0.15); color: white; z-index: 5; }

        .bg-blue { background: linear-gradient(135deg, #3498db, #2980b9); }
        .bg-purple { background: linear-gradient(135deg, #9b59b6, #8e44ad); }
        .bg-info { background: linear-gradient(135deg, #1abc9c, #16a085); }
        .bg-dark-blue { background: linear-gradient(135deg, #34495e, #2c3e50); }
        .bg-primary-dark { background: linear-gradient(135deg, #2c3e50, #222d32); }

        .chart-card {
            background: white; border-radius: 10px; padding: 25px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05); height: 100%;
            border-top: 3px solid #d2d6de;
        }
        .chart-header { font-weight: 600; font-size: 1.1rem; margin-bottom: 20px; color: #444; text-align: center; }
        .chart-container { position: relative; height: 350px; width: 100%; }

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
        <li class="nav-item"><a href="admin_dashboard.php" class="nav-link active"><i class="fas fa-th-large"></i> Dashboard</a></li>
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
        <li class="nav-item"><a href="admin_payments.php" class="nav-link"><i class="fas fa-file-invoice-dollar"></i> Payments</a></li>
    </ul>

    <div class="mt-auto p-3 border-top border-secondary">
        <a href="login.php" class="nav-link text-danger">
            <i class="fas fa-power-off"></i> Logout
        </a>
    </div>
</div>

    <div class="main-content">
        <h1 class="page-header">Admin Summary</h1>

        <div class="row g-3">
            <div class="col-md-2">
                <div class="info-box hover-blue" style="border-top-color: #3498db;">
                    <div class="info-box-title">TOTAL BOOKINGS</div>
                    <div class="info-box-number"><?php echo $total_b; ?></div>
                </div>
            </div>
            <div class="col-md-2">
                <div class="info-box hover-orange" style="border-top-color: #f39c12;">
                    <div class="info-box-title">PENDING</div>
                    <div class="info-box-number text-orange"><?php echo $pending_b; ?></div>
                </div>
            </div>
            <div class="col-md-2">
                <div class="info-box hover-green" style="border-top-color: #2ecc71;">
                    <div class="info-box-title">APPROVED</div>
                    <div class="info-box-number text-green"><?php echo $approved_b; ?></div>
                </div>
            </div>
            <div class="col-md-2">
                <div class="info-box hover-red" style="border-top-color: #e74c3c;">
                    <div class="info-box-title">CANCELLED</div>
                    <div class="info-box-number text-red"><?php echo $cancelled_b; ?></div>
                </div>
            </div>
            <div class="col-md-2">
                <div class="info-box hover-blue" style="border-top-color: #3498db;">
                    <div class="info-box-title">IN STOCK ITEMS</div>
                    <div class="info-box-number text-blue"><?php echo $in_stock; ?></div>
                </div>
            </div>
            <div class="col-md-2">
                <div class="info-box hover-red" style="border-top-color: #e74c3c;">
                    <div class="info-box-title">LOW STOCK ALERT</div>
                    <div class="info-box-number text-red"><?php echo $low_stock; ?></div>
                </div>
            </div>
        </div>

        <div class="row g-3 mt-1">
            <div class="col-md-4">
                <div class="finance-box income">
                    <div class="info-box-title">AMENITY INCOME</div>
                    <div class="info-box-number text-blue">₹<?php echo number_format($amenity_income, 2); ?></div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="finance-box expense">
                    <div class="info-box-title">MONTHLY STAFF EXPENSE</div>
                    <div class="info-box-number text-red">₹<?php echo number_format($staff_expense, 2); ?></div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="finance-box profit">
                    <div class="info-box-title">TOTAL NET PROFIT</div>
                    <div class="info-box-number text-green">₹<?php echo number_format($revenue, 2); ?></div>
                </div>
            </div>
        </div>

        <div class="row g-2 mt-4">
            <div class="col"><a href="admin_event_requests.php" class="btn-app bg-blue">Process Pending</a></div>
            <div class="col"><a href="admin_inventory.php" class="btn-app bg-purple">Inventory Control</a></div>
            <div class="col"><a href="admin_amenities.php" class="btn-app bg-info">Manage Amenities</a></div>
            <div class="col"><a href="admin_staff.php" class="btn-app bg-dark-blue">Manage Staff</a></div>
            <div class="col"><a href="export_bookings.php?type=excel" class="btn-app bg-primary-dark"><i class="fas fa-file-excel me-2"></i> Excel Report</a></div>
        </div>

        <div class="row g-3 mt-3">
            <div class="col-md-6">
                <div class="chart-card">
                    <div class="chart-header">Booking Status Overview</div>
                    <div class="chart-container">
                        <canvas id="barChart"></canvas>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="chart-card">
                    <div class="chart-header">Most Booked Event Types</div>
                    <div class="chart-container">
                        <canvas id="pieChart"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-3 mt-3">
            <div class="col-12">
                <div class="chart-card">
                    <div class="chart-header">Financial Breakdown (Revenue vs Expenses)</div>
                    <div class="chart-container" style="height: 400px;"> 
                        <canvas id="financeChart"></canvas>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // --- 1. BAR CHART ---
        const ctxBar = document.getElementById('barChart').getContext('2d');
        new Chart(ctxBar, {
            type: 'bar',
            data: {
                labels: ['Pending', 'Approved', 'Cancelled'],
                datasets: [{
                    label: 'Bookings',
                    data: [<?php echo $pending_b; ?>, <?php echo $approved_b; ?>, <?php echo $cancelled_b; ?>],
                    backgroundColor: ['rgba(243, 156, 18, 0.8)', 'rgba(46, 204, 113, 0.8)', 'rgba(231, 76, 60, 0.8)'],
                    borderColor: ['rgba(243, 156, 18, 1)', 'rgba(46, 204, 113, 1)', 'rgba(231, 76, 60, 1)'],
                    borderWidth: 1, borderRadius: 5, barPercentage: 0.5
                }]
            },
            options: {
                responsive: true, maintainAspectRatio: false,
                scales: { y: { beginAtZero: true, grid: { color: '#f0f0f0' } }, x: { grid: { display: false } } },
                plugins: { legend: { display: false } }
            }
        });

        // --- 2. DYNAMIC PIE CHART (AGGREGATED & COLOR CODED) ---
        const ctxPie = document.getElementById('pieChart').getContext('2d');
        new Chart(ctxPie, {
            type: 'pie',
            data: {
                labels: <?php echo json_encode($chart_labels); ?>, 
                datasets: [{
                    data: <?php echo json_encode($chart_values); ?>,
                    // Blue for Cottages, Red for Plots, Yellow for Events
                    backgroundColor: ['#3498db', '#e74c3c', '#f1c40f'],
                    borderWidth: 0,
                    hoverOffset: 20
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { 
                    legend: { 
                        position: 'bottom', 
                        labels: { padding: 20, usePointStyle: true, font: { size: 14 } } 
                    },
                    tooltip: {
                        backgroundColor: '#34495e',
                        bodyFont: { size: 14 },
                        padding: 12,
                        callbacks: {
                            label: function(context) {
                                return ' ' + context.label + ': ' + context.raw + ' Bookings';
                            }
                        }
                    }
                },
                animation: { animateScale: true, animateRotate: true }
            }
        });

        // --- 3. FINANCIAL BREAKDOWN CHART ---
        const ctxFin = document.getElementById('financeChart').getContext('2d');
        new Chart(ctxFin, {
            type: 'doughnut',
            data: {
                labels: ['Booking Profit', 'Amenity Income', 'Staff/Return Payments'],
                datasets: [{
                    data: [<?php echo $revenue; ?>, <?php echo $amenity_income; ?>, <?php echo $staff_expense; ?>],
                    backgroundColor: ['#00a65a', '#00c0ef', '#dd4b39'], 
                    borderWidth: 0,
                    hoverOffset: 20
                }]
            },
            options: {
                responsive: true, maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'bottom', labels: { padding: 20, usePointStyle: true, font: { size: 14 } } },
                    tooltip: {
                        backgroundColor: '#222d32',
                        bodyFont: { size: 14 },
                        padding: 12,
                        callbacks: {
                            label: function(context) {
                                let label = context.label || '';
                                if (label) { label += ': '; }
                                if (context.parsed !== null) {
                                    label += new Intl.NumberFormat('en-IN', { style: 'currency', currency: 'INR' }).format(context.parsed);
                                }
                                return label;
                            }
                        }
                    }
                },
                cutout: '50%',
                animation: { animateScale: true, animateRotate: true }
            }
        });
    </script>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>