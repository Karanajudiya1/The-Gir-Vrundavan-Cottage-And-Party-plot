<?php 
// 1. Establish Database Connection
include 'config/config.php'; 

// 2. Session Security
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if(!isset($_SESSION['admin_logged_in'])){
    header("Location: login.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gallery Management | Gir Vrundavan</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
    
    <style>
        :root { 
            --sidebar-width: 280px; 
            --primary-green: #27ae60; /* Exact green shade from Image 2 */
            --dark-forest: #1a2a20; 
        }

        body { 
            background: url('assets/images/bg2.jpg') no-repeat center center fixed; 
            background-size: cover;
            font-family: 'Poppins', sans-serif;
            margin: 0;
            overflow-x: hidden;
        }

        /* Overlay for readability */
        body::before { 
            content: ""; position: fixed; top: 0; left: 0; width: 100%; height: 100%; 
            background: rgba(240, 242, 245, 0.8); z-index: -1; 
        }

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

        .main-content {
            margin-left: var(--sidebar-width);
            padding: 40px;
            transition: 0.3s;
        }

        .glass-card {
            background: rgba(255, 255, 255, 0.9);
            backdrop-filter: blur(10px);
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.05);
            padding: 30px;
        }

        .img-container { height: 200px; overflow: hidden; border-radius: 12px 12px 0 0; }
        .img-container img { width: 100%; height: 100%; object-fit: cover; }

        @media (max-width: 768px) {
            .sidebar { left: -100%; }
            .main-content { margin-left: 0; padding: 20px; }
        }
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
        <li class="nav-item"><a href="admin_gallery.php" class="nav-link active"><i class="fas fa-images"></i> Manage Gallery</a></li>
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
    <div class="glass-card">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h3 class="fw-bold m-0 text-dark">
                <i class="fas fa-images text-success me-2"></i>Gallery Management
            </h3>
            <button class="btn btn-success rounded-pill px-4 shadow-sm" 
                    data-bs-toggle="modal" data-bs-target="#imageModal" onclick="openAddModal()">
                <i class="fas fa-plus-circle me-2"></i>Add New Photo
            </button>
        </div>

        <div class="row g-4">
            <?php
            $res = $conn->query("SELECT * FROM gallery ORDER BY id DESC");
            if ($res && $res->num_rows > 0):
                while($row = $res->fetch_assoc()):
            ?>
            <div class="col-md-4 col-lg-3">
                <div class="card h-100 border-0 shadow-sm" style="border-radius: 12px; overflow:hidden;">
                    <div class="img-container">
                        <img src="<?php echo $row['image_path']; ?>" alt="Gallery Image">
                    </div>
                    <div class="card-body p-3">
                        <h6 class="fw-bold mb-1 text-truncate"><?php echo htmlspecialchars($row['title']); ?></h6>
                        <span class="badge bg-light text-dark mb-3 border"><?php echo $row['category']; ?></span>
                        <div class="d-flex gap-2">
                            <button class="btn btn-sm btn-outline-primary w-100" onclick='openEditModal(<?php echo json_encode($row); ?>)'>Edit</button>
                            <a href="admin_gallery_logic.php?delete_id=<?php echo $row['id']; ?>" 
                               class="btn btn-sm btn-outline-danger w-100" 
                               onclick="return confirm('Remove this image?')">Remove</a>
                        </div>
                    </div>
                </div>
            </div>
            <?php endwhile; ?>
            <?php else: ?>
            <div class="col-12 text-center py-5">
                <div class="text-muted">Gallery is empty. Add your first photo above.</div>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="modal fade" id="imageModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form class="modal-content" action="admin_gallery_logic.php" method="POST" enctype="multipart/form-data">
            <div class="modal-header bg-dark text-white">
                <h5 class="modal-title" id="modalTitle">Gallery Editor</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="edit_id" id="edit_id">
                <div class="mb-3">
                    <label class="form-label fw-bold">Image Title</label>
                    <input type="text" name="title" id="m_title" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-bold">Category</label>
                    <select name="category" id="m_cat" class="form-select">
                        <option value="Cottage">Cottage</option>
                        <option value="Plot">Party Plot</option>
                        <option value="Event">Event Decoration</option>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-bold">Select File</label>
                    <input type="file" name="image" id="m_file" class="form-control">
                </div>
            </div>
            <div class="modal-footer">
                <button type="submit" name="save_image" class="btn btn-success w-100 fw-bold">SAVE TO GALLERY</button>
            </div>
        </form>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
var gModal = new bootstrap.Modal(document.getElementById('imageModal'));
function openAddModal() {
    document.getElementById('edit_id').value = '';
    document.getElementById('m_title').value = '';
    document.getElementById('modalTitle').innerText = 'Upload New Photo';
    document.getElementById('m_file').required = true;
    gModal.show();
}
function openEditModal(data) {
    document.getElementById('edit_id').value = data.id;
    document.getElementById('m_title').value = data.title;
    document.getElementById('m_cat').value = data.category;
    document.getElementById('modalTitle').innerText = 'Edit Photo';
    document.getElementById('m_file').required = false; 
    gModal.show();
}
</script>

</body>
</html>