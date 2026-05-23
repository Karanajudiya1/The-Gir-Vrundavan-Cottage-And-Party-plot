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

// --- 1. HANDLE ADD / UPDATE PROPERTY ---
if(isset($_POST['save_property'])){
    $id = $_POST['p_id']; 
    $name = $_POST['p_name'];
    $category = 'Cottage'; // HARDCODED TO COTTAGE
    $price = $_POST['p_price'];
    $desc = $_POST['p_desc'];
    $status = 'Available';

    $target_dir = "assets/images/";
    if (!file_exists($target_dir)) { mkdir($target_dir, 0777, true); }

    $image_query_part = ""; 
    $types = "ssds"; 
    $params = [$name, $category, $price, $desc];

    if(isset($_FILES['p_image']['name']) && $_FILES['p_image']['name'] != ""){
        $image_name = time() . "_" . basename($_FILES["p_image"]["name"]);
        $target_file = $target_dir . $image_name;
        
        if(move_uploaded_file($_FILES["p_image"]["tmp_name"], $target_file)){
            $image_query_part = ", image=?"; 
            $types .= "s";
            $params[] = $image_name;
        }
    }

    if(!empty($id)){
        $sql = "UPDATE properties SET name=?, category=?, price_per_day=?, description=? $image_query_part WHERE id=?";
        $types .= "i"; 
        $params[] = $id;
        $stmt = $conn->prepare($sql);
        $stmt->bind_param($types, ...$params);
        
        if($stmt->execute()){
            $msg = "Cottage updated successfully!";
            $msg_type = "success";
        } else {
            $msg = "Update failed: " . $conn->error;
            $msg_type = "danger";
        }
    } else {
        $img_val = isset($image_name) ? $image_name : 'default_cottage.jpg';
        $stmt = $conn->prepare("INSERT INTO properties (name, category, price_per_day, description, image, status) VALUES (?, 'Cottage', ?, ?, ?, ?)");
        $stmt->bind_param("sdsss", $name, $price, $desc, $img_val, $status);
        
        if($stmt->execute()){
            $msg = "Cottage added successfully!";
            $msg_type = "success";
        } else {
            $msg = "Error adding cottage: " . $conn->error;
            $msg_type = "danger";
        }
    }
}

if(isset($_GET['delete'])){
    $id = intval($_GET['delete']);
    $conn->query("DELETE FROM properties WHERE id=$id");
    header("Location: admin_manage_cottages.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cottage Inventory | Gir Vrundavan</title>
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

        .main-content { margin-left: var(--sidebar-width); padding: 40px; }

        /* Modernized UI matching Plot Inventory */
        .inventory-card { 
            background: white; border-radius: 15px; padding: 30px; 
            box-shadow: 0 5px 20px rgba(0,0,0,0.05); border: none; 
        }

        .table thead th { 
            background-color: transparent; border-bottom: 2px solid #f1f1f1; 
            color: #888; font-weight: 600; text-transform: uppercase; font-size: 0.8rem; letter-spacing: 0.5px;
        }

        .prop-img-container { width: 85px; height: 55px; border-radius: 8px; overflow: hidden; box-shadow: 0 2px 5px rgba(0,0,0,0.1); }
        .prop-img-container img { width: 100%; height: 100%; object-fit: cover; }

        .price-text { color: #27ae60; font-weight: 600; font-size: 1.1rem; }
        
        .status-badge { 
            background-color: #e8f5e9; color: #2e7d32; padding: 6px 14px; 
            border-radius: 20px; font-size: 0.75rem; font-weight: 600; 
        }

        .btn-add { 
            background-color: #63b179; color: white; border: none; 
            padding: 12px 25px; border-radius: 50px; font-weight: 500; transition: 0.3s; 
        }
        .btn-add:hover { background-color: #4e8e60; transform: translateY(-2px); color: white; }

        .action-btn { 
            width: 35px; height: 35px; border-radius: 8px; display: inline-flex; 
            align-items: center; justify-content: center; border: none; transition: 0.2s; 
        }
        .btn-edit { background: #e3f2fd; color: #1976d2; }
        .btn-edit:hover { background: #1976d2; color: white; }
        .btn-delete { background: #ffebee; color: #c62828; }
        .btn-delete:hover { background: #c62828; color: white; }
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
        <li class="nav-item"><a href="admin_manage_cottages.php" class="nav-link active"><i class="fas fa-hotel"></i> Manage Cottages</a></li>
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
    <?php if(isset($msg)): ?>
        <div class="alert alert-<?php echo $msg_type; ?> alert-dismissible fade show shadow-sm mb-4" role="alert">
            <i class="fas fa-check-circle me-2"></i> <?php echo $msg; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold text-dark mb-0">Manage Cottage</h2>
            <p class="text-muted small">Manage your cottages and event plots below.</p>
        </div>
        <button type="button" class="btn btn-add" onclick="openModal('add')">
            <i class="fas fa-plus me-2"></i> Add New Cottage
        </button>
    </div>

    <div class="inventory-card">
        <div class="table-responsive">
            <table class="table align-middle">
                <thead>
                    <tr>
                        <th class="ps-0">Image</th>
                        <th>Cottage Name</th>
                        <th>Price / Day</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $sql = "SELECT * FROM properties WHERE category='Cottage' ORDER BY id DESC";
                    $result = $conn->query($sql);
                    while($row = $result->fetch_assoc()):
                        $img_src = "assets/images/" . $row['image'];
                    ?>
                    <tr>
                        <td class="ps-0">
                            <div class="prop-img-container"><img src="<?php echo $img_src; ?>" alt="Cottage"></div>
                        </td>
                        <td>
                            <div class="fw-bold text-dark"><?php echo htmlspecialchars($row['name']); ?></div>
                            <div class="text-muted small">ID: #<?php echo $row['id']; ?></div>
                        </td>
                        <td class="price-text">₹ <?php echo number_format($row['price_per_day']); ?></td>
                        <td><span class="status-badge"><?php echo ucfirst($row['status']); ?></span></td>
                        <td class="text-end pe-0">
                            <button class="action-btn btn-edit me-1" onclick='openModal("edit", <?php echo json_encode($row); ?>)'>
                                <i class="fas fa-edit"></i>
                            </button>
                            <a href="?delete=<?php echo $row['id']; ?>" class="action-btn btn-delete" onclick="return confirm('Delete cottage?')">
                                <i class="fas fa-trash"></i>
                            </a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="modal fade" id="propertyModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 20px;">
            <div class="modal-header border-0 p-4 pb-0">
                <h5 class="modal-title fw-bold" id="modalTitle">Add New Cottage</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <form action="" method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="p_id" id="p_id"> 
                    <div class="mb-3">
                        <label class="form-label fw-bold small text-muted">Cottage Name</label>
                        <input type="text" name="p_name" id="p_name" class="form-control py-2" placeholder="e.g. Royal Gir Cottage" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold small text-muted">Price per Day (₹)</label>
                        <input type="number" name="p_price" id="p_price" class="form-control py-2" placeholder="e.g. 5000" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold small text-muted">Description</label>
                        <textarea name="p_desc" id="p_desc" class="form-control" rows="3" placeholder="Enter cottage details..."></textarea>
                    </div>
                    <div class="mb-4">
                        <label class="form-label fw-bold small text-muted">Cottage Image <span id="img_note" class="text-danger small"></span></label>
                        <input type="file" name="p_image" class="form-control" accept="image/*">
                    </div>
                    <div class="d-grid">
                        <button type="submit" name="save_property" class="btn btn-success fw-bold py-3" id="saveBtn" style="border-radius: 12px; background-color: #559b6a;">Add Cottage</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    function openModal(mode, data = null) {
        var myModal = new bootstrap.Modal(document.getElementById('propertyModal'));
        if (mode === 'edit') {
            document.getElementById('modalTitle').innerText = 'Edit Cottage';
            document.getElementById('saveBtn').innerText = 'Update Cottage';
            document.getElementById('p_id').value = data.id;
            document.getElementById('p_name').value = data.name;
            document.getElementById('p_price').value = data.price_per_day;
            document.getElementById('p_desc').value = data.description;
            document.getElementById('img_note').innerText = "(Keep empty to skip update)";
        } else {
            document.getElementById('modalTitle').innerText = 'Add New Cottage';
            document.getElementById('saveBtn').innerText = 'Add Cottage';
            document.getElementById('p_id').value = ''; 
            document.getElementById('p_name').value = '';
            document.getElementById('p_price').value = '';
            document.getElementById('p_desc').value = '';
            document.getElementById('img_note').innerText = "";
        }
        myModal.show();
    }
</script>
</body>
</html>