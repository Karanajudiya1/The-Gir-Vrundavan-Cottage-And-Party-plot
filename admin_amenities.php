<?php 
include 'config/config.php'; 

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if(!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true){
    header("Location: login.php"); 
    exit();
}

// --- 1. CREATE TABLE IF NOT EXISTS ---
$conn->query("CREATE TABLE IF NOT EXISTS amenities (
    id INT AUTO_INCREMENT PRIMARY KEY, 
    name VARCHAR(50), 
    icon VARCHAR(50),
    price DECIMAL(10,2) DEFAULT 0.00
)");

// --- 2. HANDLE DELETE ---
if(isset($_GET['delete'])){
    $id = intval($_GET['delete']);
    $conn->query("DELETE FROM amenities WHERE id=$id");
    header("Location: admin_amenities.php");
    exit();
}

// --- 3. HANDLE ADD / UPDATE ---
$edit_mode = false;
$edit_data = ['name' => '', 'icon' => '', 'price' => '', 'id' => ''];

if(isset($_GET['edit'])){
    $edit_mode = true;
    $id = intval($_GET['edit']);
    $res = $conn->query("SELECT * FROM amenities WHERE id=$id");
    $edit_data = $res->fetch_assoc();
}

if(isset($_POST['save_amenity'])){
    $name = mysqli_real_escape_string($conn, $_POST['a_name']);
    $icon = mysqli_real_escape_string($conn, $_POST['a_icon']);
    $price = mysqli_real_escape_string($conn, $_POST['a_price']); 
    
    if(isset($_POST['a_id']) && !empty($_POST['a_id'])){
        $id = intval($_POST['a_id']);
        $conn->query("UPDATE amenities SET name='$name', icon='$icon', price='$price' WHERE id=$id");
    } else {
        $conn->query("INSERT INTO amenities (name, icon, price) VALUES ('$name', '$icon', '$price')");
    }
    header("Location: admin_amenities.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Amenities | Gir Vrundavan</title>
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

        /* Table & Card UI Styling */
        .card-custom { border: none; border-radius: 15px; box-shadow: 0 5px 20px rgba(0,0,0,0.05); background: white; }
        .icon-preview { width: 40px; height: 40px; display: flex; align-items: center; justify-content: center; background: #f8f9fa; border-radius: 50%; color: #27ae60; border: 1px solid #eee; }
        
        .table thead th { background-color: #f8f9fa; text-transform: uppercase; font-size: 0.8rem; color: #888; font-weight: 700; border-bottom: 2px solid #f1f1f1; letter-spacing: 0.5px; }
        
        .btn-edit { background: #e3f2fd; color: #1976d2; border: none; width: 35px; height: 35px; border-radius: 8px; display: inline-flex; align-items: center; justify-content: center; transition: 0.2s; }
        .btn-edit:hover { background: #1976d2; color: white; }
        .btn-delete { background: #ffebee; color: #c62828; border: none; width: 35px; height: 35px; border-radius: 8px; display: inline-flex; align-items: center; justify-content: center; transition: 0.2s; }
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
        <li class="nav-item"><a href="admin_manage_cottages.php" class="nav-link"><i class="fas fa-hotel"></i> Manage Cottages</a></li>
        <li class="nav-item"><a href="admin_manage_plot.php" class="nav-link"><i class="fas fa-map-marked-alt"></i> Manage Plots</a></li>
        <li class="nav-item"><a href="admin_manage_events.php" class="nav-link"><i class="fas fa-calendar-alt"></i> Manage Events</a></li>
        <li class="nav-item"><a href="admin_gallery.php" class="nav-link"><i class="fas fa-images"></i> Manage Gallery</a></li>
        <li class="nav-item"><a href="admin_inventory.php" class="nav-link"><i class="fas fa-boxes"></i> Manage Inventory</a></li>
        <li class="nav-item"><a href="admin_staff.php" class="nav-link"><i class="fas fa-users"></i> Manage Staff</a></li>
        <li class="nav-item"><a href="admin_amenities.php" class="nav-link active"><i class="fas fa-concierge-bell"></i> Extra Amenities</a></li>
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
            <h2 class="fw-bold text-dark mb-0">Extra Amenities</h2>
            <p class="text-muted small">Manage guest services like Catering, Decoration, or Extra Beds.</p>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-md-4">
            <div class="card card-custom p-4">
                <h5 class="fw-bold mb-3 text-dark"><?php echo $edit_mode ? 'Edit Amenity' : 'Add New Amenity'; ?></h5>
                
                <form method="POST">
                    <input type="hidden" name="a_id" value="<?php echo $edit_data['id']; ?>">
                    
                    <div class="mb-3">
                        <label class="small text-muted fw-bold">Amenity Name</label>
                        <input type="text" name="a_name" class="form-control" placeholder="e.g. Extra Mattress" value="<?php echo htmlspecialchars($edit_data['name']); ?>" required>
                    </div>
                    
                    <div class="mb-3">
                        <label class="small text-muted fw-bold">Price (₹)</label>
                        <input type="number" name="a_price" class="form-control" placeholder="e.g. 500" value="<?php echo htmlspecialchars($edit_data['price']); ?>" required>
                    </div>

                    <div class="mb-4">
                        <label class="small text-muted fw-bold">Select Icon</label>
                        <select name="a_icon" class="form-select">
                            <option value="fa-bed" <?php if($edit_data['icon'] == 'fa-bed') echo 'selected'; ?>>Bed / Room</option>
                            <option value="fa-utensils" <?php if($edit_data['icon'] == 'fa-utensils') echo 'selected'; ?>>Food / Catering</option>
                            <option value="fa-glass-cheers" <?php if($edit_data['icon'] == 'fa-glass-cheers') echo 'selected'; ?>>Party</option>
                            <option value="fa-music" <?php if($edit_data['icon'] == 'fa-music') echo 'selected'; ?>>DJ / Music</option>
                            <option value="fa-camera" <?php if($edit_data['icon'] == 'fa-camera') echo 'selected'; ?>>Photography</option>
                            <option value="fa-birthday-cake" <?php if($edit_data['icon'] == 'fa-birthday-cake') echo 'selected'; ?>>Cake</option>
                            <option value="fa-wine-glass" <?php if($edit_data['icon'] == 'fa-wine-glass') echo 'selected'; ?>>Drinks</option>
                            <option value="fa-holly-berry" <?php if($edit_data['icon'] == 'fa-holly-berry') echo 'selected'; ?>>Decoration</option>
                        </select>
                    </div>

                    <button type="submit" name="save_amenity" class="btn btn-success w-100 fw-bold py-2 shadow-sm">
                        <i class="fas fa-save me-2"></i> <?php echo $edit_mode ? 'Update Amenity' : 'Save Amenity'; ?>
                    </button>
                    
                    <?php if($edit_mode): ?>
                        <a href="admin_amenities.php" class="btn btn-outline-secondary w-100 mt-2 btn-sm">Cancel Edit</a>
                    <?php endif; ?>
                </form>
            </div>
        </div>
        
        <div class="col-md-8">
            <div class="card card-custom p-0 overflow-hidden">
                <div class="table-responsive">
                    <table class="table table-hover mb-0 align-middle">
                        <thead>
                            <tr>
                                <th class="ps-4 py-3">Icon</th>
                                <th>Amenity Name</th>
                                <th>Price</th>
                                <th class="text-end pe-4">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $res = $conn->query("SELECT * FROM amenities ORDER BY id DESC");
                            if($res && $res->num_rows > 0){
                                while($row = $res->fetch_assoc()){
                            ?>
                            <tr>
                                <td class="ps-4">
                                    <div class="icon-preview">
                                        <i class="fas <?php echo $row['icon']; ?>"></i>
                                    </div>
                                </td>
                                <td class="fw-bold text-dark"><?php echo htmlspecialchars($row['name']); ?></td>
                                <td class="text-success fw-bold">₹ <?php echo number_format($row['price']); ?></td>
                                <td class="text-end pe-4">
                                    <a href="?edit=<?php echo $row['id']; ?>" class="btn-edit me-1" title="Edit"><i class="fas fa-edit"></i></a>
                                    <a href="?delete=<?php echo $row['id']; ?>" class="btn-delete" title="Remove" onclick="return confirm('Remove this service?');"><i class="fas fa-trash-alt"></i></a>
                                </td>
                            </tr>
                            <?php } } else {
                                echo "<tr><td colspan='4' class='text-center py-5 text-muted'>No services added yet.</td></tr>";
                            } ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>