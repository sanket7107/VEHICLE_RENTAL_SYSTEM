<?php
session_start();
include 'includes/config.php';

// Debug session and database
echo "<h1>Debug Information</h1>";
echo "<h2>Session Data:</h2>";
echo "user_id: " . (isset($_SESSION['user_id']) ? $_SESSION['user_id'] : 'NOT SET') . "<br>";
echo "email: " . (isset($_SESSION['email']) ? $_SESSION['email'] : 'NOT SET') . "<br>";
echo "Session ID: " . session_id() . "<br>";

echo "<h2>Database Connection:</h2>";
if ($conn) {
    echo "Database connected successfully<br>";

    // Test query
    $result = $conn->query("SELECT COUNT(*) as count FROM bookings");
    if ($result) {
        $row = $result->fetch_assoc();
        echo "Bookings table has " . $row['count'] . " records<br>";
    } else {
        echo "Error querying bookings table: " . $conn->error . "<br>";
    }

    // Check table structure
    $result = $conn->query("DESCRIBE bookings");
    if ($result) {
        echo "<h2>Bookings Table Structure:</h2>";
        while ($row = $result->fetch_assoc()) {
            echo $row['Field'] . " - " . $row['Type'] . " - " . $row['Null'] . " - " . $row['Key'] . "<br>";
        }
    }
} else {
    echo "Database connection failed<br>";
}

echo "<h2>POST Data (if any):</h2>";
if (!empty($_POST)) {
    foreach ($_POST as $key => $value) {
        echo "$key: $value<br>";
    }
} else {
    echo "No POST data received<br>";
}
?>