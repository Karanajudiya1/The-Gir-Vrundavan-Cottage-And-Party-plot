<?php
include 'config/config.php';

if(isset($_POST['submit_booking'])){
    // Save form data into session to use on the payment page
    $_SESSION['temp_booking'] = [
        'property_id' => $_POST['property_id'],
        'booking_date' => $_POST['booking_date']
    ];
    
    // Move to payment page
    header("Location: payment.php");
    exit();
} else {
    header("Location: booking.php");
}
?>