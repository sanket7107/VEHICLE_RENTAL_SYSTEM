<?php
session_start();
include "db.php";
$error = "";

if (isset($_POST['login'])) {
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    $query = "SELECT * FROM providers WHERE email = ? AND status='Active' AND verification_status='verified'";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "s", $email);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);
    $provider = mysqli_fetch_assoc($result);

    if ($provider && password_verify($password, $provider['password'])) {
        $_SESSION['provider_id'] = $provider['id'];
        $_SESSION['provider_name'] = $provider['username'];
        header("Location: providerdashboard.php");
        exit();
    } else {
        $error = "Invalid email or password.";
    }
}
?>

<!DOCTYPE html>
<html>
<?php include 'headerin.php'; ?>
<head>
    <title>Provider Login</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f4f6f9; margin: 0; padding: 0; }
        .box {
            width: 360px; margin: 100px auto; padding: 25px;
            background: #fff; border-radius: 8px;
            box-shadow: 0 0 10px rgba(0,0,0,.1);
        }
        h2 { text-align: center; margin-bottom: 20px; }
        input {
            width: 100%; padding: 10px; margin-top: 10px;
            border: 1px solid #ccc; border-radius: 4px; box-sizing: border-box;
        }
        button[name="login"] {
            width: 120px; padding: 8px 20px; margin-top: 15px;
            background: #198754; color: white; border: none;
            border-radius: 4px; cursor: pointer; font-weight: bold;
            display: block; margin-left: auto; margin-right: auto;
        }
        button:hover {
            background: #155724;
        }
        .error { color: red; text-align: center; margin-top: 10px; }

    </style>
</head>

<body>
<div class="box">
    <h2>Provider Login</h2>
    <p class="error"><?= $error ?></p>

    <form method="POST">
        <input type="email" name="email" placeholder="Email Address" required>
        <input type="password" name="password" placeholder="Password" required>
        <button name="login">Login</button>
    </form>

    <p style="text-align:center;">
        New provider? <a href="provider_signup.php">+Create Account</a>
    </p>
</div>
<?php include 'footer.php'; ?>
</body>
</html>