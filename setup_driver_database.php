<?php
session_start();
include 'db.php';

echo "<h2>🔧 Database Migration - Adding Driver Columns</h2>";

$sql_statements = [
    "ALTER TABLE bookings ADD COLUMN IF NOT EXISTS driver_option VARCHAR(50) DEFAULT 'self_drive'",
    "ALTER TABLE bookings ADD COLUMN IF NOT EXISTS driver_id INT DEFAULT NULL",
    "ALTER TABLE bookings ADD COLUMN IF NOT EXISTS driver_cost DECIMAL(10,2) DEFAULT 0",
    "ALTER TABLE bookings ADD COLUMN IF NOT EXISTS car_number VARCHAR(50) DEFAULT NULL",
    "ALTER TABLE bookings ADD COLUMN IF NOT EXISTS payment_status VARCHAR(50) DEFAULT 'pending'",
    "CREATE TABLE IF NOT EXISTS drivers (
        driver_id INT AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(50) NOT NULL UNIQUE,
        email VARCHAR(100) NOT NULL UNIQUE,
        password VARCHAR(255) NOT NULL,
        status ENUM('Active','Inactive','Pending') DEFAULT 'Pending',
        full_name VARCHAR(100) NOT NULL,
        phone VARCHAR(20) NOT NULL,
        dob DATE DEFAULT NULL,
        gender VARCHAR(20) DEFAULT NULL,
        address TEXT DEFAULT NULL,
        location VARCHAR(100) DEFAULT NULL,
        driving_license_no VARCHAR(50) NOT NULL UNIQUE,
        license_expiry DATE DEFAULT NULL,
        id_type VARCHAR(50) DEFAULT NULL,
        id_no VARCHAR(50) DEFAULT NULL,
        aadhar_no VARCHAR(20) DEFAULT NULL,
        photo VARCHAR(255) DEFAULT NULL,
        emergency_contact_name VARCHAR(100) DEFAULT NULL,
        emergency_contact_phone VARCHAR(20) DEFAULT NULL,
        assigned_car_number VARCHAR(50) DEFAULT NULL,
        assigned_car_id INT DEFAULT NULL,
        verification_status ENUM('pending','verified','rejected') DEFAULT 'pending',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
];

$success_count = 0;
$error_count = 0;

foreach ($sql_statements as $index => $sql) {
    if ($conn->query($sql)) {
        echo "<p style='color: green;'>✅ Step " . ($index + 1) . " - Success</p>";
        $success_count++;
    } else {
        echo "<p style='color: red;'>❌ Step " . ($index + 1) . " - Error: " . $conn->error . "</p>";
        $error_count++;
    }
}

echo "<hr>";
echo "<h3>Results:</h3>";
echo "<p style='color: green; font-size: 16px;'><strong>✅ Successful: $success_count</strong></p>";
if ($error_count > 0) {
    echo "<p style='color: red; font-size: 16px;'><strong>❌ Failed: $error_count</strong></p>";
}

echo "<hr>";
echo "<p><a href='index.php' style='padding: 10px 20px; background: #0b704b; color: white; text-decoration: none; border-radius: 5px;'>Go to Homepage</a></p>";
?>
