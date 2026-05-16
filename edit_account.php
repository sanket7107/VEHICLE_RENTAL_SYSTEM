<?php
session_start();
include 'includes/config.php';

// If not logged in, redirect to login
if (!isset($_SESSION['email'])) {
    header("Location: account.php");
    exit();
}

$email = $_SESSION['email'];
$message = "";
$error = "";

// Fetch current user data
$sql = "SELECT * FROM users WHERE email = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $user = $result->fetch_assoc();
} else {
    echo "User not found!";
    exit();
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = trim($_POST['full_name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $location = trim($_POST['location'] ?? '');
    $password = trim($_POST['password'] ?? '');

    // Update user data
    if (!empty($password)) {
        // If password is provided, update with password
        $update_sql = "UPDATE users SET full_name = ?, phone = ?, location = ?, password = ? WHERE email = ?";
        $update_stmt = $conn->prepare($update_sql);
        $update_stmt->bind_param("sssss", $full_name, $phone, $location, $password, $email);
    } else {
        // Update without password
        $update_sql = "UPDATE users SET full_name = ?, phone = ?, location = ? WHERE email = ?";
        $update_stmt = $conn->prepare($update_sql);
        $update_stmt->bind_param("ssss", $full_name, $phone, $location, $email);
    }

    if ($update_stmt->execute()) {
        $message = "✓ Account updated successfully!";
        // Refresh user data
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();
    } else {
        $error = "Error updating account. Please try again.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <?php include 'headerin.php'; ?>
  <meta charset="UTF-8">
  <title>Edit Account | Vehicle Rental System</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <style>
    body {
      font-family: Arial, sans-serif;
      background: #f4f8fb;
      margin: 0;
      padding: 0;
    }
    .account-container {
      max-width: 600px;
      margin: 50px auto;
      background: #fff;
      padding: 30px;
      border-radius: 12px;
      box-shadow: 0 4px 12px rgba(0,0,0,0.1);
    }
    .account-container h2 {
      text-align: center;
      margin-bottom: 20px;
      color: #0077cc;
    }
    .form-group {
      margin-bottom: 18px;
      display: flex;
      flex-direction: column;
    }
    .form-group label {
      font-weight: bold;
      margin-bottom: 6px;
      color: #333;
    }
    .form-group input {
      padding: 10px;
      border: 1px solid #ccc;
      border-radius: 6px;
      font-size: 14px;
    }
    .form-group input:focus {
      outline: none;
      border-color: #0077cc;
      box-shadow: 0 0 5px rgba(0, 119, 204, 0.3);
    }
    .message {
      padding: 12px;
      margin-bottom: 20px;
      border-radius: 6px;
      text-align: center;
    }
    .message.success {
      background: #d4edda;
      color: #155724;
      border: 1px solid #c3e6cb;
    }
    .message.error {
      background: #f8d7da;
      color: #721c24;
      border: 1px solid #f5c6cb;
    }
    .button-group {
      display: flex;
      gap: 10px;
      justify-content: center;
      margin-top: 20px;
    }
    .btn {
      display: inline-block;
      background: #0077cc;
      color: #fff;
      padding: 10px 20px;
      border-radius: 6px;
      text-decoration: none;
      text-align: center;
      border: none;
      cursor: pointer;
      font-weight: bold;
    }
    .btn:hover {
      background: #005fa3;
    }
    .btn-cancel {
      background: #6c757d;
    }
    .btn-cancel:hover {
      background: #5a6268;
    }
  </style>
</head>
<body>
  <div class="account-container">
    <h2>Edit Account</h2>

    <?php if ($message): ?>
      <div class="message success"><?php echo htmlspecialchars($message); ?></div>
    <?php endif; ?>

    <?php if ($error): ?>
      <div class="message error"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <form method="POST">
      <div class="form-group">
        <label for="email">Email (Cannot change):</label>
        <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" disabled>
      </div>

      <div class="form-group">
        <label for="full_name">Full Name:</label>
        <input type="text" id="full_name" name="full_name" placeholder="Enter your full name" value="<?php echo htmlspecialchars($user['full_name'] ?? ''); ?>">
      </div>

      <div class="form-group">
        <label for="phone">Phone:</label>
        <input type="text" id="phone" name="phone" placeholder="Enter your phone number" value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>">
      </div>

      <div class="form-group">
        <label for="location">Address:</label>
        <input type="text" id="location" name="location" placeholder="Enter your address" value="<?php echo htmlspecialchars($user['location'] ?? ''); ?>">
      </div>

      <div class="form-group">
        <label for="password">New Password (Leave blank to keep current):</label>
        <input type="password" id="password" name="password" placeholder="Enter new password (optional)">
      </div>

      <div class="button-group">
        <button type="submit" class="btn">Save Changes</button>
        <a href="profile.php" class="btn btn-cancel">Cancel</a>
      </div>
    </form>
  </div>

  <?php include 'footer.php'; ?>
</body>
</html>
