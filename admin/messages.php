<?php
session_start();
if (!isset($_SESSION['uname'])) {
    header("Location: ../adminlogin.php");
    exit();
}
include '../includes/config.php';

// Ensure user_messages table exists (for system notifications)
$conn->query("CREATE TABLE IF NOT EXISTS user_messages (
    message_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    booking_id INT NULL,
    message TEXT NOT NULL,
    message_type VARCHAR(50) DEFAULT 'notification',
    is_read TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

// Contact messages (from contact form)
$contactSql = "SELECT * FROM contact_messages ORDER BY created_at DESC";
$contactRes = $conn->query($contactSql);

// System notifications to users (booking confirmations etc.)
$userMsgSql = "SELECT m.*, u.full_name, u.email 
               FROM user_messages m
               LEFT JOIN users u ON m.user_id = u.user_id
               ORDER BY m.created_at DESC";
$userMsgRes = $conn->query($userMsgSql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Messages | ZHOOMiGO Admin</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<style>
body{
    margin:0;
    font-family: Arial, sans-serif;
    background:#f4f6f9;
}
.topbar{
    background:#1c3655;
    padding:15px 30px;
    display:flex;
    justify-content:space-between;
    align-items:center;
    color:#fff;
}
.topbar h2{ margin:0; }
.topbar a{
    color:#fff;
    text-decoration:none;
    margin-left:20px;
}
.container{
    display:flex;
}
.sidebar{
    width:230px;
    background:#223d5a;
    min-height:100vh;
    color:#fff;
}
.sidebar h3{
    text-align:center;
    padding:20px;
    margin:0;
    background:#1c3655;
}
.sidebar a{
    display:block;
    padding:15px 20px;
    color:#fff;
    text-decoration:none;
    border-bottom:1px solid rgba(255,255,255,0.1);
}
.sidebar a:hover{
    background:#1c3655;
}
.main{
    flex:1;
    padding:30px;
}
.card{
    background:#fff;
    border-radius:8px;
    padding:20px;
    margin-bottom:20px;
    box-shadow:0 2px 6px rgba(0,0,0,0.1);
}
.card h3{
    margin-top:0;
    color:#1c3655;
    border-bottom:2px solid #1c3655;
    padding-bottom:8px;
}
table{
    width:100%;
    border-collapse:collapse;
    margin-top:10px;
}
th,td{
    padding:10px;
    border-bottom:1px solid #eee;
    font-size:14px;
}
th{
    background:#f0f2f5;
    text-align:left;
}
.tag{
    display:inline-block;
    padding:4px 10px;
    border-radius:12px;
    font-size:11px;
    font-weight:bold;
}
.tag-contact{
    background:#e3f2fd;
    color:#1565c0;
}
.tag-system{
    background:#ede7f6;
    color:#5e35b1;
}
.status-new{
    color:#28a745;
    font-weight:bold;
}
.small{
    font-size:12px;
    color:#777;
}
</style>
</head>
<body>

<div class="topbar">
    <h2>ZHOOMiGO Admin Panel</h2>
    <div>
        <a href="index.php">Dashboard</a>
        <a href="logout.php">Logout</a>
    </div>
</div>

<div class="container">
<div class="sidebar">
    <h3>ADMIN MENU</h3>
    <a href="index.php">Dashboard</a>
    <a href="users.php">Users</a>
    <a href="vehicles.php">Vehicles</a>
    <a href="bookings.php">Bookings</a>
    <a href="demand_forecasting.php">Demand Forecasting</a>
    <a href="fraud_detection.php">Fraud Detection</a>
    <a href="reports.php">Reports</a>
    <a href="messages.php">Messages</a>
</div>

<div class="main">
    <div class="card">
        <h3>📥 Contact Messages (Website)</h3>
        <table>
            <tr>
                <th>#</th>
                <th>From</th>
                <th>Email</th>
                <th>Subject</th>
                <th>Received At</th>
            </tr>
            <?php
            $i = 1;
            if ($contactRes && $contactRes->num_rows > 0):
                while ($row = $contactRes->fetch_assoc()):
                    $name = trim($row['firstname'].' '.$row['lastname']);
            ?>
            <tr>
                <td><?php echo $i++; ?></td>
                <td><?php echo htmlspecialchars($name); ?></td>
                <td class="small"><?php echo htmlspecialchars($row['email']); ?></td>
                <td><?php echo htmlspecialchars($row['subject']); ?></td>
                <td class="small"><?php echo htmlspecialchars($row['created_at']); ?></td>
            </tr>
            <?php
                endwhile;
            else:
            ?>
            <tr><td colspan="5" class="small">No contact messages yet.</td></tr>
            <?php endif; ?>
        </table>
    </div>

    <div class="card">
        <h3>🔔 System Notifications Sent to Users</h3>
        <table>
            <tr>
                <th>#</th>
                <th>User</th>
                <th>Email</th>
                <th>Type</th>
                <th>Message</th>
                <th>Created</th>
            </tr>
            <?php
            $j = 1;
            if ($userMsgRes && $userMsgRes->num_rows > 0):
                while ($row = $userMsgRes->fetch_assoc()):
            ?>
            <tr>
                <td><?php echo $j++; ?></td>
                <td><?php echo htmlspecialchars($row['full_name'] ?? 'User #'.$row['user_id']); ?></td>
                <td class="small"><?php echo htmlspecialchars($row['email'] ?? ''); ?></td>
                <td>
                    <span class="tag <?php echo $row['message_type']=='booking_confirmation'?'tag-system':'tag-contact'; ?>">
                        <?php echo htmlspecialchars(str_replace('_',' ', $row['message_type'])); ?>
                    </span>
                </td>
                <td class="small"><?php echo nl2br(htmlspecialchars($row['message'])); ?></td>
                <td class="small"><?php echo htmlspecialchars($row['created_at']); ?></td>
            </tr>
            <?php
                endwhile;
            else:
            ?>
            <tr><td colspan="6" class="small">No system notifications sent yet.</td></tr>
            <?php endif; ?>
        </table>
    </div>
</div>
</div>

</body>
</html>

