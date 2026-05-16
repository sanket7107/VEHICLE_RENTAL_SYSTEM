<?php
session_start();
if (!isset($_SESSION['uname'])) {
    header("Location: ../adminlogin.php");
    exit();
}
include '../includes/config.php';

$driver_id = (int) ($_GET['id'] ?? 0);

if (!$driver_id) {
    header('Location: driver_tab.php');
    exit();
}

// Get driver details
$driver_query = "SELECT * FROM drivers WHERE driver_id = ?";
$stmt = mysqli_prepare($conn, $driver_query);
mysqli_stmt_bind_param($stmt, "i", $driver_id);
mysqli_stmt_execute($stmt);
$driver = mysqli_stmt_get_result($stmt)->fetch_assoc();
mysqli_stmt_close($stmt);

if (!$driver) {
    header('Location: driver_tab.php');
    exit();
}

// Get driver's bookings
$bookings_query = "
    SELECT b.*, 
    CASE 
        WHEN b.vehicle_type='car' THEN (SELECT CONCAT(brand, ' ', model) FROM cars WHERE car_id=b.vehicle_id)
        WHEN b.vehicle_type='bike' THEN (SELECT CONCAT(brand, ' ', model) FROM bikes WHERE bike_id=b.vehicle_id)
        ELSE b.vehicle_type 
    END as vehicle_name,
    u.full_name as user_name
    FROM bookings b
    LEFT JOIN users u ON b.user_id = u.user_id
    WHERE b.driver_id = ?
    ORDER BY b.start_date DESC
    LIMIT 10
";
$bookings_stmt = mysqli_prepare($conn, $bookings_query);
mysqli_stmt_bind_param($bookings_stmt, "i", $driver_id);
mysqli_stmt_execute($bookings_stmt);
$bookings = mysqli_stmt_get_result($bookings_stmt);
mysqli_stmt_close($bookings_stmt);

// Get statistics
$stats_query = "
    SELECT 
    COUNT(*) as total_rides,
    SUM(CASE WHEN status='Completed' THEN 1 ELSE 0 END) as completed_rides,
    SUM(CASE WHEN status IN ('Confirmed', 'In Progress') THEN 1 ELSE 0 END) as active_rides
    FROM bookings 
    WHERE driver_id = ?
";
$stats_stmt = mysqli_prepare($conn, $stats_query);
mysqli_stmt_bind_param($stats_stmt, "i", $driver_id);
mysqli_stmt_execute($stats_stmt);
$stats = mysqli_stmt_get_result($stats_stmt)->fetch_assoc();
mysqli_stmt_close($stats_stmt);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Driver Details - <?php echo htmlspecialchars($driver['full_name']); ?></title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f4f6f9;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }

        .back-link {
            display: inline-block;
            margin-bottom: 20px;
            color: #0b704b;
            text-decoration: none;
            font-weight: 600;
        }

        .back-link:hover {
            text-decoration: underline;
        }

        .header {
            background: white;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
            margin-bottom: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .header-info h1 {
            color: #1c3655;
            margin: 0 0 10px 0;
            font-size: 28px;
        }

        .status-badge {
            display: inline-block;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
            margin-right: 10px;
        }

        .status-active {
            background: #d4edda;
            color: #155724;
        }

        .status-pending {
            background: #fff3cd;
            color: #856404;
        }

        .status-inactive {
            background: #f8d7da;
            color: #721c24;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 15px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
            border-left: 4px solid #0b704b;
        }

        .stat-card h3 {
            color: #666;
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin: 0 0 10px 0;
        }

        .stat-card .number {
            color: #0b704b;
            font-size: 28px;
            font-weight: bold;
        }

        .card {
            background: white;
            border-radius: 8px;
            padding: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
            margin-bottom: 20px;
        }

        .card h2 {
            color: #1c3655;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid #0b704b;
        }

        .info-row {
            display: flex;
            justify-content: space-between;
            padding: 12px 0;
            border-bottom: 1px solid #f0f0f0;
        }

        .info-row label {
            font-weight: 600;
            color: #555;
        }

        .info-row value {
            color: #333;
        }

        .photo-section {
            display: flex;
            gap: 20px;
            margin-bottom: 20px;
        }

        .photo {
            width: 150px;
            height: 150px;
            background: #f0f0f0;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #999;
            overflow: hidden;
        }

        .photo img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .photo-label {
            font-size: 12px;
            color: #666;
            margin-top: 8px;
            text-align: center;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        thead {
            background: #f9f9f9;
        }

        th, td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #f0f0f0;
        }

        th {
            font-weight: 600;
            color: #555;
        }

        tbody tr:hover {
            background: #f9f9f9;
        }

        .two-column {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }

        .action-buttons {
            display: flex;
            gap: 10px;
            margin-top: 20px;
        }

        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 600;
            text-decoration: none;
            display: inline-block;
        }

        .btn-primary {
            background: #0b704b;
            color: white;
        }

        .btn-primary:hover {
            background: #084b32;
        }

        .btn-secondary {
            background: #667eea;
            color: white;
        }

        .btn-secondary:hover {
            background: #5568d3;
        }

        .no-data {
            text-align: center;
            padding: 30px;
            color: #999;
        }

        @media (max-width: 1024px) {
            .two-column {
                grid-template-columns: 1fr;
            }

            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }

            .header {
                flex-direction: column;
                align-items: flex-start;
                gap: 15px;
            }
        }

        @media (max-width: 600px) {
            .stats-grid {
                grid-template-columns: 1fr;
            }

            .photo-section {
                flex-direction: column;
            }

            table {
                font-size: 12px;
            }

            th, td {
                padding: 8px;
            }
        }
    </style>
</head>

<body>
<?php include 'menu.php'; ?>

<div class="container">
    <a href="driver_tab.php" class="back-link">← Back to Driver Management</a>

    <div class="header">
        <div class="header-info">
            <h1><?php echo htmlspecialchars($driver['full_name']); ?></h1>
            <div>
                <span class="status-badge status-<?php echo strtolower($driver['status']); ?>">
                    <?php echo $driver['status']; ?>
                </span>
                <span class="status-badge status-<?php echo strtolower($driver['verification_status']); ?>">
                    Verification: <?php echo ucfirst($driver['verification_status']); ?>
                </span>
            </div>
        </div>
    </div>

    <!-- Statistics -->
    <div class="stats-grid">
        <div class="stat-card">
            <h3>Total Rides</h3>
            <div class="number"><?php echo $stats['total_rides'] ?: 0; ?></div>
        </div>
        <div class="stat-card">
            <h3>Completed Rides</h3>
            <div class="number"><?php echo $stats['completed_rides'] ?: 0; ?></div>
        </div>
        <div class="stat-card">
            <h3>Active Rides</h3>
            <div class="number"><?php echo $stats['active_rides'] ?: 0; ?></div>
        </div>
        <div class="stat-card">
            <h3>Completion Rate</h3>
            <div class="number">
                <?php 
                $rate = ($stats['total_rides'] > 0) ? round(($stats['completed_rides'] / $stats['total_rides']) * 100) : 0;
                echo $rate . '%';
                ?>
            </div>
        </div>
    </div>

    <div class="two-column">
        <!-- Personal Information -->
        <div class="card">
            <h2>Personal Information</h2>
            
            <div class="info-row">
                <label>Email:</label>
                <value><?php echo htmlspecialchars($driver['email']); ?></value>
            </div>
            <div class="info-row">
                <label>Phone:</label>
                <value><?php echo htmlspecialchars($driver['phone']); ?></value>
            </div>
            <div class="info-row">
                <label>Date of Birth:</label>
                <value><?php echo $driver['dob'] ? date('d-m-Y', strtotime($driver['dob'])) : '—'; ?></value>
            </div>
            <div class="info-row">
                <label>Gender:</label>
                <value><?php echo htmlspecialchars($driver['gender'] ?: '—'); ?></value>
            </div>
            <div class="info-row">
                <label>Location:</label>
                <value><?php echo htmlspecialchars($driver['location']); ?></value>
            </div>
            <div class="info-row">
                <label>Address:</label>
                <value><?php echo htmlspecialchars($driver['address']); ?></value>
            </div>
        </div>

        <!-- License & ID Information -->
        <div class="card">
            <h2>License & Identification</h2>
            
            <div class="info-row">
                <label>Driving License No:</label>
                <value><?php echo htmlspecialchars($driver['driving_license_no']); ?></value>
            </div>
            <div class="info-row">
                <label>License Expiry:</label>
                <value>
                    <?php 
                    $expiry = strtotime($driver['license_expiry']);
                    $now = time();
                    if ($expiry < $now) {
                        echo '<span style="color: #dc3545;"><strong>EXPIRED</strong></span>';
                    } else {
                        echo date('d-m-Y', $expiry);
                    }
                    ?>
                </value>
            </div>
            <div class="info-row">
                <label>ID Type:</label>
                <value><?php echo htmlspecialchars($driver['id_type'] ?: '—'); ?></value>
            </div>
            <div class="info-row">
                <label>ID Number:</label>
                <value><?php echo htmlspecialchars($driver['id_no'] ?: '—'); ?></value>
            </div>
            <div class="info-row">
                <label>Aadhar Number:</label>
                <value><?php echo htmlspecialchars($driver['aadhar_no'] ?: '—'); ?></value>
            </div>
            <div class="info-row">
                <label>Assigned Car:</label>
                <value><?php echo $driver['assigned_car_number'] ? htmlspecialchars($driver['assigned_car_number']) : '<span style="color: #999;">Not assigned</span>'; ?></value>
            </div>
        </div>
    </div>

    <!-- Emergency Contact -->
    <div class="card">
        <h2>Emergency Contact</h2>
        
        <div class="info-row">
            <label>Name:</label>
            <value><?php echo htmlspecialchars($driver['emergency_contact_name'] ?: '—'); ?></value>
        </div>
        <div class="info-row">
            <label>Phone:</label>
            <value><?php echo htmlspecialchars($driver['emergency_contact_phone'] ?: '—'); ?></value>
        </div>
    </div>

    <!-- Recent Rides -->
    <div class="card">
        <h2>Recent Rides</h2>
        
        <?php if ($bookings->num_rows > 0): ?>
            <table>
                <thead>
                    <tr>
                        <th>Booking ID</th>
                        <th>Passenger</th>
                        <th>Vehicle</th>
                        <th>Date</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($booking = $bookings->fetch_assoc()): ?>
                        <tr>
                            <td>#<?php echo $booking['booking_id']; ?></td>
                            <td><?php echo htmlspecialchars($booking['user_name']); ?></td>
                            <td><?php echo htmlspecialchars($booking['vehicle_name']); ?></td>
                            <td><?php echo date('d-m-Y', strtotime($booking['start_date'])); ?></td>
                            <td><?php echo htmlspecialchars($booking['status']); ?></td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        <?php else: ?>
            <div class="no-data">
                <p>No rides assigned yet.</p>
            </div>
        <?php endif; ?>
    </div>

    <!-- Account Details -->
    <div class="card">
        <h2>Account Timeline</h2>
        
        <div class="info-row">
            <label>Account Created:</label>
            <value><?php echo date('d-m-Y H:i', strtotime($driver['created_at'])); ?></value>
        </div>
        <div class="info-row">
            <label>Last Updated:</label>
            <value><?php echo date('d-m-Y H:i', strtotime($driver['updated_at'])); ?></value>
        </div>
    </div>

    <!-- Action Buttons -->
    <div class="action-buttons">
        <a href="driver_tab.php" class="btn btn-secondary">Back to List</a>
    </div>
</div>

</body>
</html>
