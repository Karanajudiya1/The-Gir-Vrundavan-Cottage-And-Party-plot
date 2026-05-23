<?php 
include 'config/config.php'; 

if (isset($_POST['book_event'])) {
    // 1. Collect and sanitize form data
    $property_id   = mysqli_real_escape_string($conn, $_POST['property_id']);
    $customer_name = mysqli_real_escape_string($conn, $_POST['customer_name']);
    $phone         = mysqli_real_escape_string($conn, $_POST['phone']);
    $event_type    = mysqli_real_escape_string($conn, $_POST['event_type']);
    $event_date    = mysqli_real_escape_string($conn, $_POST['event_date']);
    $guest_count   = mysqli_real_escape_string($conn, $_POST['guest_count']);
    
    // 2. Handle Add-ons (converting array to a string)
    $addons_array = isset($_POST['addons']) ? $_POST['addons'] : [];
    $addons_string = implode(", ", $addons_array);

    // 3. Insert into database
    $sql = "INSERT INTO event_bookings (property_id, customer_name, phone, event_type, event_date, guest_count, addons, status) 
            VALUES ('$property_id', '$customer_name', '$phone', '$event_type', '$event_date', '$guest_count', '$addons_string', 'Pending')";

    if ($conn->query($sql) === TRUE) {
        $success = true;
    } else {
        $success = false;
        $error = $conn->error;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Booking Status - The Gir Vrundavan</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body class="bg-light">
    <div class="container vh-100 d-flex align-items-center justify-content-center">
        <div class="col-md-6 text-center">
            <?php if (isset($success) && $success): ?>
                <div class="card shadow-lg p-5 border-0 rounded-4">
                    <div class="mb-4">
                        <i class="fas fa-check-circle text-success fa-5x"></i>
                    </div>
                    <h2 class="fw-bold">Booking Request Sent!</h2>
                    <p class="text-muted">Thank you, <strong><?php echo htmlspecialchars($customer_name); ?></strong>. We have received your request for a <strong><?php echo $event_type; ?></strong> on <strong><?php echo $event_date; ?></strong>.</p>
                    <p>Our event manager will contact you at <strong><?php echo $phone; ?></strong> shortly to discuss pricing and themes.</p>
                    <a href="index.php" class="btn btn-dark px-5 py-2 mt-3">Return to Home</a>
                </div>
            <?php else: ?>
                <div class="card shadow-lg p-5 border-0 rounded-4">
                    <div class="mb-4">
                        <i class="fas fa-times-circle text-danger fa-5x"></i>
                    </div>
                    <h2 class="fw-bold">Opps! Something went wrong.</h2>
                    <p class="text-muted">We couldn't process your booking at this time. Error: <?php echo $error; ?></p>
                    <a href="event_booking.php" class="btn btn-outline-danger px-5 py-2 mt-3">Try Again</a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>