<?php
session_start();
if (!isset($_SESSION['provider_id'])) {
    header("Location: provider_login.php");
    exit();
}

include 'includes/config.php';
include 'headerin.php';

if (isset($_POST['submit_request'])) {

    $provider_id = $_SESSION['provider_id'];
    $vehicle_type = $_POST['vehicle_type'];
    $vehicle_name = $_POST['vehicle_name'];
    $vehicle_number = $_POST['vehicle_number'];

    // Ensure upload directories exist
    $baseDir = realpath(__DIR__ . "/..") . "/uploads/vehicle_docs";
    $dirs = [
        $baseDir,
        $baseDir . "/rc",
        $baseDir . "/insurance",
        $baseDir . "/pollution",
    ];
    foreach ($dirs as $d) {
        if (!is_dir($d)) {
            mkdir($d, 0777, true);
        }
    }

    // File uploads
    $rc_file  = time() . '_rc_'  . basename($_FILES['rc_doc']['name']);
    $ins_file = time() . '_ins_' . basename($_FILES['insurance_doc']['name']);
    $pol_file = time() . '_pol_' . basename($_FILES['pollution_doc']['name']);

    $rc_path  = $baseDir . "/rc/" . $rc_file;
    $ins_path = $baseDir . "/insurance/" . $ins_file;
    $pol_path = $baseDir . "/pollution/" . $pol_file;

    $rc_ok  = move_uploaded_file($_FILES['rc_doc']['tmp_name'], $rc_path);
    $ins_ok = move_uploaded_file($_FILES['insurance_doc']['tmp_name'], $ins_path);
    $pol_ok = move_uploaded_file($_FILES['pollution_doc']['tmp_name'], $pol_path);

    if (!$rc_ok || !$ins_ok || !$pol_ok) {
        $error_msg = 'Failed to upload one or more documents. Please check folder permissions.';
    } else {

        $sql = "INSERT INTO provider_vehicle_requests
                (provider_id, vehicle_type, vehicle_name, vehicle_number, rc_doc, insurance_doc, pollution_doc)
                VALUES
                ('$provider_id','$vehicle_type','$vehicle_name','$vehicle_number',
                 '$rc_file','$ins_file','$pol_file')";

        if ($conn->query($sql)) {
            $success = 'Vehicle request sent to Admin.';
        } else {
            $error_msg = 'Error sending request. Please try again.';
        }
    }
}
?>

<style>
    .request-card{max-width:720px;margin:48px auto;background:#fff;padding:24px;border-radius:10px;box-shadow:0 8px 20px rgba(31,47,70,0.06)}
    .request-card h2{margin-top:0;text-align:center;color:#0d3b78}
    .form-row{display:flex;gap:12px}
    .form-col{flex:1}
    label{display:block;margin-bottom:6px;font-weight:600;color:#333}
    input[type="text"], select, input[type="file"]{width:100%;padding:10px;border:1px solid #dfe6ef;border-radius:6px}
    .help{font-size:13px;color:#6b7280;margin-top:6px}
    .actions{display:flex;justify-content:space-between;align-items:center;margin-top:18px}
    .btn{background:#0d6efd;color:#fff;padding:10px 16px;border-radius:8px;text-decoration:none;border:none;cursor:pointer}
    .btn.secondary{background:#f1f5f9;color:#1f2937;border:1px solid #e2e8f0}
    .msg-success{background:#e9f7ef;color:#155724;padding:10px;border-radius:6px;margin-bottom:12px}
    .msg-error{background:#fff1f2;color:#842029;padding:10px;border-radius:6px;margin-bottom:12px}
    @media(max-width:700px){.form-row{flex-direction:column}}
</style>

<div class="request-card">
    <h2>Request Vehicle Approval</h2>

    <?php if (!empty(
        isset($success) ? $success : false
    )): ?>
        <div class="msg-success"><?php echo htmlspecialchars($success); ?></div>
    <?php endif; ?>

    <?php if (!empty(
        isset($error_msg) ? $error_msg : false
    )): ?>
        <div class="msg-error"><?php echo htmlspecialchars($error_msg); ?></div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data">

        <div class="form-row">
            <div class="form-col">
                <label for="vehicle_type">Vehicle Type</label>
                <select id="vehicle_type" name="vehicle_type" required>
                    <option value="">Select</option>
                    <option>Car</option>
                    <option>Bike</option>
                    <option>Bus</option>
                    <option>Boat</option>
                    <option>Truck</option>
                </select>
            </div>
            <div class="form-col">
                <label for="vehicle_name">Vehicle Name</label>
                <input id="vehicle_name" type="text" name="vehicle_name" required>
            </div>
        </div>

        <div style="margin-top:12px">
            <label for="vehicle_number">Vehicle Number</label>
            <input id="vehicle_number" type="text" name="vehicle_number" required>
        </div>

        <div style="margin-top:12px" class="form-row">
            <div class="form-col">
                <label for="rc_doc">RC Document (PDF/Image)</label>
                <input id="rc_doc" type="file" name="rc_doc" accept="application/pdf,image/*" required>
                <div class="help">Upload scanned RC (PDF or image)</div>
            </div>
            <div class="form-col">
                <label for="insurance_doc">Insurance Document</label>
                <input id="insurance_doc" type="file" name="insurance_doc" accept="application/pdf,image/*" required>
                <div class="help">Upload valid insurance copy</div>
            </div>
        </div>

        <div style="margin-top:12px">
            <label for="pollution_doc">Pollution Certificate</label>
            <input id="pollution_doc" type="file" name="pollution_doc" accept="application/pdf,image/*" required>
        </div>

        <div class="actions">
            <a class="btn secondary" href="providerdashboard.php">Cancel</a>
            <button type="submit" name="submit_request" class="btn">Send Request</button>
        </div>
    </form>
</div>

<?php include 'footerin.php'; ?>