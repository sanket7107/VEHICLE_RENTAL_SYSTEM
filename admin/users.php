<?php 
session_start();
include '../includes/config.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Users | Admin Panel</title>

<style>
body{
    font-family: 'Segoe UI', Tahoma, sans-serif;
    background:#f4f6f9;
    padding:30px;
}

.page-title{
    font-size:26px;
    margin-bottom:10px;
    color:#1c3655;
}



.table-container{
    background:#fff;
    border-radius:10px;
    box-shadow:0 4px 10px rgba(0,0,0,0.1);
    overflow-x:auto;
}

table{
    width:100%;
    border-collapse:collapse;
}

th{
    background:#1c3655;
    color:#fff;
    padding:14px;
    font-size:14px;
    text-align:left;
}

td{
    padding:12px;
    border-bottom:1px solid #eee;
    font-size:14px;
}

tr:hover{
    background:#f1f7ff;
}

.role-badge{
    padding:4px 10px;
    border-radius:20px;
    font-size:12px;
    font-weight:bold;
    text-transform:uppercase;
}

.role-client{
    background:#e3f2fd;
    color:#1565c0;
}

.role-admin{
    background:#fce4ec;
    color:#c2185b;
}

.footer{
    margin-top:20px;
    text-align:center;
    color:#777;
    font-size:13px;
}
</style>
<?php include '../headerin.php'; ?>
</head>

<body>

<div class="page-title">👥 Registered Users</div>



<div class="table-container">
<table>
<thead>
<tr>
    <th>ID</th>
    <th>Full Name</th>
    <th>Email</th>
    <th>Phone</th>
    <th>Gender</th>
    <th>ID Number</th>
    <th>Location</th>
    <th>Role</th>
    <th>Registered On</th>
</tr>
</thead>

<tbody>
<?php
$q = $conn->query("SELECT * FROM users ORDER BY user_id ASC");
while($row = $q->fetch_assoc()){
?>
<tr>
    <td><?php echo $row['user_id']; ?></td>
    <td><?php echo htmlspecialchars($row['full_name']); ?></td>
    <td><?php echo htmlspecialchars($row['email']); ?></td>
    <td><?php echo $row['phone']; ?></td>
    <td><?php echo $row['gender']; ?></td>
    <td><?php echo $row['id_no']; ?></td>
    <td><?php echo htmlspecialchars($row['location']); ?></td>
    <td>
        <span class="role-badge <?php echo ($row['role']=='admin')?'role-admin':'role-client'; ?>">
            <?php echo $row['role']; ?>
        </span>
    </td>
    <td>
        <?php echo !empty($row['created_at']) ? date('d M Y, h:i A', strtotime($row['created_at'])) : 'N/A'; ?>
    </td>
</tr>
<?php } ?>
</tbody>

</table>
</div>

<div class="footer">
    Vehicle Rental System • Admin Panel
</div>

</body>
<?php include '../footerin.php'; ?>
</html>
