<?php
session_start();
if (!isset($_SESSION['email'])) {
    header("Location: login.php");
    exit();
}
include 'includes/config.php';

if(!isset($_GET['car_id'])){
    die("No car selected.");
}

$car_id = $_GET['car_id'];
$selected_location = $_GET['location'] ?? $_SESSION['current_hub'] ?? null;

// Fetch car details
$sql = "SELECT * FROM cars WHERE car_id=?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $car_id);
$stmt->execute();
$result = $stmt->get_result();
if($result->num_rows == 0){
    die("Car not found.");
}
$car = $result->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <title>Book Car - <?php echo $car['brand'].' '.$car['model']; ?></title>
    <meta charset="utf-8">
    <style>
        body { font-family: Arial; background:#f4f6f9; padding:0; margin:0; }
        .container { width:90%; max-width:600px; margin:50px auto; background:#fff; padding:20px; border-radius:8px; box-shadow:0 2px 6px rgba(0,0,0,0.1); }
        h1 { text-align:center; color:#1c3655; }
        img { width:100%; height:300px; object-fit:cover; border-radius:6px; }
        .details { margin-top:20px; font-size:16px; }
        .location-box { background: #e3f2fd; border-left: 4px solid #667eea; padding: 15px; margin: 15px 0; border-radius: 4px; }
        .location-box strong { color: #667eea; }
        .btn { display:block; width:100%; text-align:center; margin-top:20px; padding:12px; background:#1c3655; color:white; text-decoration:none; border-radius:6px; font-weight:bold; }
        .btn:hover { background:#305e91; }
    </style>
</head>
<body>
<?php include "headerin.php"; ?>
<div class="container">
    <h1><?php echo $car['brand'].' '.$car['model']; ?></h1>
    <img src="img/<?php echo $car['image']; ?>" alt="">
    
    <?php if ($selected_location): ?>
    <div class="location-box">
        <strong>📍 Booking Location:</strong> <?php echo htmlspecialchars($selected_location); ?>
    </div>
    <?php endif; ?>
    
    <div class="details">
        <p><strong>Seats:</strong> <?php echo $car['seats']; ?></p>
        <p><strong>Fuel Type:</strong> <?php echo $car['fuel_type']; ?></p>
        <p><strong>Transmission:</strong> <?php echo $car['transmission']; ?></p>
        <p><strong>Price per day:</strong> Rs. <?php echo $car['price_per_day']; ?></p>
    </div>
    <a class="btn" href="booking_confirmation.php?type=car&id=<?php echo $car['car_id']; ?>&location=<?php echo urlencode($selected_location ?? ''); ?>">
Proceed to Book</a>
</div>
<?php include "footerin.php"; ?>
</body>
</html>
