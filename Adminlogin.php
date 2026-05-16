<?php
  session_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <title>Admin Login | ZOOMiGO</title>
  <meta charset="utf-8">
  <meta name="author" content="ZOOMiGO Car Rentals">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, minimum-scale=1.0">

  <link rel="stylesheet" type="text/css" href="css/reset.css">
  <link rel="stylesheet" type="text/css" href="css/responsive.css">

  <style>

html, body {
    margin: 0 !important;
    padding: 0 !important;
}

.page-wrapper {
    margin: 0 !important;
    padding: 0 !important;
}

.page-content {
    padding: 0 !important;
    margin: 0 !important;
}

header {
    background: rgba(28, 54, 85, 0.95);
    padding: 5px 0;
}

.wrapper {
    width: 90%;
    max-width: 1100px;
    margin: auto;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

/* LOGO IMAGE + TEXT (ADDED ONLY) */
.logo{
    display: flex;
    align-items: center;
    gap: 10px;
    color: #fff;
    font-size: 26px;
    font-weight: bold;
}

.logo img{
    height: 36px;
    width: auto;
}

nav ul {
    list-style: none;
    display: flex;
    gap: 25px;
}

nav ul li a {
    color: #fff;
    text-decoration: none;
    font-weight: 500;
    transition: color 0.3s;
}

nav ul li a:hover {
    color: #a0c3e5;
}

.login-container {
    display: flex;
    justify-content: center;
    align-items: center;
    padding: 60px 20px;
}

.login-card {
    background: rgba(255, 255, 255, 0.95);
    padding: 40px 30px;
    border-radius: 10px;
    box-shadow: 0 8px 20px rgba(0,0,0,0.15);
    max-width: 450px;
    width: 100%;
}

.login-card h2 {
    text-align: center;
    margin-bottom: 30px;
    color: #1c3655;
    font-size: 24px;
    text-decoration: underline;
}

.login-card form {
    display: flex;
    flex-direction: column;
    gap: 20px;
}

.login-card label {
    font-weight: bold;
    color: #333;
    margin-bottom: 5px;
}

.login-card input[type="text"],
.login-card input[type="password"] {
    padding: 10px;
    border: 1px solid #ccc;
    border-radius: 6px;
    font-size: 16px;
}

.login-card input[type="submit"] {
    background-color: #1c3655;
    color: white;
    padding: 12px;
    border: none;
    border-radius: 6px;
    font-size: 16px;
    font-weight: bold;
    cursor: pointer;
    transition: background-color 0.3s ease;
}

.login-card input[type="submit"]:hover {
    background-color: #2f507a;
}

.error-msg {
    text-align: center;
    color: red;
    margin-top: 10px;
    font-size: 14px;
}
  </style>

  <script src="js/jquery.js"></script>
  <script src="js/main.js"></script>
</head>
<body>
 <?php include 'headerin.php'; ?>
<section>

   


<section class="caption">
    <h2 class="caption" style="text-align: center">Welcome Admin!</h2>
</section>
</section>

<section class="login-container">
<div class="login-card">
<h2>Admin Login Area</h2>

<form method="post">
    <div>
        <label for="uname">User Name:</label>
        <input type="text" id="uname" name="uname" placeholder="Enter Username" required>
    </div>
    <div>
        <label for="pass">Password:</label>
        <input type="password" id="pass" name="pass" placeholder="Enter Password" required>
    </div>
    <input type="submit" name="login" value="Login Here">
</form>

<div style="margin-top:15px; text-align:center;">
    <a href="adminregister.php">➕ New Admin? Register Here</a>
</div>

<?php
if (isset($_POST['login'])) {
    include 'includes/config.php';

    $uname = $_POST['uname'];
    $pass = $_POST['pass'];

    $query = "SELECT * FROM admin WHERE username = '$uname' AND password = '$pass'";
    $rs = $conn->query($query);

    if ($rs->num_rows > 0) {
        $rows = $rs->fetch_assoc();
        $_SESSION['uname'] = $rows['username'];
        $_SESSION['pass'] = $rows['password'];
        echo "<script>
                alert('Login Successful. Welcome To Our System');
                window.location = 'admin/index.php';
              </script>";
    } else {
        echo "<div class='error-msg'>Login Failed. Try Again.</div>";
    }
}
?>
</div>
</section>

<?php include 'footer.php'; ?>

</body>
</html>
