<?php
session_start();
if (!isset($_SESSION['email'])) {
    header("Location: account.php");
    exit();
}

include "db.php";
include 'includes/location_helper.php';

// Get location filter from query or session
$selected_location = $_GET['location'] ?? $_SESSION['current_hub'] ?? null;

// If location is in query, store it in session
if (isset($_GET['location'])) {
    $_SESSION['current_hub'] = $_GET['location'];
    $selected_location = $_GET['location'];
}

// Get nearby hubs for quick selection
$nearby_hubs = [];
if ($selected_location) {
    $nearby_hubs = getNearbyHubs($conn, $selected_location, 4);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>ZHOOMiGO - Trucks</title>

<style>
body {
  margin: 0;
  font-family: Arial, sans-serif;
  background: #f4f6f9;
}

header {
  background: #0d6efd;
  color: #fff;
  padding: 15px;
  text-align: center;
  font-size: 22px;
}

.container {
  padding: 30px;
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
  gap: 20px;
}

.card {
  background: #fff;
  border-radius: 10px;
  box-shadow: 0 5px 15px rgba(0,0,0,0.1);
  overflow: hidden;
  transition: transform 0.3s;
  cursor: pointer;
}

.card:hover {
  transform: translateY(-5px);
}

.card img {
  width: 100%;
  height: 180px;
  object-fit: cover;
}

.card-body {
  padding: 15px;
}

.card-body h3 {
  margin: 0;
  color: #0d6efd;
}

.card-body p {
  margin: 6px 0;
}

.book-btn {
  display: block;
  text-align: center;
  background: #0d6efd;
  color: #fff;
  padding: 10px;
  text-decoration: none;
  border-radius: 5px;
  margin-top: 10px;
}

/* Location Filter Section */
.location-filter-box {
  background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
  padding: 20px;
  border-radius: 10px;
  color: white;
  margin-bottom: 30px;
}

.location-filter-box h3 {
  margin-top: 0;
  text-align: center;
}

.location-badges {
  display: flex;
  gap: 10px;
  justify-content: center;
  flex-wrap: wrap;
  margin: 15px 0;
}

.location-badge {
  padding: 10px 15px;
  background: rgba(255,255,255,0.2);
  border: 1px solid white;
  border-radius: 20px;
  cursor: pointer;
  transition: all 0.3s ease;
  text-decoration: none;
  color: white;
  display: inline-block;
}

.location-badge:hover,
.location-badge.active {
  background: white;
  color: #667eea;
}

.current-location {
  text-align: center;
  font-size: 18px;
  font-weight: bold;
  margin: 10px 0;
}

.location-info { font-size: 12px; color: #666; padding: 5px 10px; text-align: center; }

</style>
</head>
<body>
<?php include "headerin.php"; ?>
<h1 align="center">🚚 Available Trucks</h1>

<!-- Location Filter Section -->
<?php if ($selected_location || !empty($nearby_hubs)): ?>
<div class="container">
    <div class="location-filter-box">
        <?php if ($selected_location): ?>
        <div class="current-location">
            📍 Searching in: <strong><?php echo htmlspecialchars($selected_location); ?></strong>
            <a href="trucks.php" style="margin-left: 15px; color: white; text-decoration: underline; font-size: 14px;">Clear Filter</a>
        </div>
        
        <?php if (!empty($nearby_hubs)): ?>
        <h3>Other Nearby Hubs:</h3>
        <div class="location-badges">
            <?php foreach ($nearby_hubs as $hub): ?>
            <a href="trucks.php?location=<?php echo urlencode($hub['hub_name']); ?>" class="location-badge">
                <?php echo htmlspecialchars($hub['hub_name']); ?> (<?php echo htmlspecialchars($hub['region']); ?>)
            </a>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
        <?php else: ?>
        <p style="text-align: center; font-size: 16px;">Select a location from the dashboard to filter trucks in your area</p>
        <?php endif; ?>
    </div>
</div>
<?php endif; ?>

<div class="container">

<?php
// Filter query based on location
if ($selected_location) {
    $query = "SELECT * FROM trucks WHERE availability='Available' AND (hub_location = ? OR hub_location IS NULL OR hub_location = '') ORDER BY price_per_day";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("s", $selected_location);
    $stmt->execute();
    $result = $stmt->get_result();
    $stmt->close();
} else {
    // Get all trucks if no location filter
    $query = "SELECT * FROM trucks WHERE availability='Available' ORDER BY price_per_day";
    $result = mysqli_query($conn, $query);
}

while ($row = mysqli_fetch_assoc($result)) {
?>
  <div class="card">
    <img src="uploads/<?php echo $row['image']; ?>">
    <div class="card-body">
      <h3><?php echo $row['brand']; ?></h3>
      <p>Capacity: <?php echo $row['capacity_tons']; ?> Tons</p>
      <p>₹<?php echo $row['price_per_day']; ?> / day</p>
      
      <?php if (isset($row['hub_location']) && !empty($row['hub_location'])): ?>
      <div class="location-info">📍 Available in: <?php echo htmlspecialchars($row['hub_location']); ?></div>
      <?php endif; ?>

      <a class="book-btn"
         href="book_truck.php?id=<?php echo $row['truck_id']; ?>&location=<?php echo urlencode($selected_location ?? ''); ?>">
         Book Now
      </a>
    </div>
  </div>
<?php 
}
if (mysqli_num_rows($result) == 0) {
    echo "<p style='text-align: center; width: 100%;'>No trucks available" . ($selected_location ? " in " . htmlspecialchars($selected_location) : "") . " right now.</p>";
}
?>

</div>
<?php include "footerin.php"; ?>
</body>
</html>
