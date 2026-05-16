<?php
/**
 * Payment processor - creates booking and redirects to receipt via one-time token.
 * Receipt does NOT use session - only the token from database.
 */
require_once 'includes/session_helper.php';
require_once 'includes/config.php';

if (!isset($_SESSION['user_id']) || !isset($_POST['pay'])) {
    header('Location: account.php');
    exit;
}

$user_id = (int) $_SESSION['user_id'];
$account_holder = trim($_POST['account_holder_name'] ?? '');
$utr_no = trim($_POST['utr_no'] ?? '');
$vehicle_type = trim($_GET['type'] ?? '');
$vehicle_id = (int) ($_GET['id'] ?? 0);

$back_url = 'booking_confirmation.php?type=' . urlencode($vehicle_type) . '&id=' . $vehicle_id;

if (strlen($account_holder) < 2 || strlen($utr_no) < 10 || strlen($utr_no) > 50 || !preg_match('/^[A-Za-z0-9\-]+$/', $utr_no)) {
    $_SESSION['payment_error'] = 'Invalid account holder name or UTR. UTR must be 10-50 chars (letters, numbers, hyphens only).';
    header('Location: ' . $back_url);
    exit;
}

$check = $conn->prepare("SELECT 1 FROM bookings WHERE utr_no = ? LIMIT 1");
$check->bind_param('s', $utr_no);
$check->execute();
if ($check->get_result()->num_rows > 0) {
    $_SESSION['payment_error'] = 'This UTR number has already been used.';
    header('Location: ' . $back_url);
    exit;
}
$check->close();

$vehicles = [
    'car'   => ['t' => 'cars',   'id' => 'car_id',   'n' => "CONCAT(brand,' ',model)"],
    'bike'  => ['t' => 'bikes',  'id' => 'bike_id',  'n' => "CONCAT(brand,' ',model)"],
    'boat'  => ['t' => 'boats',  'id' => 'boat_id',  'n' => 'boat_name'],
    'bus'   => ['t' => 'bus',    'id' => 'bus_id',   'n' => 'bus_name'],
    'truck' => ['t' => 'trucks', 'id' => 'truck_id', 'n' => 'brand'],
];

if (!isset($vehicles[$vehicle_type]) || !$vehicle_id) {
    $_SESSION['payment_error'] = 'Invalid request.';
    header('Location: account.php');
    exit;
}

$tbl = $vehicles[$vehicle_type]['t'];
$id_col = $vehicles[$vehicle_type]['id'];

$v = $conn->prepare("SELECT * FROM {$tbl} WHERE {$id_col} = ?");
$v->bind_param('i', $vehicle_id);
$v->execute();
$vehicle = $v->get_result()->fetch_assoc();
$v->close();

if (!$vehicle) {
    $_SESSION['payment_error'] = 'Vehicle not found.';
    header('Location: ' . $back_url);
    exit;
}

$price = $vehicle['price_per_day'] ?? 0;
$today = date('Y-m-d');

$ins = $conn->prepare("INSERT INTO bookings (user_id, vehicle_type, vehicle_id, start_date, end_date, total_price, status, utr_no) VALUES (?,?,?,?,?,?,'Confirmed',?)");
$ins->bind_param('isisids', $user_id, $vehicle_type, $vehicle_id, $today, $today, $price, $utr_no);

if (!$ins->execute()) {
    $_SESSION['payment_error'] = 'Booking failed. Please try again.';
    header('Location: ' . $back_url);
    exit;
}

$booking_id = $conn->insert_id;
$ins->close();

$conn->query("CREATE TABLE IF NOT EXISTS receipt_tokens (token VARCHAR(64) PRIMARY KEY, booking_id INT NOT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP)");
$token = bin2hex(random_bytes(32));
$conn->prepare("INSERT INTO receipt_tokens (token, booking_id) VALUES (?,?)")->bind_param('si', $token, $booking_id)->execute();

$user = $conn->prepare("SELECT full_name, email FROM users WHERE user_id = ?");
$user->bind_param('i', $user_id);
$user->execute();
$u = $user->get_result()->fetch_assoc();
$user->close();

if ($u) {
    $name = $vehicles[$vehicle_type]['n'];
    $vn = $conn->query("SELECT {$name} AS n FROM {$tbl} WHERE {$id_col} = {$vehicle_id}")->fetch_assoc()['n'] ?? 'Vehicle';
    @mail($u['email'], 'Payment Confirmation - ZHOOMiGO',
        "Dear {$u['full_name']},\n\nPayment confirmed. Receipt: RCP-{$booking_id}\nVehicle: {$vn}\nAmount: ₹{$price}\nUTR: {$utr_no}\n\nThank you, ZHOOMiGO",
        "From: noreply@zhoomigo.com\r\nContent-Type: text/plain; charset=UTF-8");
}

header('Location: receipt.php?t=' . urlencode($token));
exit;
