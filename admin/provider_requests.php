<?php
// Correct error reporting usage
error_reporting(E_NOTICE);
session_start();

// Session check for admin
if (!isset($_SESSION['uname']) || !isset($_SESSION['pass'])) {
    header("location: ../login.php");
    exit();
}

include '../includes/config.php';

// Get all provider vehicle requests with provider details
$query = "SELECT 
    pvr.id,
    pvr.vehicle_type,
    pvr.vehicle_name,
    pvr.vehicle_number,
    pvr.rc_doc,
    pvr.insurance_doc,
    pvr.pollution_doc,
    pvr.status,
    pvr.created_at,
    p.username as provider_username,
    p.email as provider_email,
    p.full_name as provider_full_name,
    p.phone as provider_phone
FROM provider_vehicle_requests pvr
LEFT JOIN providers p ON pvr.provider_id = p.id
ORDER BY pvr.created_at DESC";

$result = $conn->query($query);
$requests = [];
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $requests[] = $row;
    }
}

// Handle status updates
$message = '';
if (isset($_GET['action']) && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $action = $_GET['action'];
    
    if ($action === 'approve') {
        $update = "UPDATE provider_vehicle_requests SET status = 'approved' WHERE id = ?";
    } elseif ($action === 'reject') {
        $update = "UPDATE provider_vehicle_requests SET status = 'rejected' WHERE id = ?";
    }
    
    if (isset($update)) {
        $stmt = $conn->prepare($update);
        $stmt->bind_param("i", $id);
        if ($stmt->execute()) {
            $message = "Request updated successfully!";
        }
        $stmt->close();
        
        // Refresh the page to show updated status
        header("Location: provider_requests.php");
        exit();
    }
}
?>

<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
<head>
    <meta http-equiv="Content-type" content="text/html; charset=utf-8" />
    <title>Provider Vehicle Requests - ZHOOMiGO Admin</title>
    <link rel="stylesheet" href="css/style.css" type="text/css" media="all" />
    <style>
        .status-badge {
            padding: 5px 12px;
            border-radius: 20px;
            font-weight: bold;
            font-size: 12px;
        }
        .status-pending { background: #fff3cd; color: #856404; }
        .status-approved { background: #d4edda; color: #155724; }
        .status-rejected { background: #f8d7da; color: #721c24; }
        
        .action-btn {
            padding: 6px 12px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 12px;
            text-decoration: none;
            margin-right: 5px;
        }
        .btn-approve { background: #28a745; color: white; }
        .btn-reject { background: #dc3545; color: white; }
        .btn-view { background: #17a2b8; color: white; }
        
        .success-msg {
            background: #d4edda;
            color: #155724;
            padding: 12px;
            border-radius: 4px;
            margin-bottom: 15px;
        }
        
        .detail-row {
            display: flex;
            gap: 20px;
            margin-top: 10px;
        }
        .detail-item {
            flex: 1;
            background: #f8f9fa;
            padding: 10px;
            border-radius: 4px;
        }
        .detail-label {
            font-weight: bold;
            color: #666;
            font-size: 11px;
            text-transform: uppercase;
        }
        .detail-value {
            color: #333;
            font-size: 14px;
        }
        
        table { width: 100%; }
        td { vertical-align: top; }
    </style>
    <script type="text/javascript">
        function sureToApprove(id) {
            if (confirm("Are you sure you want to APPROVE this vehicle request?")) {
                window.location.href = 'provider_requests.php?action=approve&id=' + id;
            }
        }
        
        function sureToReject(id) {
            if (confirm("Are you sure you want to REJECT this vehicle request?")) {
                window.location.href = 'provider_requests.php?action=reject&id=' + id;
            }
        }
    </script>
</head>
<body>
<!-- Header -->
<div id="header">
    <div class="shell">
        <?php include 'menu.php'; ?>
    </div>
</div>

<div id="container">
    <div class="shell">
        <div class="small-nav">
            <a href="index.php">Dashboard</a>
            <span>></span>
            Provider Vehicle Requests
        </div>
        
        <br />
        
        <?php if ($message): ?>
            <div class="success-msg"><?php echo $message; ?></div>
        <?php endif; ?>
        
        <div id="main">
            <div class="cl">&nbsp;</div>
            
            <div id="content">
                <div class="box">
                    <!-- Box Head -->
                    <div class="box-head">
                        <h2 class="left">Provider Vehicle Requests</h2>
                        <div class="right">
                            <label>Search</label>
                            <input type="text" class="field small-field" id="searchInput" onkeyup="searchTable()" />
                        </div>
                    </div>
                    
                    <div class="table">
                        <table width="100%" border="0" cellspacing="0" cellpadding="0" id="requestsTable">
                            <tr>
                                <th width="13"><input type="checkbox" class="checkbox" /></th>
                                <th>Provider Info</th>
                                <th>Vehicle Details</th>
                                <th>Documents</th>
                                <th>Submitted Date</th>
                                <th>Status</th>
                                <th width="140" class="ac">Actions</th>
                            </tr>
                            
                            <?php if (empty($requests)): ?>
                                <tr>
                                    <td colspan="7" style="text-align: center; padding: 30px; color: #666;">
                                        No vehicle requests from providers yet.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($requests as $req): ?>
                                    <tr>
                                        <td><input type="checkbox" class="checkbox" /></td>
                                        <td>
                                            <strong><?php echo htmlspecialchars($req['provider_full_name'] ?: $req['provider_username'] ?: 'Unknown'); ?></strong><br>
                                            <span style="color: #666; font-size: 12px;">
                                                <?php echo htmlspecialchars($req['provider_email'] ?: 'No email'); ?><br>
                                                <?php echo htmlspecialchars($req['provider_phone'] ?: 'No phone'); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <strong><?php echo htmlspecialchars($req['vehicle_name']); ?></strong><br>
                                            <span style="color: #666; font-size: 12px;">
                                                Type: <?php echo htmlspecialchars($req['vehicle_type']); ?><br>
                                                Number: <?php echo htmlspecialchars($req['vehicle_number']); ?>
                                            </span>
                                        </td>
                                        <td style="font-size: 12px;">
                                            <?php if ($req['rc_doc']): ?>
                                                <a href="../uploads/vehicle_docs/rc/<?php echo htmlspecialchars($req['rc_doc']); ?>" target="_blank">📄 RC</a>
                                            <?php endif; ?>
                                            <?php if ($req['insurance_doc']): ?>
                                                <a href="../uploads/vehicle_docs/insurance/<?php echo htmlspecialchars($req['insurance_doc']); ?>" target="_blank">📄 Insurance</a>
                                            <?php endif; ?>
                                            <?php if ($req['pollution_doc']): ?>
                                                <a href="../uploads/vehicle_docs/pollution/<?php echo htmlspecialchars($req['pollution_doc']); ?>" target="_blank">📄 PUC</a>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php echo date('d M Y', strtotime($req['created_at'])); ?><br>
                                            <span style="color: #666; font-size: 12px;">
                                                <?php echo date('h:i A', strtotime($req['created_at'])); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php 
                                                $status_class = 'status-pending';
                                                $status_text = 'Pending';
                                                if (strtolower($req['status']) === 'approved') {
                                                    $status_class = 'status-approved';
                                                    $status_text = 'Approved';
                                                } elseif (strtolower($req['status']) === 'rejected') {
                                                    $status_class = 'status-rejected';
                                                    $status_text = 'Rejected';
                                                }
                                            ?>
                                            <span class="status-badge <?php echo $status_class; ?>">
                                                <?php echo $status_text; ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php if (strtolower($req['status']) === 'pending'): ?>
                                                <a href="javascript:sureToApprove(<?php echo $req['id']; ?>)" class="action-btn btn-approve">✓ Approve</a>
                                                <a href="javascript:sureToReject(<?php echo $req['id']; ?>)" class="action-btn btn-reject">✕ Reject</a>
                                            <?php else: ?>
                                                <span style="color: #999; font-size: 12px;">No actions</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </table>
                        
                        <!-- Pagging -->
                        <div class="pagging">
                            <div class="left">
                                Showing <?php echo count($requests); ?> request(s)
                            </div>
                            <div class="right">
                                <a href="provider_requests.php">Refresh</a>
                            </div>
                        </div>
                        <!-- End Pagging -->
                    </div>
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

<!-- Footer -->
<div id="footer">
    <div class="shell">
        <span class="left">&copy; <?php echo date("Y"); ?> ZHOOMiGO</span>
    </div>
</div>

<script>
function searchTable() {
    var input, filter, table, tr, td, i, j, txtValue;
    input = document.getElementById("searchInput");
    filter = input.value.toUpperCase();
    table = document.getElementById("requestsTable");
    tr = table.getElementsByTagName("tr");
    
    for (i = 1; i < tr.length; i++) {
        tr[i].style.display = "none";
        td = tr[i].getElementsByTagName("td");
        for (j = 0; j < td.length; j++) {
            if (td[j]) {
                txtValue = td[j].textContent || td[j].innerText;
                if (txtValue.toUpperCase().indexOf(filter) > -1) {
                    tr[i].style.display = "";
                    break;
                }
            }
        }
    }
}
</script>
</body>
</html>

