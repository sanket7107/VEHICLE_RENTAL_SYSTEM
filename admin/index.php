<?php
session_start();
if (!isset($_SESSION['uname'])) {
    header("Location: ../adminlogin.php");
    exit();
}
include '../includes/config.php';
?>

<?php
// TOTAL USERS
$userCount = $conn->query("SELECT COUNT(*) AS total FROM users")->fetch_assoc()['total'];


// TOTAL BOOKINGS
$bookingCount = $conn->query("SELECT COUNT(*) AS total FROM bookings")->fetch_assoc()['total'];

// TOTAL MESSAGES
$messageCount = $conn->query("SELECT COUNT(*) AS total FROM contact_messages")->fetch_assoc()['total'];
?>


<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Admin Dashboard | ZHOOMiGO</title>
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

/* ===== PROFILE ===== */
.profile{
    background:#fff;
    padding:20px;
    border-radius:8px;
    display:flex;
    align-items:center;
    margin-bottom:30px;
}
.profile img{
    width:80px;
    height:80px;
    border-radius:50%;
    margin-right:20px;
}
.profile h3{ margin:0; }
.profile p{ color:#555; }

/* ===== CARDS ===== */
.cards{
    display:grid;
    grid-template-columns:repeat(auto-fit,minmax(200px,1fr));
    gap:20px;
    margin-bottom:30px;
}
.card{
    background:#fff;
    padding:25px;
    border-radius:8px;
    box-shadow:0 5px 15px rgba(0,0,0,0.1);
}
.card h2{ margin:0; color:#1c3655; }
.card p{ color:#666; }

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
.btn-del{
    background:#dc3545;
    color:#fff;
    border:none;
    padding:6px 10px;
    border-radius:4px;
    cursor:pointer;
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

<script>
function deleteMsg(id){
    if(confirm("Delete this message?")){
        window.location="delete_msg.php?id="+id;
    }
}
</script>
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
    <a href="provider_accounts.php">Provider Requests</a>
    <a href="driver_tab.php">Driver Management</a>
    <a href="bookings.php">Bookings</a>
    <a href="demand_forecasting.php">Demand Forecasting</a>
    <a href="fraud_detection.php">Fraud Detection</a>
    <a href="reports.php">Reports</a>
    <a href="messages.php">Messages</a>
</div>
<!-- MAIN CONTENT -->
<div class="main">
<!-- ADMIN PROFILE -->
<div class="profile">
    <img src="https://i.imgur.com/3GvwNBf.png" alt="Admin">
    <div>
        <h3><?php echo $_SESSION['uname']; ?></h3>
        <p>System Administrator</p>
    </div>
</div>
<!-- DASHBOARD CARDS -->
<div class="cards">
    <div class="card">
        <h2><?php echo $userCount; ?></h2>
        <p>Total Users</p>

    </div>
    <div class="card">
        <h2><?php echo $bookingCount; ?></h2>
        <p>Total Bookings</p>

    </div>
    <div class="card">
        <h2><?php echo $messageCount; ?></h2>
        <p>Messages</p>

    </div>
</div>

<!-- MESSAGES TABLE -->
<div class="table-box">
<h2>Client Messages</h2>

<table>
<tr>
    <th>#</th>
    <th>Client Name</th>
    <th>Message</th>
    <th>Time</th>
    <th>Status</th>
    <th>Action</th>
</tr>

<?php
$i = 1;
$q = "SELECT * FROM contact_messages ORDER BY id DESC";
$r = $conn->query($q);

while ($row = $r->fetch_assoc()) {
    $clientName = $row['firstname'] . ' ' . $row['lastname'];
?>
<tr>
    <td><?php echo $i++; ?></td>
    <td><?php echo htmlspecialchars($clientName); ?></td>
    <td><?php echo htmlspecialchars($row['subject']); ?></td>
    <td><?php echo $row['created_at']; ?></td>
    <td>New</td>
    <td>
        <button class="btn-del" onclick="deleteMsg(<?php echo $row['id']; ?>)">Delete</button>
    </td>
</tr>
<?php } ?>


</table>

</div>

<footer>
&copy; <?php echo date("Y"); ?> ZHOOMiGO Vehicle Rental System
</footer>

</div>
</div>

</body>
</html>
