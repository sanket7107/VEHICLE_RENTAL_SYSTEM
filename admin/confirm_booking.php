<?php
session_start();
if (!isset($_SESSION['uname'])) {
    header("Location: ../adminlogin.php");
    exit();
}
include '../includes/config.php';

$booking_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$message = '';
$error = '';

// Function to get vehicle data
function getVehicleData($conn, $type, $id) {
    $tables = [
        'car' => ['table' => 'cars', 'id_col' => 'car_id', 'name' => 'brand', 'image' => 'image'],
        'bike' => ['table' => 'bikes', 'id_col' => 'bike_id', 'name' => 'brand', 'image' => 'image'],
        'boat' => ['table' => 'boats', 'id_col' => 'boat_id', 'name' => 'boat_name', 'image' => 'image'],
        'bus' => ['table' => 'bus', 'id_col' => 'bus_id', 'name' => 'bus_name', 'image' => 'image'],
        'truck' => ['table' => 'trucks', 'id_col' => 'truck_id', 'name' => 'brand', 'image' => 'image']
    ];

    if (!isset($tables[$type])) return ['name' => 'Unknown', 'image' => ''];

    $tbl = $tables[$type]['table'];
    $id_col = $tables[$type]['id_col'];
    $name_col = $tables[$type]['name'];
    $image_col = $tables[$type]['image'];

    $stmt = $conn->prepare("SELECT $name_col, $image_col FROM $tbl WHERE $id_col = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        return ['name' => $row[$name_col], 'image' => $row[$image_col]];
    }
    return ['name' => 'Not Found', 'image' => ''];
}

// Fetch booking details
$stmt = $conn->prepare("SELECT b.*, u.full_name, u.email, u.phone 
                        FROM bookings b 
                        LEFT JOIN users u ON b.user_id = u.user_id 
                        WHERE b.booking_id = ?");
$stmt->bind_param("i", $booking_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    $error = "Booking not found!";
} else {
    $booking = $result->fetch_assoc();
    $vehicleData = getVehicleData($conn, $booking['vehicle_type'], $booking['vehicle_id']);
    
    // Handle confirmation
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm_booking'])) {
        $admin_message = isset($_POST['admin_message']) ? trim($_POST['admin_message']) : '';
        
        // Update booking status
        $update_stmt = $conn->prepare("UPDATE bookings SET status = 'Confirmed' WHERE booking_id = ?");
        $update_stmt->bind_param("i", $booking_id);
        
        if ($update_stmt->execute()) {
            // Insert notification message for user
            if (!empty($booking['user_id']) && $booking['user_id'] != null) {
                $default_message = "Your booking #" . $booking['user_requirement'] . " has been confirmed! Vehicle: " . 
                                   ucfirst($booking['vehicle_type']) . " - " . $vehicleData['name'] . 
                                   ". Booking dates: " . $booking['start_date'] . " to " . $booking['end_date'] . 
                                   ". Total amount: ₹" . number_format($booking['total_price'], 2) . ".";
                
                $final_message = !empty($admin_message) ? $admin_message : $default_message;
                
                // Create user_messages table if it doesn't exist
                $create_table = "CREATE TABLE IF NOT EXISTS user_messages (
                    message_id INT AUTO_INCREMENT PRIMARY KEY,
                    user_id INT NOT NULL,
                    booking_id INT,
                    message TEXT NOT NULL,
                    message_type VARCHAR(50) DEFAULT 'notification',
                    is_read TINYINT(1) DEFAULT 0,
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
                )";
                $conn->query($create_table);
                
                // Insert into messages/notifications table
                $msg_stmt = $conn->prepare("INSERT INTO user_messages (user_id, booking_id, message, message_type, created_at) 
                                            VALUES (?, ?, ?, 'booking_confirmation', NOW())");
                $msg_stmt->bind_param("iis", $booking['user_id'], $booking_id, $final_message);
                $msg_stmt->execute();
                $msg_stmt->close();
            }
            
            $message = "Booking confirmed successfully! User has been notified.";
            // Refresh booking data
            $stmt->execute();
            $result = $stmt->get_result();
            $booking = $result->fetch_assoc();
        } else {
            $error = "Failed to confirm booking. Please try again.";
        }
        $update_stmt->close();
    }
}
$stmt->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Confirm Booking | ZHOOMiGO Admin</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<style>
body{
    margin:0;
    font-family: Arial, sans-serif;
    background:#f4f6f9;
}
.topbar{
    background:#1c3655;
    padding:15px 30px;
    display:flex;
    justify-content:space-between;
    align-items:center;
    color:#fff;
}
.topbar h2{ margin:0; }
.topbar a{
    color:#fff;
    text-decoration:none;
    margin-left:20px;
}
.container{
    display:flex;
}
.sidebar{
    width:230px;
    background:#223d5a;
    min-height:100vh;
    color:#fff;
}
.sidebar h3{
    text-align:center;
    padding:20px;
    margin:0;
    background:#1c3655;
}
.sidebar a{
    display:block;
    padding:15px 20px;
    color:#fff;
    text-decoration:none;
    border-bottom:1px solid rgba(255,255,255,0.1);
}
.sidebar a:hover{
    background:#1c3655;
}
.main{
    flex:1;
    padding:30px;
}
.card{
    background:#fff;
    border-radius:8px;
    padding:25px;
    margin-bottom:20px;
    box-shadow:0 2px 4px rgba(0,0,0,0.1);
}
.card h3{
    margin-top:0;
    color:#1c3655;
    border-bottom:2px solid #1c3655;
    padding-bottom:10px;
}
.info-row{
    display:flex;
    padding:12px 0;
    border-bottom:1px solid #eee;
}
.info-label{
    font-weight:bold;
    width:200px;
    color:#555;
}
.info-value{
    flex:1;
    color:#333;
}
.billing-section{
    background:#f8f9fa;
    padding:20px;
    border-radius:6px;
    margin:20px 0;
}
.billing-total{
    font-size:20px;
    font-weight:bold;
    color:#28a745;
    text-align:right;
    margin-top:15px;
    padding-top:15px;
    border-top:2px solid #28a745;
}
.btn{
    display:inline-block;
    padding:10px 20px;
    border-radius:4px;
    text-decoration:none;
    border:none;
    cursor:pointer;
    font-size:14px;
    transition:all 0.3s;
}
.btn-primary{
    background:#28a745;
    color:#fff;
}
.btn-primary:hover{
    background:#218838;
}
.btn-secondary{
    background:#6c757d;
    color:#fff;
}
.btn-secondary:hover{
    background:#5a6268;
}
textarea{
    width:100%;
    padding:10px;
    border:1px solid #ddd;
    border-radius:4px;
    font-family:Arial;
    resize:vertical;
    min-height:100px;
    margin-top:10px;
}
.alert{
    padding:12px 15px;
    border-radius:4px;
    margin-bottom:20px;
}
.alert-success{
    background:#d4edda;
    color:#155724;
    border:1px solid #c3e6cb;
}
.alert-danger{
    background:#f8d7da;
    color:#721c24;
    border:1px solid #f5c6cb;
}
.status-badge{
    display:inline-block;
    padding:6px 12px;
    border-radius:4px;
    font-size:12px;
    font-weight:bold;
}
.status-pending{
    background:#fff3cd;
    color:#856404;
}
.status-confirmed{
    background:#d4edda;
    color:#155724;
}
</style>
</head>
<body>

<!-- TOP BAR -->
<div class="topbar">
    <h2>ZHOOMiGO Admin Panel</h2>
    <div>
        <a href="bookings.php">← Back to Bookings</a>
        <a href="logout.php">Logout</a>
    </div>
</div>

<div class="container">
<!-- SIDEBAR -->
<div class="sidebar">
    <h3>ADMIN MENU</h3>
    <a href="index.php">Dashboard</a>
    <a href="users.php">Users</a>
    <a href="vehicles.php">Vehicles</a>
    <a href="bookings.php">Bookings</a>
    <a href="demand_forecasting.php">Demand Forecasting</a>
    <a href="fraud_detection.php">Fraud Detection</a>
    <a href="reports.php">Reports</a>
    <a href="messages.php">Messages</a>
</div>

<!-- MAIN CONTENT -->
<div class="main">
    <?php if ($error): ?>
        <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
        <a href="bookings.php" class="btn btn-secondary">Go Back</a>
    <?php elseif ($booking): ?>
        
        <?php if ($message): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>

        <div class="card">
            <h3>Booking Details</h3>
            <div class="info-row">
                <div class="info-label">Booking ID:</div>
                <div class="info-value">#<?php echo htmlspecialchars($booking['booking_id']); ?></div>
            </div>
            <div class="info-row">
                <div class="info-label">Receipt Number:</div>
                <div class="info-value"><?php echo htmlspecialchars($booking['user_requirement']); ?></div>
            </div>
            <div class="info-row">
                <div class="info-label">Status:</div>
                <div class="info-value">
                    <span class="status-badge <?php echo $booking['status']=='Confirmed' ? 'status-confirmed' : 'status-pending'; ?>">
                        <?php echo htmlspecialchars($booking['status']); ?>
                    </span>
                </div>
            </div>
        </div>

        <div class="card">
            <h3>Customer Information</h3>
            <div class="info-row">
                <div class="info-label">Name:</div>
                <div class="info-value"><?php echo htmlspecialchars($booking['full_name'] ?: 'Guest User'); ?></div>
            </div>
            <div class="info-row">
                <div class="info-label">Email:</div>
                <div class="info-value"><?php echo htmlspecialchars($booking['email'] ?: 'N/A'); ?></div>
            </div>
            <div class="info-row">
                <div class="info-label">Phone:</div>
                <div class="info-value"><?php echo htmlspecialchars($booking['phone'] ?: 'N/A'); ?></div>
            </div>
        </div>

        <div class="card">
            <h3>Vehicle Information</h3>
            <div class="info-row">
                <div class="info-label">Vehicle Type:</div>
                <div class="info-value"><?php echo htmlspecialchars(ucfirst($booking['vehicle_type'])); ?></div>
            </div>
            <div class="info-row">
                <div class="info-label">Vehicle Name:</div>
                <div class="info-value"><?php echo htmlspecialchars($vehicleData['name']); ?></div>
            </div>
            <div class="info-row">
                <div class="info-label">Start Date:</div>
                <div class="info-value"><?php echo htmlspecialchars($booking['start_date']); ?></div>
            </div>
            <div class="info-row">
                <div class="info-label">End Date:</div>
                <div class="info-value"><?php echo htmlspecialchars($booking['end_date']); ?></div>
            </div>
        </div>

        <div class="card">
            <h3>Billing Details</h3>
            <div class="billing-section">
                <div class="info-row">
                    <div class="info-label">Booking Period:</div>
                    <div class="info-value">
                        <?php 
                        $start = new DateTime($booking['start_date']);
                        $end = new DateTime($booking['end_date']);
                        $diff = $start->diff($end);
                        $days = $diff->days > 0 ? $diff->days : 1;
                        echo $days . " day(s)";
                        ?>
                    </div>
                </div>
                <div class="info-row">
                    <div class="info-label">Total Amount:</div>
                    <div class="info-value">₹<?php echo number_format($booking['total_price'], 2); ?></div>
                </div>
                <div class="billing-total">
                    Total: ₹<?php echo number_format($booking['total_price'], 2); ?>
                </div>
            </div>
        </div>

        <?php if ($booking['status'] != 'Confirmed'): ?>
        <div class="card">
            <h3>Confirm Booking</h3>
            <p>Review the billing details above. Once confirmed, a notification will be sent to the customer.</p>
            
            <form method="post">
                <label for="admin_message"><strong>Custom Message (Optional):</strong></label>
                <textarea name="admin_message" id="admin_message" 
                    placeholder="Leave blank to use default confirmation message, or write a custom message for the customer..."></textarea>
                
                <div style="margin-top:20px;">
                    <button type="submit" name="confirm_booking" class="btn btn-primary" 
                            onclick="return confirm('Are you sure you want to confirm this booking? This action cannot be undone.');">
                        ✓ Confirm Booking
                    </button>
                    <a href="bookings.php" class="btn btn-secondary" style="margin-left:10px;">Cancel</a>
                </div>
            </form>
        </div>
        <?php else: ?>
        <div class="card">
            <div class="alert alert-success">
                <strong>✓ This booking has already been confirmed.</strong>
            </div>
        </div>
        <?php endif; ?>

    <?php endif; ?>
</div>
</div>

</body>
</html>
