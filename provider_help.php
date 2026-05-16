<?php
session_start();
if (!isset($_SESSION['provider_id'])) {
    header("Location: provider_login.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Help Center - Provider | ZHOOMiGO</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <style>
        body{font-family:Arial,sans-serif;background:#f5f7fa;margin:0;}
        .topbar{background:#1f3b5b;color:#fff;padding:12px 20px;display:flex;justify-content:space-between;align-items:center;}
        .topbar a{color:#fff;text-decoration:none;margin-left:12px;}
        .layout{display:flex;min-height:calc(100vh - 60px);}
        .sidebar{width:240px;background:#fff;border-right:1px solid #e6e9ef;padding:20px;}
        .sidebar h4{margin:0 0 12px;font-size:12px;color:#6c757d;text-transform:uppercase;}
        .sidebar nav a{display:block;padding:8px 10px;border-radius:6px;color:#222;text-decoration:none;font-size:14px;margin-bottom:4px;}
        .sidebar nav a:hover{background:#f0f6ff;color:#1f3b5b;}
        .content{flex:1;padding:24px;}
        .card{background:#fff;border-radius:10px;padding:20px;box-shadow:0 4px 10px rgba(15,23,42,0.06);max-width:800px;margin:0 auto;}
        .card h2{margin:0 0 10px;font-size:20px;}
        .faq-item{margin-top:16px;}
        .faq-q{font-weight:600;margin-bottom:4px;}
        .faq-a{font-size:14px;color:#4b5563;}
    </style>
</head>
<body>
<div class="topbar">
    <div><strong>Provider Panel</strong> – Help Center</div>
    <div>
        <a href="providerdashboard.php">Dashboard</a>
        <a href="provider_logout.php">Logout</a>
    </div>
</div>
<div class="layout">
    <aside class="sidebar">
        <h4>Menu</h4>
        <nav>
            <a href="providerdashboard.php">📊 Dashboard</a>
            <a href="provider_request_vehicle.php">➕ Request Vehicle</a>
            <a href="provider_my_requests.php">📋 My Requests</a>
            <a href="provider_profile.php">👤 Profile</a>
            <a href="provider_settings.php">⚙️ Settings</a>
        </nav>
        <hr style="border:none;border-top:1px solid #e6e9ef;margin:20px 0;">
        <h4>Support</h4>
        <nav>
            <a href="provider_help.php">❓ Help Center</a>
            <a href="provider_contact_support.php">📧 Contact Us</a>
        </nav>
    </aside>
    <main class="content">
        <div class="card">
            <h2>Help Center</h2>
            <p style="color:#6b7280;font-size:14px;">Quick answers for common provider questions.</p>

            <div class="faq-item">
                <div class="faq-q">How do I request a new vehicle to list on ZHOOMiGO?</div>
                <div class="faq-a">Go to <strong>Request Vehicle</strong>, fill in your vehicle details and upload RC, insurance and pollution documents. Your request will appear under <strong>My Requests</strong> and the admin will review it.</div>
            </div>

            <div class="faq-item">
                <div class="faq-q">Where can I see the status of my requests?</div>
                <div class="faq-a">Open <strong>My Requests</strong> to see each vehicle with its current status: Pending, Approved, or Rejected.</div>
            </div>

            <div class="faq-item">
                <div class="faq-q">How do I update my email or password?</div>
                <div class="faq-a">Use the <strong>Profile</strong> page to change your username, email, or set a new password.</div>
            </div>

            <div class="faq-item">
                <div class="faq-q">I have an issue with a booking or payment.</div>
                <div class="faq-a">Use the <strong>Contact Us</strong> page from the Support section to send details to the admin team. They will reply using your registered email.</div>
            </div>
        </div>
    </main>
</div>
</body>
</html>

