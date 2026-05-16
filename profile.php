<?php
session_start();
include 'includes/config.php';

// If not logged in, redirect to login
if (!isset($_SESSION['email'])) {
    header("Location: account.php");
    exit();
}

$email = $_SESSION['email'];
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
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <?php include 'headerin.php'; ?>
  <meta charset="UTF-8">
  <title>My Account | Vehicle Rental System</title>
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
    .account-details {
      display: grid;
      grid-template-columns: 150px 1fr;
      gap: 15px;
    }
    .account-details label {
      font-weight: bold;
      color: #444;
    }
    .account-details span {
      color: #333;
    }
    .btn {
      display: inline-block;
      background: #0077cc;
      color: #fff;
      padding: 10px 18px;
      border-radius: 8px;
      text-decoration: none;
      margin-top: 20px;
      text-align: center;
    }
    .btn:hover {
      background: #005fa3;
    }
  </style>
</head>
<body>
  <div class="account-container">
    <h2>My Account</h2>
    <div class="account-details">
      <label>Full Name:</label> <span><?php echo htmlspecialchars($user['full_name'] ?? 'N/A'); ?></span>
      <label>Email:</label> <span><?php echo htmlspecialchars($user['email']); ?></span>
      <label>Phone:</label> <span><?php echo htmlspecialchars($user['phone']); ?></span>
      <label>Address:</label> <span><?php echo htmlspecialchars($user['location'] ?? 'N/A'); ?></span>
      <label>Joined On:</label> <span><?php echo htmlspecialchars($user['created_at'] ?? 'N/A'); ?></span>
    </div>
    <div style="text-align:center;">
      <a class="btn" href="edit_account.php">Edit Account</a>
      <a class="btn" href="logout.php" style="background:#d9534f;">Logout</a>
    </div>
  </div>
  <?php include 'footerin.php'; ?>
</body>
</html>
