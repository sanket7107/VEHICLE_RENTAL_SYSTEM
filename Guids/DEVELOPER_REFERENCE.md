<?php
/**
 * QUICK REFERENCE: How to Add Session Management to New Pages
 * 
 * Copy this template when creating new protected pages
 */
?>

<!-- FOR DRIVER PAGES (e.g., new-driver-page.php) -->
<?php
// Include secure session helper (MUST be first)
include_once __DIR__ . '/includes/session_helper.php';
require_driver_login();

include 'db.php';

$driver_id = $_SESSION['driver_id'];

// Verify driver exists and is valid (recommended)
$driver_check = $conn->query("SELECT driver_id FROM drivers WHERE driver_id = $driver_id AND status != 'deleted'");
if (!$driver_check || $driver_check->num_rows === 0) {
    logout_and_redirect('driver_login.php');
}

// Your page logic here...

// For forms, use HTML:
// <form method="post">
//     <?php echo get_csrf_input(); ?>
//     <!-- form fields -->
// </form>

// For POST handling:
// if (isset($_POST['action'])) {
//     if (!isset($_POST['csrf_token']) || !verify_csrf_token($_POST['csrf_token'])) {
//         $error = 'Security verification failed';
//     } else {
//         // Process form safely
//     }
// }
?>

<!-- FOR ADMIN PAGES (e.g., admin/new-admin-page.php) -->
<?php
// Include secure session helper (MUST be first)
include_once __DIR__ . '/../includes/session_helper.php';
require_admin_login();

include '../includes/config.php';

// Verify admin exists (recommended)
$admin_check = $conn->query("SELECT 1 FROM admin WHERE username = '" . mysqli_real_escape_string($conn, $_SESSION['uname']) . "'");
if (!$admin_check || $admin_check->num_rows === 0) {
    logout_and_redirect('../adminlogin.php');
}

// Your page logic here...
?>

<!-- COMPLETE EXAMPLE: Driver Profile Form -->
<?php
include_once __DIR__ . '/includes/session_helper.php';
require_driver_login();
include 'db.php';

$driver_id = $_SESSION['driver_id'];
$driver_check = $conn->query("SELECT driver_id FROM drivers WHERE driver_id = $driver_id");
if (!$driver_check || $driver_check->num_rows === 0) {
    logout_and_redirect('driver_login.php');
}

// Get driver data
$driver = $conn->query("SELECT * FROM drivers WHERE driver_id = $driver_id")->fetch_assoc();

// Handle form submission with CSRF protection
if (isset($_POST['update_profile'])) {
    if (!isset($_POST['csrf_token']) || !verify_csrf_token($_POST['csrf_token'])) {
        $error = 'Security verification failed. Please try again.';
    } else {
        $name = trim($_POST['name'] ?? '');
        if (!$name) {
            $error = 'Name is required';
        } else {
            $conn->query("UPDATE drivers SET full_name = '$name' WHERE driver_id = $driver_id");
            $success = 'Profile updated';
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Profile - Driver</title>
</head>
<body>
    <form method="post">
        <?php echo get_csrf_input(); ?>
        <input type="text" name="name" value="<?php echo htmlspecialchars($driver['full_name']); ?>" required>
        <button type="submit" name="update_profile">Update</button>
    </form>
</body>
</html>

<!-- 
KEY POINTS TO REMEMBER:
1. Always include session_helper.php FIRST before any output
2. Always call require_driver_login() or require_admin_login()
3. Always verify driver/admin exists in database
4. Always include get_csrf_input() in forms
5. Always verify CSRF token before processing POST data
6. Always use htmlspecialchars() for output
7. Always use prepared statements for database queries
8. Automatically redirects to login if session invalid
9. Session timeouts after 30 minutes of inactivity
10. Session IDs regenerate every 10 minutes for security
-->
