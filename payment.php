<?php 
include 'config/config.php'; 

// Check if booking ID is present
if (!isset($_GET['booking_id'])) {
    echo "<script>alert('Invalid Request'); window.location.href='index.php';</script>";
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
    
    // --- DECODE DATA ---
    $amenities_data = json_decode($row['amenities'], true);
    $guest_count = isset($amenities_data['total_guests']) ? $amenities_data['total_guests'] : 0;

    // --- HANDLE EVENT NAME ---
    $event_type = $row['property_name'];
    if(empty($event_type)) {
        $plot_code = isset($amenities_data['selected_plot_type']) ? $amenities_data['selected_plot_type'] : '';
        if($plot_code == 'small_plot') $event_type = "Small Event Plot";
        elseif($plot_code == 'medium_plot') $event_type = "Medium Royal Plot";
        elseif($plot_code == 'large_plot') $event_type = "Grand Vrundavan Ground";
        else $event_type = "Special Event";
    }
} else {
    echo "Booking not found.";
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Checkout</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        body {
            background: linear-gradient(rgba(0,0,0,0.5), rgba(0,0,0,0.5)), url('assets/images/banner.jpeg');
            background-size: cover;
            background-position: center;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            padding: 20px;
        }
        .checkout-card {
            background: white;
            border-radius: 15px;
            padding: 30px;
            width: 100%;
            max-width: 600px;
            box-shadow: 0 15px 40px rgba(0,0,0,0.3);
            text-align: center;
        }
        .checkout-title {
            color: #e74c3c;
            font-weight: 700;
            font-size: 1.5rem;
            margin-bottom: 20px;
        }
        .details-box {
            background-color: #e9ecef;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 25px;
            text-align: left;
        }
        .detail-row {
            display: flex; justify-content: space-between; margin-bottom: 10px;
            font-size: 0.95rem; color: #555; font-weight: 600;
        }
        .detail-value { color: #333; font-weight: 500; text-align: right; }
        .amount-value { color: #e74c3c; font-weight: 800; font-size: 1.1rem; }
        
        .btn-container { display: flex; gap: 10px; margin-bottom: 20px; }
        .btn-method {
            flex: 1; padding: 12px; border-radius: 8px; border: 2px solid #2c3e50;
            background: transparent; color: #2c3e50; font-weight: 700; transition: 0.3s;
        }
        .btn-method.active, .btn-method:hover {
            background-color: #2c3e50; color: white;
        }

        .card-form-container {
            border: 2px dashed #ccc;
            background-color: #f8f9fa;
            border-radius: 12px;
            padding: 20px;
            display: none; 
            margin-top: 20px;
        }
        .upi-container {
            border: 1px solid #dee2e6;
            background-color: #f1f8ff;
            border-radius: 12px;
            padding: 20px;
            display: none; 
            margin-top: 20px;
        }
        .qr-img {
            max-width: 200px;
            border: 5px solid white;
            border-radius: 10px;
            box-shadow: 0 4px 10px rgba(0,0,0,0.1);
        }
        
        .form-control { font-size: 0.9rem; padding: 12px; border-radius: 6px; }
        .btn-pay-now {
            background-color: #e74c3c; color: white; width: 100%; padding: 12px;
            font-weight: 700; border: none; border-radius: 8px; margin-top: 15px;
            text-transform: uppercase; font-size: 1rem; transition: 0.3s;
        }
        .btn-pay-now:hover { background-color: #c0392b; }
        .err-msg { color: #dc3545; font-size: 0.8rem; display: none; margin-top: 4px; text-align: left; font-weight: 600; }
    </style>
</head>
<body>

    <div class="checkout-card">
        <h2 class="checkout-title"><i class="fas fa-credit-card me-2"></i> Payment Checkout</h2>

        <div class="details-box">
            <div class="detail-row"><span>Booking ID:</span> <span class="detail-value">#<?php echo $row['id']; ?></span></div>
            <div class="detail-row"><span>Event Type:</span> <span class="detail-value"><?php echo htmlspecialchars($event_type); ?></span></div>
            <div class="detail-row"><span>Event Date:</span> <span class="detail-value"><?php echo date("d M, Y", strtotime($row['booking_date'])); ?></span></div>
            <div class="detail-row"><span>Total Guests:</span> <span class="detail-value"><?php echo $guest_count; ?></span></div>
            <div class="detail-row" style="border-top:1px solid #ccc; padding-top:10px; margin-top:10px;">
                <span>Payable Amount:</span> <span class="detail-value amount-value">₹<?php echo number_format($row['total_price']); ?></span>
            </div>
        </div>

        <p class="mb-3 fw-bold text-secondary">Select Payment Method</p>

        <div class="btn-container">
            <button class="btn btn-method" onclick="showSection('upi', this)"><i class="fas fa-qrcode me-2"></i> UPI / QR</button>
            <button class="btn btn-method" onclick="showSection('card', this)"><i class="fas fa-credit-card me-2"></i> Card Payment</button>
        </div>

        <div id="upi-section" class="upi-container text-center">
            <h6 class="fw-bold mb-3 text-secondary">Scan to Pay</h6>
            <img src="assets/images/qr.png" alt="Payment QR Code" class="qr-img" onerror="this.src='https://via.placeholder.com/200?text=QR+Code'">
            <p class="mt-3 text-muted small">Scan this QR code using GPay, PhonePe, or Paytm.</p>
            
            <button class="btn-pay-now mt-2" onclick="redirectToSuccess()">
                I Have Paid
            </button>
        </div>

        <div id="card-section" class="card-form-container">
            <h6 class="fw-bold mb-3 text-secondary">Credit / Debit Card</h6>
            
            <form id="paymentForm" onsubmit="return validatePayment()">
                <div class="mb-3 text-start">
                    <input type="text" class="form-control" placeholder="Card Holder Name" required oninput="validateText(this)">
                </div>
                <div class="mb-3 text-start">
                    <input type="text" id="cardNumber" class="form-control" placeholder="12-Digit Card Number" maxlength="12" oninput="validateNumeric(this)">
                    <small class="err-msg" id="cardError">Card number must be exactly 12 digits.</small>
                </div>
                <div class="row g-2">
                    <div class="col-6 text-start">
                        <input type="text" id="expiryDate" class="form-control" placeholder="Expiry (MMYY)" maxlength="4" oninput="validateNumeric(this)">
                        <small class="err-msg" id="expiryError">Invalid or Expired Date.</small>
                    </div>
                    <div class="col-6 text-start">
                        <input type="password" id="cvv" class="form-control" placeholder="3-Digit CVV" maxlength="3" oninput="validateNumeric(this)">
                        <small class="err-msg" id="cvvError">CVV must be 3 digits.</small>
                    </div>
                </div>
                <button type="submit" class="btn-pay-now">
                    Pay ₹<?php echo number_format($row['total_price']); ?>
                </button>
            </form>
        </div>
    </div>

    <script>
        function showSection(type, btn) {
            document.querySelectorAll('.btn-method').forEach(el => el.classList.remove('active'));
            btn.classList.add('active');
            if(type === 'upi') {
                document.getElementById('upi-section').style.display = 'block';
                document.getElementById('card-section').style.display = 'none';
            } else {
                document.getElementById('upi-section').style.display = 'none';
                document.getElementById('card-section').style.display = 'block';
            }
        }

        function validateNumeric(input) { input.value = input.value.replace(/[^0-9]/g, ''); }
        function validateText(input) { input.value = input.value.replace(/[^a-zA-Z\s]/g, ''); }

        // --- NEW FUNCTION: Redirect to Success Page ---
        // In payment.php, ensure this function is used
function redirectToSuccess() {
    // You can send them to a success page that displays their 'Confirmed' status
    window.location.href = "booking_success.php?booking_id=<?php echo $booking_id; ?>";
}

        function validatePayment() {
            let isValid = true;
            let cardNum = document.getElementById('cardNumber').value;
            if (cardNum.length !== 12) { document.getElementById('cardError').style.display = 'block'; isValid = false; } 
            else { document.getElementById('cardError').style.display = 'none'; }

            let expiry = document.getElementById('expiryDate').value;
            let expiryValid = false;
            if (expiry.length === 4) {
                let month = parseInt(expiry.substring(0, 2));
                let year = parseInt("20" + expiry.substring(2, 4));
                let now = new Date();
                if (month >= 1 && month <= 12) {
                    if (year > now.getFullYear() || (year === now.getFullYear() && month >= now.getMonth() + 1)) {
                        expiryValid = true;
                    }
                }
            }
            if (!expiryValid) { document.getElementById('expiryError').style.display = 'block'; isValid = false; } 
            else { document.getElementById('expiryError').style.display = 'none'; }

            let cvv = document.getElementById('cvv').value;
            if (cvv.length !== 3) { document.getElementById('cvvError').style.display = 'block'; isValid = false; } 
            else { document.getElementById('cvvError').style.display = 'none'; }

            if(isValid) {
                // REDIRECT TO SUCCESS PAGE AFTER CARD VALIDATION
                window.location.href = "booking_success.php?booking_id=<?php echo $booking_id; ?>";
                return false; 
            }
            return false;
        }
    </script>
</body>
</html>