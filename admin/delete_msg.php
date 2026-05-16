<?php
include '../includes/config.php';

$id = $_GET['id'];   // get id from URL

$query = "DELETE FROM contact_messages WHERE id = $id";
$result = $conn->query($query);

if ($result === TRUE) {
    echo "<script>
            alert('Message Deleted Successfully');
            window.location = 'index.php';
          </script>";
} else {
    echo "<script>
            alert('Delete Failed');
            window.location = 'index.php';
          </script>";
}
?>
