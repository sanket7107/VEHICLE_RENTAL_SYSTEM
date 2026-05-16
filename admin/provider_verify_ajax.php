<?php
include_once __DIR__ . '/../includes/session_helper.php';
require_admin_login();
include '../includes/config.php';

header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['uname'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
$action = isset($_POST['action']) ? $_POST['action'] : '';

if ($id <= 0 || !in_array($action, ['verify', 'reject'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid parameters']);
    exit;
}

$status = ($action === 'verify') ? 'verified' : 'rejected';

// Prepare update statement
if ($action === 'verify') {
    $stmt = $conn->prepare("UPDATE providers SET verification_status = ?, status = 'Active' WHERE id = ?");
    $stmt->bind_param('si', $status, $id);
} else {
    // when rejecting, mark verification_status and set status to Inactive
    $stmt = $conn->prepare("UPDATE providers SET verification_status = ?, status = 'Inactive' WHERE id = ?");
    $stmt->bind_param('si', $status, $id);
}

if (!$stmt) {
    echo json_encode(['success' => false, 'message' => 'Prepare failed: '. $conn->error]);
    exit;
}

$ok = false;
if ($stmt->execute()) {
    $ok = true;
}
$stmt->close();

if (!$ok) {
    echo json_encode(['success' => false, 'message' => 'Database update failed']);
    exit;
}

// Fetch provider contact to send email
$stmt2 = $conn->prepare("SELECT email, full_name FROM providers WHERE id = ? LIMIT 1");
$stmt2->bind_param('i', $id);
$stmt2->execute();
$res2 = $stmt2->get_result();
$provider = $res2->fetch_assoc();
$stmt2->close();

$sent = false;
if ($provider && filter_var($provider['email'], FILTER_VALIDATE_EMAIL)) {
    $to = $provider['email'];
    $name = $provider['full_name'] ?: $provider['email'];
    if ($action === 'verify') {
        $subject = "Your provider account has been approved";
        $body = "Hello $name,\n\nGood news — your provider account on ZHOOMiGO has been approved. You can now log in and start adding vehicles.\n\nRegards,\nZHOOMiGO Team";
    } else {
        $subject = "Your provider account has been rejected";
        $body = "Hello $name,\n\nWe reviewed your provider application and, unfortunately, it was not approved. If you believe this is an error, contact support.\n\nRegards,\nZHOOMiGO Team";
    }
    $headers = "From: ZHOOMiGO <no-reply@localhost>\r\n" .
               "Reply-To: support@localhost\r\n" .
               "Content-Type: text/plain; charset=utf-8\r\n";
    // Attempt to send mail (may not work on local dev without mail server)
    $sent = @mail($to, $subject, $body, $headers);
}

// Create provider_messages table if not exists and insert a local notification
$notification_saved = false;
$create_sql = "CREATE TABLE IF NOT EXISTS provider_messages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    provider_id INT NOT NULL,
    message TEXT NOT NULL,
    message_type VARCHAR(50) DEFAULT 'notification',
    is_read TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";
@$conn->query($create_sql);

if ($action === 'verify') {
    $pm_msg = "Congratulations — your provider account has been approved by the administrator. You can now log in and add vehicles.";
} else {
    $pm_msg = "We're sorry — your provider application was not approved. Please contact support if you believe this is a mistake.";
}

$ins = $conn->prepare("INSERT INTO provider_messages (provider_id, message, message_type) VALUES (?, ?, ?)");
if ($ins) {
    $mtype = 'account_verification';
    $ins->bind_param('iss', $id, $pm_msg, $mtype);
    if ($ins->execute()) { $notification_saved = true; }
    $ins->close();
}

// Prepare response details for UI update
$status_text = ($status === 'verified') ? 'Verified' : 'Rejected';
$status_class = ($status === 'verified') ? 'status-verified' : 'status-rejected';

echo json_encode([
    'success' => true,
    'message' => ($action === 'verify') ? 'Provider verified and notified.' : 'Provider rejected and notified.',
    'status' => $status,
    'status_text' => $status_text,
    'status_class' => $status_class,
    'email_sent' => $sent,
    'notification_saved' => $notification_saved
]);

exit;
