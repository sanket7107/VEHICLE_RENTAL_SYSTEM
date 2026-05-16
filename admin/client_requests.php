<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
<head>
	<meta http-equiv="Content-type" content="text/html; charset=utf-8" />
	<title>Admin Home</title>
	<link rel="stylesheet" href="css/style.css" type="text/css" media="all" />
	<link rel="stylesheet" href="css/custom_admin.css" type="text/css" media="all" />
	<script type="text/javascript">
		function sureToApprove(id){
			if(confirm("Are you sure you want to Approve this request?")){
				window.location.href ='confirm_booking.php?id='+id;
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

		// Simple client-side search for requests table
		function filterRequests(){
			var input = document.getElementById('requestSearch');
			var filter = input.value.toUpperCase();
			var table = document.getElementById('requestsTable');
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
			Client Requests
		</div>
		
		<br />
		
		<div id="main">
			<div class="cl">&nbsp;</div>
			
			<div id="content">
				
				<div class="box">
					<!-- Box Head -->
					<div class="box-head">
						<h2 class="left">Client Requests</h2>
						<div class="right">
							<label>Search requests</label>
							<input id="requestSearch" type="text" class="field small-field" onkeyup="filterRequests()" placeholder="Search by name, phone, vehicle..." />
						</div>
					</div>
					
					<div class="table">
							<table id="requestsTable" width="100%" border="0" cellspacing="0" cellpadding="0">
								<tr>
									<th width="13"><input type="checkbox" class="checkbox" /></th>
									<th>Client Name</th>
									<th>Client Phone</th>
									<th>Vehicle</th>
									<th>Amount</th>
									<th>Status</th>
									<th width="160" class="ac">Actions</th>
								</tr>
								<?php
								include '../includes/config.php';
								function getVehicleData($conn, $type, $id) {
									$tables = [
										'car' => ['table' => 'cars', 'id_col' => 'car_id', 'name' => 'car_name'],
										'bike' => ['table' => 'bikes', 'id_col' => 'bike_id', 'name' => 'bike_name'],
										'boat' => ['table' => 'boats', 'id_col' => 'boat_id', 'name' => 'boat_name'],
										'bus' => ['table' => 'bus', 'id_col' => 'bus_id', 'name' => 'bus_name'],
										'truck' => ['table' => 'trucks', 'id_col' => 'truck_id', 'name' => 'brand']
									];
									if (!isset($tables[$type])) return ['name' => 'Unknown'];
									$tbl = $tables[$type]['table'];
									$id_col = $tables[$type]['id_col'];
									$name_col = $tables[$type]['name'];
									$stmt = $conn->prepare("SELECT $name_col FROM $tbl WHERE $id_col = ?");
									$stmt->bind_param('i', $id);
									$stmt->execute();
									$res = $stmt->get_result();
									if($res && $res->num_rows>0){ $r = $res->fetch_assoc(); return ['name'=>$r[$name_col]]; }
									return ['name'=>'Not Found'];
								}

								$select = "SELECT b.booking_id, b.user_id, COALESCE(u.full_name, 'Guest') AS fname, COALESCE(u.phone,'') AS phone, b.vehicle_type, b.vehicle_id, b.total_price, b.status FROM bookings b LEFT JOIN users u ON b.user_id = u.user_id ORDER BY b.start_date DESC";
								$result = $conn->query($select);
								if($result && $result->num_rows>0){
									while($row = $result->fetch_assoc()){
										$vehicle = getVehicleData($conn, $row['vehicle_type'], $row['vehicle_id']);
										$vehicleName = $vehicle['name'];
								?>
									<tr>
										<td><input type="checkbox" class="checkbox" /></td>
										<td><h3><a href="#"><?php echo htmlspecialchars($row['fname']); ?></a></h3></td>
										<td><h3><a href="#"><?php echo htmlspecialchars($row['phone']); ?></a></h3></td>
										<td><?php echo htmlspecialchars($vehicleName); ?></td>
										<td>₹<?php echo number_format($row['total_price'],2); ?></td>
										<td><a href="#"><?php echo htmlspecialchars($row['status']); ?></a></td>
										<td>
											<a href="confirm_booking.php?id=<?php echo $row['booking_id']; ?>" class="action-btn btn-verify">✓ Approve</a>
											<a href="delete_booking.php?id=<?php echo $row['booking_id']; ?>" class="action-btn btn-reject">✕ Delete</a>
										</td>
									</tr>
								<?php }
								} else {
									echo '<tr><td colspan="7" style="text-align:center;padding:24px;color:#666">No client requests found.</td></tr>';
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
			
			
			
			<div class="cl">&nbsp;</div>			
		</div>
		<!-- Main -->
	</div>
</div>
<!-- End Container -->

<?php include '../footerin.php'; ?>	
</body>
</html>