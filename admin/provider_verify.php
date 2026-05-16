<?php
session_start();
include '../includes/config.php';

if (!isset($_SESSION['uname']) || !isset($_SESSION['pass'])) {
    header("location: ../login.php");
    exit();
}

if (!isset($_GET['id']) || !isset($_GET['action'])) {
    header("Location: provider_accounts.php");
    exit();
}

$id = (int)$_GET['id'];
$action = $_GET['action'];

if (!in_array($action, ['verify','reject'])) {
    header("Location: provider_accounts.php");
    exit();
}

$status = ($action === 'verify') ? 'verified' : 'rejected';

// When verifying, also set provider status to Active
if ($action === 'verify') {
    $stmt = $conn->prepare("UPDATE providers SET verification_status = ?, status = 'Active' WHERE id = ?");
    $stmt->bind_param('si', $status, $id);
} else {
    $stmt = $conn->prepare("UPDATE providers SET verification_status = ? WHERE id = ?");
    $stmt->bind_param('si', $status, $id);
}

if ($stmt->execute()) {
    $msg = ($action === 'verify') ? 'Provider verified successfully' : 'Provider rejected successfully';
    $stmt->close();
    header('Location: provider_accounts.php?message=' . urlencode($msg));
    exit();
} else {
    $stmt->close();
    header('Location: provider_accounts.php?message=' . urlencode('Error updating provider'));
    exit();
}
?>