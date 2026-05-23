<?php 
include 'config/config.php'; 
include 'header.php'; 
?>

<div class="container my-5">
    <div class="text-center mb-5">
        <h2 class="fw-bold text-success">Event Party Plots</h2>
        <p class="text-muted">Spacious open lands for your Weddings, Receptions, and Events.</p>
        <div class="bg-success mx-auto" style="width: 60px; height: 3px;"></div>
    </div>

    <div class="row g-4">
        <?php
        // 1. Try to fetch from Database
        $query = "SELECT * FROM properties WHERE category = 'Party Plot' AND status = 'Available'";
        $result = $conn->query($query);

        if ($result && $result->num_rows > 0) {
            // IF DATA EXISTS IN DATABASE: Show it
            while($row = $result->fetch_assoc()) {
                $img_path = "assets/images/" . $row['image'];
                ?>
                <div class="col-md-4">
                    <div class="card h-100 shadow border-0 rounded-4 overflow-hidden">
                        <img src="<?php echo $img_path; ?>" class="card-img-top" 
                             style="height: 250px; object-fit: cover;" 
                             onerror="this.src='https://via.placeholder.com/600x300?text=Plot+Image'">
                        <div class="card-body">
                            <h4 class="fw-bold"><?php echo htmlspecialchars($row['name']); ?></h4>
                            <p class="text-success fw-bold fs-5">₹<?php echo number_format($row['price_per_day']); ?> / Day</p>
                            <p class="text-muted small"><?php echo htmlspecialchars($row['description']); ?></p>
                            <a href="booking.php?id=<?php echo $row['id']; ?>" class="btn btn-outline-success w-100 rounded-pill">Book This Plot</a>
                        </div>
                    </div>
                </div>
                <?php
            }
        } else {
            // 2. IF DATABASE IS EMPTY: Show these 3 "Hardcoded" Land Options
            
            // --- PLOT 1: SMALL LAND ---
            ?>
            <div class="col-md-4">
                <div class="card h-100 shadow border-0 rounded-4 overflow-hidden">
                    <img src="assets/images/small.jpeg" class="card-img-top" style="height: 250px; object-fit: cover;" alt="Small Plot">
                    <div class="card-body">
                        <h4 class="fw-bold">Small Event Plot</h4>
                        <p class="text-success fw-bold fs-5">₹15,000 / Day</p>
                        <p class="text-muted small">
                            <i class="fas fa-ruler-combined me-2"></i> 5,000 Sq. Ft.<br>
                            <i class="fas fa-users me-2"></i> Capacity: 200-500 Guests<br>
                            <span class="text-danger">**Land Only (No Decoration)**</span>
                        </p>
                        <p class="card-text small text-secondary">Perfect for small gatherings, birthdays, and ring ceremonies.</p>
                        <a href="booking.php?id=small_plot" class="btn btn-outline-success w-100 rounded-pill">Book Small Land</a>
                    </div>
                </div>
            </div>

            <?php // --- PLOT 2: MEDIUM LAND --- ?>
            <div class="col-md-4">
                <div class="card h-100 shadow border-0 rounded-4 overflow-hidden">
                    <img src="assets/images/medium.jpeg" class="card-img-top" style="height: 250px; object-fit: cover;" alt="Medium Plot">
                    <div class="card-body">
                        <div class="badge bg-warning text-dark mb-2">Popular</div>
                        <h4 class="fw-bold">Medium Royal Plot</h4>
                        <p class="text-success fw-bold fs-5">₹35,000 / Day</p>
                        <p class="text-muted small">
                            <i class="fas fa-ruler-combined me-2"></i> 15,000 Sq. Ft.<br>
                            <i class="fas fa-users me-2"></i> Capacity: 800-1500 Guests<br>
                            <span class="text-danger">**Land Only (No Decoration)**</span>
                        </p>
                        <p class="card-text small text-secondary">Ideal for weddings, receptions, and Garba nights.</p>
                        <a href="booking.php?id=medium_plot" class="btn btn-success w-100 rounded-pill">Book Medium Land</a>
                    </div>
                </div>
            </div>

            <?php // --- PLOT 3: LARGE LAND --- ?>
            <div class="col-md-4">
                <div class="card h-100 shadow border-0 rounded-4 overflow-hidden">
                    <img src="assets/images/large.jpeg" class="card-img-top" style="height: 250px; object-fit: cover;" alt="Large Plot">
                    <div class="card-body">
                        <h4 class="fw-bold">Grand Vrundavan Ground</h4>
                        <p class="text-success fw-bold fs-5">₹65,000 / Day</p>
                        <p class="text-muted small">
                            <i class="fas fa-ruler-combined me-2"></i> 40,000+ Sq. Ft.<br>
                            <i class="fas fa-users me-2"></i> Capacity: 2500+ Guests<br>
                            <span class="text-danger">**Land Only (No Decoration)**</span>
                        </p>
                        <p class="card-text small text-secondary">Massive open ground for mega-events, concerts, or large corporate functions.</p>
                        <a href="booking.php?id=large_plot" class="btn btn-outline-success w-100 rounded-pill">Book Large Land</a>
                    </div>
                </div>
            </div>
            <?php
        }
        ?>
    </div>
</div>

<?php include 'footer.php'; ?>