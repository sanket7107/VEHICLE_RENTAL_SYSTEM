<?php
/**
 * Set user location in session
 * Validates hub name against database
 */

session_start();
header('Content-Type: application/json');
include 'config.php';

if (!isset($_POST['hub'])) {
    echo json_encode(['success' => false, 'message' => 'No hub specified']);
    exit;
}

$hub_name = trim($_POST['hub']);

// Validate hub exists in database
$stmt = $conn->prepare("SELECT hub_id, hub_name, region FROM hubs WHERE hub_name = ? AND is_active = 1");
$stmt->bind_param("s", $hub_name);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    // Try case-insensitive match
    $stmt = $conn->prepare("SELECT hub_id, hub_name, region FROM hubs WHERE LOWER(hub_name) = LOWER(?) AND is_active = 1");
    $stmt->bind_param("s", $hub_name);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        echo json_encode(['success' => false, 'message' => 'Hub not found']);
        exit;
    }
}

$hub = $result->fetch_assoc();
$stmt->close();

// Store in session
$_SESSION['current_hub'] = $hub['hub_name'];
$_SESSION['current_hub_id'] = $hub['hub_id'];
$_SESSION['user_location'] = $hub['hub_name'];

echo json_encode([
    'success' => true,
    'hub_name' => $hub['hub_name'],
    'hub_id' => $hub['hub_id'],
    'region' => $hub['region']
]);

$conn->close();
