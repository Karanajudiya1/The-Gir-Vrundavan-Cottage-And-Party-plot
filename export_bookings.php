<?php
// 1. Start Output Buffering (Prevents "headers already sent" errors)
ob_start();

include 'config/config.php';

// 2. Fix Session Notice (Only start if not active)
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 3. Security Check
if(!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true){
    header("Location: login.php");
    exit();
}

// 4. Clear any previous output (Removes "Notice" text that corrupts Excel)
ob_end_clean();

$type = isset($_GET['type']) ? $_GET['type'] : 'excel';

// --- EXCEL EXPORT (CSV) ---
if ($type == 'excel') {
    $filename = "bookings_" . date('Y-m-d') . ".csv";
    
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Pragma: no-cache');
    header('Expires: 0');
    
    $output = fopen('php://output', 'w');
    
    // Add Column Headers
    fputcsv($output, array('ID', 'Customer Name', 'Mobile', 'Venue/Property', 'Event Date', 'Guests', 'Total Price', 'Status', 'Booking Date'));
    
    // Fetch Data
    $sql = "SELECT b.*, p.name as property_name 
            FROM bookings b 
            LEFT JOIN properties p ON b.property_id = p.id 
            ORDER BY b.id DESC";
            
    $result = $conn->query($sql);
    
    // Check if query was successful
    if ($result) {
        while($row = $result->fetch_assoc()) {
            // 1. Venue Name Logic
            $venue = $row['property_name'];
            $amenities = json_decode($row['amenities'], true);
            
            if(empty($venue)) {
                $code = isset($amenities['selected_plot_type']) ? $amenities['selected_plot_type'] : '';
                if($code == 'small_plot') $venue = "Small Event Plot";
                elseif($code == 'medium_plot') $venue = "Medium Royal Plot";
                elseif($code == 'large_plot') $venue = "Grand Ground";
                else $venue = "Plot Booking";
            }
            
            $guests = isset($amenities['total_guests']) ? $amenities['total_guests'] : '0';

            // 2. Date Formatting (Fixed to show properly in Excel)
            // Prepending a space " " forces Excel to read it as text, preventing #####
            $event_date = !empty($row['booking_date']) ? " " . date('d-M-Y', strtotime($row['booking_date'])) : '-';
            
            // Check if created_at exists, otherwise use booking_date
            $booking_created = (isset($row['created_at']) && !empty($row['created_at'])) 
                               ? " " . date('d-M-Y', strtotime($row['created_at'])) 
                               : $event_date;

            fputcsv($output, array(
                $row['id'], 
                $row['customer_name'], 
                $row['mobile'], 
                $venue, 
                $event_date,  // Fixed Date
                $guests, 
                $row['total_price'], 
                $row['status'],
                $booking_created // Fixed Date
            ));
        }
    } else {
        // Output SQL error in CSV if query fails
        fputcsv($output, array('Error:', $conn->error));
    }
    
    fclose($output);
    exit();
}

// --- PDF EXPORT (Print View) ---
if ($type == 'pdf') {
    ?>
    <!DOCTYPE html>
    <html>
    <head>
        <title>Booking Report</title>
        <style>
            body { font-family: sans-serif; padding: 20px; }
            table { width: 100%; border-collapse: collapse; margin-top: 20px; }
            th, td { border: 1px solid #ddd; padding: 8px; text-align: left; font-size: 12px; }
            th { background-color: #f2f2f2; }
            .header { text-align: center; margin-bottom: 20px; }
        </style>
    </head>
    <body onload="window.print()">
        <div class="header">
            <h2>The Gir Vrundavan - Bookings Report</h2>
            <p>Generated on: <?php echo date('d M Y'); ?></p>
        </div>
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Customer</th>
                    <th>Mobile</th>
                    <th>Venue</th>
                    <th>Event Date</th>
                    <th>Amount</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $sql = "SELECT b.*, p.name as property_name FROM bookings b LEFT JOIN properties p ON b.property_id = p.id ORDER BY b.booking_date DESC";
                $res = $conn->query($sql);
                
                if ($res) {
                    while($row = $res->fetch_assoc()){
                        $venue = $row['property_name'] ?? 'Plot Booking';
                        $date = date('d M, Y', strtotime($row['booking_date']));
                        echo "<tr>
                            <td>#{$row['id']}</td>
                            <td>{$row['customer_name']}</td>
                            <td>{$row['mobile']}</td>
                            <td>{$venue}</td>
                            <td>{$date}</td>
                            <td>₹{$row['total_price']}</td>
                            <td>{$row['status']}</td>
                        </tr>";
                    }
                }
                ?>
            </tbody>
        </table>
    </body>
    </html>
    <?php
    exit();
}
?>