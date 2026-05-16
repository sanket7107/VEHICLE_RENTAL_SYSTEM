<!DOCTYPE html> 
<html lang="en">
<head>
	<title>ZHOOMiGO - Contact Us</title>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">

	<script src="js/jquery.js"></script>
	<script src="js/main.js"></script>

	<style>
		/* RESET */
		* {
			margin: 0;
			padding: 0;
			box-sizing: border-box;
		}

		body {
			font-family: Arial, Helvetica, sans-serif;
			background-color: #f8f9fa;
		}

		/* HEADER */
		header {
			background: rgba(28, 54, 85, 0.95);
			padding: 20px 0;
		}

		.wrapper {
			width: 90%;
			max-width: 1100px;
			margin: auto;
			display: flex;
			justify-content: space-between;
			align-items: center;
		}

		/* ONLY THIS PART UPDATED */
		.logo {
			display: flex;
			align-items: center;
			gap: 10px;
			color: #fff;
			font-size: 26px;
			font-weight: bold;
		}

		.logo img {
			height: 45px;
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

		/* PAGE TITLE */
		h3 {
			text-align: center;
			margin-top: 40px;
			font-size: 30px;
			color: #1c3655;
		}

		/* FORM CONTAINER */
		.container {
			max-width: 600px;
			margin: 40px auto;
			background-color: #fff;
			padding: 30px;
			border-radius: 10px;
			box-shadow: 0 6px 15px rgba(0, 0, 0, 0.1);
		}

		label {
			display: block;
			margin-bottom: 8px;
			font-weight: bold;
			color: #1c3655;
		}

		input[type=text],
		select,
		textarea {
			width: 100%;
			padding: 12px;
			border: 1px solid #ccc;
			border-radius: 6px;
			margin-bottom: 20px;
			font-size: 15px;
		}

		textarea {
			resize: vertical;
		}

		input[type=submit] {
			background-color: #1c3655;
			color: white;
			padding: 14px 25px;
			border: none;
			border-radius: 6px;
			cursor: pointer;
			font-size: 16px;
			font-weight: bold;
			transition: background-color 0.3s ease;
			width: 100%;
		}

		input[type=submit]:hover {
			background-color: #305e91;
		}

		@media(max-width: 768px) {
			.wrapper {
				flex-direction: column;
				gap: 15px;
			}
		}
	</style>
</head>

<body>

<!-- HEADER -->
<?php include 'headerin.php'; ?>

<!-- PAGE CONTENT -->
<h3>Contact Us</h3>

<div class="container">
	<form action="thankyou.php" method="POST">

		<label for="fname">First Name</label>
		<input type="text" id="fname" name="firstname" placeholder="Enter your first name" required>

		<label for="lname">Last Name</label>
		<input type="text" id="lname" name="lastname" placeholder="Enter your last name" required>

		<label for="country">Country</label>
		<select id="country" name="country" required>
			<option value="">--Select State--</option>
			<option value="Maharashtra">Maharashtra</option>
			<option value="Gujarat">Gujarat</option>
			<option value="Rajasthan">Rajasthan</option>
			<option value="Punjab">Punjab</option>
			<option value="Haryana">Haryana</option>
			<option value="Uttar Pradesh">Uttar Pradesh</option>
			<option value="Bihar">Bihar</option>
			<option value="West Bengal">West Bengal</option>
			<option value="Odisha">Odisha</option>
			<option value="Telangana">Telangana</option>
			<option value="Andhra Pradesh">Andhra Pradesh</option>
			<option value="Kerala">Kerala</option>
			<option value="Delhi">Delhi</option>
			<option value="Uttarakhand">Uttarakhand</option>
			<option value="Chhattisgarh">Chhattisgarh</option>
			<option value="Karnataka">Karnataka</option>
			<option value="Tamil Nadu">Tamil Nadu</option>
		</select>

		<label for="email">Email</label>
		<input type="text" id="email" name="email" placeholder="Enter your email address" required>

		<label for="contact">Contact Number</label>
		<input type="text" id="contact" name="contact" placeholder="Enter your contact number" required>

		<label for="subject">Message</label>
		<textarea id="subject" name="subject" placeholder="Write your message here..." style="height:150px" required></textarea>

		<input type="submit" value="Submit">
	</form>
</div>

<?php include 'footer.php'; ?>
</body>
</html>
