<?php
include 'includes/config.php';

$result = $conn->query('SELECT COUNT(*) as total FROM bookings');
$row = $result->fetch_assoc();
echo 'Total bookings: ' . $row['total'] . PHP_EOL;

$result = $conn->query('SELECT COUNT(*) as recent FROM bookings WHERE start_date >= DATE_SUB(CURDATE(), INTERVAL 1 YEAR)');
$row = $result->fetch_assoc();
echo 'Bookings in last year: ' . $row['recent'] . PHP_EOL;

// Check users
$result = $conn->query('SELECT COUNT(*) as total_users FROM users');
$row = $result->fetch_assoc();
echo 'Total users: ' . $row['total_users'] . PHP_EOL;
?>