<?php session_start(); ?> 
<!DOCTYPE html>
<html lang="en">
<head>
  <title>Client Login | ZHOOMiGO</title>
  <meta charset="utf-8">
  <meta name="author" content="ZHOOMiGO">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, minimum-scale=1.0" />

  <style>
    * { margin: 0; padding: 0; box-sizing: border-box; }

    body {
      font-family: Arial, sans-serif;
      background: url('img/car-bg.jpg') no-repeat center center fixed;
      background-size: cover;
      color: #333;
      line-height: 1.6;
    }

    /* ===== Header Section ===== */
    header {
      background-color: #003366;
      color: #fff;
      padding: 15px 0;
      box-shadow: 0 2px 5px rgba(0,0,0,0.2);
      position: sticky;
      top: 0;
      z-index: 1000;
    }

    .wrapper {
      max-width: 1200px;
      margin: auto;
      padding: 0 20px;
      display: flex;
      align-items: center;
      justify-content: space-between;
    }

    /* ONLY THIS PART UPDATED */
    .logo {
      display: flex;
      align-items: center;
      gap: 10px;
      font-size: 22px;
      font-weight: bold;
      color: white;
    }

    .logo img {
      height: 50px;
    }

    nav ul {
      list-style: none;
      display: flex;
      gap: 25px;
      margin: 0;
    }

    nav ul li a {
      color: white;
      text-decoration: none;
      font-weight: 600;
      font-size: 16px;
      transition: color 0.3s ease;
    }

    nav ul li a:hover {
      color: #07f251;
    }

    .toggle-button {
      display: none;
      font-size: 28px;
      color: white;
      cursor: pointer;
    }

    @media (max-width: 768px) {
      nav ul {
        display: none;
        flex-direction: column;
        background-color: #003366;
        position: absolute;
        top: 70px;
        right: 20px;
        width: 200px;
        padding: 15px;
        border-radius: 8px;
        box-shadow: 0 4px 8px rgba(0,0,0,0.2);
      }

      nav ul.show {
        display: flex;
      }

      .toggle-button {
        display: block;
      }
    }

    /* ===== Caption ===== */
    .caption {
      text-align: center;
      padding: 40px 0;
      color: white;
      font-size: 26px;
      background-color: rgba(28, 54, 85, 0.7);
    }

    /* ===== Login Card ===== */
    .login-section {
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
      max-width: 500px;
      width: 100%;
    }

    .login-card h3 {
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
    }

    .login-card input[type="email"],
    .login-card input[type="password"] {
      padding: 10px;
      padding-right: 45px;
      border: 1px solid #ccc;
      border-radius: 6px;
      font-size: 16px;
      width: 100%;
      box-sizing: border-box;
    }

    .password-wrapper {
      position: relative;
      display: block;
    }

    #togglePassword {
      position: absolute;
      right: 12px;
      top: 50%;
      transform: translateY(-50%);
      background: none;
      border: none;
      cursor: pointer;
      font-size: 18px;
      padding: 0;
      width: auto;
      height: auto;
      margin: 0;
      z-index: 10;
    }

    .form-actions {
      display: flex;
      justify-content: space-between;
      align-items: center;
    }

    .login-card input[type="submit"] {
      background-color: #1c3655;
      color: white;
      padding: 10px 20px;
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

    .login-card a {
      color: #1c3655;
      text-decoration: none;
      font-weight: bold;
    }

    .login-card a:hover {
      text-decoration: underline;
    }

    .error-msg {
      text-align: center;
      color: red;
      font-size: 14px;
      margin-top: 10px;
    }

    /* ===== Footer ===== */
    footer {
      background-color: #003366;
      color: white;
      padding: 30px 0;
      text-align: center;
      margin-top: 50px;
      font-size: 15px;
      box-shadow: 0 -2px 5px rgba(0,0,0,0.2);
    }

    footer a {
      color: #07f251;
      text-decoration: none;
    }

    footer a:hover {
      text-decoration: underline;
    }
  </style>
</head>
<body>
  
  <!-- HEADER -->
  <header>
    <div class="wrapper">
      <div class="logo">
          <img src="img/logo.png" alt="ZHOOMiGO">
          ZHOOMiGO
      </div>
      <nav>
        <ul class="nav-links">
          <li><a href="index.php">Home</a></li>
          <li><a href="about.php">About</a></li>
          <li><a href="contact.php">Contact</a></li>
          <li><a href="Adminlogin.php">Admin Login</a></li>
          <li><a href="provider_login.php">Provider Login</a></li>
          <li><a href="driver_login.php">Driver Login</a></li>
        </ul>
        <div class="toggle-button" onclick="toggleMenu()">☰</div>
      </nav>
    </div>
  </header>

  <section class="caption">
    <h2><i>FOR YOUR VEHICLE NEED 🚗 — WE ARE HERE!</i></h2>
  </section>

  <!-- LOGIN SECTION -->
  <section class="login-section">
    <div class="login-card">
      <h3>Client Login Area</h3>
      <form method="post">
        <div>
          <label for="email">Email Address:</label>
          <input type="email" name="email" id="email" placeholder="Enter Email Address" required>
        </div>
        <div>
          <label for="pass">Password:</label>
          <div class="password-wrapper">
            <input type="password" name="pass" id="pass" placeholder="Enter Password" required>
            <button type="button" id="togglePassword">👁️</button>
          </div>
        </div>
        <div class="form-actions">
          <input type="submit" name="log" value="Login Here">
          <a href="signup.php">Signup Here</a>
        </div>
      </form>

      <?php
        if(isset($_POST['log'])){
          include 'includes/config.php';
          $uname = $_POST['email'];
          $pass = $_POST['pass'];

          $qy = "SELECT * FROM users WHERE email = '$uname'";
          $log = $conn->query($qy);

          if($log && $log->num_rows > 0){
            $row = $log->fetch_assoc();

            // Try password field first
            $login_success = false;
            if (!empty($row['password'])) {
              $login_success = password_verify($pass, $row['password']);
            }

            // If password field failed, try id_no field (for backward compatibility)
            if (!$login_success && !empty($row['id_no'])) {
              $login_success = password_verify($pass, $row['id_no']);
            }

            if ($login_success) {
              $_SESSION['email'] = $row['email'];
              $_SESSION['user_id'] = $row['user_id'];
              $_SESSION['pass'] = $row['password'];
              echo "<script>
                      alert('Login Successful!');
                      window.location = 'dashboard.php';
                    </script>";
            } else {
              echo "<div class='error-msg'>Invalid password. Please try again.</div>";
            }
          } else {
            echo "<div class='error-msg'>Email not found. Please check your email or signup.</div>";
          }
        }
      ?>
    </div>
  </section>

  <script>
    function toggleMenu() {
      document.querySelector('.nav-links').classList.toggle('show');
    }

    // Toggle password visibility
    document.getElementById('togglePassword').addEventListener('click', function() {
      const passwordInput = document.getElementById('pass');
      const toggleButton = document.getElementById('togglePassword');

      if (passwordInput.type === 'password') {
        passwordInput.type = 'text';
        toggleButton.textContent = '🙈';
      } else {
        passwordInput.type = 'password';
        toggleButton.textContent = '👁️';
      }
    });
  </script>
  <?php include 'footer.php'; ?>
  
</body>
</html>
