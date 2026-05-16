<?php
session_start();
if (!isset($_SESSION['provider_id'])) {
    header("Location: provider_login.php");
    exit();
}
include 'db.php';

$providerId = (int)$_SESSION['provider_id'];
$message = '';
$error   = '';

// Load current data
$stmt = mysqli_prepare($conn, "SELECT username, email FROM providers WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $providerId);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
$provider = mysqli_fetch_assoc($res);
mysqli_stmt_close($stmt);

if (!$provider) {
    $error = 'Provider not found.';
}

// Handle update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $provider) {
    $username = trim($_POST['username'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if ($username === '' || $email === '') {
        $error = 'Username and Email are required.';
    } else {
        if ($password !== '') {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $upd = mysqli_prepare($conn, "UPDATE providers SET username=?, email=?, password=? WHERE id=?");
            mysqli_stmt_bind_param($upd, "sssi", $username, $email, $hash, $providerId);
        } else {
            $upd = mysqli_prepare($conn, "UPDATE providers SET username=?, email=? WHERE id=?");
            mysqli_stmt_bind_param($upd, "ssi", $username, $email, $providerId);
        }
        if (mysqli_stmt_execute($upd)) {
            $message = 'Profile updated successfully.';
            $_SESSION['provider_name'] = $username;
            $provider['username'] = $username;
            $provider['email']    = $email;
        } else {
            $error = 'Failed to update profile.';
        }
        mysqli_stmt_close($upd);
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Provider Profile | ZHOOMiGO</title>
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
        .card{background:#fff;border-radius:10px;padding:20px;box-shadow:0 4px 10px rgba(15,23,42,0.06);max-width:520px;margin:0 auto;}
        .card h2{margin:0 0 10px;font-size:18px;}
        label{display:block;margin-top:12px;font-weight:600;font-size:14px;}
        input{width:100%;padding:10px;border:1px solid #d1d5db;border-radius:6px;margin-top:4px;}
        .hint{font-size:12px;color:#6b7280;margin-top:4px;}
        .actions{margin-top:18px;text-align:right;}
        button{background:#1f3b5b;color:#fff;border:none;border-radius:6px;padding:9px 18px;font-size:14px;cursor:pointer;}
        .msg{margin-bottom:10px;padding:8px 10px;border-radius:6px;font-size:13px;}
        .msg.ok{background:#e9f7ef;color:#155724;}
        .msg.err{background:#fdecea;color:#b91c1c;}
    </style>
</head>
<body>
<div class="topbar">
    <div><strong>Provider Panel</strong> – Profile</div>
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
            <h2>Profile Details</h2>
            <?php if ($message): ?><div class="msg ok"><?php echo htmlspecialchars($message); ?></div><?php endif; ?>
            <?php if ($error): ?><div class="msg err"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>
            <?php if ($provider): ?>
            <form method="post">
                <label>Username</label>
                <input type="text" name="username" required value="<?php echo htmlspecialchars($provider['username']); ?>">

                <label>Email</label>
                <input type="email" name="email" required value="<?php echo htmlspecialchars($provider['email']); ?>">

                <label>New Password (optional)</label>
                <input type="password" name="password" placeholder="Leave blank to keep current password">
                <div class="hint">Only fill this if you want to change your password.</div>

                <div class="actions">
                    <button type="submit">Save Changes</button>
                </div>
            </form>
            <?php endif; ?>
        </div>
    </main>
</div>
</body>
</html>

