<?php
// Driver signup - Professional registration for drivers
session_start();
include 'db.php';
$message = '';

if (isset($_POST['signup'])) {
    // Collect inputs
    $full_name = trim($_POST['fname'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $gender = trim($_POST['gender'] ?? '');
    $location = trim($_POST['location'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $dob = trim($_POST['dob'] ?? '');
    $aadhar_no = trim($_POST['aadhar_no'] ?? '');
    $driving_license_no = trim($_POST['driving_license_no'] ?? '');
    $license_expiry = trim($_POST['license_expiry'] ?? '');
    $emergency_contact_name = trim($_POST['emergency_contact_name'] ?? '');
    $emergency_contact_phone = trim($_POST['emergency_contact_phone'] ?? '');
    $terms_accepted = isset($_POST['terms_accepted']) ? 1 : 0;

    // Basic validation
    $errors = [];
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Valid email required';
    if ($password !== $confirm_password) $errors[] = 'Passwords do not match';
    if (strlen($password) < 6) $errors[] = 'Password must be at least 6 characters';
    if ($full_name === '') $errors[] = 'Full name required';
    if ($phone === '') $errors[] = 'Phone required';
    if ($driving_license_no === '') $errors[] = 'Driving license number required';
    if (!$terms_accepted) $errors[] = 'Accept Terms & Conditions';

    // File checks
    if (empty($_FILES['photo']['name'])) $errors[] = 'Photo required';
    if (empty($_FILES['driving_license_photo']['name'])) $errors[] = 'Driving license photo required';

    if (!empty($errors)) {
        $message = '<div class="error"><strong>Fix errors:</strong><br>' . implode('<br>', $errors) . '</div>';
    } else {
        // Uploads
        $uploadDir = __DIR__ . '/uploads/driver_documents/';
        if (!is_dir($uploadDir)) @mkdir($uploadDir, 0755, true);

        $photo_path = null;
        if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
            $ext = strtolower(pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION));
            $fileName = 'driver_photo_' . time() . '_' . uniqid() . '.' . $ext;
            if (move_uploaded_file($_FILES['photo']['tmp_name'], $uploadDir . $fileName)) {
                $photo_path = 'uploads/driver_documents/' . $fileName;
            }
        }

        $driving_license_photo_path = null;
        if (isset($_FILES['driving_license_photo']) && $_FILES['driving_license_photo']['error'] === UPLOAD_ERR_OK) {
            $ext = strtolower(pathinfo($_FILES['driving_license_photo']['name'], PATHINFO_EXTENSION));
            $fileName = 'driver_license_' . time() . '_' . uniqid() . '.' . $ext;
            if (move_uploaded_file($_FILES['driving_license_photo']['tmp_name'], $uploadDir . $fileName)) {
                $driving_license_photo_path = 'uploads/driver_documents/' . $fileName;
            }
        }

        // Check existing email
        $check = mysqli_prepare($conn, 'SELECT driver_id FROM drivers WHERE email = ? LIMIT 1');
        mysqli_stmt_bind_param($check, 's', $email);
        mysqli_stmt_execute($check);
        mysqli_stmt_store_result($check);
        if (mysqli_stmt_num_rows($check) > 0) {
            $message = '<div class="error">Email already registered. Please login.</div>';
            mysqli_stmt_close($check);
        } else {
            mysqli_stmt_close($check);

            // Check existing license
            $check_license = mysqli_prepare($conn, 'SELECT driver_id FROM drivers WHERE driving_license_no = ? LIMIT 1');
            mysqli_stmt_bind_param($check_license, 's', $driving_license_no);
            mysqli_stmt_execute($check_license);
            mysqli_stmt_store_result($check_license);
            if (mysqli_stmt_num_rows($check_license) > 0) {
                $message = '<div class="error">Driving license already registered.</div>';
                mysqli_stmt_close($check_license);
            } else {
                mysqli_stmt_close($check_license);

                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $username = $email;
                $status = 'Pending';
                $verification_status = 'pending';

                $sql = 'INSERT INTO drivers (username, full_name, email, password, status, phone, gender, dob, address, location, driving_license_no, license_expiry, aadhar_no, photo, emergency_contact_name, emergency_contact_phone, terms_accepted, verification_status) 
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)';
                $stmt = mysqli_prepare($conn, $sql);
                if (!$stmt) {
                    $message = '<div class="error">Prepare failed: ' . mysqli_error($conn) . '</div>';
                } else {
                    $types = 'sssssssssssssssssi';
                    mysqli_stmt_bind_param($stmt, $types, $username, $full_name, $email, $hashed_password, $status, $phone, $gender, $dob, $address, $location, $driving_license_no, $license_expiry, $aadhar_no, $photo_path, $emergency_contact_name, $emergency_contact_phone, $terms_accepted, $verification_status);
                    if (mysqli_stmt_execute($stmt)) {
                        $message = '<div class="success">Account created successfully! Your account will be verified by admin soon. Please login after verification.</div>';
                    } else {
                        $message = '<div class="error">Registration failed: ' . mysqli_error($conn) . '</div>';
                    }
                    mysqli_stmt_close($stmt);
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Driver Sign Up - ZHOOMiGO</title>
    <style>
        body{font-family:Inter, system-ui, -apple-system, Segoe UI, Roboto, Arial, sans-serif;background:#f4f6f9;padding:24px}
        .box{max-width:920px;width:92%;margin:26px auto;background:#ffffff;padding:24px;border-radius:10px;box-shadow:0 8px 30px rgba(16,24,40,0.06)}
        .box h2{color:#1c3655;text-align:center;margin-bottom:30px}
        input, select, textarea{width:100%;padding:10px;margin:8px 0;border:1px solid #e3e6ea;border-radius:8px;background:#fbfcfd;transition:box-shadow .16s ease, border-color .16s ease;box-sizing:border-box;font-family:inherit}
        input:focus, select:focus, textarea:focus{outline:none;border-color:#0b704b;box-shadow:0 6px 18px rgba(11,112,75,0.1)}
        .row{display:flex;gap:16px;flex-wrap:wrap;align-items:flex-start}
        .col{flex:1;min-width:260px}
        button[type="submit"]{background:#0b704b;color:#fff;padding:12px 24px;border:none;border-radius:8px;cursor:pointer;font-weight:600;box-shadow:0 6px 18px rgba(11,112,75,0.12);width:100%;margin-top:20px;font-size:16px}
        button[type="submit"]:hover{transform:translateY(-1px);filter:brightness(.95)}
        .back-btn{width:auto!important;margin-top:0!important}
        
        /* Message styles */
        .error, .success{display:block;padding:12px 14px;border-radius:8px;margin-bottom:14px;font-weight:600}
        .error{background:#fff5f5;color:#842029;border:1px solid #f5c2c7}
        .success{background:#ecfdf3;color:#0f5132;border:1px solid #badbcc}

        label {font-size:14px;font-weight:600;color:#223;display:block;margin-top:12px}
        .note {font-size:13px;color:#666;margin-top:4px}
        input[type="checkbox"] {width:auto;margin:5px 8px 5px 0;vertical-align:middle}
        .checkbox-label {font-weight:normal;display:inline}
        .section-title {color:#1c3655;font-weight:bold;margin-top:20px;margin-bottom:10px;border-bottom:2px solid #0b704b;padding-bottom:8px}
        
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
<body>
<?php include 'headerin.php'; ?>
<div class="box">
    <h2>Driver Registration</h2>
    <p style="text-align:center;color:#666">Join our driving team and start earning with ZHOOMiGO</p>
    
    <?php if ($message) echo $message; ?>
    
    <form method="post" enctype="multipart/form-data">
        <div class="section-title">Personal Information</div>
        <div class="row">
            <div class="col">
                <label>Full Name *</label>
                <input type="text" name="fname" required>
            </div>
            <div class="col">
                <label>Email *</label>
                <input type="email" name="email" required>
            </div>
        </div>

        <div class="row">
            <div class="col">
                <label>Phone *</label>
                <input type="tel" name="phone" required>
            </div>
            <div class="col">
                <label>Date of Birth</label>
                <input type="date" name="dob">
            </div>
        </div>

        <div class="row">
            <div class="col">
                <label>Gender</label>
                <select name="gender">
                    <option value="">Select</option>
                    <option>Male</option>
                    <option>Female</option>
                    <option>Other</option>
                </select>
            </div>
            <div class="col">
                <label>Location *</label>
                <input type="text" name="location" required>
            </div>
        </div>

        <label>Address</label>
        <textarea name="address" rows="3" placeholder="Street address, city, state"></textarea>

        <div class="section-title">License & Documentation</div>
        <div class="row">
            <div class="col">
                <label>Driving License No *</label>
                <input type="text" name="driving_license_no" required>
                <p class="note">Your valid driving license number</p>
            </div>
            <div class="col">
                <label>License Expiry Date</label>
                <input type="date" name="license_expiry">
            </div>
        </div>

        <label>Aadhar No</label>
        <input type="text" name="aadhar_no">

        <div class="row">
            <div class="col">
                <label>Photo (Latest) *</label>
                <input type="file" name="photo" accept="image/*" required>
                <p class="note">JPG, PNG accepted (Max 5 MB)</p>
            </div>
            <div class="col">
                <label>Driving License Photo *</label>
                <input type="file" name="driving_license_photo" accept="image/*" required>
                <p class="note">Clear photo of both sides</p>
            </div>
        </div>

        <div class="section-title">Emergency Contact</div>
        <div class="row">
            <div class="col">
                <label>Emergency Contact Name</label>
                <input type="text" name="emergency_contact_name">
            </div>
            <div class="col">
                <label>Emergency Contact Phone</label>
                <input type="tel" name="emergency_contact_phone">
            </div>
        </div>

        <div class="section-title">Account Security</div>
        <div class="row">
            <div class="col">
                <label>Password *</label>
                <input type="password" name="password" required>
                <p class="note">Minimum 6 characters</p>
            </div>
            <div class="col">
                <label>Confirm Password *</label>
                <input type="password" name="confirm_password" required>
            </div>
        </div>

        <label>
            <input type="checkbox" name="terms_accepted" value="1" required>
            <span class="checkbox-label">I accept the <a href="driver_terms.php" target="_blank" style="color:#0b704b;font-weight:700;text-decoration:underline;">Terms & Conditions</a></span>
        </label>

        <button type="submit" name="signup">Create Driver Account</button>
        
        <p style="text-align:center;margin-top:20px;color:#666">
            Already have an account? <a href="driver_login.php" style="color:#0b704b;font-weight:bold">Login here</a>
        </p>
    </form>
</div>
<?php include 'footer.php'; ?>
</body>
</html>
