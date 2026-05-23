<?php 
include 'config/config.php'; 

// 1. Check ID
if (!isset($_GET['id'])) {
    echo "<script>alert('Invalid Request'); window.location.href='index.php';</script>";
    exit();
}

$booking_id = $_GET['id'];
$message = "";

// 2. FETCH EXISTING DATA
$sql = "SELECT * FROM bookings WHERE id = '$booking_id'";
$result = $conn->query($sql);

if ($result->num_rows > 0) {
    $row = $result->fetch_assoc();
    
    // Decode JSON to get current guest count
    $amenities_data = json_decode($row['amenities'], true);
    $current_guests = isset($amenities_data['total_guests']) ? $amenities_data['total_guests'] : 0;
    
    // Determine Event Name for display
    if($row['property_id'] == 0) {
        $event_name = isset($amenities_data['selected_plot_type']) ? ucfirst(str_replace('_', ' ', $amenities_data['selected_plot_type'])) : 'Event Plot';
    } else {
        // Fetch property name if it's a room (optional, just for display)
        $prop_sql = "SELECT name FROM properties WHERE id = '{$row['property_id']}'";
        $prop_res = $conn->query($prop_sql);
        $event_name = ($prop_res->num_rows > 0) ? $prop_res->fetch_assoc()['name'] : 'Room Booking';
    }

} else {
    echo "Booking not found.";
    exit();
}

// 3. HANDLE FORM SUBMISSION (UPDATE)
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $new_date = $_POST['new_date'];
    $new_guests = intval($_POST['new_guests']);
    
    // Calculate Price Difference (Assuming ₹100 per guest charge)
    $old_guests = intval($current_guests);
    $price_difference = ($new_guests - $old_guests) * 100;
    $new_total_price = $row['total_price'] + $price_difference;

    // Update the Array
    $amenities_data['total_guests'] = $new_guests;
    $new_amenities_json = json_encode($amenities_data); // Re-encode to JSON

    // Update Database
    $update_sql = "UPDATE bookings 
                   SET booking_date = '$new_date', 
                       amenities = '$new_amenities_json', 
                       total_price = '$new_total_price' 
                   WHERE id = '$booking_id'";

    if ($conn->query($update_sql) === TRUE) {
        echo "<script>
                alert('Booking Rescheduled Successfully! New Total: ₹$new_total_price');
                window.location.href = 'booking_success.php?booking_id=$booking_id';
              </script>";
    } else {
        $message = "Error updating record: " . $conn->error;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Booking #<?php echo $booking_id; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <style>
        body {
            /* Dark background to match image */
            background: linear-gradient(rgba(0,0,0,0.7), rgba(0,0,0,0.7)), url('assets/images/banner.jpeg');
            background-size: cover;
            background-position: center;
            height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Segoe UI', sans-serif;
        }
        .edit-card {
            background: white;
            border-radius: 12px;
            padding: 40px;
            width: 100%;
            max-width: 650px;
            box-shadow: 0 15px 40px rgba(0,0,0,0.3);
            text-align: center;
        }
        .edit-title {
            color: #d35400; /* Burnt Orange color from screenshot */
            font-weight: 700;
            font-size: 1.5rem;
            margin-bottom: 5px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        .sub-text {
            color: #777;
            font-size: 0.9rem;
            margin-bottom: 30px;
        }
        .info-bar {
            display: flex;
            justify-content: space-between;
            background-color: #f8f9fa;
            padding: 10px 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 0.85rem;
            font-weight: 600;
            color: #555;
        }
        .form-label {
            font-weight: 700;
            font-size: 0.8rem;
            color: #555;
            display: block;
            text-align: left;
            margin-bottom: 5px;
        }
        .form-control {
            background-color: #f1f3f5;
            border: 1px solid #ced4da;
            padding: 12px;
            border-radius: 6px;
            font-size: 0.95rem;
        }
        .note-text {
            font-size: 0.75rem;
            color: #777;
            text-align: left;
            margin-top: 8px;
            display: flex;
            align-items: center;
        }
        .note-text i { margin-right: 5px; }
        
        .btn-save {
            background-color: #e74c3c; /* Red/Orange Button */
            color: white;
            font-weight: 700;
            padding: 12px;
            border-radius: 8px;
            border: none;
            width: 100%;
            margin-top: 25px;
            transition: 0.3s;
        }
        .btn-save:hover { background-color: #c0392b; }
        
        .cancel-link {
            display: block;
            margin-top: 15px;
            color: #555;
            text-decoration: none;
            font-size: 0.9rem;
            font-weight: 500;
        }
        .cancel-link:hover { text-decoration: underline; }
    </style>
</head>
<body>

    <div class="edit-card">
        <h2 class="edit-title">Edit Booking</h2>
        <p class="sub-text">Reschedule your event at Shree Cottages</p>

        <?php if($message) { echo "<div class='alert alert-danger'>$message</div>"; } ?>

        <div class="info-bar">
            <span>Booking ID: #<?php echo $row['id']; ?></span>
            <span>Current Event: <?php echo $event_name; ?></span>
        </div>

        <form method="POST">
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">New Event Date</label>
                    <input type="date" name="new_date" class="form-control" value="<?php echo $row['booking_date']; ?>" min="<?php echo date('Y-m-d'); ?>" required>
                </div>

                <div class="col-md-6">
                    <label class="form-label">Update Guest Count</label>
                    <input type="number" name="new_guests" class="form-control" value="<?php echo $current_guests; ?>" min="1" required>
                </div>
            </div>

            <div class="note-text">
                <i class="fas fa-info-circle"></i> Note: Price may vary if guest count is increased (₹100 per additional guest).
            </div>

            <button type="submit" class="btn-save">Save Changes & Reschedule</button>
        </form>

        <a href="booking_success.php?booking_id=<?php echo $booking_id; ?>" class="cancel-link">
            ← Cancel and Go Back
        </a>
    </div>

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

</body>
</html>