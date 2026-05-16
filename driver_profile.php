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

// Fetch driver data
$driver_query = "SELECT * FROM drivers WHERE driver_id = ?";
$stmt = mysqli_prepare($conn, $driver_query);
mysqli_stmt_bind_param($stmt, "i", $driver_id);
mysqli_stmt_execute($stmt);
$driver = mysqli_stmt_get_result($stmt)->fetch_assoc();
mysqli_stmt_close($stmt);

$success = false;
$error = '';

// Handle profile update
if (isset($_POST['update_profile'])) {
    // Verify CSRF token
    if (!isset($_POST['csrf_token']) || !verify_csrf_token($_POST['csrf_token'])) {
        $error = 'Security verification failed. Please try again.';
    } else {
        $full_name = trim($_POST['full_name'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $location = trim($_POST['location'] ?? '');
        $address = trim($_POST['address'] ?? '');
        $emergency_contact_name = trim($_POST['emergency_contact_name'] ?? '');
        $emergency_contact_phone = trim($_POST['emergency_contact_phone'] ?? '');

        if (!$full_name || !$phone || !$location) {
            $error = 'Name, phone, and location are required!';
        } else {
            $update_sql = "UPDATE drivers SET full_name=?, phone=?, location=?, address=?, emergency_contact_name=?, emergency_contact_phone=? WHERE driver_id=?";
            $update_stmt = mysqli_prepare($conn, $update_sql);
            
            if ($update_stmt) {
                mysqli_stmt_bind_param($update_stmt, "ssssssi", $full_name, $phone, $location, $address, $emergency_contact_name, $emergency_contact_phone, $driver_id);
                
                if (mysqli_stmt_execute($update_stmt)) {
                    $success = true;
                // Refresh driver data
                $driver_query = "SELECT * FROM drivers WHERE driver_id = ?";
                $stmt = mysqli_prepare($conn, $driver_query);
                mysqli_stmt_bind_param($stmt, "i", $driver_id);
                mysqli_stmt_execute($stmt);
                $driver = mysqli_stmt_get_result($stmt)->fetch_assoc();
                mysqli_stmt_close($stmt);
            } else {
                $error = 'Error updating profile: ' . mysqli_error($conn);
            }
            mysqli_stmt_close($update_stmt);
        }
        }
    }
}

// Handle password change
if (isset($_POST['change_password'])) {
    // Verify CSRF token
    if (!isset($_POST['csrf_token']) || !verify_csrf_token($_POST['csrf_token'])) {
        $error = 'Security verification failed. Please try again.';
    } else {
        $current_password = $_POST['current_password'] ?? '';
        $new_password = $_POST['new_password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';

        $errors = [];
        if (!$current_password) $errors[] = 'Current password required';
        if (!$new_password) $errors[] = 'New password required';
        if ($new_password !== $confirm_password) $errors[] = 'New passwords do not match';
        if (strlen($new_password) < 6) $errors[] = 'Password must be at least 6 characters';

        if (!empty($errors)) {
            $error = implode('<br>', $errors);
        } else {
            // Verify current password
            if (password_verify($current_password, $driver['password'])) {
                $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                $pwd_sql = "UPDATE drivers SET password=? WHERE driver_id=?";
                $pwd_stmt = mysqli_prepare($conn, $pwd_sql);
                
                if ($pwd_stmt) {
                    mysqli_stmt_bind_param($pwd_stmt, "si", $hashed_password, $driver_id);
                    
                    if (mysqli_stmt_execute($pwd_stmt)) {
                        $success = true;
                        $_SESSION['password_changed'] = true;
                    } else {
                        $error = 'Error changing password: ' . mysqli_error($conn);
                    }
                    mysqli_stmt_close($pwd_stmt);
                }
            } else {
                $error = 'Current password is incorrect!';
            }
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Edit Profile - Driver Dashboard</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f4f6f9;
            padding: 20px;
        }

        .container {
            max-width: 800px;
            margin: 0 auto;
        }

        .header {
            background: linear-gradient(135deg, #0b704b 0%, #084b32 100%);
            color: white;
            padding: 20px;
            border-radius: 50px;
            margin-bottom: 30px;
        }

        .header h1 {
            margin: 0;
            font-size: 24px;
        }

        .card {
            background: white;
            border-radius: 8px;
            padding: 25px;
            margin-bottom: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
        }

        .card h2 {
            color: #1c3655;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid #0b704b;
        }

        .form-group {
            margin-bottom: 15px;
        }

        label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #333;
        }

        input, select, textarea {
            width: 100%;
            padding: 10px;
            border: 1px solid #e3e6ea;
            border-radius: 6px;
            font-family: inherit;
            font-size: 14px;
            background: #fbfcfd;
        }

        input:focus, select:focus, textarea:focus {
            outline: none;
            border-color: #0b704b;
            box-shadow: 0 0 0 3px rgba(11, 112, 75, 0.1);
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
        }

        .btn {
            padding: 12px 24px;
            background: #0b704b;
            color: white;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s ease;
            font-size: 14px;
        }

        .btn:hover {
            background: #084b32;
            transform: translateY(-1px);
        }

        .btn-secondary {
            background: #667eea;
        }

        .btn-secondary:hover {
            background: #5568d3;
        }

        .success {
            background: #ecfdf3;
            color: #0f5132;
            padding: 12px 15px;
            border-radius: 6px;
            margin-bottom: 20px;
            border: 1px solid #badbcc;
        }

        .error {
            background: #fff5f5;
            color: #842029;
            padding: 12px 15px;
            border-radius: 6px;
            margin-bottom: 20px;
            border: 1px solid #f5c2c7;
        }

        .info-box {
            background: #f0f8ff;
            border-left: 4px solid #667eea;
            padding: 15px;
            border-radius: 4px;
            margin-bottom: 20px;
            font-size: 14px;
        }

        .info-box p {
            margin: 5px 0;
        }

        .read-only {
            background: #f0f0f0;
            color: #666;
        }

        .button-group {
            display: flex;
            gap: 10px;
            margin-top: 20px;
        }

        .button-group .btn {
            flex: 1;
        }

        textarea {
            resize: vertical;
            min-height: 80px;
        }

        @media (max-width: 600px) {
            .form-row {
                grid-template-columns: 1fr;
            }

            .card {
                padding: 20px;
            }
        }
    </style>
</head>

<body>
<?php include 'headerin.php'; ?>


<div class="container">
    <div class="header" style="margin-top: 40px;">
        <h1>👤 Edit Profile</h1>
    </div>
    

    <?php if ($success): ?>
        <div class="success">
            ✅ Profile updated successfully!
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="error">
            ❌ <?php echo $error; ?>
        </div>
    <?php endif; ?>

    <!-- Personal Information -->
    <div class="card">
        <h2>Personal Information</h2>
        
        <div class="info-box">
            <p><strong>Account Status:</strong> 
                <span style="color: <?php echo $driver['status'] === 'Active' ? '#0b704b' : '#ff6b6b'; ?>; font-weight: bold;">
                    <?php echo $driver['status']; ?>
                </span>
            </p>
            <p><strong>Verification:</strong> <?php echo ucfirst($driver['verification_status']); ?></p>
        </div>

        <form method="post">
            <div class="form-row">
                <div class="form-group">
                    <label>Full Name *</label>
                    <input type="text" name="full_name" value="<?php echo htmlspecialchars($driver['full_name']); ?>" required>
                </div>
                <div class="form-group">
                    <label>Email (Read-only)</label>
                    <input type="email" value="<?php echo htmlspecialchars($driver['email']); ?>" class="read-only" readonly>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label>Phone *</label>
                    <input type="tel" name="phone" value="<?php echo htmlspecialchars($driver['phone']); ?>" required>
                </div>
                <div class="form-group">
                    <label>Location *</label>
                    <input type="text" name="location" value="<?php echo htmlspecialchars($driver['location']); ?>" required>
                </div>
            </div>

            <div class="form-group">
                <label>Address</label>
                <textarea name="address"><?php echo htmlspecialchars($driver['address']); ?></textarea>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label>Emergency Contact Name</label>
                    <input type="text" name="emergency_contact_name" value="<?php echo htmlspecialchars($driver['emergency_contact_name']); ?>">
                </div>
                <div class="form-group">
                    <label>Emergency Contact Phone</label>
                    <input type="tel" name="emergency_contact_phone" value="<?php echo htmlspecialchars($driver['emergency_contact_phone']); ?>">
                </div>
            </div>

            <button type="submit" name="update_profile" class="btn">Save Changes</button>
        </form>
    </div>

    <!-- License & Documentation -->
    <div class="card">
        <h2>License & Documentation</h2>
        
        <div class="form-row">
            <div class="form-group">
                <label>Driving License No</label>
                <input type="text" value="<?php echo htmlspecialchars($driver['driving_license_no']); ?>" class="read-only" readonly>
            </div>
            <div class="form-group">
                <label>License Expiry Date</label>
                <input type="date" value="<?php echo $driver['license_expiry']; ?>" class="read-only" readonly>
            </div>
        </div>

        <div class="info-box">
            <p><strong>📌 Note:</strong> License and identification documents cannot be changed here. Contact admin if updates are needed.</p>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label>Aadhar No</label>
                <input type="text" value="<?php echo htmlspecialchars($driver['aadhar_no']); ?>" class="read-only" readonly>
            </div>
            <div class="form-group">
                <label>Assigned Car</label>
                <input type="text" value="<?php echo $driver['assigned_car_number'] ? htmlspecialchars($driver['assigned_car_number']) : 'Not assigned'; ?>" class="read-only" readonly>
            </div>
        </div>
    </div>

    <!-- Change Password -->
    <div class="card">
        <h2>Change Password</h2>
        
        <form method="post">
            <div class="form-group">
                <label>Current Password *</label>
                <input type="password" name="current_password" required>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label>New Password *</label>
                    <input type="password" name="new_password" required>
                </div>
                <div class="form-group">
                    <label>Confirm New Password *</label>
                    <input type="password" name="confirm_password" required>
                </div>
            </div>

            <p style="font-size: 12px; color: #666; margin-bottom: 15px;">
                Password must be at least 6 characters long.
            </p>

            <button type="submit" name="change_password" class="btn">Change Password</button>
        </form>
    </div>

   
</div>

<?php include 'footer.php'; ?>
</body>
</html>
