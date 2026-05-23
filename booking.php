<?php 
// 1. INCLUDE CONFIG FIRST
include 'config/config.php'; 

// --- FIX: Only start session if NOT already started ---
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if(!isset($_SESSION['user_id'])) {
    echo "<script>alert('Please login to book your event'); window.location.href='login.php';</script>";
    exit;
}

// Initialize variables
$edit_mode = false;
$booking_id = "";
$customer_name = "";
$mobile = "";
$email = "";
$booking_date = "";
$guests = "1"; // Default minimum
$selected_property_id = "";
$existing_amenities = [];
$error_message = ""; 
$is_logged_in = isset($_SESSION['user_id']);

// --- FETCH LOGGED-IN USER DATA ---
if ($is_logged_in) {
    $uid = $_SESSION['user_id'];
    $user_sql = "SELECT * FROM users WHERE id = '$uid'";
    $user_result = $conn->query($user_sql);
    if ($user_result->num_rows > 0) {
        $user_row = $user_result->fetch_assoc();
        $customer_name = $user_row['first_name'] . " " . $user_row['last_name'];
        $mobile = $user_row['mobile'];
        $email = $user_row['email'];
    }
}

// --- CHECK IF EDITING ---
if (isset($_GET['edit_id'])) {
    $edit_mode = true;
    $booking_id = $conn->real_escape_string($_GET['edit_id']);
    $sql = "SELECT * FROM bookings WHERE id = '$booking_id'";
    $result = $conn->query($sql);
    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        $customer_name = $row['customer_name'];
        $mobile = $row['mobile'];
        $email = $row['email'];
        $booking_date = $row['booking_date'];
        $json_data = json_decode($row['amenities'], true);
        $guests = isset($json_data['total_guests']) ? $json_data['total_guests'] : "1";
        $selected_property_id = !empty($row['property_id']) ? $row['property_id'] : ($json_data['selected_plot_type'] ?? "");
        $existing_amenities = $json_data;
    }
}

// --- FETCH BOOKED DATES ---
$booked_events = [];
$cal_sql = "SELECT booking_date FROM bookings WHERE status != 'Cancelled' AND status != 'Rejected'";
$cal_res = $conn->query($cal_sql);
while($row = $cal_res->fetch_assoc()){
    $booked_events[] = ['start' => $row['booking_date'], 'display' => 'background', 'backgroundColor' => '#ff4d4d'];
}

// 2. HANDLE FORM SUBMISSION
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $name = $conn->real_escape_string($_POST['customer_name']);
    $form_mobile = $conn->real_escape_string($_POST['mobile']);
    $form_email = $conn->real_escape_string($_POST['email']);
    $date = $conn->real_escape_string($_POST['booking_date']);
    $total_price = $conn->real_escape_string($_POST['total_price']);
    $raw_property_id = $conn->real_escape_string($_POST['property_id']);
    $posted_booking_id = $_POST['booking_id'] ?? "";

    // LOGIC: Prevent booking within 2 days of current date
    $min_booking_date = date('Y-m-d', strtotime('+2 days'));
    if($date < $min_booking_date) {
        $error_message = "Bookings must be made at least 2 days in advance.";
    } else {
        $amenities_data = $_POST['amenities'] ?? [];
        $amenities_data['total_guests'] = $_POST['guests']; 
        $db_property_id = is_numeric($raw_property_id) ? "'" . $raw_property_id . "'" : "NULL";
        if (!is_numeric($raw_property_id)) { $amenities_data['selected_plot_type'] = $raw_property_id; }
        $final_amenities = $conn->real_escape_string(json_encode($amenities_data));

        // ... (Lines 1-98 remain the same as the previous code)

        if (!empty($posted_booking_id)) {
            $sql = "UPDATE bookings SET customer_name='$name', mobile='$form_mobile', email='$form_email', property_id=$db_property_id, booking_date='$date', amenities='$final_amenities', total_price='$total_price' WHERE id='$posted_booking_id'";
            if ($conn->query($sql)) { echo "<script>alert('Updated!'); window.location.href='user_dashboard.php';</script>"; exit(); }
        } else {
            // --- CHANGE: Status set to 'Confirmed' instead of 'Pending' ---
            $sql = "INSERT INTO bookings (customer_name, mobile, email, property_id, booking_date, amenities, total_price, status) 
                    VALUES ('$name', '$form_mobile', '$form_email', $db_property_id, '$date', '$final_amenities', '$total_price', 'Confirmed')";
            
            if ($conn->query($sql)) { 
                header("Location: payment.php?booking_id=".$conn->insert_id); 
                exit(); 
            }
        }
// ... (Rest of the file remains the same)
    }
}



// Pre-fetch amenities
$amenities_options_html = '<option value="" data-price="0">-- Choose Amenity --</option>';
$amenity_res = $conn->query("SELECT * FROM amenities");
while ($amenity = $amenity_res->fetch_assoc()) {
    $amenities_options_html .= '<option value="' . htmlspecialchars($amenity['name']) . '" data-price="' . $amenity['price'] . '">' . htmlspecialchars($amenity['name']) . ' - ₹' . number_format($amenity['price']) . '</option>';
}

include 'header.php'; 
?>

<link href="https://cdn.jsdelivr.net/npm/fullcalendar@5.11.3/main.min.css" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/fullcalendar@5.11.3/main.min.js"></script>

<style>
    body { position: relative; min-height: 100vh; font-family: 'Poppins', sans-serif; }
    body::before { content: ""; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: url('assets/images/bg2.jpg') no-repeat center center fixed; background-size: cover; opacity: 0.4; z-index: -1; }
    .main-wrapper { display: flex; flex-wrap: wrap; gap: 30px; margin: 40px auto; max-width: 1350px; padding: 20px; }
    .calendar-container { flex: 0.5; min-width: 450px; background: rgba(255, 255, 255, 0.85); border-radius: 15px; padding: 25px; box-shadow: 0 8px 30px rgba(0,0,0,0.05); }
    .booking-card { flex: 1; min-width: 400px; background: rgba(255, 255, 255, 0.85); border-radius: 15px; padding: 35px; box-shadow: 0 8px 30px rgba(0,0,0,0.05); }
    .section-title { font-size: 1.1rem; font-weight: 700; border-bottom: 2px solid #ddd; padding-bottom: 10px; margin: 25px 0 15px; }
    .btn-confirm { background: #e74c3c; color: white; width: 100%; padding: 15px; border-radius: 10px; border: none; font-weight: 700; transition: 0.3s; }
    .btn-confirm:hover { background: #c0392b; transform: translateY(-2px); }
</style>

<div class="main-wrapper">
    <div class="calendar-container">
        <h4 class="fw-bold mb-3">Date Availability</h4>
        <p class="small text-muted mb-2">* Please pick a date at least 2 days from today.</p>
        <div id="availabilityCalendar"></div>
    </div>

    <div class="booking-card">
        <h2 class="text-center fw-bold text-danger mb-4">Book Your Event</h2>
        <?php if($error_message) echo "<div class='alert alert-danger'>$error_message</div>"; ?>

        <form action="" method="POST" id="bookingForm">
            <input type="hidden" name="booking_id" value="<?php echo $booking_id; ?>">
            <div class="row g-3 mb-3">
                <div class="col-md-6"><label class="form-label">Full Name</label><input type="text" name="customer_name" class="form-control" value="<?php echo $customer_name; ?>" required readonly></div>
                <div class="col-md-6"><label class="form-label">Mobile</label><input type="number" name="mobile" class="form-control" value="<?php echo $mobile; ?>" required readonly></div>
            </div>
            <div class="mb-3"><label class="form-label">Email</label><input type="email" name="email" class="form-control" value="<?php echo $email; ?>" required readonly></div>

            <div class="mb-3">
                <label class="form-label">Property</label>
                <select name="property_id" id="propertySelect" class="form-select" onchange="calculateTotal()" required>
                    <option value="" data-price="0">-- Select --</option>
                    <?php 
                    $p_res = $conn->query("SELECT * FROM properties WHERE status='Available'");
                    while($p = $p_res->fetch_assoc()) {
                        $sel = ($p['id'] == $selected_property_id) ? 'selected' : '';
                        echo "<option value='{$p['id']}' data-price='{$p['price_per_day']}' $sel>{$p['name']} - ₹".number_format($p['price_per_day'])."</option>";
                    } ?>
                </select>
            </div>

            <div class="row g-3 mb-4">
                <div class="col-md-6"><label class="form-label">Event Date</label><input type="date" name="booking_date" id="formDateInput" class="form-control" value="<?php echo $booking_date; ?>" required readonly></div>
                <div class="col-md-6"><label class="form-label">Total Guests</label><input type="number" name="guests" class="form-control" value="<?php echo $guests; ?>" required></div>
            </div>

            <div class="section-title"><i class="fas fa-concierge-bell me-2"></i>Need Extra Amenities?</div>
            <div id="amenitiesWrapper">
                <div class="row g-2 mb-2 amenity-row">
                    <div class="col-8"><select name="amenities[name][]" class="form-select amenity-select" onchange="calculateTotal()"><?php echo $amenities_options_html; ?></select></div>
                    <div class="col-4 d-flex"><input type="number" name="amenities[qty][]" class="form-control amenity-qty" value="1" min="1" oninput="calculateTotal()"><button type="button" class="btn btn-sm btn-outline-danger ms-2" onclick="this.parentElement.parentElement.remove(); calculateTotal();">X</button></div>
                </div>
            </div>
            <button type="button" class="btn btn-sm btn-dark mt-2" onclick="addAmenityRow()">+ Add More</button>

            <div class="card shadow-sm border-0 rounded-4 p-4 mt-3">
                <div class="d-flex justify-content-between mb-2"><span class="text-muted">Subtotal</span><span>₹<span id="subtotalDisplay">0</span></span></div>
                <div class="d-flex justify-content-between mb-2"><span class="text-muted">GST (18%)</span><span class="text-danger">+ ₹<span id="gstDisplay">0</span></span></div>
                <hr>
                <div class="d-flex justify-content-between"><span class="h5 fw-bold">Total Amount</span><span class="h5 fw-bold text-success">₹<span id="totalDisplay">0</span></span></div>
                <input type="hidden" name="total_price" id="finalTotalInput">
            </div>

            <button type="submit" class="btn-confirm mt-3">CONFIRM MY BOOKING</button>
        </form>
    </div>
</div>

<script>
    // Calendar Logic with 2-day block
    document.addEventListener('DOMContentLoaded', function() {
        var calendar = new FullCalendar.Calendar(document.getElementById('availabilityCalendar'), {
            initialView: 'dayGridMonth',
            events: <?php echo json_encode($booked_events); ?>,
            dateClick: function(info) {
                let bookedDates = <?php echo json_encode(array_column($booked_events, 'start')); ?>;
                let minDate = new Date();
                minDate.setDate(minDate.getDate() + 2); // Block next 2 days
                let selectedDate = new Date(info.dateStr);

                if (!bookedDates.includes(info.dateStr) && selectedDate >= minDate) {
                    document.getElementById('formDateInput').value = info.dateStr;
                } else {
                    alert("Please select a date at least 2 days from today.");
                }
            }
        });
        calendar.render();
        calculateTotal();
    });

    // FIXED ADD MORE ROW LOGIC
    function addAmenityRow() {
        var div = document.createElement('div');
        div.className = 'row g-2 mb-2 amenity-row';
        div.innerHTML = `
            <div class="col-8"><select name="amenities[name][]" class="form-select amenity-select" onchange="calculateTotal()"><?php echo $amenities_options_html; ?></select></div>
            <div class="col-4 d-flex"><input type="number" name="amenities[qty][]" class="form-control amenity-qty" value="1" min="1" oninput="calculateTotal()">
            <button type="button" class="btn btn-sm btn-outline-danger ms-2" onclick="this.parentElement.parentElement.remove(); calculateTotal();">X</button></div>`;
        document.getElementById('amenitiesWrapper').appendChild(div);
    }

    function calculateTotal() {
        let sub = parseFloat(document.getElementById('propertySelect').options[document.getElementById('propertySelect').selectedIndex].dataset.price) || 0;
        document.querySelectorAll('.amenity-row').forEach(r => {
            let p = parseFloat(r.querySelector('.amenity-select').options[r.querySelector('.amenity-select').selectedIndex].dataset.price) || 0;
            let q = parseInt(r.querySelector('.amenity-qty').value) || 0;
            sub += (p * q);
        });
        let gst = sub * 0.18;
        document.getElementById('subtotalDisplay').innerText = sub.toLocaleString('en-IN');
        document.getElementById('gstDisplay').innerText = gst.toLocaleString('en-IN');
        document.getElementById('totalDisplay').innerText = (sub + gst).toLocaleString('en-IN');
        document.getElementById('finalTotalInput').value = sub + gst;
    }
</script>`