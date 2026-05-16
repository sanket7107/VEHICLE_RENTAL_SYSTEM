<?php 
session_start();
if (!isset($_SESSION['email'])) {
    header("Location: login.php");
    exit();
}
include 'includes/config.php';

if(!isset($_GET['boat_id'])){
    die("No boat selected.");
}

$boat_id = $_GET['boat_id'];

// Fetch boat details
$sql = "SELECT * FROM boats WHERE boat_id=?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $boat_id);
$stmt->execute();
$result = $stmt->get_result();
if($result->num_rows == 0){
    die("Boat not found.");
}
$boat = $result->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <title>Book Boat - <?php echo $boat['boat_name']; ?></title>
    <meta charset="utf-8">
    <style>
        body { font-family: Arial; background:#f4f6f9; padding:0; margin:0; }
        .container { width:90%; max-width:600px; margin:50px auto; background:#fff; padding:20px; border-radius:8px; box-shadow:0 2px 6px rgba(0,0,0,0.1); }
        h1 { text-align:center; color:#1c3655; }
        img { width:100%; height:300px; object-fit:cover; border-radius:6px; }
        .details { margin-top:20px; font-size:16px; }
        .btn { display:block; width:100%; text-align:center; margin-top:20px; padding:12px; background:#1c3655; color:white; text-decoration:none; border-radius:6px; font-weight:bold; }
        .btn:hover { background:#305e91; }
    </style>
</head>
<body>
<?php include "headerin.php"; ?>
<div class="container">
    <h1><?php echo $boat['boat_name']; ?></h1>
    <img src="img/<?php echo $boat['image']; ?>" alt="">
    <div class="details">
        <p>Capacity: <?php echo $boat['capacity']; ?></p>
        <p>Price per day: Rs. <?php echo $boat['price_per_day']; ?></p>
    </div>
    <a class="btn" href="booking_confirmation.php?type=boat&id=<?php echo $boat['boat_id']; ?>">
 Proceed to Book</a>
</div>
<?php include "footerin.php"; ?>
</body>
</html>
