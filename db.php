<?php
$host = "localhost";
$user = "root";
$password = "";
$database = "vehicle_rental_system"; // ⚠️ use your exact DB name

$conn = mysqli_connect($host, $user, $password, $database);

if (!$conn) {
    die("Database connection failed: " . mysqli_connect_error());
}
?>
