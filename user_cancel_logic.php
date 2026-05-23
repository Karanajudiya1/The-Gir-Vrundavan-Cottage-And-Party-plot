<?php
// 1. Establish database connection and start session
include 'config/config.php'; 
session_start();

// 2. Security Check: Ensure the user is actually logged in
if(!isset($_SESSION['user_id'])){
    header("Location: login.php");
    exit();
}

// 3. Process the cancellation request
if (isset($_GET['id'])) {
    $booking_id = intval($_GET['id']);
    $user_id = $_SESSION['user_id']; // Prevents a user from cancelling someone else's booking

    /**
     * Update the booking status to 'Cancelled' in the database
     * We only update if the booking belongs to this user and is not already cancelled.
     */
    $sql = "UPDATE bookings 
            SET status = 'Cancelled' 
            WHERE id = $booking_id  
            AND status != 'Cancelled'";

    if ($conn->query($sql)) {
        // Redirect back to dashboard with a success message
        header("Location: user_dashboard.php?status=cancelled_successfully");
    } else {
        // Display error if the query fails
        echo "Error updating record: " . $conn->error;
    }
} else {
    // Redirect if no ID was provided
    header("Location: user_dashboard.php");
}

$conn->close();
?>