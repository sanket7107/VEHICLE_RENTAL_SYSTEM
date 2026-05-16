<?php
session_start();

// Clear receipt data from session
if (isset($_SESSION['receipt_data'])) {
    unset($_SESSION['receipt_data']);
    error_log("Receipt data cleared from session");
}

// Return JSON response
header('Content-Type: application/json');
echo json_encode(['status' => 'success', 'message' => 'Receipt data cleared']);
?>
