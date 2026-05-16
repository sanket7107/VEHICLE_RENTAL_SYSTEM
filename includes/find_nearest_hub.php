<?php
/**
 * Find nearest hub using GPS coordinates (Haversine formula)
 * Returns JSON response with nearest hub name and distance
 */

header('Content-Type: application/json');
include 'config.php';

$lat = isset($_GET['lat']) ? (float) $_GET['lat'] : null;
$lon = isset($_GET['lon']) ? (float) $_GET['lon'] : null;

if (!$lat || !$lon) {
    echo json_encode(['success' => false, 'message' => 'Invalid coordinates']);
    exit;
}

// Get all hubs from database
$hubs_result = $conn->query("SELECT hub_id, hub_name, latitude, longitude, region FROM hubs WHERE is_active = 1");
$hubs = [];

if ($hubs_result) {
    while ($hub = $hubs_result->fetch_assoc()) {
        $hubs[] = $hub;
    }
}

if (empty($hubs)) {
    echo json_encode(['success' => false, 'message' => 'No hubs available']);
    exit;
}

// Haversine formula to calculate distance between two coordinates
function haversine($lat1, $lon1, $lat2, $lon2) {
    $R = 6371; // Earth radius in kilometers
    $dLat = deg2rad($lat2 - $lat1);
    $dLon = deg2rad($lon2 - $lon1);
    
    $a = sin($dLat / 2) * sin($dLat / 2) +
         cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
         sin($dLon / 2) * sin($dLon / 2);
    
    $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
    $distance = $R * $c;
    
    return $distance;
}

// Find nearest hub
$nearest = null;
$min_distance = PHP_FLOAT_MAX;

foreach ($hubs as $hub) {
    $distance = haversine($lat, $lon, $hub['latitude'], $hub['longitude']);
    
    if ($distance < $min_distance) {
        $min_distance = $distance;
        $nearest = $hub;
    }
}

if ($nearest) {
    echo json_encode([
        'success' => true,
        'hub_name' => $nearest['hub_name'],
        'hub_id' => $nearest['hub_id'],
        'region' => $nearest['region'],
        'distance' => round($min_distance, 2),
        'latitude' => $nearest['latitude'],
        'longitude' => $nearest['longitude']
    ]);
} else {
    echo json_encode(['success' => false, 'message' => 'Could not find nearby hub']);
}

$conn->close();
