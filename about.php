<?php
// session_start(); // Optional
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>About Us | ZHOOMiGO</title>

    <style>
        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background-image: url("img/company-bg.jpg");
            background-size: cover;
            background-position: center;
            background-attachment: fixed;
            color: #fff;
        }

        /* ===== NAVBAR ===== */
        .navbar {
            background: rgba(28, 54, 85, 0.95);
            padding: 12px 40px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 4px 10px rgba(0,0,0,0.5);
        }

        .brand {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .brand img {
            width: 45px;
            height: 45px;
            object-fit: contain;
            border-radius: 5px;
        }

        .brand span {
            font-size: 24px;
            font-weight: bold;
            color: #fff;
        }

        .nav-links a {
            color: #fff;
            text-decoration: none;
            font-size: 16px;
            margin-left: 25px;
            font-weight: bold;
            transition: color 0.3s;
        }

        .nav-links a:hover {
            color: #fff;
        }

        /* ===== CONTENT ===== */
        .container {
            background-color: rgba(211, 11, 54, 0.44);
            margin: 60px auto;
            padding: 40px;
            max-width: 800px;
            border-radius: 15px;
            box-shadow: 0 0 20px #000;
        }

        h1 {
            color: #f0c330;
            text-align: center;
        }

        p {
            line-height: 1.6;
            font-size: 18px;
        }

        .contact {
            margin-top: 30px;
            font-size: 16px;
        }
    </style>
</head>

<body>

<!-- ===== NAVBAR ===== -->

<?php include 'headerin.php'; ?>
<!-- ===== CONTENT ===== -->
<div class="container">
    <h1>About ZHOOMiGO</h1>

    <p>
        Welcome to <strong>ZHOOMiGO</strong>, where luxury meets the road. We specialize in offering premium car and bike rental experiences across the city.
        Whether you need a ride for a business trip, vacation, or a weekend getaway — we’ve got you covered. We also provide vehicles with or without a driver.
    </p>

    <p>
        Our mission is to make vehicle rentals seamless, affordable, and luxurious. With a large fleet of vehicles and 24/7 customer support, we aim to redefine urban mobility.
    </p>

    <div class="contact">
        <strong>Contact Us:</strong><br>
        Email: contact@zhoomigo.com<br>
        Phone: +91-7770042101<br>
        Location: Talsande, Kolhapur - 416112
    </div>
</div>
<?php include 'footer.php'; ?>
</body>
</html>
