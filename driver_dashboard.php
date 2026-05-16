<?php
// Include secure session helper
include_once __DIR__ . '/includes/session_helper.php';
require_driver_login();

include 'db.php';

$driver_id = $_SESSION['driver_id'];

// Verify driver exists and is valid
$driver_check = $conn->query("SELECT driver_id FROM drivers WHERE driver_id = $driver_id AND status != 'deleted'");
if (!$driver_check || $driver_check->num_rows === 0) {
    logout_and_redirect('driver_login.php');
}

// Prevent browser caching - critical for protecting session pages
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Cache-Control: post-check=0, pre-check=0', false);
header('Pragma: no-cache');
header('Expires: Mon, 26 Jul 1997 05:00:00 GMT');
header('Last-Modified: ' . gmdate('D, d M Y H:i:s') . ' GMT');
header('ETag: ' . md5(session_id()));

// Get driver info
$driver_query = "SELECT * FROM drivers WHERE driver_id = ?";
$stmt = mysqli_prepare($conn, $driver_query);
mysqli_stmt_bind_param($stmt, "i", $driver_id);
mysqli_stmt_execute($stmt);
$driver = mysqli_stmt_get_result($stmt)->fetch_assoc();
mysqli_stmt_close($stmt);

// Handle status update
$status_message = '';
if (isset($_POST['update_status'])) {
    $new_status = $_POST['driver_status'];
    $cleaning_notes = trim($_POST['cleaning_notes'] ?? '');
    
    $update_sql = "UPDATE drivers SET status=?, last_status_update=NOW() WHERE driver_id=?";
    $update_stmt = mysqli_prepare($conn, $update_sql);
    
    if ($update_stmt) {
        mysqli_stmt_bind_param($update_stmt, "si", $new_status, $driver_id);
        
        if (mysqli_stmt_execute($update_stmt)) {
            $status_message = "Status updated to: " . $new_status;
            
            // Refresh driver data
            $driver_query = "SELECT * FROM drivers WHERE driver_id = ?";
            $stmt = mysqli_prepare($conn, $driver_query);
            mysqli_stmt_bind_param($stmt, "i", $driver_id);
            mysqli_stmt_execute($stmt);
            $driver = mysqli_stmt_get_result($stmt)->fetch_assoc();
            mysqli_stmt_close($stmt);
            
            // Log the status change if notes provided
            if ($cleaning_notes) {
                $log_sql = "INSERT INTO driver_status_log (driver_id, status, notes, created_at) VALUES (?, ?, ?, NOW())";
                $log_stmt = mysqli_prepare($conn, $log_sql);
                if ($log_stmt) {
                    mysqli_stmt_bind_param($log_stmt, "iss", $driver_id, $new_status, $cleaning_notes);
                    mysqli_stmt_execute($log_stmt);
                    mysqli_stmt_close($log_stmt);
                }
            }
        } else {
            $status_message = "Error updating status: " . mysqli_error($conn);
        }
        mysqli_stmt_close($update_stmt);
    }
}

// Total assigned bookings
$total_bookings = $conn->query("
    SELECT COUNT(*) AS total 
    FROM bookings 
    WHERE driver_id='$driver_id' AND driver_option='with_driver'
")->fetch_assoc()['total'] ?? 0;

// Active bookings (ongoing)
$active_bookings = $conn->query("
    SELECT COUNT(*) AS total 
    FROM bookings 
    WHERE driver_id='$driver_id' AND driver_option='with_driver' AND status IN ('Confirmed', 'In Progress')
")->fetch_assoc()['total'] ?? 0;

// Completed bookings
$completed_bookings = $conn->query("
    SELECT COUNT(*) AS total 
    FROM bookings 
    WHERE driver_id='$driver_id' AND driver_option='with_driver' AND status='Completed'
")->fetch_assoc()['total'] ?? 0;

// Upcoming bookings
$upcoming = $conn->query("
    SELECT b.*, CASE 
        WHEN b.vehicle_type='car' THEN (SELECT CONCAT(brand, ' ', model) FROM cars WHERE car_id=b.vehicle_id)
        WHEN b.vehicle_type='bike' THEN (SELECT CONCAT(brand, ' ', model) FROM bikes WHERE bike_id=b.vehicle_id)
        ELSE b.vehicle_type 
    END as vehicle_name,
    u.full_name as user_name
    FROM bookings b
    LEFT JOIN users u ON b.user_id = u.user_id
    WHERE b.driver_id='$driver_id' AND b.driver_option='with_driver' AND b.status IN ('Confirmed', 'In Progress')
    ORDER BY b.start_date ASC
    LIMIT 5
");
?>

<!DOCTYPE html>
<html>
<head>
    <title>Driver Dashboard - ZHOOMiGO</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        
        body { 
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; 
            background: linear-gradient(135deg, #f4f6f9 0%, #e8ecf1 100%);
            min-height: 100vh;
            color: #333;
        }
        
        .dashboard { 
            max-width: 1200px; 
            margin: 0 auto; 
            padding: 40px 20px; 
        }
        
        .dashboard h2 { 
            font-size: 32px; 
            color: #1c3655; 
            margin-bottom: 10px;
            font-weight: 700;
            letter-spacing: -0.5px;
        }
        
        .nav-links { 
            text-align: center; 
            margin: 25px 0 40px; 
            padding: 15px 0;
            border-bottom: 2px solid rgba(28, 54, 85, 0.1);
        }
        
        .nav-links a { 
            text-decoration: none; 
            color: #1c3655; 
            font-weight: 600;
            margin: 0 20px;
            padding: 8px 0;
            border-bottom: 3px solid transparent;
            transition: all 0.3s ease;
        }
        
        .nav-links a:hover { 
            color: #0f3a77;
            border-bottom-color: #0f3a77;
        }
        
        .stats-grid { 
            display: grid; 
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); 
            gap: 20px; 
            margin-bottom: 40px; 
        }
        
        .stat-card {
            background: white;
            padding: 28px 24px;
            border-radius: 14px;
            box-shadow: 0 8px 24px rgba(15, 23, 42, 0.08);
            text-align: center;
            border-left: 5px solid #0f3a77;
            transition: all 0.3s ease;
        }
        
        .stat-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 12px 32px rgba(15, 23, 42, 0.14);
        }
        
        .stat-card h3 { 
            font-size: 14px; 
            color: #666; 
            margin-bottom: 12px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            font-weight: 600;
        }
        
        .stat-card .number { 
            font-size: 36px; 
            color: #0f3a77; 
            font-weight: 700;
        }
        
        .section { 
            background: white; 
            padding: 32px; 
            border-radius: 14px; 
            box-shadow: 0 8px 24px rgba(15, 23, 42, 0.08);
            margin-bottom: 30px;
        }
        
        .section h2 { 
            margin-top: 0; 
            margin-bottom: 24px;
            color: #1c3655; 
            font-size: 24px;
            font-weight: 700;
        }
        
        .booking-card { 
            background: linear-gradient(135deg, #f8f9fb 0%, #f3f5f9 100%); 
            padding: 20px; 
            border-radius: 12px; 
            margin-bottom: 16px; 
            display: flex; 
            justify-content: space-between; 
            align-items: center;
            border-left: 4px solid #0f3a77;
            transition: all 0.3s ease;
        }
        
        .booking-card:hover {
            background: linear-gradient(135deg, #f0f4fa 0%, #eaeef5 100%);
            box-shadow: 0 6px 16px rgba(15, 23, 42, 0.12);
        }
        
        .booking-card h4 { 
            margin: 0 0 8px; 
            color: #1c3655;
            font-size: 18px;
            font-weight: 700;
        }
        
        .booking-card p { 
            margin: 6px 0; 
            font-size: 14px; 
            color: #555;
            line-height: 1.6;
        }
        
        .booking-info { flex: 1; }
        
        .booking-date { 
            text-align: right; 
            font-size: 13px; 
            color: #888;
            min-width: 200px;
        }
        
        .status-badge { 
            display: inline-block; 
            padding: 6px 14px; 
            border-radius: 20px; 
            font-size: 12px; 
            font-weight: 700;
            margin-top: 8px;
            text-transform: uppercase;
            letter-spacing: 0.3px;
        }
        
        .status-confirmed { 
            background: linear-gradient(135deg, #d4edda 0%, #c3e6cb 100%); 
            color: #155724; 
        }
        
        .status-in_progress { 
            background: linear-gradient(135deg, #cce5ff 0%, #b3d9ff 100%); 
            color: #004085; 
        }
        
        .status-completed { 
            background: linear-gradient(135deg, #d4edda 0%, #c3e6cb 100%); 
            color: #155724; 
        }
        
        .empty-state { 
            text-align: center; 
            padding: 60px 20px; 
            color: #999;
        }
        
        .empty-state-icon { 
            font-size: 48px; 
            margin-bottom: 16px;
        }
        
        .empty-state p { 
            font-size: 16px; 
            color: #888;
        }
        
        .btn {
            display: inline-block;
            padding: 12px 28px;
            background: #0f3a77;
            color: white;
            text-decoration: none;
            border-radius: 8px;
            font-weight: 600;
            font-size: 14px;
            transition: all 0.3s ease;
            border: 2px solid #0f3a77;
            cursor: pointer;
            text-align: center;
        }
        
        .btn:hover {
            background: #1c5eb6;
            border-color: #1c5eb6;
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(15, 58, 119, 0.2);
        }
        
        .btn-secondary {
            background: transparent;
            color: #0f3a77;
            border-color: #0f3a77;
        }
        
        .btn-secondary:hover {
            background: #f0f2f5;
            border-color: #0f3a77;
        }
        
        .status-update-form {
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            margin-top: 15px;
        }
        
        .status-indicator {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 15px;
            padding: 15px;
            background: #f8f9fa;
            border-radius: 8px;
            border-left: 4px solid #0f3a77;
        }
        
        .status-indicator-icon {
            font-size: 24px;
        }
        
        .status-text {
            font-weight: 600;
            color: #333;
        }
        
        .status-value {
            font-weight: bold;
            margin-left: 8px;
        }
        
        .status-active { color: #0b704b; }
        .status-busy { color: #ff6b35; }
        .status-inactive { color: #666; }
        
        @media (max-width: 768px) {
            .stats-grid { grid-template-columns: repeat(2, 1fr); }
            .booking-card { flex-direction: column; align-items: flex-start; }
            .booking-date { text-align: left; margin-top: 12px; }
            .dashboard { padding: 20px 15px; }
            .section { padding: 20px; }
            .stat-card { padding: 20px 16px; }
            .stat-card .number { font-size: 28px; }
        }
    </style>

<body>
<?php include 'headerin.php'; ?>

<div class="dashboard">
    <h2>Welcome, Driver 👋</h2>
    <div class="nav-links">
        <a href="driver_dashboard.php">Dashboard</a> |
        <a href="driver_profile.php">Profile</a> |
        <a href="driver_logout.php">Logout</a>
    </div>
    <div class="cards">
    <!-- Stats Grid -->
    <div class="stats-grid">
        <div class="stat-card">
            <h3>Total Assignments</h3>
            <div class="number"><?php echo $total_bookings; ?></div>
        </div>
        <div class="stat-card">
            <h3>Active Rides</h3>
            <div class="number"><?php echo $active_bookings; ?></div>
        </div>
        <div class="stat-card">
            <h3>Completed Rides</h3>
            <div class="number"><?php echo $completed_bookings; ?></div>
        </div>
        <div class="stat-card">
            <h3>Car Assigned</h3>
            <div class="number"><?php echo !empty($driver['assigned_car_number']) ? '✓' : '—'; ?></div>
        </div>
    </div>

    <!-- Status Update Section -->
    <div class="section">
        <h2>🚗 Update Status</h2>
        <p style="color: #666; margin-bottom: 20px;">Update your availability status after completing rides and vehicle cleaning.</p>
        
        <?php if ($status_message): ?>
            <div style="background: #d4edda; color: #155724; padding: 12px 15px; border-radius: 6px; margin-bottom: 20px; border: 1px solid #badbcc;">
                ✅ <?php echo htmlspecialchars($status_message); ?>
            </div>
        <?php endif; ?>
        
        <div class="status-indicator">
            <div class="status-indicator-icon">📍</div>
            <div>
                <span class="status-text">Current Status:</span> 
                <span class="status-value status-<?php echo strtolower($driver['status']); ?>">
                    <?php echo $driver['status']; ?>
                </span>
            </div>
        </div>
        
        <form method="post" class="status-update-form">
                <div style="margin-bottom: 15px;">
                    <label style="display: block; font-weight: 600; margin-bottom: 8px; color: #333;">Update Status:</label>
                    <select name="driver_status" required style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 6px; font-size: 14px;">
                        <option value="">Select Status</option>
                        <option value="Active" <?php echo $driver['status'] === 'Active' ? 'selected' : ''; ?>>🟢 Active - Available for rides</option>
                        <option value="Busy" <?php echo $driver['status'] === 'Busy' ? 'selected' : ''; ?>>🟡 Busy - Currently on a ride</option>
                        <option value="Inactive" <?php echo $driver['status'] === 'Inactive' ? 'selected' : ''; ?>>🔴 Inactive - Temporarily unavailable</option>
                    </select>
                </div>
                
                <div style="margin-bottom: 15px;">
                    <label style="display: block; font-weight: 600; margin-bottom: 8px; color: #333;">Vehicle Cleaning Notes (Optional):</label>
                    <textarea name="cleaning_notes" placeholder="Describe vehicle cleaning/maintenance performed..." 
                              style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 6px; font-size: 14px; min-height: 60px; resize: vertical;"></textarea>
                    <small style="color: #666; font-size: 12px;">Note: Vehicle must be cleaned and ready before marking as Active</small>
                </div>
                
                <button type="submit" name="update_status" class="btn" style="width: 100%; padding: 12px; font-size: 16px;">
                    🚗 Update Status
                </button>
            </form>
        </div>
    </div>

    <!-- Upcoming Bookings -->
    <div class="section">
        <h2>📋 Upcoming Rides</h2>
        <?php if ($upcoming->num_rows > 0): ?>
            <?php while ($booking = $upcoming->fetch_assoc()): ?>
                <div class="booking-card">
                    <div class="booking-info">
                        <h4><?php echo htmlspecialchars($booking['vehicle_name'] ?? 'Vehicle'); ?></h4>
                        <p><strong>Passenger:</strong> <?php echo htmlspecialchars($booking['user_name'] ?? 'N/A'); ?></p>
                        <p><strong>From:</strong> <?php echo date('M d, Y', strtotime($booking['start_date'])); ?> 
                           <strong>To:</strong> <?php echo date('M d, Y', strtotime($booking['end_date'])); ?></p>
                        <span class="status-badge status-<?php echo strtolower(str_replace(' ', '_', $booking['status'])); ?>">
                            <?php echo $booking['status']; ?>
                        </span>
                    </div>
                    <div class="booking-date">
                        <p style="font-size: 12px; text-align: right;">Booking ID: #<?php echo $booking['booking_id']; ?></p>
                        <a href="booking_details.php?booking_id=<?php echo $booking['booking_id']; ?>" class="btn" style="margin-top: 10px; font-size: 12px; padding: 8px 16px;">View Details</a>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="empty-state">
                <div class="empty-state-icon">📭</div>
                <p>No upcoming rides assigned yet.</p>
            </div>
        <?php endif; ?>
    </div>

    <!-- Profile Section -->
    <div class="section">
        <h2>👤 Driver Information</h2>
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px;">
            <div>
                <p><strong>Name:</strong> <?php echo htmlspecialchars($driver['full_name']); ?></p>
                <p><strong>Email:</strong> <?php echo htmlspecialchars($driver['email']); ?></p>
                <p><strong>Phone:</strong> <?php echo htmlspecialchars($driver['phone']); ?></p>
            </div>
            <div>
                <p><strong>License No:</strong> <?php echo htmlspecialchars($driver['driving_license_no']); ?></p>
                <p><strong>Location:</strong> <?php echo htmlspecialchars($driver['location']); ?></p>
                <p><strong>Car Assigned:</strong> <?php echo !empty($driver['assigned_car_number']) ? htmlspecialchars($driver['assigned_car_number']) : 'Not assigned'; ?></p>
            </div>
        </div>
    </div>
</div>

<?php include 'footerin.php'; ?>
</body>
</html>
