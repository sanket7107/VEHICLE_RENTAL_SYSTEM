<?php
session_start();
include '../includes/config.php';

// Determine which vehicle type tab is active
$tabs = [
    'cars'   => ['label' => 'Cars',   'table' => 'cars'],
    'bikes'  => ['label' => 'Bikes',  'table' => 'bikes'],
    'boats'  => ['label' => 'Boats',  'table' => 'boats'],
    'bus'    => ['label' => 'Bus',    'table' => 'bus'],
    'trucks' => ['label' => 'Trucks', 'table' => 'trucks'],
];

$activeKey = isset($_GET['type']) && isset($tabs[$_GET['type']])
    ? $_GET['type']
    : 'cars';

$activeTab = $tabs[$activeKey];

// Simple query: fetch all columns for the selected table
$tableName = $activeTab['table'];
$result = $conn->query("SELECT * FROM $tableName");
?>
<!DOCTYPE html>
<html>
<head>
    <title>Vehicles | Admin</title>
    <style>
        body{font-family:Arial;background:#f4f6f9;padding:30px;}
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
        .tabs{margin-bottom:20px;}
        .tabs a{
            display:inline-block;
            padding:10px 18px;
            margin-right:5px;
            text-decoration:none;
            border-radius:4px 4px 0 0;
            background:#e0e3ea;
            color:#333;
        }
        .tabs a.active{
            background:#1c3655;
            color:#fff;
        }
        table{width:100%;background:#fff;border-collapse:collapse;}
        th,td{padding:10px;border-bottom:1px solid #ddd;font-size:14px;}
        th{background:#1c3655;color:#fff;text-align:left;}
        .no-data{padding:15px;background:#fff;border-radius:4px;}
    </style>
</head>
<body>

<div class="top-actions">
    <h2>Vehicle List</h2>
    <div>
        <a href="index.php" class="btn secondary">Back to Dashboard</a>
        <a href="add_vehicle.php" class="btn">Add Vehicle</a>
    </div>
</div>

<!-- Tabs for each vehicle type -->
<div class="tabs">
    <?php foreach ($tabs as $key => $tab): ?>
        <a href="vehicles.php?type=<?php echo $key; ?>"
           class="<?php echo $key === $activeKey ? 'active' : ''; ?>">
            <?php echo htmlspecialchars($tab['label']); ?>
        </a>
    <?php endforeach; ?>
    <!-- Optional "All" tab could be added later if needed -->
</div>

<?php
if (!$result) {
    echo "<div class='no-data'>Error fetching vehicles: " . htmlspecialchars($conn->error) . "</div>";
} elseif ($result->num_rows === 0) {
    echo "<div class='no-data'>No vehicles found in " . htmlspecialchars($activeTab['label']) . ".</div>";
} else {
    // Dynamically build table headers from the result set
    $fields = $result->fetch_fields();
    ?>
    <table>
        <tr>
            <?php foreach ($fields as $field): ?>
                <th><?php echo htmlspecialchars($field->name); ?></th>
            <?php endforeach; ?>
        </tr>
        <?php while ($row = $result->fetch_assoc()): ?>
            <tr>
                <?php foreach ($fields as $field): ?>
                    <td><?php echo htmlspecialchars($row[$field->name]); ?></td>
                <?php endforeach; ?>
            </tr>
        <?php endwhile; ?>
    </table>
    <?php
}
?>

</body>
</html>
