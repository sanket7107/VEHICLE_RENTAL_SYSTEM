<?php
session_start();
include '../includes/config.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header("Location: ../Adminlogin.php");
    exit;
}

// Check if parameters are set
if (!isset($_GET['id']) || !isset($_GET['action'])) {
    header("Location: users.php");
    exit;
}

$user_id = (int)$_GET['id'];
$action = $_GET['action'];

if (!in_array($action, ['verify', 'reject'])) {
    header("Location: users.php");
    exit;
}

$status = ($action === 'verify') ? 'verified' : 'rejected';

$stmt = $conn->prepare("UPDATE users SET verification_status = ? WHERE user_id = ?");
$stmt->bind_param("si", $status, $user_id);

if ($stmt->execute()) {
    $message = ($action === 'verify') 
        ? "User verified successfully!" 
        : "User rejected successfully!";
    echo "<script>alert('$message'); window.location='users.php';</script>";
} else {
    echo "<script>alert('Error updating user status'); window.location='users.php';</script>";
}

$stmt->close();

