<?php 
// 1. Include Config
include 'config/config.php'; 

// 2. Handle Review Submission
if(isset($_POST['submit_review'])) {
    $guest_name = $_POST['guest_name'];
    $rating = $_POST['rating'];
    $message = $_POST['message'];

    // Insert into database
    $stmt = $conn->prepare("INSERT INTO reviews (guest_name, rating, message) VALUES (?, ?, ?)");
    $stmt->bind_param("sis", $guest_name, $rating, $message);
    
    if($stmt->execute()) {
        echo "<script>alert('Thank you! Your review has been submitted successfully.'); window.location.href='index.php';</script>";
    } else {
        echo "<script>alert('Error submitting review. Please try again.');</script>";
    }
}

// 3. Include Header (Make sure gallery.php link is added in header.php)
include 'header.php'; 
?>

<style>
    /* --- FULL PAGE TRANSPARENT BACKGROUND --- */
    body {
        position: relative;
        background-color: #f4f6f9; 
    }

    body::before {
        content: "";
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        z-index: -1;
        background-image: url('assets/images/bg2.jpg'); /* */
        background-size: cover;
        background-repeat: no-repeat;
        background-position: center center;
        opacity: 0.45; /* Matches your dashboard transparency */
    }

    /* Add Smooth Scrolling */
    html { scroll-behavior: smooth; }

    /* --- HERO SECTION STYLES --- */
    .hero-wrapper {
        position: relative;
        background: url('assets/images/banner.jpeg') no-repeat center center/cover;
        min-height: 650px;
        display: flex;
        align-items: center;
        justify-content: center;
        text-align: center;
        color: white;
    }

    .hero-overlay {
        position: absolute;
        top: 0; left: 0; width: 100%; height: 100%;
        background-color: rgba(0, 0, 0, 0.7);
        z-index: 1;
    }

    .hero-content { position: relative; z-index: 2; }
    .hero-title { font-size: 3.5rem; font-weight: 800; margin-bottom: 20px; }
    .hero-subtitle { font-weight: 600; letter-spacing: 2px; text-transform: uppercase; color: #a8e6cf; margin-bottom: 30px; }

    /* Hero Buttons */
    .hero-btn {
        padding: 12px 35px; border-radius: 50px; font-weight: 600; text-transform: uppercase;
        letter-spacing: 1px; text-decoration: none; transition: all 0.3s ease; display: inline-block;
    }
    .btn-view-services { background-color: #34495e; color: white; border: 2px solid #34495e; margin-right: 15px; }
    .btn-view-services:hover { background-color: transparent; border-color: white; color: white; transform: translateY(-3px); }
    .btn-book-now { background-color: #d35400; color: white; border: 2px solid #d35400; }
    .btn-book-now:hover { background-color: transparent; border-color: white; color: white; transform: translateY(-3px); }

    /* --- COMMON SECTION STYLES --- */
    .section-title { font-weight: bold; margin-bottom: 10px; }
    .section-divider { width: 60px; height: 4px; background-color: #198754; margin: 0 auto 40px auto; border-radius: 2px; }

    /* --- SERVICES CARD STYLES --- */
    .service-card {
        border: none;
        border-radius: 12px;
        background: rgba(235, 236, 236, 0.9); /* */
        transition: transform 0.3s ease, box-shadow 0.3s ease;
        overflow: hidden;
    }
    .service-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 10px 20px rgba(0,0,0,0.1);
    }
    .service-img { height: 250px; object-fit: cover; width: 100%; }
    .service-body { padding: 25px; text-align: left; }
    .service-title { font-weight: 700; color: #333; margin-bottom: 10px; }
    .service-text { color: #6c757d; font-size: 0.95rem; line-height: 1.6; }

    /* --- REVIEWS STYLES --- */
    .testimonial-card {
        background: rgba(255, 255, 255, 0.85); /* */
        border: 1px solid rgba(0,0,0,0.05); border-radius: 15px; padding: 30px;
        box-shadow: 0 5px 15px rgba(0,0,0,0.05); transition: 0.3s; height: 100%;
        backdrop-filter: blur(5px);
    }
    .testimonial-card:hover { transform: translateY(-5px); box-shadow: 0 15px 30px rgba(0,0,0,0.1); }
    .stars { color: #f1c40f; }

    /* --- FEEDBACK FORM STYLES --- */
    .feedback-section { background-color: rgba(248, 249, 250, 0.6); padding: 60px 0; }
    .feedback-card {
        background: rgba(255, 255, 255, 0.9); border-radius: 20px; box-shadow: 0 10px 30px rgba(0,0,0,0.08);
        padding: 40px; max-width: 700px; margin: 0 auto;
    }
</style>

<div class="hero-wrapper">
    <div class="hero-overlay"></div>
    <div class="container hero-content" data-aos="fade-up">
        <p class="hero-subtitle">Luxury and comfort for your unforgettable moments</p>
        <h1 class="hero-title">Welcome to The Gir Vrundavan!</h1>
        <div class="mt-4">
            <a href="#premium-services" class="hero-btn btn-view-services">View Services</a>
            <a href="<?php echo isset($_SESSION['user_id']) ? 'booking.php' : 'login.php'; ?>" class="hero-btn btn-book-now">Book Now</a>
        </div>
    </div>
</div>

<div class="container my-5 py-5" id="premium-services">
    <div class="text-center mb-5">
        <h2 class="section-title">Our Premium Services</h2>
        <div class="section-divider"></div>
        <p class="text-muted">Experience ultra-luxury with our fully air-conditioned and furnished amenities.</p>
    </div>

    <div class="row g-4">
        <div class="col-md-6" data-aos="fade-up">
            <div class="service-card shadow-sm h-100">
                <img src="assets/images/room1.avif" class="service-img" alt="Room Services" onerror="this.src='https://via.placeholder.com/800x400?text=Room+Service+Image'">
                <div class="service-body">
                    <h4 class="service-title">Room Services</h4>
                    <p class="service-text">Experience ultra-luxury with our fully air-conditioned and furnished rooms, perfect for event celebrations and relaxing stays in the heart of nature.</p>
                    <a href="view_cottages.php" class="btn btn-sm btn-outline-dark rounded-pill mt-2">View Rooms</a>
                </div>
            </div>
        </div>

        <div class="col-md-6" data-aos="fade-up" data-aos-delay="100">
            <div class="service-card shadow-sm h-100">
                <img src="assets/images/plot.avif" class="service-img" alt="Plot Services" onerror="this.src='https://via.placeholder.com/800x400?text=Plot+Service+Image'">
                <div class="service-body">
                    <h4 class="service-title">Plot Services</h4>
                    <p class="service-text">Our grand party plot spans 65,000 sq ft, making it the most spacious and beautiful venue in the region for your grand weddings, receptions, and corporate events.</p>
                    <a href="view_plots.php" class="btn btn-sm btn-outline-dark rounded-pill mt-2">View Venue</a>
                </div>
            </div>
        </div>

        <div class="col-md-6" data-aos="fade-up" data-aos-delay="200">
            <div class="service-card shadow h-100">
                <img src="assets/images/catering.jpg" class="service-img" alt="Catering Services" onerror="this.src='https://via.placeholder.com/600x400?text=Catering+Image'">
                <div class="service-body">
                    <h4 class="service-title">Catering Services</h4>
                    <p class="service-text">We provide a wide variety of delicious cuisines, from traditional Gujarati thalis to international dishes, served with hygiene and elegance.</p>
                </div>
            </div>
        </div>

        <div class="col-md-6" data-aos="fade-up" data-aos-delay="300">
            <div class="service-card shadow h-100">
                <img src="assets/images/d.webp" class="service-img" alt="Decoration Services" onerror="this.src='https://via.placeholder.com/600x400?text=Decoration+Image'">
                <div class="service-body">
                    <h4 class="service-title">Exquisite Decoration</h4>
                    <p class="service-text">From vibrant floral arrangements to modern LED lighting themes, our decorators turn the venue into a dreamland for your special day.</p>
                </div>
            </div>
        </div>
    </div>

    <div class="text-center mt-5" data-aos="zoom-in">
        <h3 class="fw-bold">Want to see more?</h3>
        <p class="text-muted">Take a visual tour of our luxury cottages and grand party plots.</p>
        <a href="gallery.php" class="btn btn-lg btn-success rounded-pill px-5 fw-bold shadow">
            <i class="fas fa-images me-2"></i>EXPLORE GALLERY
        </a>
    </div>
</div>

<div class="container mb-5 py-4">
    <div class="text-center">
        <h2 class="section-title">What Our Guests Say</h2>
        <div class="section-divider"></div>
    </div>
    <div class="row g-4">
        <?php
        $review_sql = "SELECT * FROM reviews ORDER BY id DESC LIMIT 4";
        $review_result = $conn->query($review_sql);

        if ($review_result && $review_result->num_rows > 0) {
            $delay = 0;
            while ($row = $review_result->fetch_assoc()) {
                ?>
                <div class="col-md-6" data-aos="zoom-in" data-aos-delay="<?php echo $delay; ?>">
                    <div class="testimonial-card">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h5 class="fw-bold mb-0"><?php echo htmlspecialchars($row['guest_name']); ?></h5>
                            <div class="stars">
                                <?php 
                                for($i=0; $i<5; $i++) {
                                    echo ($i < $row['rating']) ? '<i class="fas fa-star"></i>' : '<i class="far fa-star text-muted"></i>';
                                }
                                ?>
                            </div>
                        </div>
                        <p class="text-muted fst-italic">"<?php echo htmlspecialchars($row['message']); ?>"</p>
                    </div>
                </div>
                <?php
                $delay += 100;
            }
        } else {
            ?>
            <div class="col-md-6" data-aos="zoom-in">
                <div class="testimonial-card">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5 class="fw-bold mb-0">Rahul Mehta</h5>
                        <div class="stars"><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i></div>
                    </div>
                    <p class="text-muted fst-italic">"Excellent Services! The party plot was perfect for our wedding. Highly recommended."</p>
                </div>
            </div>
            <div class="col-md-6" data-aos="zoom-in" data-aos-delay="100">
                <div class="testimonial-card">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5 class="fw-bold mb-0">Priya Patel</h5>
                        <div class="stars"><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star-half-alt"></i></div>
                    </div>
                    <p class="text-muted fst-italic">"Beautiful location near Gir forest. The cottages were clean and staff was polite."</p>
                </div>
            </div>
            <?php
        }
        ?>
    </div>
</div>

<div class="feedback-section">
    <div class="container text-center">
        <h2 class="section-title">Share Your Experience</h2>
        <p class="text-muted mb-4">We value your feedback to improve our services.</p>

        <div class="feedback-card" data-aos="fade-up">
            <form action="index.php" method="POST"> 
                <div class="row g-3">
                    <div class="col-md-6">
                        <input type="text" name="guest_name" class="form-control p-3" placeholder="Your Name" required>
                    </div>
                    <div class="col-md-6">
                        <select name="rating" class="form-select p-3" required>
                            <option value="" disabled selected>Select Rating</option>
                            <option value="5">⭐⭐⭐⭐⭐ - Excellent</option>
                            <option value="4">⭐⭐⭐⭐ - Good</option>
                            <option value="3">⭐⭐⭐ - Average</option>
                            <option value="2">⭐⭐ - Poor</option>
                            <option value="1">⭐ - Terrible</option>
                        </select>
                    </div>
                    <div class="col-12">
                        <textarea name="message" class="form-control p-3" rows="3" placeholder="Write your review here..." required></textarea>
                    </div>
                    <div class="col-12">
                        <button type="submit" name="submit_review" class="btn btn-book-now w-100 py-3 rounded-pill fw-bold">SUBMIT FEEDBACK</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="container my-5 py-5" id="contact">
    <div class="row align-items-center">
        <div class="col-lg-5 mb-4 mb-lg-0" data-aos="fade-right">
            <h2 class="fw-bold mb-3">Visit Us at Talala</h2>
            <p class="text-muted fs-5 mb-4">Located near the Talala railway station, find us easily on the Veraval-Talala road.</p>
            
            <div class="d-flex align-items-start mb-3">
                <i class="fas fa-map-marker-alt text-success mt-1 me-3 fs-4"></i>
                <div>
                    <h6 class="fw-bold mb-0">Address</h6>
                    <p class="mb-0 text-muted">Near Veraval - Talala Road, Talala, Gujarat 362150</p>
                </div>
            </div>
            
            <div class="d-flex align-items-start mb-3">
                <i class="fas fa-phone text-success mt-1 me-3 fs-4"></i>
                <div>
                    <h6 class="fw-bold mb-0">Call Us</h6>
                    <p class="mb-0 text-muted">+91 8200193811, 7862919563</p>
                </div>
            </div>

            <div class="d-flex align-items-start mb-4">
                <i class="fas fa-envelope text-success mt-1 me-3 fs-4"></i>
                <div>
                    <h6 class="fw-bold mb-0">Email Us</h6>
                    <p class="mb-0 text-muted">contact@girvrundavan.com</p>
                </div>
            </div>
        </div>

        <div class="col-lg-7" data-aos="fade-left">
            <div class="rounded-4 overflow-hidden shadow border">
                <iframe src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d118931.39169647248!2d70.47355154335938!3d21.0504443!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x39589d6e6e6e6e6f%3A0x7d6e6e6e6e6e6e6e!2sTalala%2C%20Gujarat%20362150!5e0!3m2!1sen!2sin!4v1620000000000!5m2!1sen!2sin" width="100%" height="400" style="border:0;" allowfullscreen="" loading="lazy"></iframe>
            </div>
        </div>
    </div>
</div>

<link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
<script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
<script>AOS.init({ duration: 1000, once: true });</script>

<?php include 'footer.php'; ?>