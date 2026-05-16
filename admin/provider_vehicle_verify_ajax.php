<?php
session_start();
include '../includes/config.php';

header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['uname'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
$action = isset($_POST['action']) ? $_POST['action'] : '';

if ($id <= 0 || !in_array($action, ['approve', 'reject'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid parameters']);
    exit;
}

$status = ($action === 'approve') ? 'approved' : 'rejected';

// Update request status
$stmt = $conn->prepare("UPDATE provider_vehicle_requests SET status = ? WHERE id = ?");
if (!$stmt) { echo json_encode(['success'=>false,'message'=>'Prepare failed: '.$conn->error]); exit; }
$stmt->bind_param('si', $status, $id);
$ok = false;
if ($stmt->execute()) { $ok = true; }
$stmt->close();

if (!$ok) { echo json_encode(['success'=>false,'message'=>'Database update failed']); exit; }

// Fetch request + provider for notification
$stmt2 = $conn->prepare("SELECT pr.provider_id, pr.vehicle_name, p.email, p.full_name FROM provider_vehicle_requests pr LEFT JOIN providers p ON pr.provider_id = p.id WHERE pr.id = ? LIMIT 1");
$stmt2->bind_param('i', $id);
$stmt2->execute();
$res2 = $stmt2->get_result();
$row = $res2->fetch_assoc();
$stmt2->close();

$provider_id = $row['provider_id'] ?? 0;
$vehicle_name = $row['vehicle_name'] ?? '';
$sent = false;
if ($row && filter_var($row['email'], FILTER_VALIDATE_EMAIL)) {
    $to = $row['email'];
    $name = $row['full_name'] ?: $to;
    if ($action === 'approve'){
        $subject = "Your vehicle request has been approved";
        $body = "Hello $name,\n\nYour vehicle request for '$vehicle_name' has been approved by the administrator. It will now appear under your available vehicles or you will be notified of the next steps.\n\nRegards,\nZHOOMiGO Team";
    } else {
        $subject = "Your vehicle request was rejected";
        $body = "Hello $name,\n\nYour vehicle request for '$vehicle_name' was not approved. Please contact support for details.\n\nRegards,\nZHOOMiGO Team";
    }
    $headers = "From: ZHOOMiGO <no-reply@localhost>\r\nReply-To: support@localhost\r\nContent-Type: text/plain; charset=utf-8\r\n";
    $sent = @mail($to, $subject, $body, $headers);
}

// Insert in-app provider message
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

if ($action === 'approve'){
    $msg = "Your vehicle request for '$vehicle_name' has been approved by the administrator.";
} else {
    $msg = "Your vehicle request for '$vehicle_name' has been rejected by the administrator.";
}

$ins = $conn->prepare("INSERT INTO provider_messages (provider_id, message, message_type) VALUES (?, ?, ?)");
if ($ins) {
    $mtype = 'vehicle_request';
    $ins->bind_param('iss', $provider_id, $msg, $mtype);
    if ($ins->execute()) { $notification_saved = true; }
    $ins->close();
}

$status_text = ($status === 'approved') ? 'Approved' : 'Rejected';
$status_class = ($status === 'approved') ? 'status-verified' : 'status-rejected';

echo json_encode([
    'success' => true,
    'message' => ($action === 'approve') ? 'Vehicle request approved and provider notified.' : 'Vehicle request rejected and provider notified.',
    'status' => $status,
    'status_text' => $status_text,
    'status_class' => $status_class,
    'email_sent' => $sent,
    'notification_saved' => $notification_saved,
    'provider_id' => $provider_id
]);

exit;

?>