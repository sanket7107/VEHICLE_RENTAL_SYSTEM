<?php
session_start();
include 'includes/config.php';
?>
<!DOCTYPE html>
<html>
<head>
<title>Admin Registration | ZHOOMiGO</title>
<meta charset="utf-8">
<style>
body{
    margin:0;
    padding:0;
    font-family:Arial;
    background:#f4f6f9;
}

.container{
    max-width:400px;
    margin:60px auto;
    background:#fff;
    padding:50px;
    border-radius:10px;
    box-shadow:0 8px 20px rgba(0,0,0,.15);
}

input{
    width:100%;
    padding:10px;
    margin-top:10px;
}

button[name="register"] {
    width: 100%;
    margin-top: 20px;
    background: #1c3655;
    color: #fff;
    padding: 12px;
    border: none;
    border-radius: 6px;
}

.success{color:green;text-align:center;}
.error{color:red;text-align:center;}
</style>
<?php include 'headerin.php'; ?>
</head>

<body>

<div class="container">
<h2 style="text-align:center;">New Admin Registration</h2>

<form method="post">
    <input type="text" name="uname" placeholder="Admin Name" required>
    <input type="password" name="pass" placeholder="Password" required>
    <button type="submit" name="register">Register</button>
</form>

<?php
if (isset($_POST['register'])) {
    $u = $_POST['uname'];
    $p = $_POST['pass'];

    // Check if admin already exists
    $check = $conn->query("SELECT * FROM admin WHERE username='$u'");
    
    if ($check->num_rows > 0) {
        echo "<div class='error'>Admin already exists</div>";
    } else {
        // Insert new admin
        $conn->query("INSERT INTO admin(username, password) VALUES('$u','$p')");
        echo "<div class='success'>Admin Registered Successfully</div>";
    }
}
?>
</div>
<?php include 'footer.php'; ?>
</body>
</html>
