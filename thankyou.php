<?php
// Database configuration
$host = 'localhost';         // or '127.0.0.1'
$dbname = 'vehicle_rental_system';            // your database name
$username = 'root';          // default for XAMPP
$password = '';              // default for XAMPP

// Connect to database
$conn = new mysqli($host, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Sanitize input
$firstname = $conn->real_escape_string($_POST['firstname']);
$lastname  = $conn->real_escape_string($_POST['lastname']);
$country   = $conn->real_escape_string($_POST['country']);
$email     = $conn->real_escape_string($_POST['email']);
$contact   = $conn->real_escape_string($_POST['contact']);
$subject   = $conn->real_escape_string($_POST['subject']);

// Insert into database
$sql = "INSERT INTO vehicle_rental_system.contact_messages 
        (firstname, lastname, country, email, contact, subject)
        VALUES ('$firstname', '$lastname', '$country', '$email', '$contact', '$subject')";

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Submission Successful</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #e6f2ff;
            padding: 50px;
            text-align: center;
        }
        .message-box {
            background-color: #ffffff;
            border: 1px solid #cce5ff;
            border-radius: 8px;
            padding: 40px;
            max-width: 500px;
            margin: auto;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
        }
        .message-box h2 {
            color: #4CAF50;
        }

        /* Animated Button */
        .back-btn {
            display: inline-block;
            margin-top: 25px;
            background-color: #28a745;
            color: white;
            padding: 14px 30px;
            border-radius: 5px;
            font-size: 16px;
            font-weight: bold;
            text-decoration: none;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .back-btn::after {
            content: '→';
            position: absolute;
            right: 20px;
            opacity: 0;
            transition: all 0.3s ease;
        }

        .back-btn:hover {
            background-color: #218838;
            padding-right: 40px;
        }

        .back-btn:hover::after {
            opacity: 1;
            right: 10px;
        }
    </style>
</head>
<body>
    <div class="message-box">
        <?php
        if ($conn->query($sql) === TRUE) {
            echo "<h2>Thank You!</h2>";
            echo "<p>You have successfully submitted your details. Our team will reach out to you as soon as possible.</p>";
        } else {
            echo "<h2>Error</h2>";
            echo "<p>Something went wrong: " . $conn->error . "</p>";
        }
        $conn->close();
        ?>
        <a href="index.php" class="back-btn">Back to Home</a>
    </div>
</body>
</html>
