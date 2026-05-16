<?php
/**
 * Flask ML Service Startup Handler
 * Starts the fraud detection ML service in the background
 */

header('Content-Type: application/json');

// Get the path to the fraud_detection_ml directory
$ml_service_dir = __DIR__ . '/fraud_detection_ml';
$start_script = $ml_service_dir . '/start_service.bat';

// Check if running on Windows
if (strtoupper(substr(PHP_OS, 0, 3)) !== 'WIN') {
    http_response_code(400);
    echo json_encode([
        'status' => 'error',
        'message' => 'ML Service startup is only supported on Windows systems'
    ]);
    exit;
}

// Check if script exists
if (!file_exists($start_script)) {
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'message' => 'ML service startup script not found at: ' . $start_script
    ]);
    exit;
}

// Check if service is already running
$host = '127.0.0.1';
$port = 5001;

// Simple connection test
$connection = @fsockopen($host, $port, $errno, $errstr, 2);
if (is_resource($connection)) {
    fclose($connection);
    echo json_encode([
        'status' => 'success',
        'message' => 'ML service is already running on ' . $host . ':' . $port
    ]);
    exit;
}

// Try to start the service
try {
    // Use popen to start the batch file asynchronously
    $cmd = 'start "" "' . $start_script . '"';
    
    $process = popen($cmd, 'r');
    if ($process === false) {
        throw new Exception('Failed to start process');
    }
    pclose($process);
    
    // Wait a moment and check if service started
    sleep(3);
    
    $connection = @fsockopen($host, $port, $errno, $errstr, 2);
    if (is_resource($connection)) {
        fclose($connection);
        echo json_encode([
            'status' => 'success',
            'message' => 'ML service started successfully on ' . $host . ':' . $port
        ]);
        exit;
    } else {
        // Service started the process but may still be initializing
        echo json_encode([
            'status' => 'pending',
            'message' => 'ML service is starting... Please wait a moment and refresh the page'
        ]);
        exit;
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'message' => 'Error starting ML service: ' . $e->getMessage()
    ]);
    exit;
}
?>
