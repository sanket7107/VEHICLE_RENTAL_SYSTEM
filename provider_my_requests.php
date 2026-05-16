<?php
session_start();
if (!isset($_SESSION['provider_id'])) {
    header("Location: provider_login.php");
    exit();
}
include 'db.php';

$providerId = (int)$_SESSION['provider_id'];

// Ensure provider_vehicle_requests exists (same as dashboard)
$conn->query("CREATE TABLE IF NOT EXISTS provider_vehicle_requests (
    id INT AUTO_INCREMENT PRIMARY KEY,
    provider_id INT NOT NULL,
    vehicle_type VARCHAR(50) NOT NULL,
    vehicle_name VARCHAR(100) NOT NULL,
    vehicle_number VARCHAR(50) NOT NULL,
    rc_doc VARCHAR(255),
    insurance_doc VARCHAR(255),
    pollution_doc VARCHAR(255),
    status VARCHAR(20) DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

$requests = [];
$sql = "SELECT vehicle_type, vehicle_name, vehicle_number,
               COALESCE(created_at, NOW()) AS requested_on,
               COALESCE(status,'Pending') AS status
        FROM provider_vehicle_requests
        WHERE provider_id = ?
        ORDER BY requested_on DESC";
$stmt = mysqli_prepare($conn, $sql);
if ($stmt) {
    mysqli_stmt_bind_param($stmt, "i", $providerId);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    while ($row = mysqli_fetch_assoc($res)) {
        $requests[] = $row;
    }
    mysqli_stmt_close($stmt);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>My Requests - Provider | ZHOOMiGO</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <style>
        body{font-family:Arial, sans-serif;background:#f5f7fa;margin:0;}
        .topbar{background:#1f3b5b;color:#fff;padding:12px 20px;display:flex;justify-content:space-between;align-items:center;}
        .topbar a{color:#fff;text-decoration:none;margin-left:12px;}
        .layout{display:flex;min-height:calc(100vh - 60px);}
        .sidebar{width:240px;background:#fff;border-right:1px solid #e6e9ef;padding:20px;}
        .sidebar h4{margin:0 0 12px;font-size:12px;color:#6c757d;text-transform:uppercase;}
        .sidebar nav a{display:block;padding:8px 10px;border-radius:6px;color:#222;text-decoration:none;font-size:14px;margin-bottom:4px;}
        .sidebar nav a:hover{background:#f0f6ff;color:#1f3b5b;}
        .content{flex:1;padding:24px;}
        .card{background:#fff;border-radius:10px;padding:20px;box-shadow:0 4px 10px rgba(15,23,42,0.06);}
        .card h2{margin:0 0 10px;font-size:18px;}
        .muted{color:#6c757d;font-size:13px;}
        table{width:100%;border-collapse:collapse;margin-top:15px;}
        th,td{padding:10px;border-bottom:1px solid #edf1f5;font-size:14px;text-align:left;}
        th{background:#f8f9fb;font-size:13px;color:#6c757d;text-transform:uppercase;}
        .badge{display:inline-block;padding:4px 10px;border-radius:999px;font-size:12px;font-weight:600;border:1px solid;}
        .badge.approved{background:#e9f7ef;color:#28a745;border-color:#cdeed8;}
        .badge.pending{background:#fff4e6;color:#fd7e14;border-color:#fde2c7;}
        .badge.rejected{background:#fdecea;color:#dc3545;border-color:#f5c6cb;}
        .text-center{text-align:center;}
    </style>
</head>
<body>
<div class="topbar">
    <div><strong>Provider Panel</strong> – My Requests</div>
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
            <h2>My Vehicle Requests</h2>
            <div class="muted">All vehicles you have submitted for approval.</div>
            <table>
                <tr>
                    <th>Vehicle Type</th>
                    <th>Vehicle Name</th>
                    <th>Number</th>
                    <th>Requested On</th>
                    <th>Status</th>
                </tr>
                <?php if (empty($requests)): ?>
                    <tr>
                        <td colspan="5" class="text-center" style="padding:25px;color:#6c757d;">
                            No requests yet. <a href="provider_request_vehicle.php">Request a vehicle →</a>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($requests as $r): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($r['vehicle_type']); ?></td>
                            <td><?php echo htmlspecialchars($r['vehicle_name']); ?></td>
                            <td><?php echo htmlspecialchars($r['vehicle_number']); ?></td>
                            <td><?php echo htmlspecialchars($r['requested_on']); ?></td>
                            <td>
                                <?php $s = strtolower($r['status']); ?>
                                <?php if ($s === 'approved'): ?>
                                    <span class="badge approved">Approved</span>
                                <?php elseif ($s === 'pending'): ?>
                                    <span class="badge pending">Pending</span>
                                <?php else: ?>
                                    <span class="badge rejected">Rejected</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </table>
        </div>
    </main>
</div>
</body>
</html>

