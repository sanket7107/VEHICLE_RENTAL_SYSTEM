<?php
session_start();
if (!isset($_SESSION['uname'])) {
    header("Location: ../adminlogin.php");
    exit();
}
include '../includes/config.php';

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $type = $_POST['vehicle_type'] ?? '';
    $hub_location = trim($_POST['hub_location'] ?? '');

    // Handle image upload
    if (!empty($_FILES['image']['name'])) {
        $fileName = basename($_FILES['image']['name']);

        // Use different upload folder for trucks (frontend uses "uploads")
        $uploadDir = ($type === 'trucks') ? '../uploads/' : '../img/';
        $targetPath = $uploadDir . $fileName;

        if (move_uploaded_file($_FILES['image']['tmp_name'], $targetPath)) {
            $image = $fileName;
        } else {
            $image = null;
            $message = 'Failed to upload image.';
        }
    } else {
        $image = null;
        $message = 'Please select an image.';
    }

    if ($image) {
        try {
            if ($type === 'cars') {
                $car_name     = trim($_POST['car_name'] ?? '');
                $car_type     = trim($_POST['car_type'] ?? '');
                $brand        = trim($_POST['car_brand'] ?? '');
                $model        = trim($_POST['car_model'] ?? '');
                $seats        = (int) ($_POST['car_seats'] ?? 0);
                $fuel_type    = trim($_POST['car_fuel_type'] ?? '');
                $transmission = trim($_POST['car_transmission'] ?? '');
                $hire_cost    = (float) ($_POST['car_hire_cost'] ?? 0);
                $capacity     = (int) ($_POST['car_capacity'] ?? 0);
                $price        = (float) ($_POST['car_price'] ?? 0);

                $stmt = $conn->prepare("INSERT INTO cars (car_name, car_type, hire_cost, capacity, image, status, brand, model, seats, fuel_type, transmission, price_per_day, availability, hub_location) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
                $status = 'Available';
                $availability = 'Available';
                $stmt->bind_param('ssdissssissdss', $car_name, $car_type, $hire_cost, $capacity, $image, $status, $brand, $model, $seats, $fuel_type, $transmission, $price, $availability, $hub_location);
            } elseif ($type === 'bikes') {
                $bike_name   = trim($_POST['bike_name'] ?? '');
                $bike_type   = trim($_POST['bike_type'] ?? '');
                $brand       = trim($_POST['bike_brand'] ?? '');
                $model       = trim($_POST['bike_model'] ?? '');
                $engine_cc   = (int) ($_POST['bike_engine_cc'] ?? 0);
                $fuel_type   = trim($_POST['bike_fuel_type'] ?? '');
                $hire_cost   = (float) ($_POST['bike_hire_cost'] ?? 0);
                $capacity    = (int) ($_POST['bike_capacity'] ?? 0);
                $price       = (float) ($_POST['bike_price'] ?? 0);

                $stmt = $conn->prepare("INSERT INTO bikes (bike_name, bike_type, hire_cost, capacity, image, status, brand, model, engine_cc, fuel_type, price_per_day, availability, hub_location) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)");
                $status = 'Available';
                $availability = 'Available';
                $stmt->bind_param('ssdissssisdss', $bike_name, $bike_type, $hire_cost, $capacity, $image, $status, $brand, $model, $engine_cc, $fuel_type, $price, $availability, $hub_location);
            } elseif ($type === 'boats') {
                $boat_name   = trim($_POST['boat_name'] ?? '');
                $boat_type   = trim($_POST['boat_type'] ?? '');
                $brand       = trim($_POST['boat_brand'] ?? '');
                $model       = trim($_POST['boat_model'] ?? '');
                $engine      = trim($_POST['boat_engine'] ?? '');
                $boat_length = (float) ($_POST['boat_length'] ?? 0);
                $capacity    = (int) ($_POST['boat_capacity'] ?? 0);
                $hire_cost   = (float) ($_POST['boat_hire_cost'] ?? 0);
                $price       = (float) ($_POST['boat_price'] ?? 0);

                $stmt = $conn->prepare("INSERT INTO boats (boat_name, boat_type, hire_cost, capacity, image, status, brand, model, engine, length, price_per_day, availability, hub_location) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)");
                $status = 'Available';
                $availability = 'Available';
                $stmt->bind_param('ssdisssssddss', $boat_name, $boat_type, $hire_cost, $capacity, $image, $status, $brand, $model, $engine, $boat_length, $price, $availability, $hub_location);
            } elseif ($type === 'bus') {
                $bus_name  = trim($_POST['bus_name'] ?? '');
                $bus_type  = trim($_POST['bus_type'] ?? '');
                $brand     = trim($_POST['bus_brand'] ?? '');
                $model     = trim($_POST['bus_model'] ?? '');
                $seats     = (int) ($_POST['bus_seats'] ?? 0);
                $ac_type   = trim($_POST['bus_ac_type'] ?? '');
                $hire_cost = (float) ($_POST['bus_hire_cost'] ?? 0);
                $capacity  = (int) ($_POST['bus_capacity'] ?? 0);
                $price     = (float) ($_POST['bus_price'] ?? 0);

                $stmt = $conn->prepare("INSERT INTO bus (bus_name, bus_type, hire_cost, capacity, image, status, brand, model, seats, ac_type, price_per_day, availability, hub_location) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)");
                $status = 'Available';
                $availability = 'Available';
                $stmt->bind_param('ssdissssisdss', $bus_name, $bus_type, $hire_cost, $capacity, $image, $status, $brand, $model, $seats, $ac_type, $price, $availability, $hub_location);
            } elseif ($type === 'trucks') {
                $truck_name    = trim($_POST['truck_name'] ?? '');
                $truck_type    = trim($_POST['truck_type'] ?? '');
                $brand         = trim($_POST['truck_brand'] ?? '');
                $model         = trim($_POST['truck_model'] ?? '');
                $wheel_type    = trim($_POST['truck_wheel_type'] ?? '');
                $load_capacity = trim($_POST['truck_load_capacity'] ?? '');
                $capacity_tons = (float) ($_POST['truck_capacity_tons'] ?? 0);
                $hire_cost     = (float) ($_POST['truck_hire_cost'] ?? 0);
                $capacity      = (int) ($_POST['truck_capacity'] ?? 0);
                $price         = (float) ($_POST['truck_price'] ?? 0);

                $stmt = $conn->prepare("INSERT INTO trucks (truck_name, truck_type, hire_cost, capacity, image, status, brand, model, wheel_type, load_capacity, capacity_tons, price_per_day, availability, hub_location) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
                $status = 'Available';
                $availability = 'Available';
                $stmt->bind_param('ssdissssssddss', $truck_name, $truck_type, $hire_cost, $capacity, $image, $status, $brand, $model, $wheel_type, $load_capacity, $capacity_tons, $price, $availability, $hub_location);
            } else {
                $stmt = null;
                $message = 'Please select a valid vehicle type.';
            }

            if (isset($stmt) && $stmt) {
                if ($stmt->execute()) {
                    $message = 'Vehicle added successfully.';
                } else {
                    $message = 'Database error while saving vehicle.';
                }
                $stmt->close();
            }
        } catch (Exception $e) {
            $message = 'Error: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Add Vehicle | Admin</title>
    <style>
        body{font-family:Arial;background:#f4f6f9;margin:0;padding:30px;}
        .top-actions{
            display:flex;
            justify-content:space-between;
            align-items:center;
            margin-bottom:20px;
        }
        .top-actions h2{margin:0;}
        .btn{
            display:inline-block;
            padding:8px 14px;
            background:#1c3655;
            color:#fff;
            text-decoration:none;
            border-radius:4px;
            font-size:14px;
        }
        .btn.secondary{
            background:#6c757d;
        }
        .card{
            max-width:800px;
            margin:0 auto;
            background:#fff;
            padding:20px;
            border-radius:8px;
            box-shadow:0 2px 6px rgba(0,0,0,0.1);
        }
        label{display:block;margin-top:10px;font-weight:bold;}
        input[type="text"],
        input[type="number"],
        select{
            width:100%;
            padding:8px;
            margin-top:4px;
            border-radius:4px;
            border:1px solid #ccc;
            box-sizing:border-box;
        }
        input[type="file"]{margin-top:6px;}
        .type-section{display:none;margin-top:15px;}
        .type-section.active{display:block;}
        .message{margin-bottom:15px;padding:10px;border-radius:4px;}
        .message.ok{background:#d1e7dd;color:#0f5132;}
        .message.err{background:#f8d7da;color:#842029;}
        .submit-row{margin-top:20px;text-align:right;}
    </style>
    <script>
        function onTypeChange() {
            var type = document.getElementById('vehicle_type').value;
            var sections = document.querySelectorAll('.type-section');
            sections.forEach(function(sec){ sec.classList.remove('active'); });
            if (type) {
                var active = document.getElementById('section-' + type);
                if (active) active.classList.add('active');
            }
        }
        window.addEventListener('DOMContentLoaded', onTypeChange);
    </script>
</head>
<body>

<div class="top-actions">
    <h2>Add Vehicle</h2>
    <div>
        <a href="vehicles.php" class="btn secondary">Back to Vehicles</a>
        <a href="index.php" class="btn">Dashboard</a>
    </div>
</div>

<div class="card">
    <?php if ($message): ?>
        <div class="message <?php echo (strpos($message, 'successfully') !== false) ? 'ok' : 'err'; ?>">
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>

    <form method="post" enctype="multipart/form-data">
        <label for="vehicle_type">Vehicle Type</label>
        <select name="vehicle_type" id="vehicle_type" onchange="onTypeChange()" required>
            <option value="">-- Select Type --</option>
            <option value="cars">Car</option>
            <option value="bikes">Bike</option>
            <option value="boats">Boat</option>
            <option value="bus">Bus</option>
            <option value="trucks">Truck</option>
        </select>

        <label for="hub_location">Hub Location</label>
        <input type="text" name="hub_location" id="hub_location" placeholder="Mumbai" required>

        <!-- Car fields -->
        <div class="type-section" id="section-cars">
            <label>Car Name</label>
            <input type="text" name="car_name" placeholder="Toyota Innova Crysta">

            <label>Car Type</label>
            <input type="text" name="car_type" placeholder="SUV / Sedan / Hatchback">

            <label>Brand</label>
            <input type="text" name="car_brand" placeholder="Toyota">

            <label>Model</label>
            <input type="text" name="car_model" placeholder="Innova Crysta">

            <label>Seats</label>
            <input type="number" name="car_seats" min="1" placeholder="5">

            <label>Fuel Type</label>
            <input type="text" name="car_fuel_type" placeholder="Petrol / Diesel / CNG">

            <label>Transmission</label>
            <input type="text" name="car_transmission" placeholder="Automatic / Manual">

            <label>Hire Cost</label>
            <input type="number" name="car_hire_cost" min="0" step="0.01" placeholder="3500">

            <label>Capacity</label>
            <input type="number" name="car_capacity" min="1" placeholder="7">

            <label>Price per Day (₹)</label>
            <input type="number" name="car_price" min="0" step="0.01" placeholder="3500">
        </div>

        <!-- Bike fields -->
        <div class="type-section" id="section-bikes">
            <label>Bike Name</label>
            <input type="text" name="bike_name" placeholder="Royal Enfield Himalayan">

            <label>Bike Type</label>
            <input type="text" name="bike_type" placeholder="Cruiser / Scooter / Sports">

            <label>Brand</label>
            <input type="text" name="bike_brand" placeholder="Royal Enfield">

            <label>Model</label>
            <input type="text" name="bike_model" placeholder="Himalayan">

            <label>Engine CC</label>
            <input type="number" name="bike_engine_cc" min="50" placeholder="350">

            <label>Fuel Type</label>
            <input type="text" name="bike_fuel_type" placeholder="Petrol">

            <label>Hire Cost</label>
            <input type="number" name="bike_hire_cost" min="0" step="0.01" placeholder="560">

            <label>Capacity</label>
            <input type="number" name="bike_capacity" min="1" placeholder="2">

            <label>Price per Day (₹)</label>
            <input type="number" name="bike_price" min="0" step="0.01" placeholder="560">
        </div>

        <!-- Boat fields -->
        <div class="type-section" id="section-boats">
            <label>Boat Name</label>
            <input type="text" name="boat_name" placeholder="Sunset Cruiser">

            <label>Boat Type</label>
            <input type="text" name="boat_type" placeholder="Speedboat / Yacht">

            <label>Brand</label>
            <input type="text" name="boat_brand" placeholder="Yamaha">

            <label>Model</label>
            <input type="text" name="boat_model" placeholder="500X">

            <label>Engine</label>
            <input type="text" name="boat_engine" placeholder="200 HP">

            <label>Length (m)</label>
            <input type="number" name="boat_length" min="1" step="0.1" placeholder="12.5">

            <label>Capacity (persons)</label>
            <input type="number" name="boat_capacity" min="1" placeholder="10">

            <label>Hire Cost</label>
            <input type="number" name="boat_hire_cost" min="0" step="0.01" placeholder="8500">

            <label>Price per Day (₹)</label>
            <input type="number" name="boat_price" min="0" step="0.01" placeholder="8500">
        </div>

        <!-- Bus fields -->
        <div class="type-section" id="section-bus">
            <label>Bus Name</label>
            <input type="text" name="bus_name" placeholder="Force Traveller">

            <label>Bus Type</label>
            <input type="text" name="bus_type" placeholder="Minibus / Coach">

            <label>Brand</label>
            <input type="text" name="bus_brand" placeholder="Force">

            <label>Model</label>
            <input type="text" name="bus_model" placeholder="Traveller">

            <label>Seats</label>
            <input type="number" name="bus_seats" min="1" placeholder="12">

            <label>AC Type</label>
            <input type="text" name="bus_ac_type" placeholder="Yes / No">

            <label>Hire Cost</label>
            <input type="number" name="bus_hire_cost" min="0" step="0.01" placeholder="4200">

            <label>Capacity</label>
            <input type="number" name="bus_capacity" min="1" placeholder="15">

            <label>Price per Day (₹)</label>
            <input type="number" name="bus_price" min="0" step="0.01" placeholder="4200">
        </div>

        <!-- Truck fields -->
        <div class="type-section" id="section-trucks">
            <label>Truck Name</label>
            <input type="text" name="truck_name" placeholder="Mahindra Bolero Pikup">

            <label>Truck Type</label>
            <input type="text" name="truck_type" placeholder="Pickup / Heavy Truck">

            <label>Brand</label>
            <input type="text" name="truck_brand" placeholder="Mahindra">

            <label>Model</label>
            <input type="text" name="truck_model" placeholder="Bolero Pikup">

            <label>Wheel Type</label>
            <input type="text" name="truck_wheel_type" placeholder="4x2 / 6x4">

            <label>Load Capacity</label>
            <input type="text" name="truck_load_capacity" placeholder="2 Tons">

            <label>Capacity (tons)</label>
            <input type="number" name="truck_capacity_tons" min="0.1" step="0.1" placeholder="1.5">

            <label>Hire Cost</label>
            <input type="number" name="truck_hire_cost" min="0" step="0.01" placeholder="2500">

            <label>Capacity</label>
            <input type="number" name="truck_capacity" min="1" placeholder="2">

            <label>Price per Day (₹)</label>
            <input type="number" name="truck_price" min="0" step="0.01" placeholder="2500">
        </div>

        <label>Vehicle Image</label>
        <input type="file" name="image" accept="image/*" required>

        <div class="submit-row">
            <button type="submit" class="btn">Save Vehicle</button>
        </div>
    </form>
</div>

</body>
</html>

