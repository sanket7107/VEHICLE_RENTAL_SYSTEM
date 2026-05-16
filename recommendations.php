<?php
session_start();
if (!isset($_SESSION['email'])) {
    header("Location: account.php");
    exit();
}
include 'includes/config.php';

// Read selected needs (can be multiple)
$needs = isset($_GET['needs']) && is_array($_GET['needs']) ? $_GET['needs'] : [];

// Map user "need" to which vehicle tables to search
$needMap = [
    'city_commute' => ['cars', 'bikes'],
    'long_trip'    => ['cars', 'bus'],
    'group_travel' => ['bus', 'boats'],
    'goods'        => ['trucks'],
    'water_fun'    => ['boats'],
];

// Determine which vehicle types to include based on all selected needs.
// If multiple needs are chosen, we first try the INTERSECTION (vehicles that fit all),
// and only fall back to the UNION if intersection is empty.
$selectedTypes = [];

if (!empty($needs)) {
    $perNeedTypes = [];
    foreach ($needs as $needKey) {
        if (isset($needMap[$needKey])) {
            $perNeedTypes[] = $needMap[$needKey];
        }
    }

    if (!empty($perNeedTypes)) {
        // Start with first need's types
        $intersection = array_shift($perNeedTypes);

        // Intersect with the remaining needs' types
        foreach ($perNeedTypes as $typesForNeed) {
            $intersection = array_values(array_intersect($intersection, $typesForNeed));
        }

        if (!empty($intersection)) {
            $selectedTypes = $intersection;
        } else {
            // Fallback: union of all types if nothing is common
            $union = [];
            foreach ($perNeedTypes as $typesForNeed) {
                foreach ($typesForNeed as $tbl) {
                    if (!in_array($tbl, $union, true)) {
                        $union[] = $tbl;
                    }
                }
            }
            $selectedTypes = $union;
        }
    }
}

// If no needs were chosen at all, use a soft default (popular types).
// If needs WERE chosen but no single vehicle type satisfies all of them,
// we leave $selectedTypes empty so the user sees that no combined match exists.
if (empty($selectedTypes) && empty($needs)) {
    $selectedTypes = ['cars', 'bikes', 'bus'];
}

// Optional extra filters
$maxPrice    = isset($_GET['max_price']) && $_GET['max_price'] !== '' ? (float)$_GET['max_price'] : null;
$minCapacity = isset($_GET['min_capacity']) && $_GET['min_capacity'] !== '' ? (int)$_GET['min_capacity'] : null;

// Collect recommendations
$recommendations = [];

if (!empty($selectedTypes)) {
    foreach ($selectedTypes as $type) {
        $priceCondition    = $maxPrice    !== null ? " AND price_per_day <= ".$maxPrice." " : "";
        $capacityCondition = $minCapacity !== null ? " AND %CAPACITY_COL% >= ".$minCapacity." " : "";

        if ($type === 'cars') {
            $sql = "SELECT 'Car' AS vehicle_type, car_id AS id, CONCAT(brand,' ',model) AS name,
                           price_per_day AS price, image, seats AS capacity
                    FROM cars
                    WHERE availability='Available'".
                    str_replace('%CAPACITY_COL%', 'seats', $capacityCondition).
                    $priceCondition."
                    ORDER BY price_per_day ASC";
        } elseif ($type === 'bikes') {
            $sql = "SELECT 'Bike' AS vehicle_type, bike_id AS id, CONCAT(brand,' ',model) AS name,
                           price_per_day AS price, image, engine_cc AS capacity
                    FROM bikes
                    WHERE availability='Available'".
                    str_replace('%CAPACITY_COL%', 'engine_cc', $capacityCondition).
                    $priceCondition."
                    ORDER BY price_per_day ASC";
        } elseif ($type === 'boats') {
            $sql = "SELECT 'Boat' AS vehicle_type, boat_id AS id, boat_name AS name,
                           price_per_day AS price, image, capacity
                    FROM boats
                    WHERE availability='Available'".
                    str_replace('%CAPACITY_COL%', 'capacity', $capacityCondition).
                    $priceCondition."
                    ORDER BY price_per_day ASC";
        } elseif ($type === 'bus') {
            $sql = "SELECT 'Bus' AS vehicle_type, bus_id AS id, bus_name AS name,
                           price_per_day AS price, image, seats AS capacity
                    FROM bus
                    WHERE availability='Available'".
                    str_replace('%CAPACITY_COL%', 'seats', $capacityCondition).
                    $priceCondition."
                    ORDER BY price_per_day ASC";
        } elseif ($type === 'trucks') {
            $sql = "SELECT 'Truck' AS vehicle_type, truck_id AS id, brand AS name,
                           price_per_day AS price, image, capacity_tons AS capacity
                    FROM trucks
                    WHERE availability='Available'".
                    str_replace('%CAPACITY_COL%', 'capacity_tons', $capacityCondition).
                    $priceCondition."
                    ORDER BY price_per_day ASC";
        } else {
            continue;
        }

        $res = $conn->query($sql);
        if ($res && $res->num_rows > 0) {
            while ($row = $res->fetch_assoc()) {
                $recommendations[] = $row;
            }
        }
    }
}

// Limit total recommendations to maximum 4 items with smart selection
if (count($recommendations) > 4) {
    // Group by vehicle type first
    $grouped = [];
    foreach ($recommendations as $rec) {
        $type = $rec['vehicle_type'];
        if (!isset($grouped[$type])) {
            $grouped[$type] = [];
        }
        $grouped[$type][] = $rec;
    }

    // Sort each group by price
    foreach ($grouped as $type => $vehicles) {
        usort($vehicles, function($a, $b) {
            return $a['price'] <=> $b['price'];
        });
        $grouped[$type] = $vehicles;
    }

    // Smart selection: take up to 2 from each type, prioritizing cheaper ones
    $smartRecommendations = [];
    $types = array_keys($grouped);

    // First pass: take 1 from each type
    foreach ($types as $type) {
        if (count($grouped[$type]) > 0) {
            $smartRecommendations[] = array_shift($grouped[$type]);
        }
    }

    // Second pass: fill remaining slots with cheapest available
    $remainingNeeded = 4 - count($smartRecommendations);
    if ($remainingNeeded > 0) {
        $allRemaining = [];
        foreach ($grouped as $type => $vehicles) {
            $allRemaining = array_merge($allRemaining, $vehicles);
        }

        // Sort remaining by price
        usort($allRemaining, function($a, $b) {
            return $a['price'] <=> $b['price'];
        });

        // Take the cheapest remaining vehicles
        $smartRecommendations = array_merge($smartRecommendations, array_slice($allRemaining, 0, $remainingNeeded));
    }

    $recommendations = array_slice($smartRecommendations, 0, 4);
} elseif (count($recommendations) > 1) {
    // Even if we have 4 or fewer, sort by price for consistency
    usort($recommendations, function($a, $b) {
        return $a['price'] <=> $b['price'];
    });
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Smart Recommendations - ZHOOMiGO</title>
    <style>
        body { font-family: Arial; background:linear-gradient(135deg,#0f172a,#1e293b); margin:0; padding:0; color:#0f172a;}
        .hero {
            background: radial-gradient(circle at top left,#38bdf8,#0ea5e9 30%,#0f172a 70%);
            color:#fff;
            padding:30px 0 40px;
        }
        .wrapper { width:90%; max-width:1100px; margin:0 auto 30px; }
        .card {
            background:#fff;
            border-radius:10px;
            padding:15px;
            box-shadow:0 2px 8px rgba(0,0,0,0.1);
            margin-bottom:20px;
        }
        label { display:block; margin-bottom:4px; font-weight:bold; font-size:13px; }
        .btn {
            display:inline-block;
            padding:8px 16px;
            background:#1c3655;
            color:#fff;
            text-decoration:none;
            border-radius:4px;
            border:none;
            cursor:pointer;
            font-size:13px;
        }
        .btn.secondary { background:#6c757d; margin-right:8px; }
        .filters {
            display:grid;
            grid-template-columns: repeat(auto-fit,minmax(200px,1fr));
            gap:12px;
            margin-top:10px;
        }
        .chip-group label{
            font-weight:normal;
            display:inline-flex;
            align-items:center;
            background:#f3f4f6;
            border-radius:999px;
            padding:5px 10px;
            margin:3px 5px 0 0;
            font-size:12px;
            cursor:pointer;
        }
        .chip-group input[type="checkbox"]{
            margin-right:4px;
        }
        .field-input{
            width:100%;
            padding:6px;
            border-radius:4px;
            border:1px solid #cbd5f5;
            box-sizing:border-box;
            font-size:13px;
        }
        .grid {
            display:flex;
            flex-wrap:nowrap;           /* single horizontal line */
            gap:20px;
            margin-top:10px;
            overflow-x:auto;            /* allow horizontal scroll if many cards */
            padding-bottom:10px;
        }
        .veh-card {
            flex:0 0 260px;             /* fixed width cards in the horizontal row */
            background:#fff;
            border-radius:10px;
            overflow:hidden;
            box-shadow:0 2px 8px rgba(0,0,0,0.1);
            display:flex;
            flex-direction:column;
        }
        .veh-card img {
            width:100%; height:180px; object-fit:cover;
        }
        .veh-body { padding:12px 14px; }
        .veh-type { font-size:12px; color:#666; text-transform:uppercase; }
        .veh-name { font-weight:bold; margin:4px 0; }
        .veh-price { color:#1c3655; font-weight:bold; margin-top:6px; }
        .veh-cap { font-size:13px; color:#555; }
        .veh-footer { padding:10px 14px 14px; }
        .veh-footer a.btn { width:100%; text-align:center; }
        @media (max-width:768px){
            .veh-card { flex:1 1 100%; }
        }
    </style>
</head>
<body>
<?php include "headerin.php"; ?>

<div class="hero">
    <div class="wrapper">
        <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:16px;">
            <div>
                <h1 style="margin:0 0 8px;font-size:28px;">Smart Vehicle Recommendations</h1>
                <p style="margin:0;max-width:480px;font-size:14px;">
                    Tell us what you’re planning and we’ll pick the best cars, bikes, buses, boats or trucks for your trip and budget.
                </p>
            </div>
            <!-- <a href="dashboard.php" class="btn secondary" style="align-self:center;">Back to Dashboard</a> -->
        </div>
    </div>
</div>

<div class="wrapper" style="margin-top:-40px;">
    <div class="card">
        <form method="get">
            <label>I need a vehicle for</label>
            <div class="chip-group">
                <label><input type="checkbox" name="needs[]" value="city_commute" <?php echo in_array('city_commute',$needs) ? 'checked' : ''; ?>>Daily commute</label>
                <label><input type="checkbox" name="needs[]" value="long_trip" <?php echo in_array('long_trip',$needs) ? 'checked' : ''; ?>>Long trip</label>
                <label><input type="checkbox" name="needs[]" value="group_travel" <?php echo in_array('group_travel',$needs) ? 'checked' : ''; ?>>Group travel</label>
                <label><input type="checkbox" name="needs[]" value="goods" <?php echo in_array('goods',$needs) ? 'checked' : ''; ?>>Cargo transport</label>
            </div>

            <div class="filters">
                <div>
                    <label>Max budget per day (₹)</label>
                    <input type="number" name="max_price" class="field-input" min="0" step="0.01"
                           value="<?php echo isset($_GET['max_price']) ? htmlspecialchars($_GET['max_price']) : ''; ?>" placeholder="e.g., 5000">
                </div>
                <div>
                    <label>Minimum capacity</label>
                    <input type="number" name="min_capacity" class="field-input" min="1"
                           value="<?php echo isset($_GET['min_capacity']) ? htmlspecialchars($_GET['min_capacity']) : ''; ?>" placeholder="e.g., 2">
                </div>
            </div>

            <div style="margin-top:16px;text-align:right;">
                <button type="submit" class="btn">Show Recommendations</button>
            </div>
        </form>
    </div>

    <?php if (!empty($_GET)): ?>
        <div class="card">
            <h3>Recommended for you</h3>
            <?php if (empty($selectedTypes) && !empty($needs)): ?>
                <p>No single type of vehicle can satisfy all selected needs together. Try unselecting one or two options.</p>
            <?php elseif (empty($recommendations)): ?>
                <p>No vehicles match this requirement right now. Please try another option.</p>
            <?php else: ?>
                <p style="font-size: 14px; color: #666; margin-bottom: 15px;">
                    <?php
                    $totalAvailable = 0;
                    // Count total available vehicles across all types
                    foreach ($selectedTypes as $type) {
                        if ($type === 'cars') {
                            $countSql = "SELECT COUNT(*) as cnt FROM cars WHERE availability='Available'";
                        } elseif ($type === 'bikes') {
                            $countSql = "SELECT COUNT(*) as cnt FROM bikes WHERE availability='Available'";
                        } elseif ($type === 'boats') {
                            $countSql = "SELECT COUNT(*) as cnt FROM boats WHERE availability='Available'";
                        } elseif ($type === 'bus') {
                            $countSql = "SELECT COUNT(*) as cnt FROM bus WHERE availability='Available'";
                        } elseif ($type === 'trucks') {
                            $countSql = "SELECT COUNT(*) as cnt FROM trucks WHERE availability='Available'";
                        }
                        if (isset($countSql)) {
                            $countRes = $conn->query($countSql);
                            if ($countRes) {
                                $countRow = $countRes->fetch_assoc();
                                $totalAvailable += $countRow['cnt'];
                            }
                        }
                    }
                    ?>
                    Showing <?php echo count($recommendations); ?> recommendation<?php echo count($recommendations) > 1 ? 's' : ''; ?>
                    <?php if ($totalAvailable > 4): ?>
                        (limited to 4 best matches, sorted by price)
                    <?php else: ?>
                        (sorted by price)
                    <?php endif; ?>
                </p>
                <div class="grid">
                    <?php foreach ($recommendations as $veh): ?>
                        <?php
                        $type = $veh['vehicle_type'];
                        // Image and booking link based on type
                        if ($type === 'Truck') {
                            $imgPath = 'uploads/' . $veh['image'];
                            $bookUrl = 'book_truck.php?id=' . $veh['id'];
                        } elseif ($type === 'Car') {
                            $imgPath = 'img/' . $veh['image'];
                            $bookUrl = 'book_car.php?car_id=' . $veh['id'];
                        } elseif ($type === 'Bike') {
                            $imgPath = 'img/' . $veh['image'];
                            $bookUrl = 'book_bike.php?bike_id=' . $veh['id'];
                        } elseif ($type === 'Boat') {
                            $imgPath = 'img/' . $veh['image'];
                            $bookUrl = 'book_boat.php?boat_id=' . $veh['id'];
                        } else { // Bus
                            $imgPath = 'img/' . $veh['image'];
                            $bookUrl = 'book_bus.php?bus_id=' . $veh['id'];
                        }
                        ?>
                        <div class="veh-card">
                            <img src="<?php echo htmlspecialchars($imgPath); ?>" alt="">
                            <div class="veh-body">
                                <div class="veh-type"><?php echo htmlspecialchars($veh['vehicle_type']); ?></div>
                                <div class="veh-name"><?php echo htmlspecialchars($veh['name']); ?></div>
                                <div class="veh-cap">
                                    <?php if ($type === 'Bike'): ?>
                                        Engine: <?php echo htmlspecialchars($veh['capacity']); ?> CC
                                    <?php elseif ($type === 'Truck'): ?>
                                        Capacity: <?php echo htmlspecialchars($veh['capacity']); ?> Tons
                                    <?php else: ?>
                                        Capacity: <?php echo htmlspecialchars($veh['capacity']); ?>
                                    <?php endif; ?>
                                </div>
                                <div class="veh-price">₹<?php echo htmlspecialchars($veh['price']); ?> / day</div>
                            </div>
                            <div class="veh-footer">
                                <a href="<?php echo htmlspecialchars($bookUrl); ?>" class="btn">Book Now</a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>

<?php include "footerin.php"; ?>
</body>
</html>

