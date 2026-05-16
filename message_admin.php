<?php
session_start();
include 'includes/config.php';

// Initialize variables
$error = "";
$success = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	if (isset($_POST['send'])) {
		if (empty(trim($_POST['message']))) {
			$error = "Message field cannot be empty.";
		} else {
			$message = $conn->real_escape_string($_POST['message']);
			$client_id = $_SESSION['email'] ?? '';

			if (!$client_id) {
				$error = "You must be logged in to send a message.";
			} else {
				$qry = "INSERT INTO message (message, client_id, time, status)
						VALUES ('$message', '$client_id', NOW(), 'Unread')";
				if ($conn->query($qry) === TRUE) {
					$success = "Message successfully sent!";
				} else {
					$error = "Failed to send message. Please try again.";
				}
			}
		}
	}
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
	<title>Message Admin | ZHOOMiGO</title>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	
	<link rel="stylesheet" type="text/css" href="css/reset.css">
	<link rel="stylesheet" type="text/css" href="css/responsive.css">

	<style>
		.message-form-container {
			background: #f7f7f7;
			max-width: 700px;
			margin: 40px auto;
			padding: 30px;
			border-radius: 12px;
			box-shadow: 0 0 10px rgba(0,0,0,0.1);
		}
		.message-form-container h2 {
			text-align: center;
			color: #003366;
			margin-bottom: 20px;
		}
		textarea {
			width: 100%;
			height: 150px;
			padding: 10px;
			font-size: 16px;
			border-radius: 6px;
			border: 1px solid #ccc;
			resize: vertical;
		}
		input[type="submit"] {
			padding: 10px 20px;
			background-color: #007BFF;
			color: white;
			font-size: 16px;
			border: none;
			border-radius: 6px;
			cursor: pointer;
		}
		input[type="submit"]:hover {
			background-color: #0056b3;
		}
		.feedback {
			text-align: center;
			font-size: 16px;
			margin-top: 15px;
			color: red;
		}
		.feedback.success {
			color: green;
		}
	</style>

	<script>
		function validateForm() {
			let message = document.forms["messageForm"]["message"].value.trim();
			if (message === "") {
				alert("Please enter a message before submitting.");
				return false;
			}
			return true;
		}
	</script>
</head>
<body>

<?php include 'header.php'; ?>

<section class="caption">
	<h2 class="caption" style="text-align: center">FOR YOUR DREAM CAR? WE ARE HERE!</h2>
</section>

<section class="listings">
	<div class="wrapper">
		<div class="message-form-container">
			<h2>Message Admin</h2>

			<?php if ($error): ?>
				<div class="feedback"><?= $error ?></div>
			<?php elseif ($success): ?>
				<div class="feedback success"><?= $success ?></div>
			<?php endif; ?>

			<form name="messageForm" method="POST" onsubmit="return validateForm();">
				<label for="message"><strong>Your Message:</strong></label><br><br>
				<textarea name="message" placeholder="Type your message here..."></textarea><br><br>
				<input type="submit" name="send" value="Send Message">
			</form>
		</div>
	</div>
</section>



</body>
</html>
