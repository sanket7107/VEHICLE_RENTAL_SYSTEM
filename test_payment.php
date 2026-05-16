<?php
session_start();

// Simulate a test payment
if ($_POST['action'] ?? '' === 'test_payment') {
    if (!isset($_SESSION['user_id'])) {
        die("Not logged in. Please log in first.");
    }

    $user_id = $_SESSION['user_id'];
    
    // Include config
    include 'includes/config.php';
    
    echo "<h2>Testing Payment Flow</h2>";
    
    // Create test data
    $receipt_no = 'TEST-' . date('YmdHis') . '-' . rand(1000, 9999);
    $utr_no = 'UTR-' . rand(100000, 999999);
    $account_holder_name = 'Test User';
    $vehicleType = 'car';
    $vehicleId = 1;
    $total_price = 1000;
    $status = 'Confirmed';
    $start_date = date('Y-m-d');
    $end_date = date('Y-m-d');
    
    error_log("=== TEST PAYMENT START ===");
    error_log("User ID: {$user_id}");
    error_log("Receipt No: {$receipt_no}");
    error_log("UTR No: {$utr_no}");
    
    // Test 1: Check database connection
    echo "<p><strong>Test 1: Database Connection</strong></p>";
    if ($conn) {
        echo "<p>✅ Database connected</p>";
    } else {
        echo "<p>❌ Database connection failed</p>";
        die();
    }
    
    // Test 2: Check bookings table
    echo "<p><strong>Test 2: Bookings Table Structure</strong></p>";
    $result = $conn->query("SHOW COLUMNS FROM bookings");
    if ($result) {
        echo "<p>✅ Bookings table exists</p>";
        echo "<p>Columns:</p><ul>";
        while ($row = $result->fetch_assoc()) {
            echo "<li>" . $row['Field'] . " (" . $row['Type'] . ")</li>";
        }
        echo "</ul>";
    } else {
        echo "<p>❌ Bookings table not found: " . $conn->error . "</p>";
        die();
    }
    
    // Test 3: Insert test booking
    echo "<p><strong>Test 3: Insert Test Booking</strong></p>";
    $stmt = $conn->prepare("
        INSERT INTO bookings
        (user_id, vehicle_type, vehicle_id, start_date, end_date, total_price, status, utr_no)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)
    ");
    
    if (!$stmt) {
        echo "<p>❌ Prepare error: " . $conn->error . "</p>";
        die();
    }
    
    $stmt->bind_param(
        "isisdsss",
        $user_id,
        $vehicleType,
        $vehicleId,
        $start_date,
        $end_date,
        $total_price,
        $status,
        $utr_no
    );
    
    if ($stmt->execute()) {
        $booking_id = $stmt->insert_id;
        echo "<p>✅ Booking inserted successfully</p>";
        echo "<p>Booking ID: {$booking_id}</p>";
        
        // Test 4: Retrieve booking
        echo "<p><strong>Test 4: Retrieve Booking</strong></p>";
        $retrieve = $conn->prepare("SELECT * FROM bookings WHERE booking_id = ?");
        $retrieve->bind_param("i", $booking_id);
        $retrieve->execute();
        $result = $retrieve->get_result();
        $booking = $result->fetch_assoc();
        
        if ($booking) {
            echo "<p>✅ Booking retrieved successfully</p>";
            echo "<pre>";
            print_r($booking);
            echo "</pre>";
        } else {
            echo "<p>❌ Could not retrieve booking</p>";
        }
        
        // Test 5: Session data
        echo "<p><strong>Test 5: Session Data Storage</strong></p>";
        $_SESSION['receipt_data'] = [
            'receipt_no' => $receipt_no,
            'booking_id' => $booking_id,
            'full_name' => 'Test User',
            'vehicle_name' => 'Test Vehicle',
            'account_holder_name' => $account_holder_name,
            'utr_no' => $utr_no,
            'booking_date' => date('d-m-Y H:i:s'),
            'email' => 'test@test.com',
            'total_price' => $total_price
        ];
        
        echo "<p>✅ Session data stored</p>";
        echo "<pre>";
        print_r($_SESSION['receipt_data']);
        echo "</pre>";
        
        echo "<p><strong style='color: green;'>✅ ALL TESTS PASSED</strong></p>";
        echo "<p><a href='receipt.php' class='btn' style='background: green; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>View Receipt Page</a></p>";
        
    } else {
        echo "<p>❌ Execute error: " . $stmt->error . "</p>";
        error_log("INSERT error: " . $stmt->error);
    }
    
    $stmt->close();
    exit();
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Payment Test</title>
    <style>
        body { font-family: Arial; padding: 20px; }
        .test-form { background: #f0f0f0; padding: 20px; border-radius: 5px; }
        button { background: #28a745; color: white; padding: 10px 20px; border: none; border-radius: 5px; cursor: pointer; }
    </style>
</head>
<body>
    <h1>Payment Processing Test</h1>
    
    <?php if (isset($_SESSION['user_id'])): ?>
        <div class="test-form">
            <p>User ID: <strong><?php echo $_SESSION['user_id']; ?></strong></p>
            <form method="POST">
                <input type="hidden" name="action" value="test_payment">
                <button type="submit">Run Payment Test</button>
            </form>
        </div>
    <?php else: ?>
        <div style="background: #ffdddd; padding: 20px; border-radius: 5px;">
            <p><strong>❌ You must be logged in to run this test.</strong></p>
            <p><a href="account.php">Go to Login</a></p>
        </div>
    <?php endif; ?>
</body>
</html>
