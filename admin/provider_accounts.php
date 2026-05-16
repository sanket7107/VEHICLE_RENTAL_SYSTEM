<?php
error_reporting(E_NOTICE);
include_once __DIR__ . '/../includes/session_helper.php';
require_admin_login();

// Prevent browser caching - critical for protecting admin pages
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Cache-Control: post-check=0, pre-check=0', false);
header('Pragma: no-cache');
header('Expires: Mon, 26 Jul 1997 05:00:00 GMT');
header('Last-Modified: ' . gmdate('D, d M Y H:i:s') . ' GMT');
header('ETag: ' . md5(session_id()));

include '../includes/config.php';

// Fetch providers
$query = "SELECT id, username, email, full_name, phone, business_name, verification_status, status, created_at FROM providers ORDER BY created_at DESC";
$res = $conn->query($query);
$providers = [];
if ($res) {
    while ($row = $res->fetch_assoc()) {
        $providers[] = $row;
    }
}

// Fetch provider vehicle requests for admin tab
$vr_query = "SELECT pr.id, pr.provider_id, pr.vehicle_type, pr.vehicle_name, pr.vehicle_number, pr.status, pr.created_at, p.full_name, p.email
             FROM provider_vehicle_requests pr
             LEFT JOIN providers p ON pr.provider_id = p.id
             ORDER BY pr.created_at DESC";
$vr_res = $conn->query($vr_query);
$vehicle_requests = [];
if ($vr_res) {
    while ($r = $vr_res->fetch_assoc()) { $vehicle_requests[] = $r; }
}

$message = '';
if (isset($_GET['message'])) {
    $message = htmlspecialchars($_GET['message']);
}

?>
<!doctype html>
<html>
<head>
    <meta charset="utf-8">
    <title>Provider Accounts - Admin</title>
    <link rel="stylesheet" href="css/style.css" type="text/css" media="all" />
    <link rel="stylesheet" href="css/custom_admin.css" type="text/css" media="all" />
    <style>
        /* Header styling only */
        #header { background: linear-gradient(135deg, #0f3a77 0%, #1c5eb6 100%); padding: 0; }
        #top { display: flex; align-items: center; justify-content: space-between; padding: 16px 24px; background: transparent; }
        #top h1 { margin: 0; font-size: 28px; }
        #top h1 a { display: inline-flex; align-items: center; gap: 12px; color: #fff; text-decoration: none; font-weight: 700; }
        #top h1 a::before { content: ''; display: inline-block; width: 44px; height: 44px; background: url('logo.png') center/contain no-repeat; border-radius: 12px; box-shadow: 0 8px 20px rgba(0, 0, 0, 0.14); }
        .admin-nav { margin: 0 24px 16px; padding: 10px 14px; background: rgba(255,255,255,0.08); border-radius: 16px; backdrop-filter: blur(8px); }
        .admin-nav ul { display: flex; flex-wrap: wrap; gap: 10px; margin: 0; padding: 0; list-style: none; }
        .admin-nav a { display: inline-block; padding: 10px 14px; color: rgba(255,255,255,0.92); text-decoration: none; font-weight: 600; border-radius: 10px; transition: background .2s ease, transform .2s ease; }
        .admin-nav a:hover, .admin-nav a.active { background: rgba(255,255,255,0.18); transform: translateY(-1px); }
        .small-nav { font-size: 14px; color: #1f2937; margin-bottom: 12px; }
        .box-head { display: flex; align-items: center; justify-content: space-between; gap: 16px; padding: 18px 22px; background: #ffffff; border-radius: 14px; box-shadow: 0 18px 50px rgba(15, 23, 42, 0.08); }
        .box-head h2 { margin: 0; font-size: 22px; color: #111827; letter-spacing: -.02em; }
        .box-head button { min-width: 140px; font-weight: 600; box-shadow: 0 8px 20px rgba(15, 23, 42, 0.08); }
        .status-badge { padding:6px 10px; border-radius:16px; font-weight:bold; font-size:12px; }
        .status-pending{ background:#fff3cd;color:#856404 }
        .status-verified{ background:#d4edda;color:#155724 }
        .status-rejected{ background:#f8d7da;color:#721c24 }
        .action-btn{ padding:6px 10px; border-radius:6px; text-decoration:none; color:#fff; margin-right:6px }
        .btn-verify{ background:#28a745 }
        .btn-reject{ background:#dc3545 }
        table{ width:100%; border-collapse:collapse }
        th,td{ padding:10px; border-bottom:1px solid #eee }
    </style>
    <script>
        function doVerify(id){
            if(confirm('Verify this provider?')) window.location='provider_verify.php?id='+id+'&action=verify';
        }
        function doReject(id){
            if(confirm('Reject this provider?')) window.location='provider_verify.php?id='+id+'&action=reject';
        }
    </script>
    <script>
        // AJAX approve/reject with email notification
        function sendVerificationAjax(id, action){
            var tr = document.querySelector('tr[data-id="'+id+'"]');
            var current = tr ? tr.getAttribute('data-status') : null;
            var desired = (action === 'verify') ? 'verified' : 'rejected';
            if(current === desired){ showTempMessage('Action not needed — already '+desired, 'error'); return; }
            var conf = (action === 'verify') ? 'Verify this provider?' : 'Reject this provider?';
            if(!confirm(conf)) return;
            var data = new FormData();
            data.append('id', id);
            data.append('action', action);
            fetch('provider_verify_ajax.php', { method: 'POST', body: data })
                .then(function(res){ return res.json(); })
                .then(function(json){
                    if(json.success){
                        if(tr){
                            var badge = tr.querySelector('.status-badge');
                            if(badge){ badge.textContent = json.status_text; badge.className = 'status-badge '+json.status_class; }
                            tr.setAttribute('data-status', json.status);
                            var actions = tr.querySelector('td:last-child');
                            if(actions){
                                if(action === 'verify'){
                                    actions.innerHTML = '<span class="action-btn" style="background:#cfe8d6;color:#155724;opacity:0.95">✓ Verified</span>'+
                                        ' <a href="javascript:void(0)" onclick="sendVerificationAjax('+id+',\'reject\')" class="action-btn btn-reject">✕ Reject</a>'+
                                        ' <a href="provider_view.php?id='+id+'" class="action-btn" style="background:#17a2b8">View</a>';
                                } else {
                                    actions.innerHTML = '<span class="action-btn" style="background:#fdecea;color:#7a1b1b;opacity:0.95">✕ Rejected</span>'+
                                        ' <a href="javascript:void(0)" onclick="sendVerificationAjax('+id+',\'verify\')" class="action-btn btn-verify">✓ Verify</a>'+
                                        ' <a href="provider_view.php?id='+id+'" class="action-btn" style="background:#17a2b8">View</a>';
                                }
                            }
                        }
                        showTempMessage(json.message, 'success');
                    } else {
                        showTempMessage(json.message || 'Error', 'error');
                    }
                }).catch(function(){ showTempMessage('Server error', 'error'); });
        }

        function showTempMessage(text, type){
            var area = document.getElementById('ajax-message-area');
            if(!area){ area = document.createElement('div'); area.id = 'ajax-message-area'; document.body.insertBefore(area, document.body.firstChild); area.style.padding = '12px'; area.style.textAlign='center'; }
            area.textContent = text;
            area.style.background = (type==='success')? '#d4edda' : '#f8d7da';
            area.style.color = (type==='success')? '#155724' : '#721c24';
            area.style.border = '1px solid rgba(0,0,0,0.05)';
            setTimeout(function(){ area.parentNode && area.parentNode.removeChild(area); }, 4500);
        }
    </script>
    <script>
        // Hide specific admin menu items on this page (Messages, Services Control)
        document.addEventListener('DOMContentLoaded', function(){
            try{
                var items = document.querySelectorAll('.admin-menu li');
                items.forEach(function(li){
                    var a = li.querySelector('a');
                    if(!a) return;
                    var txt = a.textContent.trim().toLowerCase();
                    if(txt === 'messages' || txt === 'services control'){
                        li.style.display = 'none';
                    }
                });
            }catch(e){/* ignore if menu not present */}
        });
    </script>
</head>
<body>
<div id="header"><div class="shell"><?php include 'menu.php'; ?></div></div>
<div id="container"><div class="shell">
    <div class="small-nav"><a href="index.php">Dashboard</a> <span>></span> Provider Accounts</div>
    <br />
    <?php if($message): ?>
        <div class="success-msg" style="background:#d4edda;color:#155724;padding:10px;border-radius:6px;margin-bottom:10px"><?php echo $message; ?></div>
    <?php endif; ?>

    <div class="box">
        <div class="box-head">
            <h2>Provider Accounts</h2>
            <div style="float:right;margin-top:-36px;">
                <button id="tab-accounts" onclick="showTab('accounts')" style="padding:8px 12px;border-radius:6px;border:1px solid #e6e9ef;background:#fff;margin-right:6px;">Accounts</button>
                <button id="tab-requests" onclick="showTab('requests')" style="padding:8px 12px;border-radius:6px;border:1px solid #e6e9ef;background:#17a2b8;color:#fff;">Vehicle Requests</button>
            </div>
        </div>
        <div class="table" id="accounts-table">
            <table>
                <tr><th>#</th><th>Provider</th><th>Contact</th><th>Business</th><th>Joined</th><th>Verification</th><th>Actions</th></tr>
                <?php if(empty($providers)): ?>
                    <tr><td colspan="7" style="text-align:center;padding:30px;color:#666">No providers found.</td></tr>
                <?php else: $i=1; foreach($providers as $p): ?>
                    <tr data-id="<?php echo $p['id']; ?>" data-status="<?php echo strtolower($p['verification_status']); ?>">
                        <td><?php echo $i++; ?></td>
                        <td><strong><?php echo htmlspecialchars($p['full_name'] ?: $p['username']); ?></strong><br><small><?php echo htmlspecialchars($p['email']); ?></small></td>
                        <td><?php echo htmlspecialchars($p['phone']); ?></td>
                        <td><?php echo htmlspecialchars($p['business_name']); ?></td>
                        <td><?php echo date('d M Y', strtotime($p['created_at'])); ?></td>
                        <td>
                            <?php $vs = strtolower($p['verification_status']);
                                $cls = 'status-pending'; $txt = 'Pending';
                                if($vs==='verified'){ $cls='status-verified'; $txt='Verified'; }
                                if($vs==='rejected'){ $cls='status-rejected'; $txt='Rejected'; }
                            ?>
                            <span class="status-badge <?php echo $cls; ?>"><?php echo $txt; ?></span>
                        </td>
                        <td>
                            <?php $status_now = strtolower($p['verification_status']); ?>
                            <a href="javascript:void(0)" onclick="sendVerificationAjax(<?php echo $p['id']; ?>,'verify')" class="action-btn btn-verify" <?php echo ($status_now==='verified')? 'style="opacity:0.6"' : ''; ?>>✓ Verify</a>
                            <a href="javascript:void(0)" onclick="sendVerificationAjax(<?php echo $p['id']; ?>,'reject')" class="action-btn btn-reject" <?php echo ($status_now==='rejected')? 'style="opacity:0.6"' : ''; ?>>✕ Reject</a>
                            <a href="provider_view.php?id=<?php echo $p['id']; ?>" class="action-btn" style="background:#17a2b8">View</a>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
            </table>
        </div>
        
        <div class="table" id="requests-table" style="display:none;margin-top:20px;">
            <table>
                <tr><th>#</th><th>Provider</th><th>Vehicle Type</th><th>Vehicle Name</th><th>Vehicle No</th><th>Requested</th><th>Status</th><th>Actions</th></tr>
                <?php if(empty($vehicle_requests)): ?>
                    <tr><td colspan="8" style="text-align:center;padding:30px;color:#666">No vehicle requests found.</td></tr>
                <?php else: $j=1; foreach($vehicle_requests as $vr): ?>
                    <tr data-vrid="<?php echo $vr['id']; ?>" data-status="<?php echo strtolower($vr['status']); ?>">
                        <td><?php echo $j++; ?></td>
                        <td><strong><?php echo htmlspecialchars($vr['full_name'] ?: 'Provider #'.$vr['provider_id']); ?></strong><br><small><?php echo htmlspecialchars($vr['email']); ?></small></td>
                        <td><?php echo htmlspecialchars($vr['vehicle_type']); ?></td>
                        <td><?php echo htmlspecialchars($vr['vehicle_name']); ?></td>
                        <td><?php echo htmlspecialchars($vr['vehicle_number']); ?></td>
                        <td><?php echo date('d M Y H:i:s', strtotime($vr['created_at'])); ?></td>
                        <td>
                            <?php $vrs = strtolower($vr['status']); $vcls='status-pending'; $vtxt='Pending'; if($vrs==='approved'){ $vcls='status-verified'; $vtxt='Approved'; } if($vrs==='rejected'){ $vcls='status-rejected'; $vtxt='Rejected'; }
                            ?>
                            <span class="status-badge <?php echo $vcls; ?>"><?php echo $vtxt; ?></span>
                        </td>
                        <td>
                            <?php if($vrs !== 'approved'): ?>
                                <a href="javascript:void(0)" onclick="sendVehicleRequestAjax(<?php echo $vr['id']; ?>,'approve')" class="action-btn btn-approve" style="background:#28a745">✓ Approve</a>
                            <?php else: ?>
                                <span class="action-btn" style="background:#cfe8d6;color:#155724;opacity:0.95">✓ Approved</span>
                            <?php endif; ?>

                            <?php if($vrs !== 'rejected'): ?>
                                <a href="javascript:void(0)" onclick="sendVehicleRequestAjax(<?php echo $vr['id']; ?>,'reject')" class="action-btn btn-reject" style="background:#dc3545">✕ Reject</a>
                            <?php else: ?>
                                <span class="action-btn" style="background:#fdecea;color:#7a1b1b;opacity:0.95">✕ Rejected</span>
                            <?php endif; ?>
                            <a href="provider_view.php?id=<?php echo $vr['provider_id']; ?>" class="action-btn" style="background:#17a2b8">View</a>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
            </table>
        </div>
    </div>
</div></div>

<script>
    function showTab(id){
        var acc = document.getElementById('accounts-table');
        var req = document.getElementById('requests-table');
        var tAcc = document.getElementById('tab-accounts');
        var tReq = document.getElementById('tab-requests');
        if(id==='requests'){
            acc.style.display='none'; req.style.display='block';
            tAcc.style.background='#fff'; tAcc.style.color='#000';
            tReq.style.background='#17a2b8'; tReq.style.color='#fff';
        } else {
            acc.style.display='block'; req.style.display='none';
            tReq.style.background='#fff'; tReq.style.color='#000';
            tAcc.style.background='#17a2b8'; tAcc.style.color='#fff';
        }
    }

    // AJAX handler for vehicle request approval/rejection
    function sendVehicleRequestAjax(id, action){
        var tr = document.querySelector('tr[data-vrid="'+id+'"]');
        var current = tr ? tr.getAttribute('data-status') : null;
        var desired = (action === 'approve') ? 'approved' : 'rejected';
        if(current === desired){ showTempMessage('Action not needed — already '+desired, 'error'); return; }
        var conf = (action === 'approve') ? 'Approve this vehicle request?' : 'Reject this vehicle request?';
        if(!confirm(conf)) return;
        var data = new FormData(); data.append('id', id); data.append('action', action);
        fetch('provider_vehicle_verify_ajax.php', { method: 'POST', body: data })
            .then(function(r){ return r.json(); })
            .then(function(json){
                if(json.success){
                    if(tr){
                        var badge = tr.querySelector('.status-badge');
                        if(badge){ badge.textContent = json.status_text; badge.className = 'status-badge '+json.status_class; }
                        tr.setAttribute('data-status', json.status);
                        var actions = tr.querySelector('td:last-child');
                        if(actions){
                            if(action === 'approve'){
                                actions.innerHTML = '<span class="action-btn" style="background:#cfe8d6;color:#155724;opacity:0.95">✓ Approved</span>'+
                                    ' <a href="javascript:void(0)" onclick="sendVehicleRequestAjax('+id+',\'reject\')" class="action-btn btn-reject">✕ Reject</a>'+
                                    ' <a href="provider_view.php?id='+json.provider_id+'" class="action-btn" style="background:#17a2b8">View</a>';
                            } else {
                                actions.innerHTML = '<span class="action-btn" style="background:#fdecea;color:#7a1b1b;opacity:0.95">✕ Rejected</span>'+
                                    ' <a href="javascript:void(0)" onclick="sendVehicleRequestAjax('+id+',\'approve\')" class="action-btn btn-approve">✓ Approve</a>'+
                                    ' <a href="provider_view.php?id='+json.provider_id+'" class="action-btn" style="background:#17a2b8">View</a>';
                            }
                        }
                    }
                    showTempMessage(json.message, 'success');
                } else {
                    showTempMessage(json.message || 'Error', 'error');
                }
            }).catch(function(){ showTempMessage('Server error', 'error'); });
    }
</script>

</body>
</html>
