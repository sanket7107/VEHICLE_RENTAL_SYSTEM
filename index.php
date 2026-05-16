<?php
  session_start();
  include 'includes/config.php'; // DB connection
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <title>Welcome | ZHOOMiGO vehicle Rentals</title>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <style>
    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
    }

    body {
      font-family: Arial, sans-serif;
      background: url('img/car-bg.jpg') no-repeat center center fixed;
      background-size: cover;
      color: #333;
      line-height: 1.6;
    }

    header {
      background: rgba(28, 54, 85, 0.95);
      padding: 20px 0;
      color: white;
    }

    .wrapper {
      max-width: 1100px;
      margin: auto;
      padding: 0 20px;
    }

    /* LOGO IMAGE + TEXT (ADDED ONLY) */
    .logo {
      display: flex;
      align-items: center;
      gap: 10px;
      font-size: 30px;
      font-weight: bold;
    }

    .logo img {
      height: 38px;
      width: auto;
    }

    .nav {
      text-align: right;
    }

    .nav a {
      color: white;
      text-decoration: none;
      font-weight: bold;
      background: #3f74b5;
      padding: 10px 20px;
      border-radius: 5px;
      transition: background 0.3s;
    }

    .nav a:hover {
      background: #5a9ae0;
    }

    .hero {
      text-align: center;
      padding: 80px 20px;
      color: white;
      background: rgba(28, 54, 85, 0.7);
      margin-top: 20px;
    }

    .hero h1 {
      font-size: 40px;
      margin-bottom: 10px;
    }

    .hero p {
      font-size: 18px;
    }
  </style>
</head>
<body>

<header>
  <div class="wrapper" style="display: flex; justify-content: space-between; align-items: center;">

    <!-- ONLY LOGO UPDATED HERE -->
    <div class="logo">
      <img src="img/logo.png" alt="ZHOOMiGO Logo">
      ZHOOMiGO
    </div>

    <div class="nav">
      <a href="account.php">Login|Signup</a>
    </div>

  </div>
</header>

<section class="hero">
  <h1>Welcome to ZHOOMiGO</h1>
  <p>
    Find your dream ride with ease and flexibility. Safe, reliable, and affordable car rentals for everyone.
    At ZHOOMiGO, we specialize in providing high-quality car rental services to our clients at competitive rates.
    Whether you're looking for a sedan, SUV, convertible, or electric car, we have the right vehicle to meet your needs.
    With 24/7 support and an easy booking process, we ensure your journey starts smooth and stays smooth.
  </p>
</section>

<?php include 'footer.php'; ?>
</body>
</html>
