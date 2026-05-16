<?php
session_start();
echo "<h1>Debug Information</h1>";

// Check if logged in
if (isset($_SESSION['user_id'])) {
    echo "<p><strong>✅ User is logged in:</strong> User ID = " . $_SESSION['user_id'] . "</p>";
} else {
    echo "<p><strong>❌ User not logged in</strong></p>";
}

// Check database
include 'includes/config.php';
if ($conn) {
    echo "<p><strong>✅ Database connected</strong></p>";
    
    // Check bookings table
    $result = $conn->query("SHOW COLUMNS FROM bookings");
    echo "<p><strong>Bookings table columns:</strong></p><pre>";
    while ($row = $result->fetch_assoc()) {
        echo $row['Field'] . " (" . $row['Type'] . ")\n";
    }
    echo "</pre>";
    
    // Check for existing bookings
    $bookings = $conn->query("SELECT COUNT(*) as total FROM bookings");
    $booking_count = $bookings->fetch_assoc();
    echo "<p><strong>Total bookings in database:</strong> " . $booking_count['total'] . "</p>";
} else {
    echo "<p><strong>❌ Database not connected</strong></p>";
}

// Check session data
if (isset($_SESSION['receipt_data'])) {
    echo "<p><strong>✅ Receipt data in session:</strong></p><pre>";
    echo json_encode($_SESSION['receipt_data'], JSON_PRETTY_PRINT);
    echo "</pre>";
} else {
    echo "<p><strong>ℹ️ No receipt data in session (this is normal on first visit)</strong></p>";
}

// Check PHP error log
echo "<p><strong>Recent PHP errors:</strong></p><pre>";
$log_file = ini_get('error_log');
if ($log_file && file_exists($log_file)) {
    $lines = file($log_file);
    $recent = array_slice($lines, -10); // Last 10 lines
    echo implode("", $recent);
} else {
    echo "No error log found or not configured";
}
echo "</pre>";
?>
