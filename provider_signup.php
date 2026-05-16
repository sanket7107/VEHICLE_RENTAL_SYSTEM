<?php
// Provider signup - simplified and functional for the updated providers table
include 'db.php';
$message = '';

if (isset($_POST['signup'])) {
    // Collect inputs
    $full_name = trim($_POST['fname'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $gender = trim($_POST['gender'] ?? '');
    $location = trim($_POST['location'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $aadhar_no = trim($_POST['aadhar_no'] ?? '');
    $driving_license_no = trim($_POST['driving_license_no'] ?? '');
    $business_name = trim($_POST['business_name'] ?? '');
    $vehicle_type = trim($_POST['vehicle_type'] ?? '');
    $terms_accepted = isset($_POST['terms_accepted']) ? 1 : 0;

    // Basic validation
    $errors = [];
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Valid email required';
    if (strlen($password) < 6) $errors[] = 'Password must be at least 6 characters';
    if ($full_name === '') $errors[] = 'Full name required';
    if ($phone === '') $errors[] = 'Phone required';
    if (!$terms_accepted) $errors[] = 'Accept Terms & Conditions';

    // File checks
    if (empty($_FILES['aadhar_photo']['name'])) $errors[] = 'Aadhar photo required';
    if (empty($_FILES['driving_license_photo']['name'])) $errors[] = 'Driving license photo required';

    if (!empty($errors)) {
        $message = '<div class="error"><strong>Fix errors:</strong><br>' . implode('<br>', $errors) . '</div>';
    } else {
        // Uploads
        $uploadDir = __DIR__ . '/uploads/provider_documents/';
        if (!is_dir($uploadDir)) @mkdir($uploadDir, 0755, true);

        $aadhar_photo_path = null;
        if (isset($_FILES['aadhar_photo']) && $_FILES['aadhar_photo']['error'] === UPLOAD_ERR_OK) {
            $ext = strtolower(pathinfo($_FILES['aadhar_photo']['name'], PATHINFO_EXTENSION));
            $fileName = time() . '_a_' . uniqid() . '.' . $ext;
            if (move_uploaded_file($_FILES['aadhar_photo']['tmp_name'], $uploadDir . $fileName)) {
                $aadhar_photo_path = 'uploads/provider_documents/' . $fileName;
            }
        }

        $driving_license_photo_path = null;
        if (isset($_FILES['driving_license_photo']) && $_FILES['driving_license_photo']['error'] === UPLOAD_ERR_OK) {
            $ext = strtolower(pathinfo($_FILES['driving_license_photo']['name'], PATHINFO_EXTENSION));
            $fileName = time() . '_dl_' . uniqid() . '.' . $ext;
            if (move_uploaded_file($_FILES['driving_license_photo']['tmp_name'], $uploadDir . $fileName)) {
                $driving_license_photo_path = 'uploads/provider_documents/' . $fileName;
            }
        }

        // Check existing email
        $check = mysqli_prepare($conn, 'SELECT id FROM providers WHERE email = ? LIMIT 1');
        mysqli_stmt_bind_param($check, 's', $email);
        mysqli_stmt_execute($check);
        mysqli_stmt_store_result($check);
        if (mysqli_stmt_num_rows($check) > 0) {
            $message = '<div class="error">Email already registered. Please login.</div>';
            mysqli_stmt_close($check);
        } else {
            mysqli_stmt_close($check);

            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $username = $email;
            $status = 'Active';
            $verification_status = 'verified';

            $sql = 'INSERT INTO providers (username, full_name, email, password, status, phone, gender, address, location, aadhar_no, driving_license_no, aadhar_photo, driving_license_photo, business_name, vehicle_type, terms_accepted, verification_status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)';
            $stmt = mysqli_prepare($conn, $sql);
            if (!$stmt) {
                $message = '<div class="error">Prepare failed: ' . mysqli_error($conn) . '</div>';
            } else {
                $types = str_repeat('s', 15) . 'is'; // 15 strings, then int, then string
                mysqli_stmt_bind_param($stmt, $types, $username, $full_name, $email, $hashed_password, $status, $phone, $gender, $address, $location, $aadhar_no, $driving_license_no, $aadhar_photo_path, $driving_license_photo_path, $business_name, $vehicle_type, $terms_accepted, $verification_status);
                if (mysqli_stmt_execute($stmt)) {
                    $message = '<div class="success">Account created successfully. Please login.</div>';
                } else {
                    $message = '<div class="error">Registration failed: ' . mysqli_error($conn) . '</div>';
                }
                mysqli_stmt_close($stmt);
            }
        }
    }
}
?>
<!DOCTYPE html>
<html>
<head>

    <meta charset="utf-8">
    <title>Provider Sign Up</title>
    <style>
        body{font-family:Inter, system-ui, -apple-system,Segoe UI, Roboto, Arial, sans-serif;background:#f4f6f9;padding:24px}
        .box{max-width:920px;width:92%;margin:26px auto;background:#ffffff;padding:24px;border-radius:10px;box-shadow:0 8px 30px rgba(16,24,40,0.06)}
        input, select, textarea{width:100%;padding:10px;margin:8px 0;border:1px solid #e3e6ea;border-radius:8px;background:#fbfcfd;transition:box-shadow .16s ease, border-color .16s ease;box-sizing:border-box}
        input:focus, select:focus, textarea:focus{outline:none;border-color:#198754;box-shadow:0 6px 18px rgba(25,135,84,0.06)}
        .row{display:flex;gap:16px;flex-wrap:wrap;align-items:flex-start}
        .col{flex:1;min-width:260px}
        button{background:#0b704b;color:#fff;padding:10px 18px;border:none;border-radius:8px;cursor:pointer;font-weight:600;box-shadow:0 6px 18px rgba(11,112,75,0.12)}
        button:hover{transform:translateY(-1px);filter:brightness(.98)}

        /* Message styles (more professional badges) */
        .error, .success{display:block;padding:12px 14px;border-radius:8px;margin-bottom:14px;font-weight:600}
        .error{background:#fff5f5;color:#842029;border:1px solid #f5c2c7}
        .success{background:#ecfdf3;color:#0f5132;border:1px solid #badbcc}

        /* File input visual improvement */
        input[type=file] {padding:6px}
        label {font-size:14px;font-weight:600;color:#223}
        .note {font-size:13px;color:#666;margin-top:6px}
    </style>

    <style>
        @media (max-width:900px) {
            .box{padding:18px}
            .col{min-width:200px}
        }
        @media (max-width:600px) {
            .row{flex-direction:column}
            .col{min-width:100%}
        }
    </style>
</head>
<?php include 'headerin.php'; ?>
<body>
<div class="box">
    <h2>Provider Sign Up</h2>
    <?php if ($message) echo $message; ?>
    <form method="post" enctype="multipart/form-data">
        <div class="row">
            <div class="col">
                <label>Full name</label>
                <input type="text" name="fname" required>
            </div>
            <div class="col">
                <label>Phone</label>
                <input type="text" name="phone" required>
            </div>
        </div>
        <label>Email</label>
        <input type="email" name="email" required>
        <label>Password</label>
        <input type="password" name="password" required>
        <div class="row">
            <div class="col">
                <label>Gender</label>
                <select name="gender"><option value="">Select</option><option>Male</option><option>Female</option><option>Other</option></select>
            </div>
            <div class="col">
                <label>Location</label>
                <input type="text" name="location">
            </div>
        </div>
        <label>Address</label>
        <textarea name="address"></textarea>
        <div class="row">
            <div class="col">
                <label>Aadhar No</label>
                <input type="text" name="aadhar_no">
            </div>
            <div class="col">
                <label>Driving License No</label>
                <input type="text" name="driving_license_no">
            </div>
        </div>
        <div class="row">
            <div class="col">
                <label>Aadhar Photo</label>
                <input type="file" name="aadhar_photo" accept="image/*" required>
            </div>
            <div class="col">
                <label>Driving License Photo</label>
                <input type="file" name="driving_license_photo" accept="image/*" required>
            </div>
        </div>
        <label>Business Name</label>
        <input type="text" name="business_name">
        <label>Vehicle Type</label>
        <input type="text" name="vehicle_type">
        <label><input type="checkbox" name="terms_accepted" value="1"> I accept the Terms & Conditions</label>
        <div style="text-align:center;margin-top:12px"><button type="submit" name="signup">Create Account</button></div>
    </form>
</div>
<?php include 'footer.php' ?>
</body>
</html>
