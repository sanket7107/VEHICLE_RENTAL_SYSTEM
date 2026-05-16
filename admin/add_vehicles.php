<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
<head>
	<meta http-equiv="Content-type" content="text/html; charset=utf-8" />
	<title>Admin Home</title>
	<link rel="stylesheet" href="css/style.css" type="text/css" media="all" />
	<link rel="stylesheet" href="css/custom_admin.css" type="text/css" media="all" />
	<script type="text/javascript">
		function sureToDelete(id){
			if(confirm("Are you sure you want to delete this car?")){
				window.location.href ='delete_car.php?id='+id;
			}
		}

		// Hide admin nav links except Dashboard on this page
		function reduceNavToDashboard(){
			try{
				var items = document.querySelectorAll('.admin-menu li');
				items.forEach(function(li, idx){
					if(idx !== 0) li.style.display = 'none';
					else li.querySelector('a').classList.add('active');
				});
			}catch(e){/* ignore if menu not present */}
		}

		// Client-side search for vehicles
		function filterVehicles(){
			var input = document.getElementById('vehicleSearch');
			var filter = input.value.toUpperCase();
			var table = document.getElementById('vehiclesTable');
			var tr = table.getElementsByTagName('tr');
			for (var i = 1; i < tr.length; i++) {
				var tds = tr[i].getElementsByTagName('td');
				var show = false;
				for(var j=0;j<tds.length;j++){
					if(tds[j] && tds[j].textContent.toUpperCase().indexOf(filter) > -1){ show = true; break; }
				}
				tr[i].style.display = show ? '' : 'none';
			}
		}

			document.addEventListener('DOMContentLoaded', function(){
				reduceNavToDashboard();
			});
	</script>
</head>
<body>
<!-- Header -->
<?php include '../headerin.php'; ?>

<div id="container">
	<div class="shell">
		
		<div class="small-nav">
			<a href="index.php">Dashboard</a>
			<span>&gt;</span>
			Vehicle Management
		</div>
		
		<br />
		
		<div id="main">
			<div class="cl">&nbsp;</div>
			
			<div id="content">
				
				<div class="box">
					<!-- Box Head -->
					<div class="box-head">
						<h2 class="left">Our Vehicles</h2>
						<div class="right">
							<label>Search vehicles</label>
							<input id="vehicleSearch" type="text" class="field small-field" onkeyup="filterVehicles()" placeholder="Search by make, type, price..." />
						</div>
					</div>
					
					<div class="table">
						<table id="vehiclesTable" width="100%" border="0" cellspacing="0" cellpadding="0">
							<tr>
								<th width="13"><input type="checkbox" class="checkbox" /></th>
								<th>Vehicle Make</th>
								<th>Car Type</th>
								<th>Hire Price</th>
								<th width="160" class="ac">Actions</th>
							</tr>
						<?php
							include '../includes/config.php';
							$select = "SELECT * FROM cars WHERE status = 'Available' ORDER BY car_name";
							$result = $conn->query($select);
							if($result && $result->num_rows>0){
								while($row = $result->fetch_assoc()){
									$id = (int)$row['car_id'];
						?>
							<tr data-id="<?php echo $id; ?>">
								<td><input type="checkbox" class="checkbox" /></td>
								<td><h3><a href="#"><?php echo htmlspecialchars($row['car_name']); ?></a></h3></td>
								<td><?php echo htmlspecialchars($row['car_type']); ?></td>
								<td>₹<?php echo number_format($row['hire_cost'],2); ?></td>
								<td>
									<a href="add_cars.php?edit=<?php echo $id; ?>" class="action-btn btn-view">✎ Edit</a>
									<a href="javascript:void(0)" onclick="sureToDelete(<?php echo $id; ?>)" class="action-btn btn-reject">🗑 Delete</a>
								</td>
							</tr>
						<?php }
							} else {
								echo '<tr><td colspan="5" style="text-align:center;padding:24px;color:#666">No vehicles found.</td></tr>';
							}
						?>
						</table>
						
						<!-- Pagging -->
						<div class="pagging">
							<div class="left">Showing 1-12 of 44</div>
							<div class="right">
								<a href="#">Previous</a>
								<a href="#">1</a>
								<a href="#">2</a>
								<a href="#">3</a>
								<a href="#">4</a>
								<a href="#">245</a>
								<span>...</span>
								<a href="#">Next</a>
								<a href="#">View all</a>
							</div>
						</div>
						<!-- End Pagging -->
						
					</div>
					<h2><input type="submit" onclick="window.print()" value="Print Here" /></h2>
					
				</div>
				<!-- End Box -->

			</div>
			<!-- End Content -->
			
			<!-- Sidebar -->
			<!-- Sidebar removed to match client_requests layout -->
			
			<div class="cl">&nbsp;</div>			
		</div>
		<!-- Main -->
	</div>
</div>
<!-- End Container -->

<!-- Footer -->
<div id="footer">
	<div class="shell">
	<span class="left">&copy; <?php echo date("2026");?> ZHOOMiGO</span>
	<span class="right">
			</a>
		</span>
	</div>
</div>
<!-- End Footer -->
	
</body>
</html>