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
    <title>Settings - Provider | ZHOOMiGO</title>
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
        .card{background:#fff;border-radius:10px;padding:20px;box-shadow:0 4px 10px rgba(15,23,42,0.06);max-width:640px;margin:0 auto;}
        .card h2{margin:0 0 10px;font-size:18px;}
        .setting-row{display:flex;justify-content:space-between;align-items:center;margin-top:14px;padding:10px 0;border-bottom:1px solid #edf1f5;}
        .setting-row:last-child{border-bottom:none;}
        .setting-label{font-weight:600;font-size:14px;}
        .setting-desc{font-size:12px;color:#6b7280;}
        .toggle{position:relative;width:42px;height:22px;border-radius:999px;background:#e5e7eb;cursor:pointer;flex-shrink:0;}
        .toggle::after{content:'';position:absolute;width:18px;height:18px;border-radius:50%;background:#fff;top:2px;left:2px;transition:all .2s;}
        .toggle.on{background:#22c55e;}
        .toggle.on::after{left:22px;}
        .muted{font-size:12px;color:#6b7280;margin-top:10px;}
    </style>
    <script>
        function toggleSetting(el){
            el.classList.toggle('on');
        }
    </script>
</head>
<body>
<div class="topbar">
    <div><strong>Provider Panel</strong> – Settings</div>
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
            <h2>Notification & Account Settings</h2>
            <div class="setting-row">
                <div>
                    <div class="setting-label">Email notifications</div>
                    <div class="setting-desc">Receive emails when your vehicle requests are approved or rejected.</div>
                </div>
                <div class="toggle on" onclick="toggleSetting(this)"></div>
            </div>
            <div class="setting-row">
                <div>
                    <div class="setting-label">Dashboard tips</div>
                    <div class="setting-desc">Show helpful tips about how to use the provider dashboard.</div>
                </div>
                <div class="toggle on" onclick="toggleSetting(this)"></div>
            </div>
            <div class="setting-row">
                <div>
                    <div class="setting-label">Marketing updates</div>
                    <div class="setting-desc">Allow ZHOOMiGO to send you news and offers.</div>
                </div>
                <div class="toggle" onclick="toggleSetting(this)"></div>
            </div>
            <p class="muted">Note: These settings are currently stored in your session only. They don’t affect real emails yet, but they prepare the UI for future expansion.</p>
        </div>
    </main>
</div>
</body>
</html>

