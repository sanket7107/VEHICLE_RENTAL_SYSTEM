<?php
session_start();
if (!isset($_SESSION['uname'])) {
    header("Location: ../adminlogin.php");
    exit();
}
include '../includes/config.php';

// Function to get vehicle data based on type and id
function getVehicleData($conn, $type, $id) {
    $tables = [
        'car' => ['table' => 'cars', 'id_col' => 'car_id', 'name' => 'brand', 'image' => 'image'],
        'bike' => ['table' => 'bikes', 'id_col' => 'bike_id', 'name' => 'brand', 'image' => 'image'],
        'boat' => ['table' => 'boats', 'id_col' => 'boat_id', 'name' => 'boat_name', 'image' => 'image'],
        'bus' => ['table' => 'bus', 'id_col' => 'bus_id', 'name' => 'bus_name', 'image' => 'image'],
        'truck' => ['table' => 'trucks', 'id_col' => 'truck_id', 'name' => 'brand', 'image' => 'image']
    ];

    if (!isset($tables[$type])) return ['name' => 'Unknown', 'image' => ''];

    $tbl = $tables[$type]['table'];
    $id_col = $tables[$type]['id_col'];
    $name_col = $tables[$type]['name'];
    $image_col = $tables[$type]['image'];

    $stmt = $conn->prepare("SELECT $name_col, $image_col FROM $tbl WHERE $id_col = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        return ['name' => $row[$name_col], 'image' => $row[$image_col]];
    }
    return ['name' => 'Not Found', 'image' => ''];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Bookings | ZHOOMiGO Admin</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<style>
/* ===== GLOBAL ===== */
body{
    margin:0;
    font-family: Arial, sans-serif;
    background:#f4f6f9;
}

/* ===== TOP BAR ===== */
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

/* ===== LAYOUT ===== */
.container{
    display:flex;
}

/* ===== SIDEBAR ===== */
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

/* ===== MAIN ===== */
.main{
    flex:1;
    padding:30px;
}

/* ===== TABLE ===== */
.table-box{
    background:#fff;
    padding:20px;
    border-radius:8px;
}
table{
    width:100%;
    border-collapse:collapse;
}
th,td{
    padding:12px;
    border-bottom:1px solid #ddd;
}
th{
    background:#f0f2f5;
}
.btn-confirm{
    display:inline-block;
    padding:6px 12px;
    background:#28a745;
    color:#fff;
    text-decoration:none;
    border-radius:4px;
    font-size:12px;
    transition:background 0.3s;
}
.btn-confirm:hover{
    background:#218838;
}

/* ===== FOOTER ===== */
footer{
    text-align:center;
    padding:15px;
    background:#fff;
    margin-top:40px;
    color:#555;
}
</style>
</head>

<body>

<!-- TOP BAR -->
<div class="topbar">
    <h2>ZHOOMiGO Admin Panel</h2>
    <div>
        <a href="logout.php">Logout</a>
    </div>
</div>
<div class="container">
<!-- SIDEBAR -->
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
<!-- MAIN CONTENT -->
<div class="main">

<!-- BOOKINGS TABLE -->
<div class="table-box">
<h2>All Bookings</h2>

<table>
<tr>
    <th>#</th>
    <th>User Name</th>
    <th>Vehicle Type</th>
    <th>Vehicle Name</th>
    <th>Start Date</th>
    <th>End Date</th>
    <th>Total Price</th>
    <th>Status</th>
    <th>Receipt No</th>
    <th>Actions</th>
</tr>

<?php
$i = 1;
// Use LEFT JOIN so bookings with NULL / missing user_id are still shown
$q = "SELECT b.*, COALESCE(u.full_name, 'Guest User') AS full_name 
      FROM bookings b 
      LEFT JOIN users u ON b.user_id = u.user_id 
      ORDER BY b.start_date DESC";
$r = $conn->query($q);

if ($r->num_rows == 0) {
    echo "<tr><td colspan='10'>No bookings found.</td></tr>";
} else {
    while ($row = $r->fetch_assoc()) {
        $userName = $row['full_name'];
        $vehicleData = getVehicleData($conn, $row['vehicle_type'], $row['vehicle_id']);
        $vehicleName = $vehicleData['name'];
?>
<tr>
    <td><?php echo $i++; ?></td>
    <td><?php echo htmlspecialchars($userName); ?></td>
    <td><?php echo htmlspecialchars(ucfirst($row['vehicle_type'])); ?></td>
    <td><?php echo htmlspecialchars($vehicleName); ?></td>
    <td><?php echo $row['start_date']; ?></td>
    <td><?php echo $row['end_date']; ?></td>
    <td>₹<?php echo number_format($row['total_price'], 2); ?></td>
    <td>
        <span style="padding:4px 8px; border-radius:4px; font-size:12px; 
            background:<?php echo $row['status']=='Confirmed' ? '#d4edda' : ($row['status']=='Pending' ? '#fff3cd' : '#f8d7da'); ?>; 
            color:<?php echo $row['status']=='Confirmed' ? '#155724' : ($row['status']=='Pending' ? '#856404' : '#721c24'); ?>;">
            <?php echo htmlspecialchars($row['status']); ?>
        </span>
    </td>
    <td><?php echo htmlspecialchars($row['user_requirement']); ?></td>
    <td>
        <?php if ($row['status'] != 'Confirmed'): ?>
            <a href="confirm_booking.php?id=<?php echo $row['booking_id']; ?>" 
               style="display:inline-block; padding:6px 12px; background:#28a745; color:#fff; 
                      text-decoration:none; border-radius:4px; font-size:12px;">
                Confirm
            </a>
        <?php else: ?>
            <span style="color:#6c757d; font-size:12px;">Confirmed</span>
        <?php endif; ?>
    </td>
</tr>
<?php } } ?>

</table>

</div>

<footer>
&copy; <?php echo date("Y"); ?> ZHOOMiGO Vehicle Rental System
</footer>

</div>
</div>

</body>
</html>
