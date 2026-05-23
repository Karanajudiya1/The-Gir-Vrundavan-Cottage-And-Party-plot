<?php 
include 'config/config.php'; 
include 'header.php'; 
?>

<style>
    .page-header {
        background: linear-gradient(rgba(0,0,0,0.7), rgba(0,0,0,0.7)), url('assets/images/banner.jpeg');
        background-size: cover;
        background-position: center;
        color: white;
        padding: 80px 0;
        margin-bottom: 40px;
    }
    .property-card {
        transition: transform 0.3s ease, box-shadow 0.3s ease;
        border: none;
        border-radius: 15px;
        overflow: hidden;
    }
    .property-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 15px 30px rgba(0,0,0,0.15);
    }
    .price-tag {
        position: absolute;
        top: 20px;
        right: 20px;
        background: #198754;
        color: white;
        padding: 8px 16px;
        border-radius: 50px;
        font-weight: bold;
        z-index: 5;
        font-size: 1.1rem;
    }
    .card-img-top {
        /* INCREASED HEIGHT TO MATCH WIDER CARD */
        height: 350px; 
        object-fit: cover;
        width: 100%;
    }
    .btn-book {
        background-color: #198754;
        border: none;
        padding: 12px;
        font-weight: 600;
        transition: 0.3s;
        border-radius: 8px;
    }
    .btn-book:hover {
        background-color: #146c43;
    }
</style>

<div class="page-header text-center">
    <div class="container">
        <h1 class="display-4 fw-bold">Explore Our Cottages</h1>
        <p class="lead">Premium stays at the heart of Sasan Gir.</p>
    </div>
</div>

<div class="container mb-5">
    <div class="row g-4">
        <?php
        // SQL query specifically targeting 'Cottage' category
        $query = "SELECT * FROM properties WHERE category = 'Cottage' AND status = 'Available' ORDER BY id DESC";
        $result = $conn->query($query);

        if ($result && $result->num_rows > 0) {
            while($row = $result->fetch_assoc()) {
                
                // --- 1. IMAGE PATH LOGIC ---
                $db_image_name = $row['image'];
                $target_file = "assets/images/" . $db_image_name;
                $default_fallback = "assets/images/room.jpg";

                if (!empty($db_image_name) && file_exists($target_file)) {
                    $image_src = $target_file;
                } else {
                    $image_src = $default_fallback;
                }

                // --- 2. NAME CHANGE LOGIC (Resort -> Rooms) ---
                $display_name = htmlspecialchars($row['name']);
                if ($display_name == 'Resort') {
                    $display_name = 'Rooms';
                }
                // ----------------------------------------------
                ?>
                
                <div class="col-lg-6 col-md-6">
                    <div class="card property-card h-100 shadow-sm">
                        <span class="price-tag">₹<?php echo number_format($row['price_per_day'], 0); ?> / Day</span>
                        
                        <img src="<?php echo $image_src; ?>" 
                             class="card-img-top" 
                             alt="<?php echo $display_name; ?>"
                             onerror="this.src='<?php echo $default_fallback; ?>'">
                        
                        <div class="card-body d-flex flex-column p-4">
                            <h3 class="card-title fw-bold text-dark mb-3"><?php echo $display_name; ?></h3>
                            
                            <p class="card-text text-muted mb-4 fs-5">
                                <?php 
                                    echo !empty($row['description']) ? htmlspecialchars($row['description']) : "Experience the perfect blend of luxury and nature in our premium Gir cottages."; 
                                ?>
                            </p>
                            
                            <div class="mt-auto">
                                <div class="d-grid">
                                    <a href="booking.php?property_id=<?php echo $row['id']; ?>" class="btn btn-success btn-book text-white fs-5">
                                        Book This Stay
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <?php
            }
        } else {
            echo '
            <div class="col-12 text-center py-5">
                <i class="fas fa-hotel fa-3x text-muted mb-3"></i>
                <h3>No Cottages Available</h3>
                <p class="text-muted">We couldn\'t find any cottages in the database. Please check your "properties" table.</p>
                <a href="index.php" class="btn btn-outline-success mt-3">Back to Home</a>
            </div>';
        }
        ?>
    </div>
</div>

<?php include 'footer.php'; ?>