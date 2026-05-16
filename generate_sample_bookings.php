<?php
/**
 * Generate Sample Booking Data for ML Model Training
 * Creates realistic booking data to train the fraud detection model
 * Database uses separate tables: cars, bikes, bus, trucks, boats
 */

include 'includes/config.php';

if (!$conn) {
    echo "❌ Database connection failed\n";
    exit(1);
}

// Check current booking count
$count_query = "SELECT COUNT(*) as count FROM bookings";
$result = $conn->query($count_query);
$current_count = $result->fetch_assoc()['count'];

if ($current_count > 30) {
    echo "✅ Sufficient booking data exists ($current_count bookings). Ready for training.\n";
    exit(0);
}

// Get users
$users_result = $conn->query("SELECT user_id FROM users LIMIT 50");
$user_ids = [];
while ($row = $users_result->fetch_assoc()) {
    $user_ids[] = $row['user_id'];
}

if (empty($user_ids)) {
    echo "❌ No users in database. Create users first.\n";
    exit(1);
}

// Vehicle type configuration matching database schema
$vehicle_config = [
    'car' => ['table' => 'cars', 'id_col' => 'car_id', 'base_price' => 2000],
    'bike' => ['table' => 'bikes', 'id_col' => 'bike_id', 'base_price' => 600],
    'bus' => ['table' => 'bus', 'id_col' => 'bus_id', 'base_price' => 12000],
    'truck' => ['table' => 'trucks', 'id_col' => 'truck_id', 'base_price' => 5000],
    'boat' => ['table' => 'boats', 'id_col' => 'boat_id', 'base_price' => 4000],
];

$statuses = ['Pending', 'Confirmed', 'Completed', 'Cancelled'];
$target_bookings = 40;
$bookings_to_add = $target_bookings - $current_count;
$added = 0;

for ($i = 0; $i < $bookings_to_add; $i++) {
    // Random User
    $user_id = (rand(0, 100) > 30) ? $user_ids[array_rand($user_ids)] : 'NULL';
    
    // Random vehicle type
    $type_key = array_rand($vehicle_config);
    $vehicle_type = $type_key;
    $table = $vehicle_config[$type_key]['table'];
    $id_col = $vehicle_config[$type_key]['id_col'];
    $base_price = $vehicle_config[$type_key]['base_price'];
    
    // Get a random vehicle ID from that table
    $vehicle_result = $conn->query("SELECT $id_col FROM $table ORDER BY RAND() LIMIT 1");
    if (!$vehicle_result || $vehicle_result->num_rows == 0) {
        // Create a sample vehicle if none exist
        $name_col = str_replace('_id', '_name', $id_col);
        $conn->query("INSERT INTO $table ($name_col, price_per_day) VALUES ('Sample $vehicle_type', $base_price)");
        $vehicle_result = $conn->query("SELECT $id_col as vehicle_id FROM $table ORDER BY $id_col DESC LIMIT 1");
    }
    
    $vehicle_row = $vehicle_result->fetch_assoc();
    $vehicle_id = $vehicle_row[$id_col] ?? $vehicle_row['vehicle_id'] ?? 1;
    
    // Random dates
    $days_ago = rand(5, 150);
    $duration = rand(1, 60);
    $start_date = date('Y-m-d', strtotime("-$days_ago days"));
    $end_date = date('Y-m-d', strtotime("+$duration days", strtotime($start_date)));
    
    // Calculate price
    $total_price = $base_price * $duration * (0.7 + (rand(0, 300) / 100));
    
    // 15% unusual amounts (fraud indicator)
    if (rand(0, 100) < 15) {
        $total_price *= rand(2, 5);
    }
    
    // Random status
    $status = $statuses[array_rand($statuses)];
    
    // Insert booking
    if ($user_id === 'NULL') {
        $insert = $conn->query("INSERT INTO bookings 
            (user_id, vehicle_type, vehicle_id, start_date, end_date, total_price, status)
            VALUES (NULL, '$vehicle_type', $vehicle_id, '$start_date', '$end_date', $total_price, '$status')");
    } else {
        $insert = $conn->query("INSERT INTO bookings 
            (user_id, vehicle_type, vehicle_id, start_date, end_date, total_price, status)
            VALUES ($user_id, '$vehicle_type', $vehicle_id, '$start_date', '$end_date', $total_price, '$status')");
    }
    
    if ($insert) {
        $added++;
    }
}

// Final count
$final_result = $conn->query("SELECT COUNT(*) as count FROM bookings");
$final_count = $final_result->fetch_assoc()['count'];

echo "✅ Generated $added sample bookings\n";
echo "📊 Total bookings in database: $final_count\n";
echo "🚀 Ready for ML model training!\n";
echo "   Go to Admin > Fraud Detection > Click 'Retrain ML Model'\n";
?>

