<?php
// Include secure session helper
include_once __DIR__ . '/../includes/session_helper.php';
require_admin_login();

include '../includes/config.php';

// Verify admin exists
$admin_check = $conn->query("SELECT 1 FROM admin WHERE username = '" . mysqli_real_escape_string($conn, $_SESSION['uname']) . "'");
if (!$admin_check || $admin_check->num_rows === 0) {
    logout_and_redirect('../adminlogin.php');
}

// Prevent browser caching - critical for protecting admin pages
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Cache-Control: post-check=0, pre-check=0', false);
header('Pragma: no-cache');
header('Expires: Mon, 26 Jul 1997 05:00:00 GMT');
header('Last-Modified: ' . gmdate('D, d M Y H:i:s') . ' GMT');
header('ETag: ' . md5(session_id()));

// Handle approvals and assignments for drivers
if (isset($_POST['approve_driver'])) {
    $id = (int) $_POST['driver_id'];
    $action_type = $_POST['action_type'] ?? '';
    
    if ($action_type === 'approve') {
        $conn->query("UPDATE drivers SET status='Active', verification_status='verified' WHERE driver_id=$id");
    } elseif ($action_type === 'reject') {
        $conn->query("UPDATE drivers SET verification_status='rejected' WHERE driver_id=$id");
    }
}

// Handle driver assignment to bookings
if (isset($_POST['assign_driver_to_booking'])) {
    $booking_id = (int) $_POST['booking_id'];
    $driver_id = (int) $_POST['driver_id'];
    
    if ($booking_id && $driver_id) {
        $conn->query("UPDATE bookings SET driver_id=$driver_id, status='Confirmed' WHERE booking_id=$booking_id AND driver_option='with_driver'");
    }
}

// Auto-assign drivers to pending bookings
if (isset($_POST['auto_assign_drivers'])) {
    $pending_bookings = $conn->query("
        SELECT b.booking_id, b.start_date, b.driver_option
        FROM bookings b
        WHERE b.driver_option='with_driver' AND b.driver_id IS NULL
        ORDER BY b.start_date ASC
    ");
    
    $auto_assigned = 0;
    while ($booking = $pending_bookings->fetch_assoc()) {
        // Find an available driver (no current bookings at that time)
        $available_driver = $conn->query("
            SELECT d.driver_id, d.full_name
            FROM drivers d
            WHERE d.status='Active' AND d.verification_status='verified' AND d.driver_id NOT IN (
                SELECT DISTINCT driver_id FROM bookings 
                WHERE driver_id IS NOT NULL 
                AND status IN ('Confirmed', 'In Progress')
                AND (
                    (start_date <= '{$booking['start_date']}' AND end_date >= '{$booking['start_date']}')
                    OR (start_date <= DATE_ADD('{$booking['start_date']}', INTERVAL 1 DAY) AND start_date >= '{$booking['start_date']}')
                )
            )
            ORDER BY d.created_at DESC
            LIMIT 1
        ");
        
        if ($available_driver->num_rows > 0) {
            $driver = $available_driver->fetch_assoc();
            $conn->query("UPDATE bookings SET driver_id={$driver['driver_id']}, status='Confirmed' WHERE booking_id={$booking['booking_id']}");
            $auto_assigned++;
        }
    }
    $_GET['message'] = "Auto-assigned $auto_assigned drivers to pending bookings!";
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

// Get pending bookings with driver requested
$bookings_result = $conn->query("
    SELECT b.*, 
    CASE 
        WHEN b.vehicle_type='car' THEN (SELECT CONCAT(brand, ' ', model) FROM cars WHERE car_id=b.vehicle_id)
        WHEN b.vehicle_type='bike' THEN (SELECT CONCAT(brand, ' ', model) FROM bikes WHERE bike_id=b.vehicle_id)
        ELSE b.vehicle_type 
    END as vehicle_name,
    u.full_name as user_name, u.phone as user_phone,
    d.full_name as driver_name
    FROM bookings b
    LEFT JOIN users u ON b.user_id = u.user_id
    LEFT JOIN drivers d ON b.driver_id = d.driver_id
    WHERE b.driver_option='with_driver'
    ORDER BY b.start_date ASC
");

// Get available drivers (verified and active)
$available_drivers_result = $conn->query("
    SELECT driver_id, full_name, phone, assigned_car_number, location
    FROM drivers
    WHERE status='Active' AND verification_status='verified'
    ORDER BY full_name ASC
");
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

        .tabs {
            display: flex;
            background: white;
            border-radius: 8px;
            margin-bottom: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
        }

        .tab-button {
            flex: 1;
            padding: 15px;
            border: none;
            background: #f8f9fa;
            cursor: pointer;
            font-size: 16px;
            font-weight: 500;
            color: #666;
            border-radius: 8px 8px 0 0;
            transition: all 0.3s;
        }

        .tab-button.active {
            background: #1c3655;
            color: white;
        }

        .tab-content {
            display: none;
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
        }

        .tab-content.active {
            display: block;
        }

        .filters {
            display: flex;
            gap: 15px;
            margin-bottom: 20px;
            align-items: center;
        }

        .filters select, .filters input {
            padding: 8px 12px;
            border: 1px solid #e3e6ea;
            border-radius: 6px;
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
            background: #f8f9fa;
        }

        .status-badge {
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: bold;
        }

        .status-active { background: #d4edda; color: #155724; }
        .status-inactive { background: #f8d7da; color: #721c24; }
        .status-pending { background: #fff3cd; color: #856404; }

        .btn {
            padding: 6px 12px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 14px;
            margin-right: 5px;
        }

        .btn-approve { background: #28a745; color: white; }
        .btn-reject { background: #dc3545; color: white; }
        .btn-assign { background: #007bff; color: white; }
        .btn-view { background: #17a2b8; color: white; }

        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            z-index: 1000;
        }

        .modal-content {
            background: white;
            margin: 10% auto;
            padding: 20px;
            border-radius: 8px;
            width: 50%;
            max-width: 500px;
        }

        .close {
            float: right;
            font-size: 28px;
            font-weight: bold;
            cursor: pointer;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>🚗 Driver Management</h1>
            <a href="index.php" style="color: #1c3655; text-decoration: none;">← Back to Dashboard</a>
        </div>

        <?php if(isset($_GET['message'])): ?>
            <div style="background:#d4edda;color:#155724;padding:15px;border-radius:8px;margin-bottom:15px;border-left:4px solid #28a745;">
                <?php echo htmlspecialchars($_GET['message']); ?>
            </div>
        <?php endif; ?>

        <div class="tabs">
            <button class="tab-button active" onclick="showTab('drivers')">Driver Management</button>
            <button class="tab-button" onclick="showTab('assignments')">Ride Assignments</button>
        </div>

        <!-- Driver Management Tab -->
        <div id="drivers-tab" class="tab-content active">
            <div class="filters">
                <form method="GET">
                    <select name="status">
                        <option value="">All Status</option>
                        <option value="Active" <?php echo $status_filter === 'Active' ? 'selected' : ''; ?>>Active</option>
                        <option value="Inactive" <?php echo $status_filter === 'Inactive' ? 'selected' : ''; ?>>Inactive</option>
                        <option value="Pending" <?php echo $status_filter === 'Pending' ? 'selected' : ''; ?>>Pending</option>
                    </select>
                    <button type="submit" class="btn btn-view">Filter</button>
                </form>
            </div>

            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Phone</th>
                        <th>License</th>
                        <th>Status</th>
                        <th>Assigned Car</th>
                        <th>Completed Rides</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($driver = $drivers_result->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo $driver['driver_id']; ?></td>
                        <td><?php echo htmlspecialchars($driver['full_name']); ?></td>
                        <td><?php echo htmlspecialchars($driver['phone']); ?></td>
                        <td><?php echo htmlspecialchars($driver['driving_license_no']); ?></td>
                        <td>
                            <span class="status-badge status-<?php echo strtolower($driver['status']); ?>">
                                <?php echo $driver['status']; ?>
                            </span>
                        </td>
                        <td><?php echo htmlspecialchars($driver['assigned_car_number'] ?: 'None'); ?></td>
                        <td><?php echo $driver['completed_rides']; ?></td>
                        <td>
                            <?php if ($driver['verification_status'] !== 'verified'): ?>
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="driver_id" value="<?php echo $driver['driver_id']; ?>">
                                    <input type="hidden" name="action_type" value="approve">
                                    <button type="submit" name="approve_driver" class="btn btn-approve">Approve</button>
                                </form>
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="driver_id" value="<?php echo $driver['driver_id']; ?>">
                                    <input type="hidden" name="action_type" value="reject">
                                    <button type="submit" name="approve_driver" class="btn btn-reject">Reject</button>
                                </form>
                            <?php else: ?>
                                <a href="driver_details.php?driver_id=<?php echo $driver['driver_id']; ?>" class="btn btn-view">View Details</a>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>

        <!-- Ride Assignments Tab -->
        <div id="assignments-tab" class="tab-content">
            <div style="margin-bottom: 20px;">
                <form method="POST" style="display: inline;">
                    <button type="submit" name="auto_assign_drivers" class="btn btn-approve" style="padding: 10px 20px; font-size: 16px;">
                        ⚡ Auto-Assign Free Drivers to Pending Bookings
                    </button>
                </form>
            </div>
            <table>
                <thead>
                    <tr>
                        <th>Booking ID</th>
                        <th>User</th>
                        <th>Vehicle</th>
                        <th>Pickup Date</th>
                        <th>Status</th>
                        <th>Assigned Driver</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($booking = $bookings_result->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo $booking['booking_id']; ?></td>
                        <td><?php echo htmlspecialchars($booking['user_name']); ?><br><small><?php echo htmlspecialchars($booking['user_phone']); ?></small></td>
                        <td><?php echo htmlspecialchars($booking['vehicle_name']); ?></td>
                        <td><?php echo date('M d, Y H:i', strtotime($booking['start_date'])); ?></td>
                        <td>
                            <span class="status-badge status-<?php echo strtolower($booking['status']); ?>">
                                <?php echo $booking['status']; ?>
                            </span>
                        </td>
                        <td><?php echo htmlspecialchars($booking['driver_name'] ?: 'Not Assigned'); ?></td>
                        <td>
                            <?php if (!$booking['driver_id']): ?>
                                <button class="btn btn-assign" onclick="openAssignDriverModal(<?php echo $booking['booking_id']; ?>)" style="font-size: 13px;">Assign Manually</button>
                            <?php else: ?>
                                <span class="status-badge status-active">✓ Assigned</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Assign Driver Modal -->
    <div id="assignDriverModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeModal()">&times;</span>
            <h3>Assign Driver to Booking</h3>
            <form method="POST">
                <input type="hidden" name="booking_id" id="assign_booking_id">
                <label>Driver:</label>
                <select name="driver_id" required>
                    <option value="">Select Driver</option>
                    <?php while ($driver = $available_drivers_result->fetch_assoc()): ?>
                    <option value="<?php echo $driver['driver_id']; ?>"><?php echo htmlspecialchars($driver['full_name'] . ' (' . $driver['assigned_car_number'] . ')'); ?></option>
                    <?php endwhile; ?>
                </select>
                <br><br>
                <button type="submit" name="assign_driver_to_booking" class="btn btn-approve">Assign</button>
            </form>
        </div>
    </div>

    <script>
        function showTab(tabName) {
            const tabs = document.querySelectorAll('.tab-content');
            const buttons = document.querySelectorAll('.tab-button');
            
            tabs.forEach(tab => tab.classList.remove('active'));
            buttons.forEach(btn => btn.classList.remove('active'));
            
            document.getElementById(tabName + '-tab').classList.add('active');
            event.target.classList.add('active');
        }

        function openAssignDriverModal(bookingId) {
            document.getElementById('assign_booking_id').value = bookingId;
            document.getElementById('assignDriverModal').style.display = 'block';
        }

        function closeModal() {
            document.getElementById('assignDriverModal').style.display = 'none';
        }

        window.onclick = function(event) {
            const modals = document.querySelectorAll('.modal');
            modals.forEach(modal => {
                if (event.target == modal) {
                    modal.style.display = 'none';
                }
            });
        }
    </script>
</body>
</html>