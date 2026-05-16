<?php
// ============================================
// PROVIDER DASHBOARD
// ============================================
// Prevent caching to avoid back-button access after logout
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");
header("Expires: 0");

session_start();

// ============ SESSION PROTECTION ============
if (!isset($_SESSION['provider_id']) || !isset($_SESSION['provider_name'])) {
    header("Location: provider_login.php");
    exit();
}

// ============ REAL DATA FROM DATABASE ============
include 'db.php';

// Ensure provider_vehicle_requests table exists (in case it's not created yet)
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

$providerId = (int)$_SESSION['provider_id'];

// Provider basic info
$provider = [
    "id"    => $providerId,
    "name"  => $_SESSION['provider_name'],
    "email" => "",
    "phone" => "",
    "status"=> "Active",
];

$stmt = mysqli_prepare($conn, "SELECT username, email FROM providers WHERE id = ?");
if ($stmt) {
    mysqli_stmt_bind_param($stmt, "i", $providerId);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    if ($row = mysqli_fetch_assoc($res)) {
        $provider['name']   = $row['username'] ?? $provider['name'];
        $provider['email']  = $row['email'] ?? "";
        // phone & status not stored in providers table yet; keep defaults
    }
    mysqli_stmt_close($stmt);
}

// Ensure provider_messages table exists and fetch latest messages for this provider
$conn->query("CREATE TABLE IF NOT EXISTS provider_messages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    provider_id INT NOT NULL,
    message TEXT NOT NULL,
    message_type VARCHAR(50) DEFAULT 'notification',
    is_read TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

$providerMessages = [];
$pm = mysqli_prepare($conn, "SELECT id, message, is_read, created_at FROM provider_messages WHERE provider_id = ? ORDER BY created_at DESC LIMIT 5");
if ($pm) {
    mysqli_stmt_bind_param($pm, "i", $providerId);
    mysqli_stmt_execute($pm);
    $res_pm = mysqli_stmt_get_result($pm);
    while ($row = mysqli_fetch_assoc($res_pm)) {
        $providerMessages[] = $row;
    }
    mysqli_stmt_close($pm);
}

// Stats about provider vehicle requests
$stats = [
    "total_requests"    => 0,
    "approved_requests" => 0,
    "pending_requests"  => 0,
];

$rq = mysqli_prepare($conn, "
    SELECT status, COUNT(*) AS c
    FROM provider_vehicle_requests
    WHERE provider_id = ?
    GROUP BY status
");
if ($rq) {
    mysqli_stmt_bind_param($rq, "i", $providerId);
    mysqli_stmt_execute($rq);
    $res = mysqli_stmt_get_result($rq);
    while ($row = mysqli_fetch_assoc($res)) {
        $status = strtolower($row['status'] ?? '');
        $count  = (int)$row['c'];
        $stats['total_requests'] += $count;
        if ($status === 'approved') {
            $stats['approved_requests'] += $count;
        } elseif ($status === 'pending' || $status === '' || $status === null) {
            $stats['pending_requests']  += $count;
        }
    }
    mysqli_stmt_close($rq);
}

// Detailed list of vehicle requests
$vehicleRequests = [];
$list = mysqli_prepare($conn, "
    SELECT vehicle_type, vehicle_name,
           COALESCE(created_at, NOW()) AS requested_on,
           COALESCE(status,'Pending') AS status
    FROM provider_vehicle_requests
    WHERE provider_id = ?
    ORDER BY requested_on DESC
");
if ($list) {
    mysqli_stmt_bind_param($list, "i", $providerId);
    mysqli_stmt_execute($list);
    $res = mysqli_stmt_get_result($list);
    while ($row = mysqli_fetch_assoc($res)) {
        $vehicleRequests[] = [
            "vehicle_type" => $row['vehicle_type'],
            "vehicle_name" => $row['vehicle_name'],
            "request_date" => $row['requested_on'],
            "status"       => $row['status'],
        ];
    }
    mysqli_stmt_close($list);
}

$message = "";
if (isset($_GET['approved'])) {
    $message = "✅ Your vehicle request has been approved by admin.";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <title>Provider Dashboard - ZHOOMiGO</title>
    <style>
        :root {
            --primary: #1f3b5b;
            --primary-light: #2a4f7a;
            --bg: #f5f7fa;
            --card: #ffffff;
            --text: #222;
            --text-muted: #6c757d;
            --border: #e6e9ef;
            --success: #28a745;
            --warning: #fd7e14;
            --danger: #dc3545;
            --shadow: 0 2px 8px rgba(0,0,0,0.08);
            --shadow-lg: 0 6px 18px rgba(36,59,85,0.06);
        }

        * { box-sizing: border-box; }
        html, body { margin: 0; padding: 0; height: 100%; }
        body {
            font-family: 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
            background: var(--bg);
            color: var(--text);
            line-height: 1.6;
        }

        .topbar {
            background: var(--primary);
            color: #fff;
            padding: 12px 20px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            box-shadow: var(--shadow);
            position: sticky;
            top: 0;
            z-index: 100;
        }

        .topbar .brand {
            display: flex;
            align-items: center;
            gap: 12px;
            font-weight: 700;
            font-size: 18px;
        }

        .topbar .brand img {
            height: 36px;
            width: auto;
        }

        .topbar .user {
            display: flex;
            align-items: center;
            gap: 16px;
            font-size: 14px;
        }

        .topbar .user strong {
            color: #fff;
        }

        .topbar .logout {
            color: #fff;
            text-decoration: none;
            padding: 6px 12px;
            background: rgba(255,255,255,0.2);
            border-radius: 4px;
            transition: background 0.3s ease;
        }

        .topbar .logout:hover {
            background: rgba(255,255,255,0.3);
        }

        .layout {
            display: flex;
            min-height: calc(100vh - 60px);
        }

        .sidebar {
            width: 240px;
            background: var(--card);
            border-right: 1px solid var(--border);
            padding: 20px;
            overflow-y: auto;
        }

        .sidebar h4 {
            margin: 0 0 12px;
            color: var(--text-muted);
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            font-weight: 600;
        }

        .sidebar nav a {
            display: block;
            padding: 10px 12px;
            border-radius: 6px;
            text-decoration: none;
            color: var(--text);
            transition: all 0.3s ease;
            margin-bottom: 4px;
            font-size: 14px;
        }

        .sidebar nav a:hover {
            background: #f0f6ff;
            color: var(--primary);
            padding-left: 16px;
        }

        .content {
            flex: 1;
            padding: 28px;
            overflow-y: auto;
            max-height: calc(100vh - 60px);
        }

        .card {
            background: var(--card);
            padding: 20px;
            border-radius: 10px;
            box-shadow: var(--shadow-lg);
            margin-bottom: 20px;
        }

        .card h3 {
            margin: 0 0 12px;
            font-size: 18px;
            font-weight: 600;
            color: var(--text);
        }

        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 16px;
        }

        .grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
            margin-bottom: 20px;
        }

        .profile-row {
            display: flex;
            gap: 18px;
            align-items: flex-start;
        }

        .avatar {
            width: 70px;
            height: 70px;
            border-radius: 12px;
            background: linear-gradient(135deg, var(--primary), var(--primary-light));
            display: flex;
            align-items: center;
            justify-content: center;
            color: #fff;
            font-weight: 700;
            font-size: 28px;
            flex-shrink: 0;
        }

        .profile-info > div {
            margin-bottom: 6px;
        }

        .profile-info .name {
            font-weight: 700;
            font-size: 16px;
            color: var(--text);
        }

        .profile-info .label {
            font-size: 13px;
            color: var(--text-muted);
        }

        .stats-group {
            display: flex;
            gap: 14px;
            margin-top: 12px;
        }

        .stat {
            flex: 1;
            padding: 14px;
            border-radius: 8px;
            background: linear-gradient(180deg, #fff, #fbfdff);
            border: 1px solid var(--border);
            text-align: center;
        }

        .stat .num {
            font-size: 24px;
            font-weight: 700;
            color: var(--primary);
            margin-bottom: 4px;
        }

        .stat .label {
            color: var(--text-muted);
            font-size: 12px;
            font-weight: 500;
        }

        .btn {
            display: inline-block;
            padding: 10px 16px;
            background: var(--primary);
            color: #fff;
            border-radius: 6px;
            text-decoration: none;
            font-weight: 500;
            font-size: 14px;
            transition: background 0.3s ease;
            border: none;
            cursor: pointer;
        }

        .btn:hover {
            background: var(--primary-light);
        }

        .table-wrapper {
            overflow-x: auto;
            margin-top: 12px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        table thead th {
            background: #f8faff;
            padding: 12px;
            text-align: left;
            border-bottom: 2px solid var(--border);
            font-weight: 600;
            font-size: 13px;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        table tbody tr {
            transition: background 0.2s ease;
        }

        table tbody tr:hover {
            background: #f8f9fa;
        }

        table tbody td {
            padding: 12px;
            border-bottom: 1px solid #f1f3f6;
            font-size: 14px;
        }

        .badge {
            display: inline-block;
            padding: 6px 12px;
            border-radius: 999px;
            font-weight: 600;
            font-size: 12px;
            border: 1px solid;
        }

        .badge.approved {
            background: #e9f7ef;
            color: var(--success);
            border-color: #cdeed8;
        }

        .badge.pending {
            background: #fff4e6;
            color: var(--warning);
            border-color: #fde2c7;
        }

        .badge.rejected {
            background: #fdecea;
            color: var(--danger);
            border-color: #f5c6cb;
        }

        .message-box {
            padding: 14px 16px;
            border-left: 4px solid var(--success);
            background: #e9f7ef;
            color: #155724;
            border-radius: 6px;
            margin-bottom: 20px;
            font-size: 14px;
        }

        .muted {
            color: var(--text-muted);
            font-size: 13px;
        }

        .text-center {
            text-align: center;
        }

        @media (max-width: 900px) {
            .sidebar {
                width: 200px;
                padding: 16px;
            }
            .content { padding: 20px; }
            .grid { grid-template-columns: 1fr; }
            .stats-group { flex-direction: column; }
        }

        @media (max-width: 768px) {
            .sidebar { display: none; }
            .layout { flex-direction: column; min-height: auto; }
            .content { max-height: none; padding: 16px; }
            .topbar { flex-direction: column; gap: 12px; align-items: flex-start; }
            .topbar .user { width: 100%; justify-content: space-between; }
            .profile-row { flex-direction: column; }
            .avatar { width: 60px; height: 60px; font-size: 24px; }
            table { font-size: 12px; }
            table th, table td { padding: 8px; }
        }

        @media (max-width: 480px) {
            .topbar .brand { font-size: 14px; }
            .topbar .brand img { height: 30px; }
            .content { padding: 12px; }
            .card { padding: 16px; }
            .stats-group { flex-direction: column; gap: 10px; }
            .stat { padding: 12px; }
        }
    </style>
</head>

<body>
    <div class="topbar">
        <div class="brand">
            <img src="img/logo.png" alt="ZHOOMiGO Logo">
            <span>ZHOOMiGO Provider</span>
        </div>
        <div class="user">
            <div>Welcome, <strong><?php echo htmlspecialchars($provider['name']); ?></strong></div>
            <a class="logout" href="provider_logout.php">Logout</a>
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

            <hr style="border: none; border-top: 1px solid var(--border); margin: 20px 0;">
            
            <h4>Support</h4>
            <nav>
                <a href="provider_help.php">❓ Help Center</a>
                <a href="provider_contact_support.php">📧 Contact Us</a>
            </nav>
        </aside>

        <main class="content">
            <?php if ($message): ?>
                <div class="message-box">
                    <?php echo htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>

            <div class="grid">
                <div class="card">
                    <h3>Provider Information</h3>
                    <div class="profile-row">
                        <div class="avatar"><?php echo strtoupper(substr($provider['name'], 0, 1)); ?></div>
                        <div class="profile-info">
                            <div class="name"><?php echo htmlspecialchars($provider['name']); ?></div>
                            <div class="label">📧 <?php echo htmlspecialchars($provider['email']); ?></div>
                            <div class="label">📱 <?php echo htmlspecialchars($provider['phone']); ?></div>
                            <div class="label">Status: <strong style="color: var(--success);">🟢 <?php echo htmlspecialchars($provider['status']); ?></strong></div>
                        </div>
                    </div>
                </div>

                <?php if (!empty($providerMessages)): ?>
                    <div class="card">
                        <h3>Notifications</h3>
                        <?php foreach ($providerMessages as $pm): ?>
                            <div style="margin-bottom:10px;padding:12px;border-radius:6px;background:<?php echo ($pm['is_read']==0)? '#f8fff9' : '#fff'; ?>;border-left:4px solid <?php echo ($pm['is_read']==0)? '#28a745' : '#e6e9ef'; ?>;">
                                <div style="color:#222;font-size:14px;line-height:1.5"><?php echo nl2br(htmlspecialchars($pm['message'])); ?></div>
                                <div style="color:#666;font-size:12px;margin-top:8px;"><?php echo date('d M Y, h:i A', strtotime($pm['created_at'])); ?></div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <div class="card">
                    <div class="card-header">
                        <div>
                            <h3>Quick Overview</h3>
                            <div class="muted">Dashboard stats at a glance</div>
                        </div>
                        <a href="provider_request_vehicle.php" class="btn">+ Request</a>
                    </div>
                    <div class="stats-group">
                        <div class="stat">
                            <div class="num"><?php echo (int)$stats['total_requests']; ?></div>
                            <div class="label">Total Requests</div>
                        </div>
                        <div class="stat">
                            <div class="num"><?php echo (int)$stats['approved_requests']; ?></div>
                            <div class="label">Approved</div>
                        </div>
                        <div class="stat">
                            <div class="num"><?php echo (int)$stats['pending_requests']; ?></div>
                            <div class="label">Pending</div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card">
                <h3>My Vehicle Requests</h3>
                <p class="muted">View and track all your vehicle approval requests</p>
                
                <div class="table-wrapper">
                    <table>
                        <thead>
                            <tr>
                                <th>Vehicle Type</th>
                                <th>Vehicle Name</th>
                                <th>Requested On</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($vehicleRequests)): ?>
                                <tr>
                                    <td colspan="4" class="text-center" style="padding: 30px; color: var(--text-muted);">
                                        No vehicle requests yet. <a href="provider_request_vehicle.php">Request one now →</a>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($vehicleRequests as $req): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($req['vehicle_type']); ?></td>
                                        <td><?php echo htmlspecialchars($req['vehicle_name']); ?></td>
                                        <td><?php echo htmlspecialchars($req['request_date']); ?></td>
                                        <td>
                                            <?php 
                                                $status = strtolower($req['status']);
                                                if ($status === 'approved'):
                                            ?>
                                                <span class="badge approved">✓ Approved</span>
                                            <?php elseif ($status === 'pending'): ?>
                                                <span class="badge pending">⏳ Pending</span>
                                            <?php else: ?>
                                                <span class="badge rejected">✕ Rejected</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>

<?php include 'footerin.php'; ?>
</body>
</html>
