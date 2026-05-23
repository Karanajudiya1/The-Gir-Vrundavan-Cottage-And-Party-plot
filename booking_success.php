<?php 
include 'config/config.php'; 

if (!isset($_GET['booking_id'])) {
    header("Location: index.php");
    exit();
}

$booking_id = $_GET['booking_id'];

// Fetch booking details
$sql = "SELECT b.*, p.name as property_name 
        FROM bookings b 
        LEFT JOIN properties p ON b.property_id = p.id 
        WHERE b.id = '$booking_id'";
        
$result = $conn->query($sql);

if ($result && $result->num_rows > 0) {
    $row = $result->fetch_assoc();
    
    // Process Data
    $amenities_data = json_decode($row['amenities'], true);
    $event_type = $row['property_name'];
    if(empty($event_type)) {
        $plot_code = isset($amenities_data['selected_plot_type']) ? $amenities_data['selected_plot_type'] : '';
        if($plot_code == 'small_plot') $event_type = "Small Event Plot";
        elseif($plot_code == 'medium_plot') $event_type = "Medium Royal Plot";
        elseif($plot_code == 'large_plot') $event_type = "Grand Vrundavan Ground";
    }
} else {
    echo "Error fetching booking.";
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Booking Confirmed</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        body {
            background-color: #f0f2f5;
            height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Segoe UI', sans-serif;
        }
        .success-card {
            background: white;
            border-radius: 20px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            max-width: 700px;
            width: 95%;
            text-align: center;
            padding: 40px;
            position: relative;
            overflow: hidden;
        }
        .check-icon {
            font-size: 3rem;
            color: white;
            background: #28a745;
            width: 80px;
            height: 80px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px auto;
            box-shadow: 0 5px 15px rgba(40, 167, 69, 0.3);
        }
        .success-title { color: #28a745; font-weight: 800; font-size: 2rem; margin-bottom: 5px; }
        .customer-name { color: #333; font-weight: 600; font-size: 1.2rem; }
        .sub-text { color: #666; margin-bottom: 30px; }
        
        .details-box {
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            border-radius: 15px;
            padding: 25px;
            text-align: left;
            margin-bottom: 30px;
            border: 1px solid #dee2e6;
        }
        .detail-item { margin-bottom: 10px; font-size: 1rem; color: #495057; }
        .detail-item i { width: 25px; color: #2c3e50; }
        .highlight-price { color: #28a745; font-weight: 800; }
        
        /* Action Buttons Grid */
        .action-buttons {
            display: grid;
            grid-template-columns: 1fr 1fr 1fr;
            gap: 15px;
            margin-bottom: 15px;
        }
        .btn-action {
            padding: 12px;
            border-radius: 8px;
            border: none;
            color: white;
            font-weight: 600;
            font-size: 0.9rem;
            text-decoration: none;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            transition: 0.3s;
        }
        .btn-invoice { background-color: #28a745; }
        .btn-invoice:hover { background-color: #218838; color: white; }
        
        .btn-reschedule { background-color: #fd7e14; }
        .btn-reschedule:hover { background-color: #e36d0d; color: white; }
        
        .btn-book-again { background-color: #dc3545; }
        .btn-book-again:hover { background-color: #c82333; color: white; }
        
        .btn-dashboard {
            background-color: #0d6efd;
            width: 100%;
            display: block;
            margin-top: 10px;
        }
        .btn-dashboard:hover { background-color: #0b5ed7; color: white; }

        @media (max-width: 600px) {
            .action-buttons { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>

    <div class="success-card">
        <div class="check-icon">
            <i class="fas fa-check"></i>
        </div>
        
        <h1 class="success-title">Booking Confirmed!</h1>
        <p class="customer-name">Hi <?php echo htmlspecialchars($row['customer_name']); ?>,</p>
        <p class="sub-text">Your payment has been successfully received and your date is secured.</p>

        <div class="details-box">
            <div class="detail-item">
                <i class="fas fa-calendar-check"></i> <strong>Event:</strong> <?php echo htmlspecialchars($event_type); ?>
            </div>
            <div class="detail-item">
                <i class="fas fa-calendar-alt"></i> <strong>Date:</strong> <?php echo date("d M, Y", strtotime($row['booking_date'])); ?>
            </div>
            <div class="detail-item">
                <i class="fas fa-receipt"></i> <strong>Total Paid:</strong> <span class="highlight-price">₹<?php echo number_format($row['total_price'], 2); ?></span>
            </div>
            <div class="detail-item">
                <i class="fas fa-hashtag"></i> <strong>Booking ID:</strong> #<?php echo $row['id']; ?>
            </div>
            <div class="detail-item text-success mt-2">
                <i class="fas fa-check-circle"></i> <small>Master Inventory stock updated.</small>
            </div>
        </div>

        <div class="action-buttons">
            <a href="generate_invoice.php?id=<?php echo $booking_id; ?>" target="_blank" class="btn-action btn-invoice">
                <i class="fas fa-download"></i> Invoice
            </a>
            
           <a href="edit_booking.php?id=<?php echo $booking_id; ?>" class="btn-action btn-reschedule">
    <i class="fas fa-edit"></i> Reschedule / Edit
</a>
            
            <a href="booking.php" class="btn-action btn-book-again">
                <i class="fas fa-plus"></i> Book Another
            </a>
        </div>

        <a href="user_dashboard.php" class="btn-action btn-dashboard">
            <i class="fas fa-th-large"></i> View My Dashboard
        </a>
    </div>

</body>
</html>