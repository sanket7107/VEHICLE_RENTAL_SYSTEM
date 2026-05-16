<!DOCTYPE html>
<html lang="en">
<head>
	<title>Make Payment | ZHOOMiGO</title>
	<meta charset="utf-8">
	<meta name="author" content="ZOOMiGO">
	<meta name="description" content="Car rental payment portal for ZHOOMiGO">
	<meta name="viewport" content="width=device-width, initial-scale=1.0, minimum-scale=1.0" />

	<link rel="stylesheet" type="text/css" href="css/reset.css">
	<link rel="stylesheet" type="text/css" href="css/responsive.css">

	<script type="text/javascript" src="js/jquery.js"></script>
	<script type="text/javascript" src="js/main.js"></script>
	<style>
		body {
			font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
			background: linear-gradient(to right, #e0f7fa, #ffffff);
			margin: 0;
			padding: 0;
		}
		.caption h2 {
			font-size: 32px;
			color: #ffffff;
			padding: 50px 0;
			background: linear-gradient(to right, #005a87, #0096c7);
			margin-bottom: 30px;
			text-shadow: 1px 1px 4px rgba(0,0,0,0.4);
		}
		.listings {
			padding: 30px 0;
		}
		.listings h3 {
			font-size: 26px;
			margin-bottom: 10px;
			color: #005a87;
			text-align: center;
		}
		.payment-summary {
			text-align: center;
			font-size: 18px;
			color: #444;
			margin-bottom: 20px;
		}
		.listings form {
			max-width: 600px;
			margin: 0 auto;
			background: #fff;
			padding: 30px;
			border-radius: 10px;
			box-shadow: 0 0 15px rgba(0, 0, 0, 0.1);
		}
		table {
			width: 100%;
			border-collapse: collapse;
		}
		td {
			padding: 12px;
		}
		input[type="text"] {
			width: 100%;
			padding: 12px;
			border: 1px solid #ccc;
			border-radius: 6px;
			font-size: 15px;
		}
		input[type="submit"] {
			background-color: #005a87;
			color: white;
			padding: 12px 25px;
			border: none;
			border-radius: 6px;
			cursor: pointer;
			font-size: 16px;
			transition: background-color 0.3s ease;
		}
		input[type="submit"]:hover {
			background-color: #003d5c;
		}
	</style>
</head>
<body>
	<?php include 'header.php'; ?>

	<section class="caption">
		<h2 style="text-align: center">FOR YOUR DREAM CAR? WE ARE HERE TO HELP!</h2>
	</section>

	<section class="listings">
		<div class="wrapper">
			<ul class="properties_list">
				<h3>Make Payments Here</h3>
				<p class="payment-summary">Total Amount Payable: <strong>&#8377;3,000.00</strong></p>
				<h5 style="text-align: center;">Paybill Number: <strong>00000</strong></h5>
				<h6 style="text-align: center;">Business Number: <strong>Your Registered ID Number</strong></h6>
				<form method="post">
					<table>
						<tr>
							<td>MPESA Transaction ID:</td>
							<td><input type="text" name="mpesa" required></td>
						</tr>
						<tr>
							<td>National ID Number:</td>
							<td><input type="text" name="id_no" required></td>
						</tr>
						<tr>
							<td colspan="2" style="text-align:right">
								<input type="submit" name="pay" value="Submit Payment">
							</td>
						</tr>
					</table>
				</form>
				<?php
					if(isset($_POST['pay'])){
						include 'includes/config.php';
						$mpesa = $_POST['mpesa'];
						$id_no = $_POST['id_no'];
						$qry = "UPDATE client SET mpesa = '$mpesa' WHERE id_no = '$id_no'";
						$result = $conn->query($qry);
						if($result == TRUE){
							echo "<script>alert('Payment Successfully Done. Wait for Admin Approval'); window.location='wait.php';</script>";
						} else{
							echo "<script>alert('Registration Failed. Try Again'); window.location='pay.php';</script>";
						}
					}
				?>
			</ul>
		</div>
	</section>

	<footer>
		<div class="wrapper footer">
			<ul>
				<li class="links">
					<ul>
						<li>OUR COMPANY</li>
						<li><a href="#">About Us</a></li>
						<li><a href="#">Terms</a></li>
						<li><a href="#">Policy</a></li>
						<li><a href="#">Contact</a></li>
					</ul>
				</li>
				<li class="links">
					<ul>
						<li>OTHERS</li>
						<li><a href="#">FAQ</a></li>
						<li><a href="#">Support</a></li>
						<li><a href="#">Partners</a></li>
						<li><a href="#">Careers</a></li>
					</ul>
				</li>
				<li class="links">
					<ul>
						<li>OUR CAR TYPES</li>
						<li><a href="#">Mercedes</a></li>
						<li><a href="#">Range Rover</a></li>
						<li><a href="#">Landcruisers</a></li>
						<li><a href="#">Others</a></li>
					</ul>
				</li>
				<li class="about">
					<p>ZOOMiGO rents quality cars and vehicles at affordable rates to suit your travel needs.</p>
					<ul>
						<li><a href="http://facebook.com/" class="facebook" target="_blank"></a></li>
						<li><a href="http://twitter.com/" class="twitter" target="_blank"></a></li>
						<li><a href="http://plus.google.com/" class="google" target="_blank"></a></li>
						<li><a href="#" class="skype"></a></li>
					</ul>
				</li>
			</ul>
		</div>
		<div class="copyrights wrapper">
			Copyright &copy; <?php echo date("Y") ?> ZHOOMiGO
		</div>
	</footer>
</body>
</html>
