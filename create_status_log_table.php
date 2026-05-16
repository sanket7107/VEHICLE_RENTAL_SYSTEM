<?php
// Include secure session helper
include_once __DIR__ . '/includes/session_helper.php';
require_admin_login();

include 'db.php';

// Verify admin exists
$admin_check = $conn->query("SELECT 1 FROM admin WHERE username = '" . mysqli_real_escape_string($conn, $_SESSION['uname']) . "'");
if (!$admin_check || $admin_check->num_rows === 0) {
    logout_and_redirect('adminlogin.php');
}

$sql = "CREATE TABLE IF NOT EXISTS driver_status_log (
    id INT AUTO_INCREMENT PRIMARY KEY,
    driver_id INT NOT NULL,
    status VARCHAR(20) NOT NULL,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (driver_id) REFERENCES drivers(driver_id) ON DELETE CASCADE
)";

if ($conn->query($sql)) {
    echo "✅ Driver status log table created successfully!";
} else {
    echo "❌ Error creating table: " . $conn->error;
}
?>