<?php
/**
 * Enhanced Payment Processor
 * Processes payment, logs transaction, generates receipt token
 */

require_once 'includes/session_helper.php';
require_once 'includes/config.php';

// Basic security check
if (!isset($_SESSION['user_id']) || $_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: account.php');
    exit;
}

$user_id = (int) $_SESSION['user_id'];
$account_holder = trim($_POST['account_holder_name'] ?? '');
$utr_no = trim($_POST['utr_no'] ?? '');
$vehicle_type = trim($_GET['type'] ?? '');
$vehicle_id = (int) ($_GET['id'] ?? 0);

$back_url = 'booking_confirmation.php?type=' . urlencode($vehicle_type) . '&id=' . $vehicle_id;

// Validate inputs
if (strlen($account_holder) < 2) {
    $_SESSION['payment_error'] = 'Account holder name must be at least 2 characters.';
    header('Location: ' . $back_url);
    exit;
}

if (strlen($utr_no) < 10 || strlen($utr_no) > 50) {
    $_SESSION['payment_error'] = 'UTR number must be between 10-50 characters.';
    header('Location: ' . $back_url);
    exit;
}

if (!preg_match('/^[A-Za-z0-9\-]+$/', $utr_no)) {
    $_SESSION['payment_error'] = 'UTR must contain only letters, numbers, and hyphens.';
    header('Location: ' . $back_url);
    exit;
}

// Check for duplicate UTR
$check_utr = $conn->prepare("SELECT 1 FROM payment_logs WHERE utr_no = ? LIMIT 1");
$check_utr->bind_param('s', $utr_no);
$check_utr->execute();
if ($check_utr->get_result()->num_rows > 0) {
    $_SESSION['payment_error'] = 'This UTR number has already been used. Please use a different one.';
    header('Location: ' . $back_url);
    exit;
}
$check_utr->close();

// Vehicle type mapping
$vehicle_types = [
    'car'   => ['table' => 'cars', 'id_col' => 'car_id', 'name_expr' => "CONCAT(brand,' ',model)"],
    'bike'  => ['table' => 'bikes', 'id_col' => 'bike_id', 'name_expr' => "CONCAT(brand,' ',model)"],
    'boat'  => ['table' => 'boats', 'id_col' => 'boat_id', 'name_expr' => 'boat_name'],
    'bus'   => ['table' => 'bus', 'id_col' => 'bus_id', 'name_expr' => 'bus_name'],
    'truck' => ['table' => 'trucks', 'id_col' => 'truck_id', 'name_expr' => 'brand'],
];

if (!isset($vehicle_types[$vehicle_type]) || !$vehicle_id) {
    $_SESSION['payment_error'] = 'Invalid vehicle selection.';
    header('Location: account.php');
    exit;
}

$vehicle_info = $vehicle_types[$vehicle_type];
$table = $vehicle_info['table'];
$id_col = $vehicle_info['id_col'];

// Get vehicle details
$vehicle_query = $conn->prepare("SELECT * FROM {$table} WHERE {$id_col} = ?");
$vehicle_query->bind_param('i', $vehicle_id);
$vehicle_query->execute();
$vehicle = $vehicle_query->get_result()->fetch_assoc();
$vehicle_query->close();

if (!$vehicle) {
    $_SESSION['payment_error'] = 'Vehicle not found. Please select a valid vehicle.';
    header('Location: ' . $back_url);
    exit;
}

$price = (float) ($vehicle['price_per_day'] ?? 0);
if ($price <= 0) {
    $_SESSION['payment_error'] = 'Invalid pricing information.';
    header('Location: ' . $back_url);
    exit;
}

$today = date('Y-m-d');
$tomorrow = date('Y-m-d', strtotime('+1 day'));

// Start transaction
$conn->begin_transaction();

try {
    // Insert booking
    $booking_insert = $conn->prepare(
        "INSERT INTO bookings (user_id, vehicle_type, vehicle_id, start_date, end_date, total_price, status, utr_no, account_holder_name, receipt_generated_date)
         VALUES (?, ?, ?, ?, ?, ?, 'Confirmed', ?, ?, NOW())"
    );
    
    $booking_insert->bind_param(
        'isidsdsss',
        $user_id,
        $vehicle_type,
        $vehicle_id,
        $today,
        $tomorrow,
        $price,
        $utr_no,
        $account_holder
    );

    if (!$booking_insert->execute()) {
        throw new Exception('Failed to create booking: ' . $booking_insert->error);
    }

    $booking_id = $conn->insert_id;
    $booking_insert->close();

    // Generate unique receipt number
    $receipt_no = 'RCP-' . date('Ymd') . '-' . str_pad($booking_id, 6, '0', STR_PAD_LEFT);

    // Update booking with receipt number
    $update_receipt = $conn->prepare("UPDATE bookings SET receipt_no = ? WHERE booking_id = ?");
    $update_receipt->bind_param('si', $receipt_no, $booking_id);
    if (!$update_receipt->execute()) {
        throw new Exception('Failed to generate receipt number: ' . $update_receipt->error);
    }
    $update_receipt->close();

    // Log payment
    $payment_insert = $conn->prepare(
        "INSERT INTO payment_logs (booking_id, user_id, payment_amount, payment_method, utr_no, payment_status, transaction_ref, notes)
         VALUES (?, ?, ?, 'UTR', ?, 'Success', ?, ?)"
    );

    $transaction_ref = 'TXN-' . $booking_id . '-' . time();
    $notes = 'Payment for ' . ucfirst($vehicle_type) . ' booking';

    $payment_insert->bind_param(
        'iidsss',
        $booking_id,
        $user_id,
        $price,
        $utr_no,
        $transaction_ref,
        $notes
    );

    if (!$payment_insert->execute()) {
        throw new Exception('Failed to log payment: ' . $payment_insert->error);
    }
    $payment_insert->close();

    // Create receipt log
    $receipt_log_insert = $conn->prepare(
        "INSERT INTO receipt_logs (booking_id, receipt_no, user_id, vehicle_type, vehicle_id, receipt_amount, receipt_status, email_sent)
         VALUES (?, ?, ?, ?, ?, ?, 'Generated', 0)"
    );

    $receipt_status = 'Generated';
    $receipt_log_insert->bind_param(
        'isisds',
        $booking_id,
        $receipt_no,
        $user_id,
        $vehicle_type,
        $vehicle_id,
        $price
    );

    if (!$receipt_log_insert->execute()) {
        throw new Exception('Failed to create receipt log: ' . $receipt_log_insert->error);
    }
    $receipt_log_insert->close();

    // Generate one-time token for receipt access
    $receipt_token = bin2hex(random_bytes(32));
    $token_insert = $conn->prepare(
        "INSERT INTO receipt_tokens (token, booking_id, expires_at)
         VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 24 HOUR))"
    );
    $token_insert->bind_param('si', $receipt_token, $booking_id);

    if (!$token_insert->execute()) {
        throw new Exception('Failed to generate receipt token: ' . $token_insert->error);
    }
    $token_insert->close();

    // Get user for email
    $user_query = $conn->prepare("SELECT full_name, email FROM users WHERE user_id = ?");
    $user_query->bind_param('i', $user_id);
    $user_query->execute();
    $user = $user_query->get_result()->fetch_assoc();
    $user_query->close();

    // Get vehicle name
    $vehicle_name_query = $conn->prepare("SELECT {$vehicle_info['name_expr']} AS vname FROM {$table} WHERE {$id_col} = ?");
    $vehicle_name_query->bind_param('i', $vehicle_id);
    $vehicle_name_query->execute();
    $vehicle_name_result = $vehicle_name_query->get_result()->fetch_assoc();
    $vehicle_name = $vehicle_name_result['vname'] ?? 'Vehicle';
    $vehicle_name_query->close();

    // Commit transaction
    $conn->commit();

    // Send confirmation email (non-blocking)
    if ($user && !empty($user['email'])) {
        $email = $user['email'];
        $name = $user['full_name'];
        $subject = 'Payment Confirmed - Receipt #' . $receipt_no . ' - ZHOOMiGO';
        
        $message = "Dear $name,\n\n";
        $message .= "✅ Your payment has been successfully processed!\n\n";
        $message .= "--- RECEIPT DETAILS ---\n";
        $message .= "Receipt Number: $receipt_no\n";
        $message .= "Booking ID: $booking_id\n";
        $message .= "Vehicle: $vehicle_name\n";
        $message .= "Vehicle Type: " . ucfirst($vehicle_type) . "\n";
        $message .= "Amount Paid: ₹" . number_format($price, 2) . "\n";
        $message .= "UTR Reference: $utr_no\n";
        $message .= "Booking Date: " . date('d-M-Y H:i:s') . "\n";
        $message .= "Rental Start Date: " . date('d-M-Y', strtotime($today)) . "\n";
        $message .= "Rental End Date: " . date('d-M-Y', strtotime($tomorrow)) . "\n";
        $message .= "Payment Status: ✓ Confirmed\n\n";
        
        $message .= "View your detailed receipt: " . $_SERVER['HTTP_HOST'] . "/CAR_RENTAL_SYSTEM/receipt_enhanced.php?t=" . urlencode($receipt_token) . "\n\n";
        
        $message .= "Thank you for choosing ZHOOMiGO!\n\n";
        $message .= "Best regards,\n";
        $message .= "ZHOOMiGO Vehicle Rental Team\n";
        $message .= "support@zhoomigo.com\n";
        
        $headers = "From: noreply@zhoomigo.com\r\n";
        $headers .= "Reply-To: support@zhoomigo.com\r\n";
        $headers .= "Content-Type: text/plain; charset=UTF-8\r\n";
        
        @mail($email, $subject, $message, $headers);

        // Log email
        $email_log = $conn->prepare(
            "INSERT INTO email_logs (user_id, recipient_email, email_type, email_subject, status)
             VALUES (?, ?, 'receipt', ?, 'Sent')"
        );
        $email_log->bind_param('iss', $user_id, $email, $subject);
        @$email_log->execute();
        $email_log->close();
    }

    // Store in session for quick access
    $_SESSION['last_receipt_token'] = $receipt_token;
    $_SESSION['last_booking_id'] = $booking_id;

    // Redirect to enhanced receipt
    header('Location: receipt_enhanced.php?t=' . urlencode($receipt_token));
    exit;

} catch (Exception $e) {
    // Rollback transaction on error
    $conn->rollback();
    
    error_log('Payment Processing Error: ' . $e->getMessage());
    $_SESSION['payment_error'] = 'Payment failed: ' . $e->getMessage() . ' Please try again.';
    header('Location: ' . $back_url);
    exit;
}
?>
