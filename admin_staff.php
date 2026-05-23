<?php 
include 'config/config.php'; 

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if(!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true){
    header("Location: login.php"); 
    exit();
}

// --- 1. ROBUST DATABASE AUTO-FIX ---
$conn->query("CREATE TABLE IF NOT EXISTS staff (
    id INT AUTO_INCREMENT PRIMARY KEY, 
    name VARCHAR(100), 
    role VARCHAR(50), 
    status VARCHAR(20) DEFAULT 'Active'
)");

$check = $conn->query("SHOW COLUMNS FROM staff LIKE 'salary'");
if($check->num_rows == 0) {
    $conn->query("ALTER TABLE staff ADD COLUMN salary DECIMAL(10,2) DEFAULT 0.00");
}

$check = $conn->query("SHOW COLUMNS FROM staff LIKE 'leaves'");
if($check->num_rows == 0) {
    $conn->query("ALTER TABLE staff ADD COLUMN leaves INT DEFAULT 0");
}

$check = $conn->query("SHOW COLUMNS FROM staff LIKE 'contact'");
if($check->num_rows == 0) {
    $conn->query("ALTER TABLE staff ADD COLUMN contact VARCHAR(20) AFTER role");
}

// --- 2. HANDLE ADD / UPDATE STAFF ---
if(isset($_POST['save_staff'])){
    $id = $_POST['s_id'];
    $name = $_POST['s_name'];
    $role = $_POST['s_role'];
    $contact = $_POST['s_contact'];
    $salary = $_POST['s_salary'];
    $leaves = $_POST['s_leaves']; 
    $status = $_POST['s_status'];

    if(!empty($id)){
        $stmt = $conn->prepare("UPDATE staff SET name=?, role=?, contact=?, salary=?, leaves=?, status=? WHERE id=?");
        if ($stmt === false) { die("Database Error: " . $conn->error); }
        $stmt->bind_param("sssdisi", $name, $role, $contact, $salary, $leaves, $status, $id);
    } else {
        $stmt = $conn->prepare("INSERT INTO staff (name, role, contact, salary, leaves, status) VALUES (?, ?, ?, ?, ?, ?)");
        if ($stmt === false) { die("Database Error: " . $conn->error); }
        $stmt->bind_param("sssdis", $name, $role, $contact, $salary, $leaves, $status);
    }
    
    if($stmt->execute()){
        header("Location: admin_staff.php");
        exit();
    }
}

// --- 3. HANDLE DELETE ---
if(isset($_GET['delete'])){
    $id = intval($_GET['delete']);
    $conn->query("DELETE FROM staff WHERE id=$id");
    header("Location: admin_staff.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Staff | Gir Vrundavan</title>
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

        /* Card and Table UI */
        .card { border: none; border-radius: 15px; box-shadow: 0 5px 20px rgba(0,0,0,0.05); background: white; }
        .table th { background-color: #f8f9fa; text-transform: uppercase; font-size: 0.8rem; color: #888; font-weight: 700; border-bottom: 2px solid #f1f1f1; letter-spacing: 0.5px; }
        .table td { vertical-align: middle; color: #333; font-size: 0.95rem; padding: 15px; }
        
        .badge-active { background-color: #e8f5e9; color: #2e7d32; padding: 6px 14px; border-radius: 20px; font-weight: 600; font-size: 0.75rem; }
        .badge-inactive { background-color: #ffebee; color: #c62828; padding: 6px 14px; border-radius: 20px; font-weight: 600; font-size: 0.75rem; }

        .btn-add { background-color: #27ae60; color: white; border: none; padding: 12px 25px; border-radius: 50px; font-weight: 600; transition: 0.3s; }
        .btn-add:hover { background-color: #219150; transform: translateY(-2px); color: white; }

        .btn-action { width: 35px; height: 35px; border-radius: 8px; display: inline-flex; align-items: center; justify-content: center; border: none; transition: 0.2s; text-decoration: none; }
        .btn-edit { background: #e3f2fd; color: #1976d2; }
        .btn-delete { background: #ffebee; color: #c62828; }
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
        <li class="nav-item"><a href="admin_manage_bookings.php" class="nav-link"><i class="fas fa-list"></i> Show All Bookings</a></li>
        <li class="nav-item"><a href="admin_manage_cottages.php" class="nav-link"><i class="fas fa-hotel"></i> Manage Cottages</a></li>
        <li class="nav-item"><a href="admin_manage_plot.php" class="nav-link"><i class="fas fa-map-marked-alt"></i> Manage Plots</a></li>
        <li class="nav-item"><a href="admin_manage_events.php" class="nav-link"><i class="fas fa-calendar-alt"></i> Manage Events</a></li>
        <li class="nav-item"><a href="admin_gallery.php" class="nav-link"><i class="fas fa-images"></i> Manage Gallery</a></li>
        <li class="nav-item"><a href="admin_inventory.php" class="nav-link"><i class="fas fa-boxes"></i> Manage Inventory</a></li>
        <li class="nav-item"><a href="admin_staff.php" class="nav-link active"><i class="fas fa-users"></i> Manage Staff</a></li>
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
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold mb-0">Staff Management</h2>
            <p class="text-muted small mb-0">Manage employees, salaries, and attendance records.</p>
        </div>
        <button class="btn btn-add shadow-sm" onclick="openModal('add')">
            <i class="fas fa-plus me-2"></i> Add New Staff
        </button>
    </div>
    
    <div class="card p-0 overflow-hidden">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th class="ps-4">ID</th>
                        <th>Name</th>
                        <th>Role</th>
                        <th>Base Salary</th> 
                        <th>Leaves</th>
                        <th>Final Payout</th>
                        <th>Status</th>
                        <th class="text-end pe-4">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $sql = "SELECT * FROM staff ORDER BY id DESC";
                    $res = $conn->query($sql);

                    if($res && $res->num_rows > 0){
                        while($row = $res->fetch_assoc()){
                            $status_badge = ($row['status'] == 'Active') ? 'badge-active' : 'badge-inactive';
                            $salary = isset($row['salary']) ? $row['salary'] : 0;
                            $leaves = isset($row['leaves']) ? $row['leaves'] : 0;
                            
                            $daily_rate = ($salary > 0) ? ($salary / 30) : 0;
                            $deduction = $daily_rate * $leaves;
                            $final_payout = $salary - $deduction;
                    ?>
                    <tr>
                        <td class="ps-4 fw-bold">#ST-<?php echo str_pad($row['id'], 3, '0', STR_PAD_LEFT); ?></td>
                        <td><div class="fw-bold text-dark"><?php echo htmlspecialchars($row['name']); ?></div></td>
                        <td><?php echo htmlspecialchars($row['role']); ?></td>
                        <td class="text-muted">₹<?php echo number_format($salary); ?></td>
                        <td>
                            <span class="badge bg-warning text-dark"><?php echo $leaves; ?> Days</span>
                        </td>
                        <td class="text-success fw-bold">
                            ₹<?php echo number_format($final_payout); ?>
                            <?php if($deduction > 0): ?>
                                <small class="text-danger d-block" style="font-size: 0.65rem;">(-₹<?php echo number_format($deduction); ?>)</small>
                            <?php endif; ?>
                        </td>
                        <td><span class="<?php echo $status_badge; ?>"><?php echo $row['status']; ?></span></td>
                        <td class="text-end pe-4">
                            <button class="btn-action btn-edit me-1" onclick='openModal("edit", <?php echo json_encode($row); ?>)'><i class="fas fa-edit"></i></button>
                            <a href="?delete=<?php echo $row['id']; ?>" class="btn-action btn-delete" onclick="return confirm('Delete this staff member?');"><i class="fas fa-trash-alt"></i></a>
                        </td>
                    </tr>
                    <?php } } else {
                        echo "<tr><td colspan='8' class='text-center py-5 text-muted'>No staff members found.</td></tr>";
                    } ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="modal fade" id="staffModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 20px;">
            <div class="modal-header border-0 p-4 pb-0">
                <h5 class="modal-title fw-bold" id="modalTitle">Add New Staff</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <form action="" method="POST">
                    <input type="hidden" name="s_id" id="s_id">
                    <div class="mb-3">
                        <label class="form-label small fw-bold text-muted">Full Name</label>
                        <input type="text" name="s_name" id="s_name" class="form-control" required>
                    </div>
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-muted">Role</label>
                            <select name="s_role" id="s_role" class="form-select">
                                <option value="Manager">Manager</option>
                                <option value="Receptionist">Receptionist</option>
                                <option value="Housekeeping">Housekeeping</option>
                                <option value="Chef">Chef</option>
                                <option value="Security">Security</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-muted">Contact Number</label>
                            <input type="text" name="s_contact" id="s_contact" class="form-control" required>
                        </div>
                    </div>
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-muted">Monthly Salary (₹)</label>
                            <input type="number" name="s_salary" id="s_salary" class="form-control" placeholder="0.00" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-muted">Leaves Taken</label>
                            <input type="number" name="s_leaves" id="s_leaves" class="form-control" value="0" min="0">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold text-muted">Status</label>
                        <select name="s_status" id="s_status" class="form-select">
                            <option value="Active">Active</option>
                            <option value="On Leave">On Leave</option>
                            <option value="Inactive">Inactive</option>
                        </select>
                    </div>
                    <div class="d-grid mt-4">
                        <button type="submit" name="save_staff" class="btn btn-success fw-bold py-3" id="saveBtn" style="border-radius: 12px; background-color: #559b6a;">Save Staff Member</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    function openModal(mode, data = null) {
        var myModal = new bootstrap.Modal(document.getElementById('staffModal'));
        if (mode === 'edit') {
            document.getElementById('modalTitle').innerText = 'Edit Staff Member';
            document.getElementById('saveBtn').innerText = 'Update Staff';
            document.getElementById('s_id').value = data.id;
            document.getElementById('s_name').value = data.name;
            document.getElementById('s_role').value = data.role;
            document.getElementById('s_contact').value = data.contact || '';
            document.getElementById('s_salary').value = data.salary || '';
            document.getElementById('s_leaves').value = data.leaves || 0; 
            document.getElementById('s_status').value = data.status;
        } else {
            document.getElementById('modalTitle').innerText = 'Add New Staff';
            document.getElementById('saveBtn').innerText = 'Add Staff';
            document.getElementById('s_id').value = '';
            document.getElementById('s_name').value = '';
            document.getElementById('s_role').value = 'Housekeeping';
            document.getElementById('s_contact').value = '';
            document.getElementById('s_salary').value = '';
            document.getElementById('s_leaves').value = '0';
            document.getElementById('s_status').value = 'Active';
        }
        myModal.show();
    }
</script>
</body>
</html>