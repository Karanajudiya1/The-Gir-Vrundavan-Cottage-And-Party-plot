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

// --- 1. AUTO-CREATE TABLE (If not exists) ---
$conn->query("CREATE TABLE IF NOT EXISTS inventory (
    id INT AUTO_INCREMENT PRIMARY KEY, 
    item_name VARCHAR(100), 
    category VARCHAR(50), 
    quantity INT DEFAULT 0,
    unit VARCHAR(20) DEFAULT 'Pcs',
    status VARCHAR(20) DEFAULT 'In Stock'
)");

// --- 2. HANDLE ADD / UPDATE ITEM ---
if(isset($_POST['save_item'])){
    $id = $_POST['i_id'];
    $name = $_POST['i_name'];
    $category = $_POST['i_category'];
    $qty = $_POST['i_qty'];
    $unit = $_POST['i_unit'];
    
    // Auto-calculate status based on quantity
    $status = ($qty <= 5) ? 'Low Stock' : 'In Stock';
    if($qty == 0) $status = 'Out of Stock';

    if(!empty($id)){
        // UPDATE
        $stmt = $conn->prepare("UPDATE inventory SET item_name=?, category=?, quantity=?, unit=?, status=? WHERE id=?");
        $stmt->bind_param("ssissi", $name, $category, $qty, $unit, $status, $id);
    } else {
        // INSERT
        $stmt = $conn->prepare("INSERT INTO inventory (item_name, category, quantity, unit, status) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("ssiss", $name, $category, $qty, $unit, $status);
    }
    
    if($stmt->execute()){
        header("Location: admin_inventory.php?msg=success");
        exit();
    }
}

// --- 3. HANDLE DELETE ---
if(isset($_GET['delete'])){
    $id = intval($_GET['delete']);
    $conn->query("DELETE FROM inventory WHERE id=$id");
    header("Location: admin_inventory.php");
    exit();
}

// --- 4. FETCH LIVE STATS ---
$total_items = $conn->query("SELECT COUNT(*) FROM inventory")->fetch_row()[0];
$low_stock = $conn->query("SELECT COUNT(*) FROM inventory WHERE quantity <= 5")->fetch_row()[0];
$categories = $conn->query("SELECT COUNT(DISTINCT category) FROM inventory")->fetch_row()[0];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inventory | Gir Vrundavan</title>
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
        .card-stat { border: none; border-radius: 15px; transition: transform 0.2s; box-shadow: 0 4px 6px rgba(0,0,0,0.05); }
        .card-stat:hover { transform: translateY(-5px); }
        
        .status-in-stock { color: #27ae60; font-weight: 600; background: rgba(39, 174, 96, 0.1); padding: 5px 12px; border-radius: 20px; font-size: 0.85rem; }
        .status-low { color: #e67e22; font-weight: 600; background: rgba(230, 126, 34, 0.1); padding: 5px 12px; border-radius: 20px; font-size: 0.85rem; }
        .status-out { color: #c0392b; font-weight: 600; background: rgba(192, 57, 43, 0.1); padding: 5px 12px; border-radius: 20px; font-size: 0.85rem; }

        .btn-action { width: 32px; height: 32px; border-radius: 8px; display: inline-flex; align-items: center; justify-content: center; border: none; transition: 0.2s; }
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
        <li class="nav-item"><a href="admin_inventory.php" class="nav-link active"><i class="fas fa-boxes"></i> Manage Inventory</a></li>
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
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold">Inventory Management</h2>
            <div class="text-muted small">Track stock and property amenities</div>
        </div>
        <button class="btn btn-success rounded-pill px-4" onclick="openModal('add')">
            <i class="fas fa-plus me-2"></i> Add New Item
        </button>
    </div>

    <div class="row g-4 mb-4">
        <div class="col-md-4">
            <div class="card card-stat bg-primary text-white border-0">
                <div class="card-body p-4 d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="text-uppercase small opacity-75">Total Items</h6>
                        <h2 class="fw-bold mb-0"><?php echo $total_items; ?></h2>
                    </div>
                    <i class="fas fa-boxes fa-3x opacity-25"></i>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card card-stat bg-danger text-white border-0">
                <div class="card-body p-4 d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="text-uppercase small opacity-75">Low Stock Alert</h6>
                        <h2 class="fw-bold mb-0"><?php echo $low_stock; ?></h2>
                    </div>
                    <i class="fas fa-exclamation-triangle fa-3x opacity-25"></i>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card card-stat bg-info text-white border-0">
                <div class="card-body p-4 d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="text-uppercase small opacity-75">Categories</h6>
                        <h2 class="fw-bold mb-0"><?php echo $categories; ?></h2>
                    </div>
                    <i class="fas fa-tags fa-3x opacity-25"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm rounded-4">
        <div class="card-body p-4">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h4 class="mb-0 fw-bold text-dark">Stock List</h4>
                <div class="input-group w-25">
                    <span class="input-group-text bg-light border-0"><i class="fas fa-search"></i></span>
                    <input type="text" id="searchInput" class="form-control bg-light border-0 small" placeholder="Search items..." onkeyup="filterTable()">
                </div>
            </div>
            
            <div class="table-responsive">
                <table class="table table-hover align-middle" id="inventoryTable">
                    <thead class="table-light">
                        <tr>
                            <th>Item Name</th>
                            <th>Category</th>
                            <th>Quantity</th>
                            <th>Unit</th>
                            <th>Status</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $sql = "SELECT * FROM inventory ORDER BY id DESC";
                        $res = $conn->query($sql);
                        if($res && $res->num_rows > 0){
                            while($row = $res->fetch_assoc()){
                                $statusClass = 'status-in-stock';
                                if($row['quantity'] <= 5) $statusClass = 'status-low';
                                if($row['quantity'] == 0) $statusClass = 'status-out';
                        ?>
                        <tr>
                            <td class="fw-bold text-dark"><?php echo htmlspecialchars($row['item_name']); ?></td>
                            <td><?php echo htmlspecialchars($row['category']); ?></td>
                            <td><span class="fw-bold"><?php echo $row['quantity']; ?></span></td>
                            <td><span class="text-muted small text-uppercase"><?php echo $row['unit']; ?></span></td>
                            <td><span class="<?php echo $statusClass; ?>"><?php echo $row['status']; ?></span></td>
                            <td class="text-end">
                                <button class="btn-action btn-edit me-1" onclick='openModal("edit", <?php echo json_encode($row); ?>)'>
                                    <i class="fas fa-edit"></i>
                                </button>
                                <a href="?delete=<?php echo $row['id']; ?>" class="btn-action btn-delete" onclick="return confirm('Delete this item?');">
                                    <i class="fas fa-trash-alt"></i>
                                </a>
                            </td>
                        </tr>
                        <?php } } ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="itemModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 20px;">
            <div class="modal-header border-0 p-4 pb-0">
                <h5 class="modal-title fw-bold" id="modalTitle">Add New Item</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <form action="" method="POST">
                    <input type="hidden" name="i_id" id="i_id">
                    <div class="mb-3">
                        <label class="form-label small fw-bold text-muted">Item Name</label>
                        <input type="text" name="i_name" id="i_name" class="form-control" required>
                    </div>
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-muted">Category</label>
                            <select name="i_category" id="i_category" class="form-select">
                                <option value="Linen">Linen</option>
                                <option value="Toiletries">Toiletries</option>
                                <option value="Kitchen">Kitchen</option>
                                <option value="Housekeeping">Housekeeping</option>
                                <option value="Maintenance">Maintenance</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-muted">Unit</label>
                            <select name="i_unit" id="i_unit" class="form-select">
                                <option value="Pcs">Pcs</option>
                                <option value="Bottles">Bottles</option>
                                <option value="Kits">Kits</option>
                                <option value="Packets">Packets</option>
                                <option value="Kg">Kg</option>
                                <option value="Liters">Liters</option>
                            </select>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold text-muted">Quantity</label>
                        <input type="number" name="i_qty" id="i_qty" class="form-control" required min="0">
                    </div>
                    <div class="d-grid mt-4">
                        <button type="submit" name="save_item" class="btn btn-success fw-bold py-3" id="saveBtn" style="border-radius: 12px;">Save Item</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    function openModal(mode, data = null) {
        var myModal = new bootstrap.Modal(document.getElementById('itemModal'));
        if (mode === 'edit') {
            document.getElementById('modalTitle').innerText = 'Edit Item';
            document.getElementById('saveBtn').innerText = 'Update Item';
            document.getElementById('i_id').value = data.id;
            document.getElementById('i_name').value = data.item_name;
            document.getElementById('i_category').value = data.category;
            document.getElementById('i_unit').value = data.unit;
            document.getElementById('i_qty').value = data.quantity;
        } else {
            document.getElementById('modalTitle').innerText = 'Add New Item';
            document.getElementById('saveBtn').innerText = 'Add Item';
            document.getElementById('i_id').value = '';
            document.getElementById('i_name').value = '';
            document.getElementById('i_qty').value = '';
        }
        myModal.show();
    }

    function filterTable() {
        var input = document.getElementById("searchInput");
        var filter = input.value.toUpperCase();
        var table = document.getElementById("inventoryTable");
        var tr = table.getElementsByTagName("tr");
        for (var i = 1; i < tr.length; i++) {
            var td = tr[i].getElementsByTagName("td")[0];
            if (td) {
                var txtValue = td.textContent || td.innerText;
                tr[i].style.display = (txtValue.toUpperCase().indexOf(filter) > -1) ? "" : "none";
            }       
        }
    }
</script>
</body>
</html>