<?php
/**
 * Receipt page - loads by one-time token only. No session required.
 */
require_once 'includes/config.php';

$token = trim($_GET['t'] ?? '');

if (!$token) {
    header('Location: account.php');
    exit;
}

$conn->query("CREATE TABLE IF NOT EXISTS receipt_tokens (token VARCHAR(64) PRIMARY KEY, booking_id INT NOT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP)");

$row = $conn->prepare("SELECT booking_id FROM receipt_tokens WHERE token = ?");
$row->bind_param('s', $token);
$row->execute();
$tok = $row->get_result()->fetch_assoc();
$row->close();

if (!$tok) {
    header('Location: account.php');
    exit;
}

$booking_id = (int) $tok['booking_id'];

$b = $conn->prepare("SELECT user_id, vehicle_type, vehicle_id, total_price, utr_no, start_date, receipt_no, account_holder_name FROM bookings WHERE booking_id = ?");
$b->bind_param('i', $booking_id);
$b->execute();
$booking = $b->get_result()->fetch_assoc();
$b->close();

if (!$booking) {
    header('Location: account.php');
    exit;
}

$user_id = (int) $booking['user_id'];
$u = $conn->prepare("SELECT full_name, email FROM users WHERE user_id = ?");
$u->bind_param('i', $user_id);
$u->execute();
$user = $u->get_result()->fetch_assoc();
$u->close();

$vt = $booking['vehicle_type'];
$vid = (int) $booking['vehicle_id'];
$tables = ['car' => ['cars','car_id',"CONCAT(brand,' ',model)"], 'bike' => ['bikes','bike_id',"CONCAT(brand,' ',model)"], 'boat' => ['boats','boat_id','boat_name'], 'bus' => ['bus','bus_id','bus_name'], 'truck' => ['trucks','truck_id','brand']];
$vname = 'Vehicle';
if (isset($tables[$vt])) {
    $t = $tables[$vt];
    $r = $conn->query("SELECT {$t[2]} AS n FROM {$t[0]} WHERE {$t[1]} = " . $vid);
    if ($r && $row = $r->fetch_assoc()) $vname = $row['n'];
}

$receipt_no = !empty($booking['receipt_no']) ? $booking['receipt_no'] : ('RCP-' . $booking_id);
$acct = !empty($booking['account_holder_name']) ? $booking['account_holder_name'] : '—';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Receipt - ZHOOMiGO</title>
    <style>
        *{box-sizing:border-box}
        body{font-family:Arial,sans-serif;background:#f4f6f9;margin:0;padding:20px}
        .box{max-width:600px;margin:20px auto;background:#fff;padding:30px;border-radius:10px;box-shadow:0 4px 20px rgba(0,0,0,.1);border:2px solid #28a745}
        .hdr{text-align:center;margin-bottom:30px;border-bottom:3px solid #28a745;padding-bottom:20px}
        .hdr h1{color:#28a745;margin:10px 0;font-size:24px}
        .row{display:flex;justify-content:space-between;padding:12px 0;border-bottom:1px solid #eee}
        .lbl{font-weight:bold;color:#333}
        .val{color:#666;text-align:right}
        .rcpt{background:#f0f0f0;padding:15px;margin:15px 0;border-left:4px solid #28a745;text-align:center}
        .rcpt strong{color:#28a745;font-size:18px}
        .amt{font-size:22px;color:#28a745;font-weight:bold;text-align:center;margin:20px 0;padding:15px;background:#f0fff4;border-radius:5px}
        .btn{background:#28a745;color:#fff;padding:12px 30px;border-radius:5px;font-size:16px;text-decoration:none;display:inline-block}
        .btn:hover{background:#218838}
    </style>
</head>
<body>
<?php if (file_exists('headerin.php')) include 'headerin.php'; ?>
<div class="box">
    <div class="hdr"><span style="font-size:50px;color:#28a745">✅</span><h1>Payment Successful!</h1><p>Your booking has been confirmed</p></div>
    <div class="rcpt"><p style="margin:0;color:#999">Receipt Number</p><strong><?php echo htmlspecialchars($receipt_no); ?></strong></div>
    <div class="row"><span class="lbl">Booking ID:</span><span class="val">#<?php echo $booking_id; ?></span></div>
    <div class="row"><span class="lbl">Customer:</span><span class="val"><?php echo htmlspecialchars($user['full_name'] ?? '—'); ?></span></div>
    <div class="row"><span class="lbl">Vehicle:</span><span class="val"><?php echo htmlspecialchars($vname); ?></span></div>
    <div class="row"><span class="lbl">Account Holder:</span><span class="val"><?php echo htmlspecialchars($acct); ?></span></div>
    <div class="row"><span class="lbl">UTR:</span><span class="val"><?php echo htmlspecialchars($booking['utr_no'] ?? '—'); ?></span></div>
    <div class="row"><span class="lbl">Date:</span><span class="val"><?php echo date('d-m-Y H:i:s', strtotime($booking['start_date'] ?? 'now')); ?></span></div>
    <div class="row"><span class="lbl">Email:</span><span class="val"><?php echo htmlspecialchars($user['email'] ?? '—'); ?></span></div>
    <div class="amt">Amount Paid: ₹<?php echo number_format($booking['total_price'], 2); ?></div>
    <p style="text-align:center;margin-top:20px"><a href="dashboard.php" class="btn">Go to Dashboard</a></p>
    <p style="text-align:center;color:#666;font-size:14px;margin-top:20px">✅ Confirmation email sent to <?php echo htmlspecialchars($user['email'] ?? ''); ?></p>
</div>
<?php if (file_exists('footerin.php')) include 'footerin.php'; ?>
</body>
</html>
