<?php
session_start();
if (!isset($_SESSION['uname'])) {
    header("Location: ../adminlogin.php");
    exit();
}
include '../includes/config.php';

// Handle driver assignment
if (isset($_POST['assign_driver_to_booking'])) {
    $booking_id = (int) $_POST['booking_id'];
    $driver_id = (int) $_POST['driver_id'];
    
    if ($booking_id && $driver_id) {
        $conn->query("UPDATE bookings SET driver_id=$driver_id, status='Confirmed' WHERE booking_id=$booking_id AND driver_option='with_driver'");
    }
}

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
$drivers_result = $conn->query("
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
    <title>Ride Assignments - Admin</title>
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

        .status-assigned {
            background: #d4edda;
            color: #155724;
        }

        .btn {
            padding: 8px 16px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 13px;
            font-weight: 600;
        }

        .btn-assign {
            background: #0b704b;
            color: white;
        }

        .btn-assign:hover {
            background: #084b32;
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
            overflow-y: auto;
        }

        .modal-content {
            background-color: #fff;
            margin: 5% auto;
            padding: 25px;
            border-radius: 8px;
            width: 90%;
            max-width: 600px;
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

        .booking-info {
            background: #f9f9f9;
            padding: 15px;
            border-radius: 6px;
            margin-bottom: 20px;
            border-left: 4px solid #0b704b;
        }

        .booking-info p {
            margin: 5px 0;
            font-size: 14px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #333;
        }

        .form-group select {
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

        .modal-buttons button {
            padding: 10px 20px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-weight: 600;
        }

        .btn-submit {
            background: #0b704b;
            color: white;
        }

        .btn-submit:hover {
            background: #084b32;
        }

        .btn-cancel {
            background: #999;
            color: white;
        }

        .btn-cancel:hover {
            background: #777;
        }

        .no-data {
            text-align: center;
            padding: 40px;
            color: #999;
        }

        .filter-tabs {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
            background: white;
            padding: 15px;
            border-radius: 8px;
        }

        .filter-tabs button {
            padding: 8px 16px;
            border: 1px solid #e3e6ea;
            background: white;
            color: #333;
            border-radius: 4px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s;
        }

        .filter-tabs button.active {
            background: #0b704b;
            color: white;
            border-color: #0b704b;
        }

        @media (max-width: 1024px) {
            table {
                font-size: 13px;
            }

            th, td {
                padding: 10px;
            }
        }
    </style>
</head>

<body>
<?php include 'menu.php'; ?>

<div class="container">
    <div class="header">
        <h1>🚗 Ride Assignments</h1>
        <span style="color: #666; font-size: 14px;">Assign drivers to rides that need them</span>
    </div>

    <!-- Filter tabs -->
    <div class="filter-tabs">
        <button class="active" onclick="location.href='?filter=all'">All Rides (<?php echo $bookings_result->num_rows; ?>)</button>
        <button onclick="location.href='?filter=unassigned'">Unassigned</button>
        <button onclick="location.href='?filter=assigned'">Assigned</button>
    </div>

    <!-- Bookings Table -->
    <?php if ($bookings_result->num_rows > 0): ?>
        <table>
            <thead>
                <tr>
                    <th>Booking ID</th>
                    <th>Passenger</th>
                    <th>Vehicle</th>
                    <th>Pickup Date</th>
                    <th>Driver</th>
                    <th>Car Number</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($booking = $bookings_result->fetch_assoc()): ?>
                    <tr>
                        <td><strong>#<?php echo $booking['booking_id']; ?></strong></td>
                        <td>
                            <?php echo htmlspecialchars($booking['user_name']); ?><br>
                            <small style="color:#999"><?php echo htmlspecialchars($booking['user_phone']); ?></small>
                        </td>
                        <td><?php echo htmlspecialchars($booking['vehicle_name']); ?></td>
                        <td><?php echo date('d-m-Y', strtotime($booking['start_date'])); ?></td>
                        <td>
                            <?php if ($booking['driver_id']): ?>
                                <strong><?php echo htmlspecialchars($booking['driver_name']); ?></strong>
                            <?php else: ?>
                                <span style="color:#999;">—</span>
                            <?php endif; ?>
                        </td>
                        <td><?php echo $booking['driver_id'] ? (htmlspecialchars($booking['car_number'] ?? '—')) : '—'; ?></td>
                        <td>
                            <span class="status-badge status-<?php echo $booking['driver_id'] ? 'assigned' : 'pending'; ?>">
                                <?php echo $booking['driver_id'] ? 'Assigned' : 'Pending'; ?>
                            </span>
                        </td>
                        <td>
                            <?php if (!$booking['driver_id']): ?>
                                <button class="btn btn-assign" onclick="assignRide(<?php echo $booking['booking_id']; ?>, '<?php echo htmlspecialchars($booking['user_name']); ?>', '<?php echo htmlspecialchars($booking['vehicle_name']); ?>')">
                                    Assign Driver
                                </button>
                            <?php else: ?>
                                <button class="btn btn-assign" onclick="changeDriver(<?php echo $booking['booking_id']; ?>, '<?php echo htmlspecialchars($booking['user_name']); ?>', '<?php echo htmlspecialchars($booking['vehicle_name']); ?>')">
                                    Change Driver
                                </button>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    <?php else: ?>
        <div class="no-data">
            <p>No rides needing driver assignment at the moment.</p>
        </div>
    <?php endif; ?>
</div>

<!-- Assignment Modal -->
<div id="assignmentModal" class="modal">
    <div class="modal-content">
        <span class="close" onclick="closeModal('assignmentModal')">&times;</span>
        <h2>Assign Driver to Ride</h2>
        
        <div class="booking-info" id="bookingInfo">
            <!-- Will be populated by JavaScript -->
        </div>

        <form method="post">
            <input type="hidden" name="booking_id" id="bookingId">
            
            <div class="form-group">
                <label>Select Driver:</label>
                <select name="driver_id" required>
                    <option value="">-- Select a driver --</option>
                    <?php 
                    $drivers_result->data_seek(0);
                    while ($driver = $drivers_result->fetch_assoc()): 
                    ?>
                        <option value="<?php echo $driver['driver_id']; ?>">
                            <?php echo htmlspecialchars($driver['full_name'] . ' - ' . ($driver['assigned_car_number'] ?: 'No car')); ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>

            <div class="modal-buttons">
                <button type="button" class="btn-cancel" onclick="closeModal('assignmentModal')">Cancel</button>
                <button type="submit" name="assign_driver_to_booking" class="btn-submit">Assign Driver</button>
            </div>
        </form>
    </div>
</div>

<script>
    function assignRide(bookingId, passengerName, vehicleName) {
        document.getElementById('bookingId').value = bookingId;
        document.getElementById('bookingInfo').innerHTML = `
            <p><strong>Booking ID:</strong> #${bookingId}</p>
            <p><strong>Passenger:</strong> ${passengerName}</p>
            <p><strong>Vehicle:</strong> ${vehicleName}</p>
        `;
        document.getElementById('assignmentModal').style.display = 'block';
    }

    function changeDriver(bookingId, passengerName, vehicleName) {
        assignRide(bookingId, passengerName, vehicleName);
    }

    function closeModal(modalId) {
        document.getElementById(modalId).style.display = 'none';
    }

    window.onclick = function(event) {
        if (event.target.classList.contains('modal')) {
            event.target.style.display = 'none';
        }
    }
</script>

</body>
</html>
