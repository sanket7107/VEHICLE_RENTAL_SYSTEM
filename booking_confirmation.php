<?php
require_once 'includes/session_helper.php';
require_once 'includes/config.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: account.php');
    exit;
}

$vehicle_type = trim($_GET['type'] ?? '');
$vehicle_id = (int) ($_GET['id'] ?? 0);
$booking_location = $_GET['location'] ?? $_SESSION['current_hub'] ?? null;

if (!$vehicle_type || !$vehicle_id) {
    die('Invalid request.');
}

$map = [
    'car'   => ['t'=>'cars','id'=>'car_id','img'=>'image','price'=>'price_per_day','name'=>function($v){return ($v['brand']??'').' '.($v['model']??'');}, 'd'=>['Seats'=>'seats','Fuel Type'=>'fuel_type','Transmission'=>'transmission']],
    'bike'  => ['t'=>'bikes','id'=>'bike_id','img'=>'image','price'=>'price_per_day','name'=>function($v){return ($v['brand']??'').' '.($v['model']??'');}, 'd'=>['Engine CC'=>'engine_cc']],
    'boat'  => ['t'=>'boats','id'=>'boat_id','img'=>'image','price'=>'price_per_day','name'=>function($v){return $v['boat_name']??'';}, 'd'=>['Capacity'=>'capacity']],
    'bus'   => ['t'=>'bus','id'=>'bus_id','img'=>'image','price'=>'price_per_day','name'=>function($v){return $v['bus_name']??'';}, 'd'=>['Seats'=>'seats','AC Type'=>'ac_type']],
    'truck' => ['t'=>'trucks','id'=>'truck_id','img'=>'image','price'=>'price_per_day','name'=>function($v){return $v['brand']??'';}, 'd'=>['Capacity (Tons)'=>'capacity_tons']],
];

if (!isset($map[$vehicle_type])) die('Invalid vehicle type.');

$tbl = $map[$vehicle_type]['t'];
$id_col = $map[$vehicle_type]['id'];
$stmt = $conn->prepare("SELECT * FROM {$tbl} WHERE {$id_col} = ?");
$stmt->bind_param('i', $vehicle_id);
$stmt->execute();
$vehicle = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$vehicle) die('Vehicle not found.');

$img_col = $map[$vehicle_type]['img'];
$price_col = $map[$vehicle_type]['price'];
$action_url = 'confirm_booking.php?type=' . urlencode($vehicle_type) . '&id=' . $vehicle_id . '&location=' . urlencode($booking_location ?? '');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Booking Confirmation | ZHOOMiGO</title>
    <style>
        body{font-family:Arial,sans-serif;background:#f4f6f9;margin:0;padding:0}
        .container{max-width:900px;margin:30px auto;background:#fff;padding:30px;border-radius:10px;box-shadow:0 5px 15px rgba(0,0,0,.1)}
        .vehicle-image{width:100%;max-height:350px;object-fit:cover;border-radius:8px}
        .vehicle-details{margin-top:20px;font-size:18px}
        .pay-section{margin-top:30px;text-align:center}
        .pay-section img{width:200px;margin-bottom:15px}
        .pay-section p{color:#666;margin:10px 0}
        .pay-section input[type="submit"]{background:#28a745;color:#fff;padding:14px 40px;border:none;border-radius:6px;cursor:pointer;font-size:16px;font-weight:bold}
        .pay-section input[type="submit"]:hover{background:#218838}
        .err{background:#ffdddd;color:#c33;padding:15px;border-radius:5px;margin-bottom:20px}
    </style>
</head>
<body>
<?php include 'headerin.php'; ?>
<div class="container">
    <h2 style="text-align:center">Confirm Your Booking</h2>
    <?php if (!empty($_SESSION['booking_error'])) { ?>
        <div class="err">❌ <?php echo htmlspecialchars($_SESSION['booking_error']); unset($_SESSION['booking_error']); ?></div>
    <?php } ?>
    <img class="vehicle-image" src="img/<?php echo htmlspecialchars($vehicle[$img_col] ?? 'default.jpg'); ?>" alt="Vehicle">

    <div class="vehicle-details">
        <p><strong>Name:</strong> <?php echo htmlspecialchars($map[$vehicle_type]['name']($vehicle)); ?></p>
        <?php foreach ($map[$vehicle_type]['d'] as $label => $col) {
            if (!empty($vehicle[$col])) echo "<p><strong>{$label}:</strong> " . htmlspecialchars($vehicle[$col]) . "</p>";
        } ?>
        <p><strong>Price Per Day:</strong> ₹<?php echo $vehicle[$price_col]; ?></p>
        <?php if ($booking_location): ?>
        <p style="background: #e3f2fd; padding: 10px; border-radius: 4px; border-left: 4px solid #667eea;">
            <strong>📍 Booking Location:</strong> <?php echo htmlspecialchars($booking_location); ?>
        </p>
        <?php endif; ?>
    </div>

    <!-- Driver Selection Section -->
    <div style="margin-top:30px;padding:20px;background:#f0f8ff;border-radius:8px;border-left:4px solid #667eea;">
        <h3 style="margin-top:0;color:#1c3655;">🚗 Do you need a driver?</h3>
        <p style="color:#666;margin:10px 0;">Select whether you want to drive yourself or hire a professional driver.</p>
        <form id="driverForm" method="post" action="<?php echo htmlspecialchars($action_url); ?>">
            <input type="hidden" name="confirm" value="1">
            
            <div style="margin:15px 0;">
                <label style="display:flex;align-items:center;margin-bottom:12px;cursor:pointer;">
                    <input type="radio" name="driver_option" value="self_drive" checked="">
                    <span style="margin-left:10px;color:#333;"><strong>Self Drive</strong> - I will drive the vehicle</span>
                </label>
                <label style="display:flex;align-items:center;margin-bottom:12px;cursor:pointer;">
                    <input type="radio" name="driver_option" value="with_driver">
                    <span style="margin-left:10px;color:#333;"><strong>With Driver</strong> - +₹300/day for professional driver</span>
                </label>
            </div>

            <div id="driverCostInfo" style="display:none;background:#fff;padding:10px;border-radius:4px;margin-top:10px;color:#0b704b;font-weight:bold;">
                Additional driver cost will be added to your total.
            </div>

            <div class="pay-section" style="margin-top:20px;">
                <h3>Complete Payment</h3>
                <img src="img/qr_code.jpeg" alt="Scan to Pay">
                <p>Scan the QR code to pay ₹<?php echo $vehicle[$price_col]; ?></p>
                <p id="totalCost" style="font-size:16px;font-weight:bold;color:#0b704b;">Total: ₹<?php echo $vehicle[$price_col]; ?></p>
                <p style="font-size:14px;color:#999">After payment, click below to confirm and view your booking details.</p>
                <input type="submit" value="Confirm Booking & View Details" id="btn">
            </div>
        </form>
    </div>

    <script>
        const basePrice = <?php echo $vehicle[$price_col]; ?>;
        const driverCost = 300;
        
        document.querySelectorAll('input[name="driver_option"]').forEach(radio => {
            radio.addEventListener('change', function() {
                const driverCostInfo = document.getElementById('driverCostInfo');
                const totalCost = document.getElementById('totalCost');
                
                if (this.value === 'with_driver') {
                    driverCostInfo.style.display = 'block';
                    totalCost.textContent = 'Total: ₹' + (basePrice + driverCost);
                } else {
                    driverCostInfo.style.display = 'none';
                    totalCost.textContent = 'Total: ₹' + basePrice;
                }
            });
        });
        
        document.getElementById('driverForm').onsubmit = function() {
            document.getElementById('btn').disabled = true;
            document.getElementById('btn').value = 'Processing...';
        };
    </script>

    <div class="pay-section" style="display:none;">
        <h3>Complete Payment</h3>
        <img src="img/qr_code.jpeg" alt="Scan to Pay">
        <p>Scan the QR code to pay ₹<?php echo $vehicle[$price_col]; ?></p>
        <p style="font-size:14px;color:#999">After payment, click below to confirm and view your booking details.</p>
        <form method="post" action="<?php echo htmlspecialchars($action_url); ?>">
            <input type="hidden" name="confirm" value="1">
            <input type="submit" value="Confirm Booking & View Details" id="btn">
        </form>
    </div>
</div>
<?php include 'footerin.php'; ?>
<script>
document.querySelector('form').onsubmit = function() {
    document.getElementById('btn').disabled = true;
    document.getElementById('btn').value = 'Processing...';
};
</script>
</body>
</html>
