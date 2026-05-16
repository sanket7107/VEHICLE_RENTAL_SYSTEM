<?php
/**
 * Booking details page - shows only booking info. Requires login.
 */
require_once 'includes/session_helper.php';
require_once 'includes/config.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: account.php');
    exit;
}

$booking_id = (int) ($_GET['bid'] ?? 0);
$user_id = (int) $_SESSION['user_id'];

if (!$booking_id) {
    header('Location: dashboard.php');
    exit;
}

$b = $conn->prepare("SELECT booking_id, user_id, vehicle_type, vehicle_id, total_price, start_date, end_date, status, driver_option, driver_id, driver_cost FROM bookings WHERE booking_id = ? AND user_id = ?");
$b->bind_param('ii', $booking_id, $user_id);
$b->execute();
$booking = $b->get_result()->fetch_assoc();
$b->close();

if (!$booking) {
    header('Location: dashboard.php');
    exit;
}

$u = $conn->prepare("SELECT full_name, email FROM users WHERE user_id = ?");
$u->bind_param('i', $user_id);
$u->execute();
$user = $u->get_result()->fetch_assoc();
$u->close();

$vt = $booking['vehicle_type'];
$vid = (int) $booking['vehicle_id'];
$tables = ['car'=>['cars','car_id',"CONCAT(brand,' ',model)"], 'bike'=>['bikes','bike_id',"CONCAT(brand,' ',model)"], 'boat'=>['boats','boat_id','boat_name'], 'bus'=>['bus','bus_id','bus_name'], 'truck'=>['trucks','truck_id','brand']];
$vname = 'Vehicle';
if (isset($tables[$vt])) {
    $t = $tables[$vt];
    $r = $conn->query("SELECT {$t[2]} AS n FROM {$t[0]} WHERE {$t[1]} = " . $vid);
    if ($r && $row = $r->fetch_assoc()) $vname = $row['n'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Booking Details | ZHOOMiGO</title>
    <style>
        *{box-sizing:border-box}
        body{font-family:Arial,sans-serif;background:#f4f6f9;margin:0;padding:20px}
        .box{max-width:600px;margin:20px auto;background:#fff;padding:30px;border-radius:10px;box-shadow:0 4px 20px rgba(0,0,0,.1);border:2px solid #28a745}
        .hdr{text-align:center;margin-bottom:25px;border-bottom:3px solid #28a745;padding-bottom:20px}
        .hdr h1{color:#28a745;margin:10px 0;font-size:24px}
        .row{display:flex;justify-content:space-between;padding:12px 0;border-bottom:1px solid #eee}
        .lbl{font-weight:bold;color:#333}
        .val{color:#666;text-align:right}
        .status{display:inline-block;padding:4px 12px;border-radius:4px;font-size:14px}
        .status.Confirmed{background:#d4edda;color:#155724}
        .status.Pending{background:#fff3cd;color:#856404}
        .amt{font-size:22px;color:#28a745;font-weight:bold;text-align:center;margin:20px 0;padding:15px;background:#f0fff4;border-radius:5px}
        .btn{background:#28a745;color:#fff;padding:12px 30px;border-radius:5px;font-size:16px;text-decoration:none;display:inline-block}
        .btn:hover{background:#218838}
    </style>
</head>
<body>
<?php if (file_exists('headerin.php')) include 'headerin.php'; ?>
<div class="box">
    <div class="hdr">
        <span style="font-size:50px;color:#28a745">✅</span>
        <h1>Booking Confirmed</h1>
        <p>Your booking details</p>
    </div>
    <div class="row"><span class="lbl">Booking ID:</span><span class="val">#<?php echo $booking_id; ?></span></div>
    <div class="row"><span class="lbl">Status:</span><span class="val"><span class="status <?php echo in_array($booking['status'],['Confirmed','Pending']) ? $booking['status'] : 'Confirmed'; ?>"><?php echo htmlspecialchars($booking['status'] ?? 'Confirmed'); ?></span></span></div>
    <div class="row"><span class="lbl">Customer:</span><span class="val"><?php echo htmlspecialchars($user['full_name'] ?? '—'); ?></span></div>
    <div class="row"><span class="lbl">Vehicle:</span><span class="val"><?php echo htmlspecialchars($vname); ?></span></div>
    <div class="row"><span class="lbl">Start Date:</span><span class="val"><?php echo date('d-m-Y', strtotime($booking['start_date'])); ?></span></div>
    <div class="row"><span class="lbl">End Date:</span><span class="val"><?php echo date('d-m-Y', strtotime($booking['end_date'])); ?></span></div>
    <div class="row"><span class="lbl">Email:</span><span class="val"><?php echo htmlspecialchars($user['email'] ?? '—'); ?></span></div>
    
    <!-- Driver Information -->
    <div class="row" style="background:#f0f8ff;">
        <span class="lbl">🚗 Ride Type:</span>
        <span class="val">
            <?php 
            if ($booking['driver_option'] === 'with_driver') {
                echo '<strong style="color:#0b704b;">With Professional Driver</strong>';
            } else {
                echo '<strong style="color:#667eea;">Self Drive</strong>';
            }
            ?>
        </span>
    </div>
    
    <?php if ($booking['driver_option'] === 'with_driver'): ?>
        <div class="row">
            <span class="lbl">Driver Cost:</span>
            <span class="val">₹<?php echo number_format($booking['driver_cost'] ?? 300, 2); ?>/day</span>
        </div>
        <?php if ($booking['driver_id']): 
            $stmt = $conn->prepare("SELECT full_name, phone, driving_license_no FROM drivers WHERE driver_id = ?");
            $stmt->bind_param('i', $booking['driver_id']);
            $stmt->execute();
            $driver = $stmt->get_result()->fetch_assoc();
            $stmt->close();
        ?>
            <div class="row" style="background:#ecfdf3;border-radius:4px;padding:10px;">
                <div>
                    <p style="margin:0;"><strong>👤 Assigned Driver:</strong> <?php echo htmlspecialchars($driver['full_name'] ?? 'N/A'); ?></p>
                    <p style="margin:5px 0 0 0;color:#666;font-size:14px;">Phone: <?php echo htmlspecialchars($driver['phone'] ?? '—'); ?></p>
                    <p style="margin:5px 0 0 0;color:#666;font-size:14px;">License: <?php echo htmlspecialchars($driver['driving_license_no'] ?? '—'); ?></p>
                </div>
            </div>
        <?php else: ?>
            <div class="row" style="background:#fff3cd;">
                <span class="lbl">Driver:</span>
                <span class="val" style="color:#856404;"><strong>Awaiting assignment by admin</strong></span>
            </div>
        <?php endif; ?>
    <?php endif; ?>
    
    <div class="amt">Total: ₹<?php echo number_format($booking['total_price'], 2); ?></div>
    <p style="text-align:center;margin-top:20px"><a href="dashboard.php" class="btn">Go to Dashboard</a></p>
</div>
<?php if (file_exists('footerin.php')) include 'footerin.php'; ?>
</body>
</html>
