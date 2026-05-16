<?php
session_start();
if (!isset($_SESSION['uname'])) {
    header("Location: ../adminlogin.php");
    exit();
}
include '../includes/config.php';

header('Location: driver_tab.php');
exit();

$action = $_GET['action'] ?? 'list';
$driver_id = $_GET['driver_id'] ?? null;

// Handle approvals and assignments
if (isset($_POST['approve_driver'])) {
    $id = (int) $_POST['driver_id'];
    $action_type = $_POST['action_type'] ?? '';
    
    if ($action_type === 'approve') {
        $conn->query("UPDATE drivers SET status='Active', verification_status='verified' WHERE driver_id=$id");
    } elseif ($action_type === 'reject') {
        $conn->query("UPDATE drivers SET verification_status='rejected' WHERE driver_id=$id");
    }
}

if (isset($_POST['assign_car'])) {
    $driver_id = (int) $_POST['driver_id'];
    $car_id = (int) $_POST['car_id'];
    $car_number = $_POST['car_number'] ?? '';
    
    $conn->query("UPDATE drivers SET assigned_car_id=$car_id, assigned_car_number='$car_number' WHERE driver_id=$driver_id");
}

// Get driver list with filters
$where = " WHERE 1=1";
$status_filter = $_GET['status'] ?? '';

if ($status_filter) {
    $where .= " AND status='" . mysqli_real_escape_string($conn, $status_filter) . "'";
}

$drivers_result = $conn->query("
    SELECT d.*, 
    (SELECT COUNT(*) FROM bookings WHERE driver_id=d.driver_id AND status='Completed') as completed_rides
    FROM drivers d
    $where
    ORDER BY d.created_at DESC
");

// Get cars for assignment
$cars_result = $conn->query("SELECT car_id, brand, model, car_id as plate_number FROM cars WHERE status='Available' OR status='Assigned'");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Driver Management - Admin</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f4f6f9;
        }

        .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 20px;
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
        }

        .header h1 {
            color: #1c3655;
            font-size: 28px;
            margin: 0;
        }

        .filters {
            display: flex;
            gap: 15px;
            margin-bottom: 20px;
            background: white;
            padding: 15px;
            border-radius: 8px;
            align-items: center;
        }

        .filters select, .filters input {
            padding: 8px 12px;
            border: 1px solid #e3e6ea;
            border-radius: 6px;
            font-family: inherit;
        }

        .filters button {
            padding: 8px 16px;
            background: #0b704b;
            color: white;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 600;
        }

        .filters button:hover {
            background: #084b32;
        }

        table {
            width: 100%;
            background: white;
            border-collapse: collapse;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
            border-radius: 8px;
            overflow: hidden;
        }

        thead {
            background: #1c3655;
            color: white;
        }

        th, td {
            padding: 15px;
            text-align: left;
            border-bottom: 1px solid #e3e6ea;
        }

        tbody tr:hover {
            background: #f9f9f9;
        }

        .status-badge {
            display: inline-block;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
        }

        .status-pending {
            background: #fff3cd;
            color: #856404;
        }

        .status-active {
            background: #d4edda;
            color: #155724;
        }

        .status-inactive {
            background: #f8d7da;
            color: #721c24;
        }

        .status-verified {
            background: #d1ecf1;
            color: #0c5460;
        }

        .action-buttons {
            display: flex;
            gap: 8px;
        }

        .btn {
            padding: 6px 12px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 12px;
            font-weight: 600;
            text-decoration: none;
            display: inline-block;
        }

        .btn-approve {
            background: #28a745;
            color: white;
        }

        .btn-approve:hover {
            background: #218838;
        }

        .btn-reject {
            background: #dc3545;
            color: white;
        }

        .btn-reject:hover {
            background: #c82333;
        }

        .btn-assign {
            background: #0b704b;
            color: white;
        }

        .btn-assign:hover {
            background: #084b32;
        }

        .btn-view {
            background: #667eea;
            color: white;
        }

        .btn-view:hover {
            background: #5568d3;
        }

        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.5);
        }

        .modal-content {
            background-color: #fff;
            margin: 5% auto;
            padding: 20px;
            border: 1px solid #888;
            border-radius: 8px;
            width: 90%;
            max-width: 500px;
        }

        .close {
            color: #aaa;
            float: right;
            font-size: 28px;
            font-weight: bold;
            cursor: pointer;
        }

        .close:hover {
            color: #000;
        }

        .modal h2 {
            color: #1c3655;
            margin-bottom: 20px;
        }

        .form-group {
            margin-bottom: 15px;
        }

        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: 600;
            color: #333;
        }

        .form-group input, .form-group select {
            width: 100%;
            padding: 10px;
            border: 1px solid #e3e6ea;
            border-radius: 6px;
            font-family: inherit;
            font-size: 14px;
        }

        .modal-buttons {
            display: flex;
            gap: 10px;
            justify-content: flex-end;
            margin-top: 20px;
        }

        .no-data {
            text-align: center;
            padding: 40px;
            color: #999;
        }

        @media (max-width: 1024px) {
            table {
                font-size: 14px;
            }

            th, td {
                padding: 10px;
            }

            .action-buttons {
                flex-direction: column;
            }
        }
    </style>
</head>

<body>
<?php include 'menu.php'; ?>

<div class="container">
    <div class="header">
        <h1>🚗 Driver Management</h1>
        <span style="color: #666; font-size: 14px;">Manage drivers and assignments</span>
    </div>

    <!-- Filters -->
    <div class="filters">
        <select onchange="location.href='?status='+this.value">
            <option value="">All Drivers</option>
            <option value="Pending" <?php echo $status_filter === 'Pending' ? 'selected' : ''; ?>>Pending Verification</option>
            <option value="Active" <?php echo $status_filter === 'Active' ? 'selected' : ''; ?>>Active</option>
            <option value="Inactive" <?php echo $status_filter === 'Inactive' ? 'selected' : ''; ?>>Inactive</option>
        </select>
    </div>

    <!-- Drivers Table -->
    <?php if ($drivers_result->num_rows > 0): ?>
        <table>
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Phone</th>
                    <th>License</th>
                    <th>Assigned Car</th>
                    <th>Status</th>
                    <th>Verification</th>
                    <th>Rides</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($driver = $drivers_result->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($driver['full_name']); ?></td>
                        <td><?php echo htmlspecialchars($driver['email']); ?></td>
                        <td><?php echo htmlspecialchars($driver['phone']); ?></td>
                        <td><?php echo htmlspecialchars($driver['driving_license_no']); ?></td>
                        <td><?php echo $driver['assigned_car_number'] ? htmlspecialchars($driver['assigned_car_number']) : '—'; ?></td>
                        <td>
                            <span class="status-badge status-<?php echo strtolower($driver['status']); ?>">
                                <?php echo $driver['status']; ?>
                            </span>
                        </td>
                        <td>
                            <span class="status-badge status-<?php echo strtolower($driver['verification_status']); ?>">
                                <?php echo $driver['verification_status']; ?>
                            </span>
                        </td>
                        <td><?php echo $driver['completed_rides']; ?></td>
                        <td>
                            <div class="action-buttons">
                                <?php if ($driver['verification_status'] === 'pending'): ?>
                                    <button class="btn btn-approve" onclick="approveDriver(<?php echo $driver['driver_id']; ?>)">
                                        ✓ Approve
                                    </button>
                                    <button class="btn btn-reject" onclick="rejectDriver(<?php echo $driver['driver_id']; ?>)">
                                        ✕ Reject
                                    </button>
                                <?php endif; ?>
                                <button class="btn btn-assign" onclick="assignCar(<?php echo $driver['driver_id']; ?>, '<?php echo htmlspecialchars($driver['full_name']); ?>')">
                                    🚗 Assign Car
                                </button>
                                <a href="driver_details.php?id=<?php echo $driver['driver_id']; ?>" class="btn btn-view">View</a>
                            </div>
                        </td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    <?php else: ?>
        <div class="no-data">
            <p>No drivers found.</p>
        </div>
    <?php endif; ?>
</div>

<!-- Approve Modal -->
<div id="approveModal" class="modal">
    <div class="modal-content">
        <span class="close" onclick="closeModal('approveModal')">&times;</span>
        <h2>Approve Driver</h2>
        <form method="post">
            <input type="hidden" name="driver_id" id="approveDriverId">
            <input type="hidden" name="action_type" value="approve">
            <p>Are you sure you want to approve this driver?</p>
            <div class="modal-buttons">
                <button type="button" class="btn" style="background: #999;" onclick="closeModal('approveModal')">Cancel</button>
                <button type="submit" name="approve_driver" class="btn btn-approve">Yes, Approve</button>
            </div>
        </form>
    </div>
</div>

<!-- Reject Modal -->
<div id="rejectModal" class="modal">
    <div class="modal-content">
        <span class="close" onclick="closeModal('rejectModal')">&times;</span>
        <h2>Reject Driver</h2>
        <form method="post">
            <input type="hidden" name="driver_id" id="rejectDriverId">
            <input type="hidden" name="action_type" value="reject">
            <p>Are you sure you want to reject this driver?</p>
            <div class="modal-buttons">
                <button type="button" class="btn" style="background: #999;" onclick="closeModal('rejectModal')">Cancel</button>
                <button type="submit" name="approve_driver" class="btn btn-reject">Yes, Reject</button>
            </div>
        </form>
    </div>
</div>

<!-- Assign Car Modal -->
<div id="assignModal" class="modal">
    <div class="modal-content">
        <span class="close" onclick="closeModal('assignModal')">&times;</span>
        <h2>Assign Car to <span id="driverName"></span></h2>
        <form method="post">
            <input type="hidden" name="driver_id" id="assignDriverId">
            
            <div class="form-group">
                <label>Select Car:</label>
                <select name="car_id" required onchange="updateCarNumber()">
                    <option value="">-- Select a car --</option>
                    <?php 
                    $cars_result->data_seek(0);
                    while ($car = $cars_result->fetch_assoc()): 
                    ?>
                        <option value="<?php echo $car['car_id']; ?>" data-plate="<?php echo $car['plate_number']; ?>">
                            <?php echo htmlspecialchars($car['brand'] . ' ' . $car['model']); ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>

            <div class="form-group">
                <label>Car Number (Plate):</label>
                <input type="text" name="car_number" id="carNumber" readonly>
            </div>

            <div class="modal-buttons">
                <button type="button" class="btn" style="background: #999;" onclick="closeModal('assignModal')">Cancel</button>
                <button type="submit" name="assign_car" class="btn btn-assign">Assign Car</button>
            </div>
        </form>
    </div>
</div>

<script>
    function approveDriver(driverId) {
        document.getElementById('approveDriverId').value = driverId;
        document.getElementById('approveModal').style.display = 'block';
    }

    function rejectDriver(driverId) {
        document.getElementById('rejectDriverId').value = driverId;
        document.getElementById('rejectModal').style.display = 'block';
    }

    function assignCar(driverId, driverName) {
        document.getElementById('assignDriverId').value = driverId;
        document.getElementById('driverName').textContent = driverName;
        document.getElementById('assignModal').style.display = 'block';
    }

    function closeModal(modalId) {
        document.getElementById(modalId).style.display = 'none';
    }

    function updateCarNumber() {
        const select = document.querySelector('select[name="car_id"]');
        const option = select.options[select.selectedIndex];
        const carNumber = option.getAttribute('data-plate');
        document.getElementById('carNumber').value = carNumber || '';
    }

    window.onclick = function(event) {
        if (event.target.classList.contains('modal')) {
            event.target.style.display = 'none';
        }
    }
</script>

</body>
</html>
