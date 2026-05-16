<?php
session_start();
include "db.php";
$error = "";

if (isset($_POST['login'])) {
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    $query = "SELECT * FROM drivers WHERE email = ? AND status='Active' AND verification_status='verified'";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "s", $email);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);
    $driver = mysqli_fetch_assoc($result);

    if ($driver && password_verify($password, $driver['password'])) {
        $_SESSION['driver_id'] = $driver['driver_id'];
        $_SESSION['driver_name'] = $driver['full_name'];
        $_SESSION['driver_email'] = $driver['email'];
        header("Location: driver_dashboard.php");
        exit();
    } else {
        $error = "Invalid credentials or account not verified by admin yet.";
    }
}
?>

<!DOCTYPE html>
<html>
<?php include 'headerin.php'; ?>
<head>
    <title>Driver Login - ZHOOMiGO</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f4f6f9; margin: 0; padding: 0; }
        .box {
            width: 360px;
            margin: 100px auto;
            padding: 25px;
            background: #fff;
            border-radius: 8px;
            box-shadow: 0 0 10px rgba(0,0,0,.1);
        }
        h2 {
            text-align: center;
            margin-bottom: 20px;
            color: #1c3655;
        }
        .subtitle {
            text-align: center;
            color: #666;
            margin-bottom: 20px;
            font-size: 14px;
        }
        input {
            width: 100%;
            padding: 10px;
            margin-top: 10px;
            border: 1px solid #ccc;
            border-radius: 4px;
            box-sizing: border-box;
        }
        button[name="login"] {
            width: 120px;
            padding: 10px 20px;
            margin-top: 15px;
            background: #198754;
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-weight: bold;
            display: block;
            margin-left: auto;
            margin-right: auto;
        }
        button:hover {
            background: #155724;
        }
        .error {
            color: red;
            text-align: center;
            margin-top: 10px;
        }
        .links {
            text-align: center;
            margin-top: 20px;
            font-size: 14px;
        }
        .links a {
            color: #198754;
            text-decoration: none;
            font-weight: bold;
        }
        .links a:hover {
            text-decoration: underline;
        }
    </style>
</head>

<body>
<div class="box">
    <h2>🚗 Driver Login</h2>
    <p class="subtitle">Sign in to your driver account</p>
    
    <?php if ($error): ?>
        <p class="error"><?= htmlspecialchars($error) ?></p>
    <?php endif; ?>

    <form method="POST">
        <input type="email" name="email" placeholder="Email Address" required>
        <input type="password" name="password" placeholder="Password" required>
        <button name="login">Login</button>
    </form>

    <div class="divider" align="center">─ or ─</div>

    <div class="links">
        <p>New driver? <a href="driver_signup.php">Create Account</a></p>
    </div>
</div>
<?php include 'footer.php'; ?>
</body>
</html>
