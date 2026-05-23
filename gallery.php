<?php 
include 'config/config.php'; 
include 'header.php'; 
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Gallery - The Gir Vrundavan</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        /* Transparent Background Image Styling */
        body { 
            position: relative;
            min-height: 100vh;
            background: url('assets/images/bg2.jpg') no-repeat center center fixed; 
            background-size: cover;
            font-family: 'Segoe UI', sans-serif;
        }

        body::before {
            content: "";
            position: fixed;
            top: 0; left: 0; width: 100%; height: 100%;
            background: rgba(255, 255, 255, 0.45); 
            z-index: -1;
        }

        .gallery-wrapper { max-width: 1250px; margin: 40px auto; padding: 0 15px; }

        /* Glassmorphism Card Style */
        .gallery-card {
            background: rgba(255, 255, 255, 0.85);
            border-radius: 20px;
            padding: 40px;
            box-shadow: 0 8px 32px rgba(0,0,0,0.1);
            backdrop-filter: blur(8px);
            border: 1px solid rgba(255, 255, 255, 0.3);
        }

        /* Image Grid Styling */
        .img-container {
            overflow: hidden;
            border-radius: 15px;
            height: 250px; /* Increased height for better visibility */
            margin-bottom: 10px;
            box-shadow: 0 6px 15px rgba(0,0,0,0.1);
            transition: transform 0.3s ease;
            background: #eee;
        }

        .img-container img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: 0.6s;
        }

        .img-container:hover { transform: translateY(-5px); }
        .img-container:hover img { transform: scale(1.1); }
        
        .gallery-title {
            color: #c0392b;
            font-weight: 800;
            border-bottom: 4px solid #c0392b;
            display: inline-block;
            padding-bottom: 10px;
            margin-bottom: 40px;
        }

        .category-label {
            font-size: 0.9rem;
            font-weight: 700;
            color: #333;
            margin-bottom: 25px;
            display: block;
        }

        .badge-cat {
            font-size: 0.7rem;
            background: #c0392b;
            color: white;
            padding: 3px 10px;
            border-radius: 10px;
            text-transform: uppercase;
            margin-left: 5px;
        }
    </style>
</head>
<body>

<div class="gallery-wrapper">
    <div class="gallery-card">
        <div class="text-center">
            <h2 class="gallery-title">Our Resort Gallery</h2>
        </div>

        <div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-4">
            <?php
            // FETCH DYNAMIC DATA FROM DATABASE
            $res = $conn->query("SELECT * FROM gallery ORDER BY id DESC");
            
            if($res && $res->num_rows > 0) {
                while($row = $res->fetch_assoc()) { ?>
                    <div class="col">
                        <div class="img-container">
                            <img src="<?php echo $row['image_path']; ?>" 
                                 alt="<?php echo htmlspecialchars($row['title']); ?>"
                                 onerror="this.src='https://via.placeholder.com/400x250?text=Image+Not+Found'">
                        </div>
                        <div class="text-center">
                            <span class="category-label">
                                <?php echo htmlspecialchars($row['title']); ?>
                                <span class="badge-cat"><?php echo htmlspecialchars($row['category']); ?></span>
                            </span>
                        </div>
                    </div>
            <?php } 
            } else {
                // FALLBACK IF DATABASE IS EMPTY
                echo "
                <div class='col-12 text-center py-5'>
                    <i class='fas fa-images fa-3x text-muted mb-3'></i>
                    <p class='text-muted'>No photos available in the gallery yet.</p>
                </div>";
            } ?>
        </div>

        <div class="text-center mt-5">
            <a href="#" class="btn btn-outline-danger btn-sm rounded-pill px-4">
                <i class="fas fa-chevron-up me-2"></i> Back to Top
            </a>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>

</body>
</html>