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

// --- 1. HANDLE MONTH SELECTION ---
$selected_month = isset($_GET['month']) ? $_GET['month'] : date('m');
$selected_year = date('Y');

// --- 2. FETCH DATA FOR THE CHART (All Months) ---
$monthly_data = array_fill(1, 12, 0); // Initialize all months to 0
$chart_sql = "SELECT MONTH(booking_date) as m, SUM(total_price) as total 
              FROM bookings 
              WHERE YEAR(booking_date) = '$selected_year' AND status='Confirmed'
              GROUP BY MONTH(booking_date)";
$chart_res = $conn->query($chart_sql);
while($row = $chart_res->fetch_assoc()) {
    $monthly_data[(int)$row['m']] = $row['total'];
}

// --- 3. FETCH DETAILED BOOKINGS FOR SELECTED MONTH ---
$details_sql = "SELECT id, customer_name, property_id, booking_date, total_price, status 
                FROM bookings 
                WHERE MONTH(booking_date) = '$selected_month' 
                AND YEAR(booking_date) = '$selected_year'
                ORDER BY booking_date DESC";
$details_res = $conn->query($details_sql);

// Calculate total for that specific month
$month_total = 0;
$bookings_list = [];
if($details_res) {
    while($d_row = $details_res->fetch_assoc()) {
        $bookings_list[] = $d_row;
        if($d_row['status'] == 'Confirmed') {
            $month_total += $d_row['total_price'];
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Revenue Report | Gir Vrundavan</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        :root { 
    --sidebar-width: 280px; 
    --primary-green: #27ae60;
    --dark-forest: #1a2a20;
}

body { background-color: #f0f2f5; font-family: 'Poppins', sans-serif; }

.sidebar {
    width: var(--sidebar-width);
    height: 100vh;
    position: fixed;
    background: linear-gradient(180deg, var(--dark-forest) 0%, #2c3e50 100%);
    z-index: 1000;
}

.main-content {
    margin-left: var(--sidebar-width); /* Prevents content from going under the sidebar */
    padding: 40px;
    min-height: 100vh;
}
        body { background-color: #f8f9fa; font-family: 'Poppins', sans-serif; }
        .report-card { background: white; border-radius: 15px; padding: 30px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); margin-bottom: 30px; }
        .filter-section { background: #fff; padding: 20px; border-radius: 10px; margin-bottom: 20px; border-left: 5px solid #27ae60; }
        .table thead { background-color: #f1f3f5; }
        .status-badge { padding: 5px 12px; border-radius: 20px; font-size: 0.8rem; font-weight: 600; }
    </style>
</head>
<body class="p-4">

    <div class="container-fluid">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2 class="fw-bold"><i class="fas fa-chart-line text-success me-2"></i>Revenue Analytics</h2>
            <a href="admin_dashboard.php" class="btn btn-outline-secondary btn-sm"><i class="fas fa-arrow-left"></i> Back to Dashboard</a>
        </div>

        <div class="filter-section shadow-sm">
            <form method="GET" class="row g-3 align-items-center">
                <div class="col-auto">
                    <label class="fw-bold">Select Month to View Details:</label>
                </div>
                <div class="col-auto">
                    <select name="month" class="form-select" onchange="this.form.submit()">
                        <?php 
                        for($m=1; $m<=12; $m++) {
                            $monthName = date('F', mktime(0, 0, 0, $m, 1));
                            $selected = ($m == $selected_month) ? 'selected' : '';
                            echo "<option value='$m' $selected>$monthName</option>";
                        }
                        ?>
                    </select>
                </div>
                <div class="col text-end">
                    <h4 class="mb-0 text-success">Monthly Total: ₹<?php echo number_format($month_total); ?></h4>
                </div>
            </form>
        </div>

        <div class="report-card">
            <canvas id="revenueChart" style="max-height: 400px;"></canvas>
        </div>

        <div class="report-card">
            <h4 class="fw-bold mb-4">Booking Details for <?php echo date('F', mktime(0,0,0,$selected_month,1)); ?></h4>
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th>Booking ID</th>
                            <th>Customer Name</th>
                            <th>Property/Event</th>
                            <th>Booking Date</th>
                            <th>Amount</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(empty($bookings_list)): ?>
                            <tr><td colspan="6" class="text-center py-4 text-muted">No bookings found for this month.</td></tr>
                        <?php else: 
                            foreach($bookings_list as $b): 
                                $badge = ($b['status'] == 'Confirmed') ? 'bg-success' : (($b['status'] == 'Pending') ? 'bg-warning text-dark' : 'bg-danger');
                                // Determine friendly name for property
                                $p_name = is_numeric($b['property_id']) ? "Cottage Stay" : ucfirst($b['property_id']);
                        ?>
                            <tr>
                                <td class="fw-bold text-primary">#<?php echo $b['id']; ?></td>
                                <td><?php echo htmlspecialchars($b['customer_name']); ?></td>
                                <td><?php echo $p_name; ?></td>
                                <td><?php echo date('d M, Y', strtotime($b['booking_date'])); ?></td>
                                <td class="fw-bold">₹<?php echo number_format($b['total_price']); ?></td>
                                <td><span class="badge status-badge <?php echo $badge; ?>"><?php echo $b['status']; ?></span></td>
                            </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script>
    const ctx = document.getElementById('revenueChart').getContext('2d');
    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'],
            datasets: [{
                label: 'Monthly Revenue (₹)',
                data: <?php echo json_encode(array_values($monthly_data)); ?>,
                backgroundColor: 'rgba(39, 174, 96, 0.7)',
                borderColor: '#27ae60',
                borderWidth: 1,
                borderRadius: 5
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: { 
                    beginAtZero: true,
                    ticks: { callback: (value) => '₹' + value.toLocaleString() }
                }
            },
            plugins: {
                legend: { display: false }
            }
        }
    });
    </script>
</body>
</html>