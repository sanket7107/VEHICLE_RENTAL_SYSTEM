<?php
session_start();
if (!isset($_SESSION['provider_id'])) {
    header("Location: provider_login.php");
    exit();
}

include '../includes/config.php';

$provider_id = $_SESSION['provider_id'];

/* Total Vehicles */
$vehicles = $conn->query("
    SELECT COUNT(*) AS total 
    FROM vehicles 
    WHERE provider_id='$provider_id'
")->fetch_assoc();

/* Total Bookings */
$bookings = $conn->query("
    SELECT COUNT(*) AS total 
    FROM bookings 
    WHERE provider_id='$provider_id'
")->fetch_assoc();

/* Total Earnings */
$earnings = $conn->query("
    SELECT SUM(amount) AS total 
    FROM bookings 
    WHERE provider_id='$provider_id' AND payment_status='paid'
")->fetch_assoc();

/* Pending Requests */
$pending = $conn->query("
    SELECT COUNT(*) AS total 
    FROM provider_vehicle_requests 
    WHERE provider_id='$provider_id' AND status='pending'
")->fetch_assoc();
?>

<!DOCTYPE html>
<html>
<head>
    <title>Provider Dashboard | ZHOOMiGO</title>
    <style>
        body { font-family: Arial; background:#f4f6f9; }
        .dashboard { max-width:1000px; margin:40px auto; }
        .cards { display:grid; grid-template-columns:repeat(4,1fr); gap:20px; }
        .card {
            background:#fff;
            padding:25px;
            border-radius:10px;
            box-shadow:0 5px 15px rgba(0,0,0,.1);
            text-align:center;
        }
        h2 { margin-bottom:20px; }
        .num { font-size:30px; color:#1c3655; font-weight:bold; }
        a { text-decoration:none; color:#1c3655; font-weight:bold; }
    </style>
</head>

<body>

<div class="dashboard">
    <h2>Welcome, Provider 👋</h2>

    <div class="cards">
        <div class="card">
            <p>Total Vehicles</p>
            <div class="num"><?= $vehicles['total'] ?? 0 ?></div>
        </div>

        <div class="card">
            <p>Total Bookings</p>
            <div class="num"><?= $bookings['total'] ?? 0 ?></div>
        </div>

        <div class="card">
            <p>Total Earnings (₹)</p>
            <div class="num"><?= $earnings['total'] ?? 0 ?></div>
        </div>

        <div class="card">
            <p>Pending Requests</p>
            <div class="num"><?= $pending['total'] ?? 0 ?></div>
        </div>
    </div>

    <br>
    <a href="provider_request_vehicle.php">➕ Request New Vehicle</a> |
    <a href="provider_my_vehicles.php">🚗 My Vehicles</a> |
    <a href="provider_logout.php">Logout</a>
</div>

</body>
</html>
