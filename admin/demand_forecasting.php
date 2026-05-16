<?php
session_start();
if (!isset($_SESSION['uname'])) {
    header("Location: ../adminlogin.php");
    exit();
}
include '../includes/config.php';

// Get historical booking data for analysis
$forecast_period = isset($_GET['period']) ? $_GET['period'] : 30; // days to forecast

// Historical data analysis
$historical_query = "SELECT 
    DATE(start_date) as booking_date,
    vehicle_type,
    COUNT(*) as booking_count,
    SUM(total_price) as total_revenue
FROM bookings 
WHERE start_date >= DATE_SUB(CURDATE(), INTERVAL 90 DAY)
GROUP BY DATE(start_date), vehicle_type
ORDER BY booking_date DESC";

$historical_data = $conn->query($historical_query);

// Calculate trends
$daily_bookings = [];
$vehicle_type_bookings = ['car' => 0, 'bike' => 0, 'bus' => 0, 'boat' => 0, 'truck' => 0];
$total_revenue = 0;
$booking_count = 0;

while ($row = $historical_data->fetch_assoc()) {
    $date = $row['booking_date'];
    if (!isset($daily_bookings[$date])) {
        $daily_bookings[$date] = 0;
    }
    $daily_bookings[$date] += $row['booking_count'];
    $booking_count += $row['booking_count'];
    $total_revenue += $row['total_revenue'];
    
    if (isset($vehicle_type_bookings[$row['vehicle_type']])) {
        $vehicle_type_bookings[$row['vehicle_type']] += $row['booking_count'];
    }
}

// Calculate average daily bookings
$days_with_data = count($daily_bookings);
$avg_daily_bookings = $days_with_data > 0 ? $booking_count / $days_with_data : 0;

// Simple moving average for trend
$recent_days = array_slice($daily_bookings, 0, 7, true);
$recent_avg = count($recent_days) > 0 ? array_sum($recent_days) / count($recent_days) : 0;

// Forecast calculation (simple linear trend)
$trend_factor = $recent_avg > 0 ? ($recent_avg / max($avg_daily_bookings, 1)) : 1;
$forecasted_daily = $recent_avg * $trend_factor;
$forecasted_total = $forecasted_daily * $forecast_period;

// Peak day analysis
$day_of_week_stats = [];
$dow_query = "SELECT 
    DAYNAME(start_date) as day_name,
    COUNT(*) as count
FROM bookings 
WHERE start_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
GROUP BY DAYNAME(start_date)
ORDER BY count DESC";
$dow_result = $conn->query($dow_query);
while ($row = $dow_result->fetch_assoc()) {
    $day_of_week_stats[$row['day_name']] = $row['count'];
}

// Monthly trend
$monthly_trend = [];
$month_query = "SELECT 
    DATE_FORMAT(start_date, '%Y-%m') as month,
    COUNT(*) as count,
    SUM(total_price) as revenue
FROM bookings 
WHERE start_date >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
GROUP BY DATE_FORMAT(start_date, '%Y-%m')
ORDER BY month";
$month_result = $conn->query($month_query);
while ($row = $month_result->fetch_assoc()) {
    $monthly_trend[] = $row;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Demand Forecasting | ZHOOMiGO Admin</title>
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
    background:linear-gradient(135deg,#667eea 0%,#764ba2 100%);
    color:#fff;
    padding:20px;
    border-radius:8px;
    text-align:center;
}
.stat-card h2{
    margin:0;
    font-size:32px;
}
.stat-card p{
    margin:5px 0 0;
    opacity:0.9;
}
.stat-card.success{
    background:linear-gradient(135deg,#11998e 0%,#38ef7d 100%);
}
.stat-card.warning{
    background:linear-gradient(135deg,#f093fb 0%,#f5576c 100%);
}
.stat-card.info{
    background:linear-gradient(135deg,#4facfe 0%,#00f2fe 100%);
}
.chart-container{
    background:#f8f9fa;
    padding:15px;
    border-radius:6px;
    margin:15px 0;
}
.bar-chart{
    display:flex;
    align-items:flex-end;
    height:200px;
    gap:10px;
}
.bar{
    flex:1;
    background:linear-gradient(to top,#667eea,#764ba2);
    border-radius:4px 4px 0 0;
    position:relative;
    min-height:20px;
}
.bar-label{
    position:absolute;
    bottom:-25px;
    left:0;
    right:0;
    text-align:center;
    font-size:11px;
    color:#666;
}
.bar-value{
    position:absolute;
    top:-20px;
    left:0;
    right:0;
    text-align:center;
    font-size:11px;
    font-weight:bold;
    color:#333;
}
.forecast-badge{
    display:inline-block;
    padding:8px 15px;
    background:#28a745;
    color:#fff;
    border-radius:20px;
    font-weight:bold;
    margin:10px 5px;
}
.trend-up{color:#28a745;}
.trend-down{color:#dc3545;}
.trend-stable{color:#ffc107;}
table{
    width:100%;
    border-collapse:collapse;
    margin-top:15px;
}
th,td{
    padding:10px;
    text-align:left;
    border-bottom:1px solid #ddd;
}
th{
    background:#f0f2f5;
    font-weight:bold;
}
</style>
</head>
<body>

<div class="topbar">
    <h2>Demand Forecasting & Analytics</h2>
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
    <div class="card">
        <h3>📊 Forecast Period Selection</h3>
        <form method="get" style="display:inline-block;">
            <label>Forecast for next:</label>
            <select name="period" onchange="this.form.submit()">
                <option value="7" <?php echo $forecast_period==7?'selected':''; ?>>7 days</option>
                <option value="30" <?php echo $forecast_period==30?'selected':''; ?>>30 days</option>
                <option value="60" <?php echo $forecast_period==60?'selected':''; ?>>60 days</option>
                <option value="90" <?php echo $forecast_period==90?'selected':''; ?>>90 days</option>
            </select>
        </form>
    </div>

    <div class="stats-grid">
        <div class="stat-card">
            <h2><?php echo number_format($forecasted_total, 0); ?></h2>
            <p>Forecasted Bookings<br>(Next <?php echo $forecast_period; ?> days)</p>
        </div>
        <div class="stat-card success">
            <h2><?php echo number_format($avg_daily_bookings, 1); ?></h2>
            <p>Average Daily Bookings<br>(Last 90 days)</p>
        </div>
        <div class="stat-card warning">
            <h2><?php echo number_format($recent_avg, 1); ?></h2>
            <p>Recent Average<br>(Last 7 days)</p>
        </div>
        <div class="stat-card info">
            <h2><?php echo number_format($total_revenue, 0); ?></h2>
            <p>Total Revenue<br>(Last 90 days)</p>
        </div>
    </div>

    <div class="card">
        <h3>📈 Trend Analysis</h3>
        <p><strong>Current Trend:</strong> 
            <?php 
            if ($recent_avg > $avg_daily_bookings * 1.1) {
                echo '<span class="trend-up">↗️ Increasing</span>';
            } elseif ($recent_avg < $avg_daily_bookings * 0.9) {
                echo '<span class="trend-down">↘️ Decreasing</span>';
            } else {
                echo '<span class="trend-stable">→ Stable</span>';
            }
            ?>
        </p>
        <p><strong>Trend Factor:</strong> <?php echo number_format($trend_factor, 2); ?>x</p>
        <p><strong>Forecasted Daily Average:</strong> <span class="forecast-badge"><?php echo number_format($forecasted_daily, 1); ?> bookings/day</span></p>
    </div>

    <div class="card">
        <h3>🚗 Demand by Vehicle Type</h3>
        <div class="chart-container">
            <div class="bar-chart">
                <?php 
                $max_count = max($vehicle_type_bookings) ?: 1;
                foreach ($vehicle_type_bookings as $type => $count): 
                    $height = ($count / $max_count) * 100;
                ?>
                <div class="bar" style="height:<?php echo $height; ?>%">
                    <span class="bar-value"><?php echo $count; ?></span>
                    <span class="bar-label"><?php echo ucfirst($type); ?></span>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <table>
            <tr>
                <th>Vehicle Type</th>
                <th>Bookings</th>
                <th>Percentage</th>
                <th>Forecast (<?php echo $forecast_period; ?> days)</th>
            </tr>
            <?php 
            $total_type_bookings = array_sum($vehicle_type_bookings);
            foreach ($vehicle_type_bookings as $type => $count): 
                $percentage = $total_type_bookings > 0 ? ($count / $total_type_bookings) * 100 : 0;
                $forecast = ($forecasted_total * $percentage) / 100;
            ?>
            <tr>
                <td><?php echo ucfirst($type); ?></td>
                <td><?php echo $count; ?></td>
                <td><?php echo number_format($percentage, 1); ?>%</td>
                <td><strong><?php echo number_format($forecast, 0); ?></strong></td>
            </tr>
            <?php endforeach; ?>
        </table>
    </div>

    <div class="card">
        <h3>📅 Peak Booking Days</h3>
        <table>
            <tr>
                <th>Day of Week</th>
                <th>Booking Count</th>
                <th>Recommendation</th>
            </tr>
            <?php 
            arsort($day_of_week_stats);
            foreach ($day_of_week_stats as $day => $count): 
                $recommendation = $count > ($booking_count / 7) ? 'High Demand - Increase Inventory' : 'Normal Demand';
            ?>
            <tr>
                <td><strong><?php echo $day; ?></strong></td>
                <td><?php echo $count; ?></td>
                <td><?php echo $recommendation; ?></td>
            </tr>
            <?php endforeach; ?>
        </table>
    </div>

    <div class="card">
        <h3>📊 Monthly Revenue Trend</h3>
        <table>
            <tr>
                <th>Month</th>
                <th>Bookings</th>
                <th>Revenue</th>
                <th>Avg per Booking</th>
            </tr>
            <?php foreach ($monthly_trend as $month): ?>
            <tr>
                <td><?php echo date('M Y', strtotime($month['month'].'-01')); ?></td>
                <td><?php echo $month['count']; ?></td>
                <td>₹<?php echo number_format($month['revenue'], 2); ?></td>
                <td>₹<?php echo $month['count'] > 0 ? number_format($month['revenue'] / $month['count'], 2) : '0.00'; ?></td>
            </tr>
            <?php endforeach; ?>
        </table>
    </div>

    <div class="card">
        <h3>💡 Recommendations</h3>
        <ul style="line-height:2;">
            <?php if ($recent_avg > $avg_daily_bookings * 1.2): ?>
            <li>✅ <strong>High Demand Period:</strong> Consider increasing vehicle inventory for popular types.</li>
            <?php endif; ?>
            <?php 
            $most_popular = array_search(max($vehicle_type_bookings), $vehicle_type_bookings);
            if ($most_popular):
            ?>
            <li>🚗 <strong>Most Popular:</strong> <?php echo ucfirst($most_popular); ?> vehicles are in highest demand. Ensure adequate stock.</li>
            <?php endif; ?>
            <?php if ($forecasted_daily > $avg_daily_bookings * 1.1): ?>
            <li>📈 <strong>Growth Expected:</strong> Forecast shows <?php echo number_format((($forecasted_daily - $avg_daily_bookings) / $avg_daily_bookings) * 100, 1); ?>% increase. Prepare for higher demand.</li>
            <?php endif; ?>
            <li>📅 <strong>Peak Days:</strong> Focus marketing and inventory on peak booking days.</li>
        </ul>
    </div>
</div>
</div>

</body>
</html>
