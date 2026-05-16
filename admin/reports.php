<?php
session_start();
if (!isset($_SESSION['uname'])) {
    header("Location: ../adminlogin.php");
    exit();
}
include '../includes/config.php';

// KPIs
$totalUsers     = $conn->query("SELECT COUNT(*) AS c FROM users")->fetch_assoc()['c'] ?? 0;
$totalBookings  = $conn->query("SELECT COUNT(*) AS c FROM bookings")->fetch_assoc()['c'] ?? 0;
$confirmedBookings = $conn->query("SELECT COUNT(*) AS c FROM bookings WHERE status='Confirmed'")->fetch_assoc()['c'] ?? 0;
$pendingBookings   = $conn->query("SELECT COUNT(*) AS c FROM bookings WHERE status='Pending'")->fetch_assoc()['c'] ?? 0;

$revenueRow = $conn->query("SELECT 
    COALESCE(SUM(total_price),0) AS revenue,
    COALESCE(AVG(total_price),0) AS avg_booking
  FROM bookings
  WHERE start_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)")->fetch_assoc();
$revenueLast30   = $revenueRow['revenue'] ?? 0;
$avgPerBooking30 = $revenueRow['avg_booking'] ?? 0;

// Top vehicles by bookings
$topVehiclesSql = "
SELECT vehicle_type, vehicle_id, COUNT(*) AS cnt
FROM bookings
GROUP BY vehicle_type, vehicle_id
ORDER BY cnt DESC
LIMIT 5";
$topVehiclesRes = $conn->query($topVehiclesSql);

function getVehicleName($conn, $type, $id) {
    $map = [
        'car'   => ['table'=>'cars','id'=>'car_id','name'=>"CONCAT(brand,' ',model)"],
        'bike'  => ['table'=>'bikes','id'=>'bike_id','name'=>"CONCAT(brand,' ',model)"],
        'boat'  => ['table'=>'boats','id'=>'boat_id','name'=>'boat_name'],
        'bus'   => ['table'=>'bus','id'=>'bus_id','name'=>'bus_name'],
        'truck' => ['table'=>'trucks','id'=>'truck_id','name'=>'brand'],
    ];
    if (!isset($map[$type])) return 'Unknown';
    $m = $map[$type];
    $sql = "SELECT {$m['name']} AS n FROM {$m['table']} WHERE {$m['id']} = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i",$id);
    $stmt->execute();
    $res = $stmt->get_result();
    if ($row = $res->fetch_assoc()) return $row['n'];
    return 'Unknown';
}

// Monthly summary (last 6 months)
$monthSql = "
SELECT DATE_FORMAT(start_date,'%Y-%m') AS m,
       COUNT(*) AS bookings,
       COALESCE(SUM(total_price),0) AS revenue
FROM bookings
GROUP BY DATE_FORMAT(start_date,'%Y-%m')
ORDER BY m DESC
LIMIT 6";
$monthRes = $conn->query($monthSql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Business Report | ZHOOMiGO Admin</title>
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
.grid{
    display:grid;
    grid-template-columns:repeat(auto-fit,minmax(200px,1fr));
    gap:20px;
}
.kpi{
    background:linear-gradient(135deg,#4facfe,#00c9fe);
    color:#fff;
    padding:18px;
    border-radius:8px;
}
.kpi h2{
    margin:0 0 5px;
}
.kpi p{
    margin:0;
    font-size:13px;
}
.kpi.secondary{
    background:linear-gradient(135deg,#11998e,#38ef7d);
}
.kpi.warning{
    background:linear-gradient(135deg,#f7971e,#ffd200);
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
.small{
    font-size:12px;
    color:#666;
}
</style>
</head>
<body>

<div class="topbar">
    <h2>Business Overview & Reports</h2>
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
    <div class="grid">
        <div class="kpi">
            <h2><?php echo $totalUsers; ?></h2>
            <p>Total Registered Users</p>
        </div>
        <div class="kpi secondary">
            <h2><?php echo $totalBookings; ?></h2>
            <p>Total Bookings (All Time)</p>
        </div>
        <div class="kpi warning">
            <h2><?php echo $confirmedBookings; ?></h2>
            <p>Confirmed Bookings</p>
        </div>
        <div class="kpi" style="background:linear-gradient(135deg,#ff512f,#dd2476);">
            <h2><?php echo $pendingBookings; ?></h2>
            <p>Pending Bookings</p>
        </div>
        <div class="kpi secondary">
            <h2>₹<?php echo number_format($revenueLast30,2); ?></h2>
            <p>Revenue (Last 30 days)</p>
        </div>
        <div class="kpi">
            <h2>₹<?php echo number_format($avgPerBooking30,2); ?></h2>
            <p>Avg / Booking (Last 30 days)</p>
        </div>
    </div>

    <div class="card">
        <h3>🏆 Top 5 Vehicles by Bookings</h3>
        <table>
            <tr>
                <th>Vehicle</th>
                <th>Type</th>
                <th>Bookings</th>
            </tr>
            <?php if ($topVehiclesRes && $topVehiclesRes->num_rows > 0): ?>
                <?php while ($row = $topVehiclesRes->fetch_assoc()): ?>
                <tr>
                    <td><?php echo htmlspecialchars(getVehicleName($conn,$row['vehicle_type'],$row['vehicle_id'])); ?></td>
                    <td><?php echo htmlspecialchars(ucfirst($row['vehicle_type'])); ?></td>
                    <td><?php echo $row['cnt']; ?></td>
                </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr><td colspan="3" class="small">No booking data yet.</td></tr>
            <?php endif; ?>
        </table>
    </div>

    <div class="card">
        <h3>📅 Monthly Bookings & Revenue (Last 6 Months)</h3>
        <table>
            <tr>
                <th>Month</th>
                <th>Bookings</th>
                <th>Revenue</th>
                <th>Avg / Booking</th>
            </tr>
            <?php if ($monthRes && $monthRes->num_rows > 0): ?>
                <?php while ($m = $monthRes->fetch_assoc()): ?>
                <tr>
                    <td><?php echo date('M Y', strtotime($m['m'].'-01')); ?></td>
                    <td><?php echo $m['bookings']; ?></td>
                    <td>₹<?php echo number_format($m['revenue'],2); ?></td>
                    <td>₹<?php echo $m['bookings']>0 ? number_format($m['revenue']/$m['bookings'],2) : 0; ?></td>
                </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr><td colspan="4" class="small">No monthly data yet.</td></tr>
            <?php endif; ?>
        </table>
    </div>

    <div class="card">
        <h3>💡 Quick Insights</h3>
        <ul style="line-height:1.8;">
            <li>If <strong>pending bookings</strong> are high, focus on faster admin confirmation and user communication.</li>
            <li>Use <strong>demand forecasting</strong> to align vehicle inventory with top-performing months and vehicle types.</li>
            <li>Cross-check high revenue months with <strong>fraud detection</strong> flags to ensure payment quality.</li>
            <li>Monitor <strong>average revenue per booking</strong> to evaluate pricing strategy and discounts.</li>
        </ul>
    </div>
</div>
</div>

</body>
</html>

