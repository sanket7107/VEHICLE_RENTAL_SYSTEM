<?php
session_start();
if (!isset($_SESSION['uname'])) {
    header("Location: ../adminlogin.php");
    exit();
}
include '../includes/config.php';
include '../includes/fraud_detection_service.php';

$fraud_service = new FraudDetectionService();

// Handle booking cancellation
$cancel_message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cancel_booking'])) {
    $booking_id = intval($_POST['booking_id']);
    $cancel_reason = $conn->real_escape_string($_POST['cancel_reason']);
    $cancel_notes = $conn->real_escape_string($_POST['cancel_notes'] ?? '');
    
    $combined_reason = $cancel_reason;
    if (!empty($cancel_notes)) {
        $combined_reason .= " | Notes: " . $cancel_notes;
    }
    
    $update_query = "UPDATE bookings SET status = 'Cancelled', cancellation_reason = ? WHERE booking_id = ?";
    $stmt = $conn->prepare($update_query);
    $stmt->bind_param("si", $combined_reason, $booking_id);
    
    if ($stmt->execute()) {
        $cancel_message = '<div style="background:#d4edda; color:#155724; padding:12px; border-radius:4px; margin-bottom:15px; border-left:4px solid #28a745;">✅ Booking #' . $booking_id . ' has been cancelled successfully due to fraud detection.</div>';
    } else {
        $cancel_message = '<div style="background:#f8d7da; color:#721c24; padding:12px; border-radius:4px; margin-bottom:15px; border-left:4px solid #dc3545;">❌ Error cancelling booking. Please try again.</div>';
    }
}

// Handle ML service startup request
$service_startup_message = '';
if (isset($_POST['start_ml_service'])) {
    $startup_url = '../start_ml_service_backend.php';
    $response = @file_get_contents($startup_url);
    $result = json_decode($response, true);
    
    if ($result && isset($result['status'])) {
        if ($result['status'] === 'success') {
            $service_startup_message = '<div style="background:#d4edda;color:#155724;padding:12px;margin:10px 0;border-radius:4px;border-left:3px solid #28a745;">✅ ' . htmlspecialchars($result['message']) . '</div>';
            // Refresh service availability check
            sleep(1);
        } else if ($result['status'] === 'pending') {
            $service_startup_message = '<div style="background:#fff3cd;color:#856404;padding:12px;margin:10px 0;border-radius:4px;border-left:3px solid #ffc107;">⏳ ' . htmlspecialchars($result['message']) . '</div>';
        } else {
            $service_startup_message = '<div style="background:#f8d7da;color:#721c24;padding:12px;margin:10px 0;border-radius:4px;border-left:3px solid #dc3545;">❌ ' . htmlspecialchars($result['message']) . '</div>';
        }
    }
}

$ml_service_available = $fraud_service->isServiceAvailable();
$model_status = $ml_service_available ? $fraud_service->getModelStatus() : null;

$fraud_flags = [];
$ml_predictions = [];
$fraudulent_bookings = []; // Store detailed booking info

// Get recent bookings for ML analysis
$recent_bookings_query = "SELECT
    b.booking_id,
    b.user_id,
    b.vehicle_type,
    b.vehicle_id,
    b.start_date,
    b.end_date,
    b.total_price,
    b.status,
    u.full_name,
    u.email,
    u.phone,
    u.verification_status,
    u.location
FROM bookings b
LEFT JOIN users u ON b.user_id = u.user_id
WHERE b.start_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
ORDER BY b.start_date DESC";

$recent_result = $conn->query($recent_bookings_query);

// Analyze each booking with ML model
if ($recent_result) {
    while ($booking = $recent_result->fetch_assoc()) {
        $ml_result = $fraud_service->predictFraud($booking);
        $ml_predictions[] = array_merge($booking, $ml_result);

        // Add to fraud flags if ML detects fraud
        if ($ml_result['is_fraud'] && $ml_result['fraud_probability'] > 0.3) {
            $severity = $ml_result['fraud_probability'] > 0.8 ? 'high' : 'medium';
            $fraud_flags[] = [
                'type' => 'ML Detected Fraud',
                'severity' => $severity,
                'user_id' => $booking['user_id'],
                'user_name' => $booking['full_name'] ?: 'Guest',
                'email' => $booking['email'] ?: 'N/A',
                'details' => sprintf(
                    "ML Model detected fraud with %.1f%% probability. Confidence: %s",
                    $ml_result['fraud_probability'] * 100,
                    $ml_result['confidence']
                ),
                'booking_ids' => $booking['booking_id'],
                'risk_score' => (int)($ml_result['fraud_probability'] * 100),
                'ml_reasons' => $ml_result['reasons'] ?? []
            ];
            
            // Store full booking details for cancellation
            $fraudulent_bookings[] = [
                'booking_id' => $booking['booking_id'],
                'user_id' => $booking['user_id'],
                'user_name' => $booking['full_name'] ?: 'Guest User',
                'email' => $booking['email'] ?: 'N/A',
                'phone' => $booking['phone'] ?: 'N/A',
                'vehicle_type' => $booking['vehicle_type'],
                'start_date' => $booking['start_date'],
                'end_date' => $booking['end_date'],
                'total_price' => $booking['total_price'],
                'status' => $booking['status'],
                'risk_score' => (int)($ml_result['fraud_probability'] * 100),
                'location' => $booking['location'] ?: 'N/A'
            ];
        }
    }
}

// Fallback: Rule-based detection (original logic)
if (empty($fraud_flags) || !$ml_service_available) {
    // 1. Multiple bookings from same user in short time
    $multiple_bookings_query = "SELECT
        b.user_id,
        u.full_name,
        u.email,
        COUNT(*) as booking_count,
        GROUP_CONCAT(b.booking_id) as booking_ids,
        MIN(b.start_date) as first_booking,
        MAX(b.start_date) as last_booking,
        DATEDIFF(MAX(b.start_date), MIN(b.start_date)) as days_span
    FROM bookings b
    LEFT JOIN users u ON b.user_id = u.user_id
    WHERE b.start_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
    GROUP BY b.user_id
    HAVING booking_count > 3 AND days_span < 7";

    $multiple_result = $conn->query($multiple_bookings_query);
    while ($row = $multiple_result->fetch_assoc()) {
        $fraud_flags[] = [
            'type' => 'Multiple Rapid Bookings',
            'severity' => 'high',
            'user_id' => $row['user_id'],
            'user_name' => $row['full_name'] ?: 'Guest',
            'email' => $row['email'] ?: 'N/A',
            'details' => "User made {$row['booking_count']} bookings within {$row['days_span']} days",
            'booking_ids' => $row['booking_ids'],
            'risk_score' => min(100, $row['booking_count'] * 20)
        ];
    }

    // 2. Overlapping bookings (same vehicle or same user)
    $overlapping_query = "SELECT
        b1.booking_id as booking1_id,
        b2.booking_id as booking2_id,
        b1.user_id,
        u.full_name,
        u.email,
        b1.vehicle_type,
        b1.vehicle_id,
        b1.start_date as start1,
        b1.end_date as end1,
        b2.start_date as start2,
        b2.end_date as end2
    FROM bookings b1
    JOIN bookings b2 ON (
        (b1.user_id = b2.user_id OR (b1.vehicle_type = b2.vehicle_type AND b1.vehicle_id = b2.vehicle_id))
        AND b1.booking_id < b2.booking_id
        AND (
            (b1.start_date <= b2.end_date AND b1.end_date >= b2.start_date)
        )
    )
    LEFT JOIN users u ON b1.user_id = u.user_id
    WHERE b1.status != 'Cancelled' AND b2.status != 'Cancelled'";

    $overlapping_result = $conn->query($overlapping_query);
    while ($row = $overlapping_result->fetch_assoc()) {
        $fraud_flags[] = [
            'type' => 'Overlapping Bookings',
            'severity' => 'high',
            'user_id' => $row['user_id'],
            'user_name' => $row['full_name'] ?: 'Guest',
            'email' => $row['email'] ?: 'N/A',
            'details' => "Booking #{$row['booking1_id']} overlaps with #{$row['booking2_id']} for {$row['vehicle_type']}",
            'booking_ids' => "{$row['booking1_id']},{$row['booking2_id']}",
            'risk_score' => 85
        ];
    }

    // 3. Unusually high booking amounts
    $high_amount_query = "SELECT
        b.*,
        u.full_name,
        u.email,
        DATEDIFF(b.end_date, b.start_date) as days_diff
    FROM bookings b
    LEFT JOIN users u ON b.user_id = u.user_id
    WHERE b.total_price > (
        SELECT AVG(total_price) * 3 FROM bookings WHERE vehicle_type = b.vehicle_type
    )
    AND b.start_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)";

    $high_amount_result = $conn->query($high_amount_query);
    while ($row = $high_amount_result->fetch_assoc()) {
        $fraud_flags[] = [
            'type' => 'Unusually High Amount',
            'severity' => 'medium',
            'user_id' => $row['user_id'],
            'user_name' => $row['full_name'] ?: 'Guest',
            'email' => $row['email'] ?: 'N/A',
            'details' => "Booking amount ₹" . number_format($row['total_price'], 2) . " is unusually high for {$row['days_diff']} days",
            'booking_ids' => $row['booking_id'],
            'risk_score' => 60
        ];
    }

    // 4. Very long bookings
    $long_booking_query = "SELECT
        b.*,
        u.full_name,
        u.email,
        DATEDIFF(b.end_date, b.start_date) as days_diff
    FROM bookings b
    LEFT JOIN users u ON b.user_id = u.user_id
    WHERE DATEDIFF(b.end_date, b.start_date) > 30
    AND b.start_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)";

    $long_result = $conn->query($long_booking_query);
    while ($row = $long_result->fetch_assoc()) {
        $fraud_flags[] = [
            'type' => 'Very Long Booking Period',
            'severity' => 'medium',
            'user_id' => $row['user_id'],
            'user_name' => $row['full_name'] ?: 'Guest',
            'email' => $row['email'] ?: 'N/A',
            'details' => "Booking for {$row['days_diff']} days (unusually long period)",
            'booking_ids' => $row['booking_id'],
            'risk_score' => 50
        ];
    }

    // 5. Same day multiple bookings
    $same_day_query = "SELECT
        b.user_id,
        u.full_name,
        u.email,
        DATE(b.start_date) as booking_date,
        COUNT(*) as same_day_count,
        GROUP_CONCAT(b.booking_id) as booking_ids,
        SUM(b.total_price) as total_amount
    FROM bookings b
    LEFT JOIN users u ON b.user_id = u.user_id
    WHERE b.start_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
    GROUP BY b.user_id, DATE(b.start_date)
    HAVING same_day_count > 2";

    $same_day_result = $conn->query($same_day_query);
    while ($row = $same_day_result->fetch_assoc()) {
        $fraud_flags[] = [
            'type' => 'Multiple Same-Day Bookings',
            'severity' => 'high',
            'user_id' => $row['user_id'],
            'user_name' => $row['full_name'] ?: 'Guest',
            'email' => $row['email'] ?: 'N/A',
            'details' => "{$row['same_day_count']} bookings on {$row['booking_date']} totaling ₹" . number_format($row['total_amount'], 2),
            'booking_ids' => $row['booking_ids'],
            'risk_score' => min(100, $row['same_day_count'] * 25)
        ];
    }

    // 6. Guest users with high-value bookings
    $guest_high_value_query = "SELECT
        b.*,
        'Guest User' as full_name,
        'N/A' as email
    FROM bookings b
    WHERE b.user_id IS NULL
    AND b.total_price > 5000
    AND b.start_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)";

    $guest_result = $conn->query($guest_high_value_query);
    while ($row = $guest_result->fetch_assoc()) {
        $fraud_flags[] = [
            'type' => 'Guest High-Value Booking',
            'severity' => 'medium',
            'user_id' => null,
            'user_name' => 'Guest User',
            'email' => 'N/A',
            'details' => "Guest booking with high value: ₹" . number_format($row['total_price'], 2),
            'booking_ids' => $row['booking_id'],
            'risk_score' => 55
        ];
    }
}

// Sort by risk score
usort($fraud_flags, function($a, $b) {
    return $b['risk_score'] - $a['risk_score'];
});

$total_flags = count($fraud_flags);
$high_severity = count(array_filter($fraud_flags, function($f) { return $f['severity'] == 'high'; }));
$medium_severity = count(array_filter($fraud_flags, function($f) { return $f['severity'] == 'medium'; }));

// Collect all fraudulent booking IDs and fetch their details
if (!empty($fraud_flags)) {
    $all_booking_ids = [];
    foreach ($fraud_flags as $flag) {
        $booking_ids_list = explode(',', $flag['booking_ids']);
        $all_booking_ids = array_merge($all_booking_ids, $booking_ids_list);
    }
    $all_booking_ids = array_unique(array_filter($all_booking_ids));
    
    if (!empty($all_booking_ids)) {
        $booking_ids_str = implode(',', $all_booking_ids);
        $fraudulent_query = "SELECT
            b.booking_id,
            b.user_id,
            b.vehicle_type,
            b.vehicle_id,
            b.start_date,
            b.end_date,
            b.total_price,
            b.status,
            u.full_name,
            u.email,
            u.phone,
            u.location
        FROM bookings b
        LEFT JOIN users u ON b.user_id = u.user_id
        WHERE b.booking_id IN ($booking_ids_str)
        ORDER BY b.start_date DESC";
        
        $fraudulent_result = $conn->query($fraudulent_query);
        if ($fraudulent_result) {
            while ($fraud_booking = $fraudulent_result->fetch_assoc()) {
                // Find the risk score for this booking from fraud_flags
                $risk_score = 0;
                foreach ($fraud_flags as $flag) {
                    if (strpos($flag['booking_ids'], $fraud_booking['booking_id']) !== false) {
                        $risk_score = $flag['risk_score'];
                        break;
                    }
                }
                
                $fraudulent_bookings[] = [
                    'booking_id' => $fraud_booking['booking_id'],
                    'user_id' => $fraud_booking['user_id'],
                    'user_name' => $fraud_booking['full_name'] ?: 'Guest User',
                    'email' => $fraud_booking['email'] ?: 'N/A',
                    'phone' => $fraud_booking['phone'] ?: 'N/A',
                    'vehicle_type' => $fraud_booking['vehicle_type'],
                    'start_date' => $fraud_booking['start_date'],
                    'end_date' => $fraud_booking['end_date'],
                    'total_price' => $fraud_booking['total_price'],
                    'status' => $fraud_booking['status'],
                    'risk_score' => $risk_score,
                    'location' => $fraud_booking['location'] ?: 'N/A'
                ];
            }
        }
    }
}

// Handle model training request
$training_message = '';
if (isset($_POST['train_model'])) {
    $train_result = $fraud_service->trainModel();
    if ($train_result && isset($train_result['message'])) {
        $training_message = '<div style="background:#d4edda;color:#155724;padding:10px;margin:10px 0;border-radius:4px;border-left:3px solid #28a745;">✅ ' . htmlspecialchars($train_result['message']) . '</div>';
    } elseif ($train_result && isset($train_result['error'])) {
        $error_msg = $train_result['error'];
        // Check if insufficient data error
        if (strpos($error_msg, 'Insufficient data') !== false || strpos($error_msg, 'need at least') !== false) {
            $training_message = '<div style="background:#fff3cd;color:#856404;padding:10px;margin:10px 0;border-radius:4px;border-left:3px solid #ffc107;">⚠️ Insufficient booking data to train the model. ';
            $training_message .= '<br><strong>Solution:</strong> Run this command to generate 40 sample bookings: <code>php generate_sample_bookings.php</code>';
            $training_message .= '<br>Then click "Retrain ML Model" again.</div>';
        } else {
            $training_message = '<div style="background:#f8d7da;color:#721c24;padding:10px;margin:10px 0;border-radius:4px;border-left:3px solid #dc3545;">❌ Model training error: ' . htmlspecialchars($error_msg) . '</div>';
        }
    } else {
        $training_message = '<div style="background:#f8d7da;color:#721c24;padding:10px;margin:10px 0;border-radius:4px;border-left:3px solid #dc3545;">❌ Model training failed</div>';
    }
    // Refresh model status
    $model_status = $fraud_service->getModelStatus();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Fraud Detection | ZHOOMiGO Admin</title>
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
    padding:25px;
    margin-bottom:20px;
    box-shadow:0 2px 4px rgba(0,0,0,0.1);
}
.card h3{
    margin-top:0;
    color:#1c3655;
    border-bottom:2px solid #1c3655;
    padding-bottom:10px;
}
.stats-grid{
    display:grid;
    grid-template-columns:repeat(auto-fit,minmax(200px,1fr));
    gap:20px;
    margin-bottom:30px;
}
.stat-card{
    padding:20px;
    border-radius:8px;
    text-align:center;
    color:#fff;
}
.stat-card h2{
    margin:0;
    font-size:32px;
}
.stat-card p{
    margin:5px 0 0;
    opacity:0.9;
}
.stat-card.danger{
    background:linear-gradient(135deg,#ee0979 0%,#ff6a00 100%);
}
.stat-card.warning{
    background:linear-gradient(135deg,#f093fb 0%,#f5576c 100%);
}
.stat-card.info{
    background:linear-gradient(135deg,#4facfe 0%,#00f2fe 100%);
}
.stat-card.success{
    background:linear-gradient(135deg,#43e97b 0%,#38f9d7 100%);
}
.fraud-item{
    border-left:4px solid #dc3545;
    padding:15px;
    margin-bottom:15px;
    background:#fff3cd;
    border-radius:4px;
}
.fraud-item.medium{
    border-left-color:#ffc107;
    background:#fffbf0;
}
.fraud-item.high{
    border-left-color:#dc3545;
    background:#ffe6e6;
}
.severity-badge{
    display:inline-block;
    padding:4px 10px;
    border-radius:12px;
    font-size:11px;
    font-weight:bold;
    text-transform:uppercase;
    margin-right:10px;
}
.severity-high{
    background:#dc3545;
    color:#fff;
}
.severity-medium{
    background:#ffc107;
    color:#000;
}
.risk-score{
    display:inline-block;
    padding:5px 12px;
    background:#333;
    color:#fff;
    border-radius:15px;
    font-weight:bold;
    float:right;
}
.btn{
    display:inline-block;
    padding:6px 12px;
    background:#1c3655;
    color:#fff;
    text-decoration:none;
    border-radius:4px;
    font-size:12px;
    margin-top:10px;
    margin-right:5px;
    border:none;
    cursor:pointer;
}
.btn:hover{
    background:#152a44;
}
.btn-success{
    background:#28a745;
}
.btn-success:hover{
    background:#218838;
}
.btn-danger{
    background:#dc3545;
}
.btn-danger:hover{
    background:#c82333;
}
.btn-secondary{
    background:#6c757d;
}
.btn-secondary:hover{
    background:#5a6268;
}
.btn-cancel{
    background:#dc3545;
    color:#fff;
    padding:6px 12px;
    border:none;
    border-radius:4px;
    cursor:pointer;
    font-weight:bold;
    font-size:12px;
    transition:background 0.3s;
}
.btn-cancel:hover{
    background:#c82333;
}
.btn-warning{
    background:#ffc107;
    color:#000;
}
.btn-warning:hover{
    background:#e0a800;
}
.empty-state{
    text-align:center;
    padding:40px;
    color:#666;
}
.empty-state-icon{
    font-size:64px;
    margin-bottom:20px;
}
.ml-status{
    padding:15px;
    border-radius:8px;
    margin-bottom:20px;
    border-left:4px solid #17a2b8;
}
.ml-status.online{
    background:#d1ecf1;
    border-left-color:#17a2b8;
}
.ml-status.offline{
    background:#f8d7da;
    border-left-color:#dc3545;
}
.ml-metrics{
    display:grid;
    grid-template-columns:repeat(auto-fit,minmax(150px,1fr));
    gap:15px;
    margin-top:15px;
}
.metric-item{
    text-align:center;
    padding:10px;
    background:#f8f9fa;
    border-radius:6px;
}
.metric-item strong{
    display:block;
    font-size:18px;
    color:#1c3655;
}
.metric-item small{
    color:#666;
}
</style>
</head>
<body>

<div class="topbar">
    <h2>🔒 Advanced Fraud Detection System</h2>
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
    <!-- ML Service Status -->
    <div class="card">
        <h3>🤖 Machine Learning Service Status</h3>
        <?php if ($ml_service_available): ?>
            <div class="ml-status online">
                <strong>✅ ML Service Online</strong>
                <?php if ($model_status && $model_status['model_loaded']): ?>
                    <p>AI Model is loaded and active. Using advanced fraud detection algorithms.</p>
                    <div class="ml-metrics">
                        <div class="metric-item">
                            <strong><?php echo count($ml_predictions); ?></strong>
                            <small>Bookings Analyzed</small>
                        </div>
                        <div class="metric-item">
                            <strong><?php echo count(array_filter($ml_predictions, function($p) { return $p['is_fraud']; })); ?></strong>
                            <small>Flagged as Fraud</small>
                        </div>
                        <div class="metric-item">
                            <strong><?php echo round(array_sum(array_column($ml_predictions, 'fraud_probability')) / count($ml_predictions) * 100, 1); ?>%</strong>
                            <small>Avg Risk Score</small>
                        </div>
                    </div>
                <?php else: ?>
                    <p>⚠️ ML Service is online but no trained model found. Using rule-based detection as fallback.</p>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div class="ml-status offline">
                <strong>❌ ML Service Offline</strong>
                <p>The machine learning service is not available. Using rule-based fraud detection only.</p>
                <?php echo $service_startup_message; ?>
                <div style="margin-top:15px;">
                    <form method="post" style="display:inline;">
                        <button type="submit" name="start_ml_service" class="btn btn-warning" style="padding:10px 20px;background:#ffc107;color:#333;border:none;border-radius:4px;cursor:pointer;font-weight:bold;">
                            ▶️ Start ML Service
                        </button>
                    </form>
                    <small style="display:block;margin-top:10px;color:#666;">
                        Click to start the service, or manually run: <code>start_ml_service.bat</code>
                    </small>
                </div>
            </div>
        <?php endif; ?>

        <?php echo $training_message; ?>

        <form method="post" style="margin-top:15px;">
            <button type="submit" name="train_model" class="btn btn-success">
                🔄 Retrain ML Model
            </button>
            <small style="margin-left:10px; color:#666;">
                <?php echo $ml_service_available ? 'Retrain the AI model with latest booking data for improved accuracy.' : 'Run local training even if the ML service is offline; start the service after training.'; ?>
            </small>
        </form>
    </div>

    <div class="stats-grid">
        <div class="stat-card danger">
            <h2><?php echo $total_flags; ?></h2>
            <p>Total Suspicious Activities</p>
        </div>
        <div class="stat-card warning">
            <h2><?php echo $high_severity; ?></h2>
            <p>High Severity Flags</p>
        </div>
        <div class="stat-card info">
            <h2><?php echo $medium_severity; ?></h2>
            <p>Medium Severity Flags</p>
        </div>
        <?php if ($ml_service_available && $model_status && $model_status['model_loaded']): ?>
        <div class="stat-card success">
            <h2>AI</h2>
            <p>ML Model Active</p>
        </div>
        <?php endif; ?>
    </div>

    <!-- Fraudulent Bookings Display Section -->
    <div class="card">
        <h3>🚫 Fraudulent Bookings to Action</h3>
        
        <?php echo $cancel_message; ?>
        
        <?php if (!empty($fraudulent_bookings)): ?>
            <div style="overflow-x: auto;">
                <table style="width:100%; border-collapse:collapse; margin-bottom:20px;">
                    <thead>
                        <tr style="background:#f8f9fa; border-bottom:2px solid #1c3655;">
                            <th style="padding:12px; text-align:left; color:#1c3655;">Booking ID</th>
                            <th style="padding:12px; text-align:left; color:#1c3655;">User</th>
                            <th style="padding:12px; text-align:left; color:#1c3655;">Email</th>
                            <th style="padding:12px; text-align:left; color:#1c3655;">Vehicle</th>
                            <th style="padding:12px; text-align:left; color:#1c3655;">Dates</th>
                            <th style="padding:12px; text-align:left; color:#1c3655;">Amount</th>
                            <th style="padding:12px; text-align:left; color:#1c3655;">Risk</th>
                            <th style="padding:12px; text-align:center; color:#1c3655;">Status</th>
                            <th style="padding:12px; text-align:center; color:#1c3655;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($fraudulent_bookings as $booking): ?>
                        <tr style="border-bottom:1px solid #ddd; <?php echo $booking['status'] === 'Cancelled' ? 'background:#ffe6e6;' : ''; ?>">
                            <td style="padding:12px;"><strong>#<?php echo $booking['booking_id']; ?></strong></td>
                            <td style="padding:12px;">
                                <div><?php echo htmlspecialchars($booking['user_name']); ?></div>
                                <small style="color:#666;"><?php echo htmlspecialchars($booking['phone']); ?></small>
                            </td>
                            <td style="padding:12px;">
                                <small><?php echo htmlspecialchars($booking['email']); ?></small>
                            </td>
                            <td style="padding:12px;">
                                <strong><?php echo htmlspecialchars($booking['vehicle_type']); ?></strong>
                            </td>
                            <td style="padding:12px; font-size:12px;">
                                <?php echo date('M d, Y', strtotime($booking['start_date'])); ?><br>
                                to<br>
                                <?php echo date('M d, Y', strtotime($booking['end_date'])); ?>
                            </td>
                            <td style="padding:12px; text-align:right;">
                                <strong>₹<?php echo number_format($booking['total_price'], 2); ?></strong>
                            </td>
                            <td style="padding:12px; text-align:center;">
                                <span style="background:<?php echo $booking['risk_score'] > 70 ? '#dc3545' : ($booking['risk_score'] > 40 ? '#ffc107' : '#17a2b8'); ?>; color:#fff; padding:4px 10px; border-radius:4px; font-size:11px; font-weight:bold;">
                                    <?php echo $booking['risk_score']; ?>%
                                </span>
                            </td>
                            <td style="padding:12px; text-align:center;">
                                <span style="padding:4px 10px; border-radius:4px; font-size:11px; font-weight:bold; <?php echo $booking['status'] === 'Cancelled' ? 'background:#dc3545; color:#fff;' : 'background:#ffc107; color:#000;'; ?>">
                                    <?php echo $booking['status']; ?>
                                </span>
                            </td>
                            <td style="padding:12px; text-align:center;">
                                <?php if ($booking['status'] !== 'Cancelled'): ?>
                                <button type="button" class="btn-cancel" onclick="showCancelModal(<?php echo $booking['booking_id']; ?>, '<?php echo htmlspecialchars($booking['user_name']); ?>')">
                                    ❌ Cancel
                                </button>
                                <?php else: ?>
                                <span style="color:#666; font-size:12px;">Cancelled</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- Cancel Booking Modal -->
            <div id="cancelModal" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.5); z-index:1000; justify-content:center; align-items:center;">
                <div style="background:#fff; padding:30px; border-radius:8px; max-width:500px; width:90%;">
                    <h3 style="margin-top:0; color:#dc3545;">⚠️ Cancel Booking</h3>
                    <p id="cancelUserInfo" style="color:#666; margin:15px 0;"></p>
                    
                    <form method="post" style="margin:20px 0;">
                        <input type="hidden" name="booking_id" id="booking_id_input" value="">
                        
                        <div style="margin-bottom:15px;">
                            <label for="cancel_reason" style="display:block; margin-bottom:8px; font-weight:bold;">Reason for Cancellation:</label>
                            <select name="cancel_reason" id="cancel_reason" required style="width:100%; padding:8px; border:1px solid #ddd; border-radius:4px; padding:10px;">
                                <option value="">-- Select Reason --</option>
                                <option value="Fraud Detected - Suspicious Activity">Fraud Detected - Suspicious Activity</option>
                                <option value="Fraud Detected - Pattern Matching">Fraud Detected - Pattern Matching</option>
                                <option value="Fraud Detected - ML Model Alert">Fraud Detected - ML Model Alert</option>
                                <option value="High Risk Score - Requires Verification">High Risk Score - Requires Verification</option>
                                <option value="User Unverified - High Value Booking">User Unverified - High Value Booking</option>
                                <option value="Overlapping Bookings Detected">Overlapping Bookings Detected</option>
                                <option value="Admin Review Required">Admin Review Required</option>
                                <option value="Other">Other - Please Specify</option>
                            </select>
                        </div>

                        <div style="margin-bottom:20px;">
                            <label for="cancel_notes" style="display:block; margin-bottom:8px; font-weight:bold;">Additional Notes:</label>
                            <textarea name="cancel_notes" id="cancel_notes" style="width:100%; padding:10px; border:1px solid #ddd; border-radius:4px; min-height:80px; font-family:Arial;"></textarea>
                        </div>

                        <div style="display:flex; gap:10px;">
                            <button type="submit" name="cancel_booking" value="1" class="btn btn-danger" style="flex:1; background:#dc3545; padding:10px; color:#fff; border:none; border-radius:4px; cursor:pointer; font-weight:bold;">
                                Confirm Cancel Booking
                            </button>
                            <button type="button" class="btn btn-secondary" onclick="closeCancelModal()" style="flex:1; background:#6c757d; padding:10px; color:#fff; border:none; border-radius:4px; cursor:pointer; font-weight:bold;">
                                Keep Booking
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <script>
            function showCancelModal(bookingId, userName) {
                document.getElementById('booking_id_input').value = bookingId;
                document.getElementById('cancelUserInfo').textContent = 'You are about to cancel booking #' + bookingId + ' for ' + userName;
                document.getElementById('cancelModal').style.display = 'flex';
            }
            
            function closeCancelModal() {
                document.getElementById('cancelModal').style.display = 'none';
            }
            
            window.onclick = function(event) {
                const modal = document.getElementById('cancelModal');
                if (event.target === modal) {
                    modal.style.display = 'none';
                }
            }
            </script>
        <?php else: ?>
            <div class="empty-state" style="padding:40px; text-align:center; color:#666;">
                <div style="font-size:64px; margin-bottom:20px;">✨</div>
                <h3>No Fraudulent Bookings Detected</h3>
                <p>All bookings appear to be legitimate. Great job maintaining a safe marketplace!</p>
            </div>
        <?php endif; ?>
    </div>

    </div>
</div>

</body>
</html>
