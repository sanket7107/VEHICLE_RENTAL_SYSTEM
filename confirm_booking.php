<?php
/**
 * Creates booking when user confirms. Redirects to booking details page.
 */
require_once 'includes/session_helper.php';
require_once 'includes/config.php';

if (!isset($_SESSION['user_id']) || !isset($_POST['confirm'])) {
    header('Location: account.php');
    exit;
}

$user_id = (int) $_SESSION['user_id'];
$vehicle_type = trim($_GET['type'] ?? '');
$vehicle_id = (int) ($_GET['id'] ?? 0);
$booking_location = trim($_GET['location'] ?? '');
$driver_option = trim($_POST['driver_option'] ?? 'self_drive');
$back_url = 'booking_confirmation.php?type=' . urlencode($vehicle_type) . '&id=' . $vehicle_id . '&location=' . urlencode($booking_location);

$map = [
    'car'   => ['t'=>'cars','id'=>'car_id','n'=>"CONCAT(brand,' ',model)"],
    'bike'  => ['t'=>'bikes','id'=>'bike_id','n'=>"CONCAT(brand,' ',model)"],
    'boat'  => ['t'=>'boats','id'=>'boat_id','n'=>'boat_name'],
    'bus'   => ['t'=>'bus','id'=>'bus_id','n'=>'bus_name'],
    'truck' => ['t'=>'trucks','id'=>'truck_id','n'=>'brand'],
];

if (!isset($map[$vehicle_type]) || !$vehicle_id) {
    $_SESSION['booking_error'] = 'Invalid request.';
    header('Location: account.php');
    exit;
}

$tbl = $map[$vehicle_type]['t'];
$id_col = $map[$vehicle_type]['id'];

$v = $conn->prepare("SELECT * FROM {$tbl} WHERE {$id_col} = ?");
$v->bind_param('i', $vehicle_id);
$v->execute();
$vehicle = $v->get_result()->fetch_assoc();
$v->close();

if (!$vehicle) {
    $_SESSION['booking_error'] = 'Vehicle not found.';
    header('Location: ' . $back_url);
    exit;
}

$price = $vehicle['price_per_day'] ?? 0;
$driver_cost = ($driver_option === 'with_driver') ? 300 : 0;
$total_price = (float)$price + $driver_cost;
$today = date('Y-m-d');

$ins = $conn->prepare("INSERT INTO bookings (user_id, vehicle_type, vehicle_id, start_date, end_date, total_price, status, utr_no, pickup_location, dropoff_location, user_location, driver_option, driver_cost) VALUES (?,?,?,?,?,?,'Confirmed','',?,?,?,?,?)");
$ins->bind_param('isisdsssssd', $user_id, $vehicle_type, $vehicle_id, $today, $today, $total_price, $booking_location, $booking_location, $booking_location, $driver_option, $driver_cost);

if (!$ins->execute()) {
    $_SESSION['booking_error'] = 'Booking failed. Please try again.';
    header('Location: ' . $back_url);
    exit;
}

$booking_id = $conn->insert_id;
$ins->close();

$u = $conn->prepare("SELECT full_name, email FROM users WHERE user_id = ?");
$u->bind_param('i', $user_id);
$u->execute();
$user = $u->get_result()->fetch_assoc();
$u->close();

if ($user) {
    $vn = $conn->query("SELECT {$map[$vehicle_type]['n']} AS n FROM {$tbl} WHERE {$id_col} = {$vehicle_id}")->fetch_assoc()['n'] ?? 'Vehicle';
    $driver_info = ($driver_option === 'with_driver') ? "\nDriver: Professional driver included (+₹300)" : "\nDriver: Self-drive";
    
    @mail($user['email'], 'Booking Confirmed - ZHOOMiGO',
        "Dear {$user['full_name']},\n\nBooking confirmed. ID: #{$booking_id}\nVehicle: {$vn}\nAmount: ₹{$price}\n{$driver_info}\nDate: {$today}\nTotal: ₹{$total_price}\n\nThank you, ZHOOMiGO",
        "From: noreply@zhoomigo.com\r\nContent-Type: text/plain; charset=UTF-8");

    // Ensure user_messages table exists and insert a notification for the booking
    $conn->query("CREATE TABLE IF NOT EXISTS user_messages (
        message_id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        booking_id INT NULL,
        message TEXT NOT NULL,
        message_type VARCHAR(50) DEFAULT 'notification',
        is_read TINYINT(1) DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    $driver_info = ($driver_option === 'with_driver') ? 'with driver' : 'self-drive';
    $notif_msg = "Your booking #{$booking_id} for {$vn} has been confirmed ({$driver_info}). Amount: ₹{$total_price}.";
    $mtype = 'booking_confirmation';
    $stmtMsg = $conn->prepare("INSERT INTO user_messages (user_id, booking_id, message, message_type) VALUES (?,?,?,?)");
    if ($stmtMsg) {
        $stmtMsg->bind_param('iiss', $user_id, $booking_id, $notif_msg, $mtype);
        $stmtMsg->execute();
        $stmtMsg->close();
    }
}

header('Location: booking_details.php?bid=' . $booking_id);
exit;
