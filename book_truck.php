<?php
session_start();
include "db.php";

if (!isset($_GET['id'])) {
  header("Location: trucks.php");
  exit();
}

$id = $_GET['id'];
$result = mysqli_query($conn, "SELECT * FROM trucks WHERE truck_id=$id");
$truck = mysqli_fetch_assoc($result);
?>

<!DOCTYPE html>
<html>
<head>
<title>Book Truck</title>

<style>
body {
  background: #f4f6f9;
  font-family: Arial;
}

.box {
  max-width: 400px;
  margin: 60px auto;
  background: #fff;
  padding: 25px;
  border-radius: 10px;
  box-shadow: 0 5px 15px rgba(0,0,0,0.2);
}

.box img {
  width: 100%;
  border-radius: 10px;
}

button {
  width: 100%;
  padding: 10px;
  background: #0d6efd;
  color: #fff;
  border: none;
  margin-top: 15px;
  border-radius: 5px;
  cursor: pointer;
}
</style>
</head>
<include href="header.">
<body>

<div class="box">
  <img src="uploads/<?php echo $truck['image']; ?>">
  <h2><?php echo $truck['brand']; ?></h2>
  <p>Capacity: <?php echo $truck['capacity_tons']; ?> Tons</p>
  <p>Price: ₹<?php echo $truck['price_per_day']; ?> / day</p>

  <a class="book-btn"
   href="booking_confirmation.php?type=truck&id=<?php echo $row['truck_id']; ?>">
 class="btn">Confirm Booking</a>

</div>

</body>
</html>
