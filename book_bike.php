<?php
session_start();
if (!isset($_SESSION['email'])) {
    header("Location: login.php");
    exit();
}
include 'includes/config.php';

if (!isset($_GET['bike_id'])) {
    die("Bike not selected.");
}

$bike_id = $_GET['bike_id'];

$stmt = $conn->prepare("SELECT * FROM bikes WHERE bike_id=?");
$stmt->bind_param("i", $bike_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    die("Bike not found.");
}

$bike = $result->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <title>Book Bike - <?php echo $bike['brand'].' '.$bike['model']; ?></title>
    <meta charset="utf-8">
    <style>
        body { font-family: Arial; background:#f4f6f9; margin:0; padding:0; }
        .container {
            width:90%;
            max-width:600px;
            margin:50px auto;
            background:#fff;
            padding:20px;
            border-radius:8px;
            box-shadow:0 2px 6px rgba(0,0,0,0.1);
        }
        h1 { text-align:center; color:#1c3655; }
        img { width:100%; height:300px; object-fit:cover; border-radius:6px; }
        .details { margin-top:20px; font-size:16px; }
        .btn {
            display:block;
            width:100%;
            text-align:center;
            margin-top:20px;
            padding:12px;
            background:#1c3655;
            color:white;
            text-decoration:none;
            border-radius:6px;
            font-weight:bold;
        }
        .btn:hover { background:#305e91; }
    </style>
</head>
<body>
<?php include "headerin.php"; ?>
<div class="container">
    <h1><?php echo $bike['brand'].' '.$bike['model']; ?></h1>

    <img src="img/<?php echo $bike['image']; ?>" alt="">

    <div class="details">
        <p><strong>Engine:</strong> <?php echo $bike['engine_cc']; ?> CC</p>
        <p><strong>Price per day:</strong> Rs. <?php echo $bike['price_per_day']; ?></p>
        <p><strong>Status:</strong> <?php echo $bike['availability']; ?></p>
    </div>

    <a class="btn" href="booking_confirmation.php?type=bike&id=<?php echo $bike['bike_id']; ?>">

        Proceed to Booking
    </a>
</div>
<?php include "footerin.php"; ?>
</body>
</html>
