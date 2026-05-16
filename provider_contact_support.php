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

// Basic provider info for prefill
$stmt = mysqli_prepare($conn, "SELECT username, email FROM providers WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $providerId);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
$p = mysqli_fetch_assoc($res);
mysqli_stmt_close($stmt);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $subject = trim($_POST['subject'] ?? '');
    $body    = trim($_POST['body'] ?? '');
    if ($subject === '' || $body === '') {
        $error = 'Subject and message are required.';
    } else {
        // Reuse contact_messages table
        $firstname = $conn->real_escape_string($p['username'] ?? 'Provider');
        $lastname  = $conn->real_escape_string('(provider)');
        $country   = $conn->real_escape_string('N/A');
        $email     = $conn->real_escape_string($p['email'] ?? '');
        $contact   = $conn->real_escape_string('N/A');
        $subjectDb = $conn->real_escape_string('[PROVIDER] ' . $subject . ' - ' . $body);

        $sql = "INSERT INTO contact_messages (firstname, lastname, country, email, contact, subject)
                VALUES ('$firstname','$lastname','$country','$email','$contact','$subjectDb')";
        if ($conn->query($sql)) {
            $message = 'Your message has been sent to admin.';
        } else {
            $error = 'Failed to send message.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Contact Support - Provider | ZHOOMiGO</title>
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
        label{display:block;margin-top:12px;font-weight:600;font-size:14px;}
        input,textarea{width:100%;padding:10px;border:1px solid #d1d5db;border-radius:6px;margin-top:4px;font-family:Arial;}
        textarea{min-height:120px;resize:vertical;}
        .actions{text-align:right;margin-top:16px;}
        button{background:#1f3b5b;color:#fff;border:none;border-radius:6px;padding:9px 18px;font-size:14px;cursor:pointer;}
        .msg{margin-bottom:10px;padding:8px 10px;border-radius:6px;font-size:13px;}
        .msg.ok{background:#e9f7ef;color:#155724;}
        .msg.err{background:#fdecea;color:#b91c1c;}
    </style>
</head>
<body>
<div class="topbar">
    <div><strong>Provider Panel</strong> – Contact Support</div>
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
            <h2>Contact Admin Support</h2>
            <?php if ($message): ?><div class="msg ok"><?php echo htmlspecialchars($message); ?></div><?php endif; ?>
            <?php if ($error): ?><div class="msg err"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>
            <form method="post">
                <label>Subject</label>
                <input type="text" name="subject" required>

                <label>Message</label>
                <textarea name="body" required></textarea>

                <div class="actions">
                    <button type="submit">Send Message</button>
                </div>
            </form>
        </div>
    </main>
</div>
</body>
</html>

