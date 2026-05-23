<?php 
include 'config/config.php'; 

// Check ID
if (!isset($_GET['id'])) {
    die("Invalid Invoice Request");
}

$booking_id = $_GET['id'];

// Fetch Data
$sql = "SELECT b.*, p.name as property_name 
        FROM bookings b 
        LEFT JOIN properties p ON b.property_id = p.id 
        WHERE b.id = '$booking_id'";
        
$result = $conn->query($sql);

if ($result && $result->num_rows > 0) {
    $row = $result->fetch_assoc();
    
    // Decode JSON
    $amenities_data = json_decode($row['amenities'], true);
    $guest_count = isset($amenities_data['total_guests']) ? $amenities_data['total_guests'] : 0;

    // Determine Event Name
    $event_type = $row['property_name'];
    if(empty($event_type)) {
        $plot_code = isset($amenities_data['selected_plot_type']) ? $amenities_data['selected_plot_type'] : '';
        if($plot_code == 'small_plot') $event_type = "Small Event Plot";
        elseif($plot_code == 'medium_plot') $event_type = "Medium Royal Plot";
        elseif($plot_code == 'large_plot') $event_type = "Grand Vrundavan Ground";
        else $event_type = "Event Booking";
    }
} else {
    die("Invoice not found.");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice #<?php echo $booking_id; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        body {
            background: linear-gradient(rgba(44, 62, 80, 0.8), rgba(44, 62, 80, 0.8)), url('assets/images/banner.jpeg');
            background-size: cover;
            background-position: center;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            padding: 20px;
        }

        .print-btn-container { margin-bottom: 25px; }

        .btn-print {
            background-color: #e74c3c;
            color: white;
            border: none;
            padding: 12px 30px;
            border-radius: 30px;
            font-weight: 700;
            box-shadow: 0 5px 15px rgba(231, 76, 60, 0.4);
            transition: 0.3s;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .btn-print:hover { background-color: #c0392b; color: white; transform: translateY(-2px); }

        .invoice-card {
            background: white;
            width: 100%;
            max-width: 800px;
            border-radius: 15px;
            box-shadow: 0 20px 50px rgba(0,0,0,0.5);
            overflow: hidden;
        }

        .header-bar {
            background-color: #2c3e50;
            color: white;
            padding: 30px;
            text-align: center;
        }
        .company-name {
            font-weight: 800;
            font-size: 1.6rem;
            letter-spacing: 1px;
            text-transform: uppercase;
            margin-bottom: 5px;
        }
        .tagline {
            font-family: 'Georgia', serif;
            font-style: italic;
            font-size: 0.9rem;
            opacity: 0.8;
        }

        .invoice-body { padding: 40px; }

        /* --- STRUCTURED 2-COLUMN GRID --- */
        .details-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 25px 30px;
            margin-bottom: 30px;
            font-size: 0.95rem;
            color: #555;
        }
        
        .detail-item { display: flex; align-items: center; }
        .detail-item i {
            width: 25px; color: #2c3e50; font-size: 1.1rem;
            text-align: center; margin-right: 10px;
        }
        .detail-label { font-weight: 700; margin-right: 5px; color: #2c3e50; }
        .detail-value { font-weight: 500; }

        .status-badge {
            color: #27ae60; font-weight: 800; text-transform: uppercase; letter-spacing: 0.5px;
        }

        /* --- ADDED: AMENITIES TABLE STYLE --- */
        .amenities-section {
            margin-top: 20px;
            border-top: 1px solid #eee;
            padding-top: 20px;
        }
        .amenities-title {
            font-weight: 700; color: #2c3e50; margin-bottom: 10px; font-size: 1rem;
        }
        .amenities-table { width: 100%; border-collapse: collapse; font-size: 0.9rem; }
        .amenities-table th { text-align: left; color: #777; padding: 8px 0; border-bottom: 1px solid #eee; }
        .amenities-table td { padding: 8px 0; border-bottom: 1px solid #f9f9f9; color: #333; }

        .total-section {
            border-top: 2px dashed #e0e0e0;
            padding-top: 30px;
            margin-top: 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .total-label {
            font-weight: 800; color: #2c3e50; text-transform: uppercase;
            letter-spacing: 0.5px; font-size: 1.1rem;
        }
        .total-amount { color: #e74c3c; font-size: 2rem; font-weight: 800; }

        .invoice-footer {
            text-align: center; margin-top: 40px; color: #888;
            font-size: 0.85rem; line-height: 1.6;
        }
        .heart-icon { color: #e74c3c; }

        @media (max-width: 600px) {
            .details-grid { grid-template-columns: 1fr; gap: 15px; }
        }

        @media print {
            body { background: none; padding: 0; }
            .print-btn-container { display: none; }
            .invoice-card { box-shadow: none; border: 1px solid #ddd; max-width: 100%; }
            .header-bar { color: black !important; background-color: #f0f0f0 !important; -webkit-print-color-adjust: exact; }
            .total-amount { color: black !important; }
        }
    </style>
</head>
<body>

    <div class="print-btn-container">
        <button onclick="window.print()" class="btn btn-print">
            <i class="fas fa-file-pdf"></i> Download / Print Invoice
        </button>
    </div>

    <div class="invoice-card">
        
        <div class="header-bar">
            <div class="company-name">THE GIR VRUNDAVAN</div>
            <div class="tagline">"It's the Simple Pleasures in Life."</div>
        </div>

        <div class="invoice-body">
            <div class="details-grid">
                <div class="detail-item">
                    <i class="fas fa-hashtag"></i>
                    <div><span class="detail-label">Booking ID:</span> <span class="detail-value">#<?php echo $row['id']; ?></span></div>
                </div>
                <div class="detail-item">
                    <i class="fas fa-user"></i>
                    <div><span class="detail-label">Customer:</span> <span class="detail-value"><?php echo htmlspecialchars($row['customer_name']); ?></span></div>
                </div>

                <div class="detail-item">
                    <i class="fas fa-umbrella-beach"></i>
                    <div><span class="detail-label">Event Type:</span> <span class="detail-value"><?php echo htmlspecialchars($event_type); ?></span></div>
                </div>
                <div class="detail-item">
                    <i class="fas fa-users"></i>
                    <div><span class="detail-label">Guests:</span> <span class="detail-value"><?php echo $guest_count; ?> Persons</span></div>
                </div>

                <div class="detail-item">
                    <i class="fas fa-calendar-alt"></i>
                    <div><span class="detail-label">Event Date:</span> <span class="detail-value"><?php echo date("d M, Y", strtotime($row['booking_date'])); ?></span></div>
                </div>
                <div class="detail-item">
                    <i class="fas fa-phone-alt"></i>
                    <div><span class="detail-label">Phone:</span> <span class="detail-value"><?php echo htmlspecialchars($row['mobile']); ?></span></div>
                </div>

                <div class="detail-item">
                    <i class="fas fa-info-circle"></i>
                    <div><span class="detail-label">Status:</span> <span class="status-badge"><?php echo htmlspecialchars($row['status']); ?></span></div>
                </div>
                <div class="detail-item">
                    <i class="fas fa-envelope"></i>
                    <div><span class="detail-label">Email:</span> <span class="detail-value"><?php echo htmlspecialchars($row['email']); ?></span></div>
                </div>
            </div>

            <?php if(isset($amenities_data['name']) && !empty($amenities_data['name'][0])): ?>
            <div class="amenities-section">
                <div class="amenities-title"><i class="fas fa-list-ul me-2"></i>Add-ons & Amenities</div>
                <table class="amenities-table">
                    <thead>
                        <tr>
                            <th>Item Name</th>
                            <th>Quantity</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        for($i=0; $i<count($amenities_data['name']); $i++) {
                            if(!empty($amenities_data['name'][$i])) {
                                echo "<tr>
                                        <td>{$amenities_data['name'][$i]}</td>
                                        <td>{$amenities_data['qty'][$i]}</td>
                                      </tr>";
                            }
                        }
                        ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>

            <div class="total-section">
                <div class="total-label">TOTAL AMOUNT PAID</div>
                <div class="total-amount">₹<?php echo number_format($row['total_price'], 2); ?></div>
            </div>

            <div class="invoice-footer">
                <p class="fw-bold mb-1"><i class="fas fa-heart heart-icon me-1"></i> Thank you for choosing The Gir Vrundavan!</p>
                <p class="mb-0">This is a computer-generated invoice and does not require a physical signature.</p>
            </div>
        </div>

    </div>

</body>
</html>