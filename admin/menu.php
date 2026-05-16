<?php
// Correct error reporting usage
error_reporting(E_NOTICE);
include_once __DIR__ . '/../includes/session_helper.php';
// require_admin_login will redirect if not logged in
require_admin_login();
?>

<!-- Top Bar -->
<div id="top">
    <h1><a href="#">ZOOMiGO</a></h1>
    <!-- Top navigation removed per admin preference -->
</div>

<!-- Horizontal Navigation -->
<nav class="admin-nav">
    <ul class="admin-menu">
        <li><a href="index.php">Dashboard</a></li>
        <li><a href="add_vehicles.php">Vehicle Management</a></li>
        <li><a href="client_requests.php">Hire Requests</a></li>
        <li><a href="provider_accounts.php">Provider Requests</a></li>
        <li><a href="messages.php">Messages</a></li>
        <li><a href="#">Services Control</a></li>
    </ul>
</nav>
