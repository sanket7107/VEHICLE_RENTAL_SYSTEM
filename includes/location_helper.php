<?php
/**
 * Get vehicles filtered by location (hub)
 * Usage: $vehicles = getVehiclesByLocation($conn, 'cars', 'Mumbai');
 */

function getVehiclesByLocation($conn, $vehicle_type, $hub_location = null) {
    $table_map = [
        'car' => 'cars',
        'bike' => 'bikes',
        'truck' => 'trucks',
        'bus' => 'bus',
        'boat' => 'boats'
    ];
    
    $table = $table_map[$vehicle_type] ?? $vehicle_type;
    
    if (!$hub_location) {
        // Get all vehicles if no location specified
        $query = "SELECT * FROM $table WHERE status = 'Available' ORDER BY price_per_day";
        return $conn->query($query);
    }
    
    // Validate hub exists
    $hub_stmt = $conn->prepare("SELECT hub_id FROM hubs WHERE hub_name = ? AND is_active = 1");
    $hub_stmt->bind_param("s", $hub_location);
    $hub_stmt->execute();
    $hub_result = $hub_stmt->get_result();
    
    if ($hub_result->num_rows === 0) {
        // Hub not found, return empty result
        return $conn->query("SELECT * FROM $table WHERE 1=0");
    }
    
    $hub_stmt->close();
    
    // Get vehicles filtered by hub location
    $query = "SELECT * FROM $table WHERE hub_location = ? OR hub_location IS NULL OR hub_location = '' ORDER BY price_per_day";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("s", $hub_location);
    $stmt->execute();
    
    return $stmt->get_result();
}

/**
 * Get nearby hubs based on current hub
 * Returns array of nearby hubs
 */
function getNearbyHubs($conn, $current_hub, $limit = 5) {
    $query = "SELECT hub_name, region, hub_id FROM hubs WHERE hub_name != ? AND is_active = 1 LIMIT ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("si", $current_hub, $limit);
    $stmt->execute();
    
    $result = $stmt->get_result();
    $nearby = [];
    
    while ($row = $result->fetch_assoc()) {
        $nearby[] = $row;
    }
    
    $stmt->close();
    return $nearby;
}

/**
 * Update bookings table to store location info
 * Call this once to alter the table if needed
 */
function addLocationToBookings($conn) {
    // Check if column exists
    $check_query = "SHOW COLUMNS FROM bookings WHERE Field = 'pickup_location'";
    $result = $conn->query($check_query);
    
    if ($result && $result->num_rows === 0) {
        // Column doesn't exist, add it
        $alter_query = "ALTER TABLE bookings ADD COLUMN pickup_location VARCHAR(100), ADD COLUMN dropoff_location VARCHAR(100), ADD COLUMN user_location VARCHAR(100)";
        return $conn->query($alter_query);
    }
    
    return true;
}

// Auto-call to ensure columns exist
addLocationToBookings($conn);
