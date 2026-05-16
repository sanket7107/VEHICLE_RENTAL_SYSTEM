<?php
session_start();
if (!isset($_SESSION['email'])) {
    header("Location: login.php");
    exit();
}
include 'includes/config.php';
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
    <title>Bikes - ZHOOMiGO</title>
    <meta charset="utf-8">
    <style>
        body { font-family: Arial; background:#f4f6f9; margin:0; padding:0; }
        
        .wrapper { width:90%; max-width:1100px; margin:30px auto; }
        .properties_list { display:flex; flex-wrap:wrap; gap:20px; list-style:none; padding:0; }
        .properties_list li {
            flex:1 1 calc(33% - 20px);
            background:#fff;
            border-radius:8px;
            overflow:hidden;
            box-shadow:0 2px 6px rgba(0,0,0,0.1);
            transition: transform 0.3s;
        }
        .properties_list li:hover { transform: translateY(-5px); }
        .properties_list img { width:100%; height:200px; object-fit:cover; display:block; }
        .price {
            display:block;
            padding:10px;
            font-weight:bold;
            background:#bfd9f1;
            color:#1c3655;
            text-align:center;
        }
        .property_details { padding:15px; text-align:center; }
        .btn {
            display:inline-block;
            margin-top:10px;
            padding:10px 20px;
            background:#1c3655;
            color:white;
            text-decoration:none;
            border-radius:6px;
        }
        .btn:hover { background:#305e91; }
        footer {
            background:#1c3655;
            color:white;
            text-align:center;
            padding:20px;
            margin-top:40px;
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
<h1 align="center">🏍️ Available Bikes</h1>

<!-- Location Filter Section -->
<?php if ($selected_location || !empty($nearby_hubs)): ?>
<div class="wrapper">
    <div class="location-filter-box">
        <?php if ($selected_location): ?>
        <div class="current-location">
            📍 Searching in: <strong><?php echo htmlspecialchars($selected_location); ?></strong>
            <a href="bikes.php" style="margin-left: 15px; color: white; text-decoration: underline; font-size: 14px;">Clear Filter</a>
        </div>
        
        <?php if (!empty($nearby_hubs)): ?>
        <h3>Other Nearby Hubs:</h3>
        <div class="location-badges">
            <?php foreach ($nearby_hubs as $hub): ?>
            <a href="bikes.php?location=<?php echo urlencode($hub['hub_name']); ?>" class="location-badge">
                <?php echo htmlspecialchars($hub['hub_name']); ?> (<?php echo htmlspecialchars($hub['region']); ?>)
            </a>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
        <?php else: ?>
        <p style="text-align: center; font-size: 16px;">Select a location from the dashboard to filter bikes in your area</p>
        <?php endif; ?>
    </div>
</div>
<?php endif; ?>

<div class="wrapper">
    <ul class="properties_list">
        <?php
        // Filter query based on location
        if ($selected_location) {
            $sql = "SELECT * FROM bikes WHERE availability='Available' AND (hub_location = ? OR hub_location IS NULL OR hub_location = '') ORDER BY price_per_day";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("s", $selected_location);
            $stmt->execute();
            $res = $stmt->get_result();
            $stmt->close();
        } else {
            // Get all bikes if no location filter
            $sql = "SELECT * FROM bikes WHERE availability='Available' ORDER BY price_per_day";
            $res = $conn->query($sql);
        }

        if ($res && $res->num_rows > 0) {
            while ($bike = $res->fetch_assoc()) {
        ?>
        <li>
            <a href="book_bike.php?bike_id=<?php echo $bike['bike_id']; ?>">
                <img src="img/<?php echo $bike['image']; ?>" alt="">
            </a>

            <span class="price">Rs. <?php echo $bike['price_per_day']; ?>/day</span>
            
            <?php if (isset($bike['hub_location']) && !empty($bike['hub_location'])): ?>
            <div class="location-info">📍 Available in: <?php echo htmlspecialchars($bike['hub_location']); ?></div>
            <?php endif; ?>

            <div class="property_details">
                <strong><?php echo $bike['brand'].' '.$bike['model']; ?></strong><br>
                Engine: <?php echo $bike['engine_cc']; ?> CC<br>

                <a class="btn" href="book_bike.php?bike_id=<?php echo $bike['bike_id']; ?>&location=<?php echo urlencode($selected_location ?? ''); ?>">
                    Book Now
                </a>
            </div>
        </li>
        <?php
            }
        } else {
            echo "<p style='text-align: center; width: 100%;'>No bikes available" . ($selected_location ? " in " . htmlspecialchars($selected_location) : "") . " right now.</p>";
        }
        ?>
    </ul>
</div>

<?php include "footerin.php"; ?>

</body>
</html>
