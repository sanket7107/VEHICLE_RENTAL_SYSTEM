<?php
session_start();
include 'includes/config.php';

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    if ($email === '') {
        $error = 'Please provide your email.';
    } else {
        $stmt = $conn->prepare("SELECT user_id FROM users WHERE email = ? LIMIT 1");
        if ($stmt) {
            $stmt->bind_param('s', $email);
            $stmt->execute();
            $res = $stmt->get_result();
            if ($res && $res->num_rows > 0) {
                $_SESSION['email'] = $email;
                header('Location: dashboard.php');
                exit();
            } else {
                $error = 'User not found. Use an existing user email.';
            }
        } else {
            $error = 'Database error.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Login - ZHOOMiGO (Test)</title>
  <style>body{font-family:Arial;padding:40px;} .box{max-width:420px;margin:auto;background:#fff;padding:20px;border-radius:8px;box-shadow:0 4px 12px rgba(0,0,0,0.08);} input{width:100%;padding:10px;margin:8px 0;border:1px solid #ddd;border-radius:4px;} button{padding:10px 16px;background:#1c3655;color:#fff;border:none;border-radius:4px;cursor:pointer;} .error{color:#b00020;margin-bottom:10px;}</style>
</head>
<body>
  <div class="box">
    <h2>Test Login</h2>
    <?php if ($error): ?><div class="error"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>
    <form method="post">
      <label>Email (existing user):</label>
      <input type="email" name="email" required>
      <button type="submit">Sign in</button>
    </form>
    <p style="font-size:12px;color:#666;margin-top:12px;">This simple login page is for smoke-testing only.</p>
  </div>
</body>
</html>
