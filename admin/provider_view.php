<?php
include_once __DIR__ . '/../includes/session_helper.php';
require_admin_login();

include '../includes/config.php';

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    echo "Invalid provider ID";
    exit();
}

$id = (int)$_GET['id'];

$stmt = $conn->prepare("SELECT * FROM providers WHERE id = ?");
$stmt->bind_param('i', $id);
$stmt->execute();
$res = $stmt->get_result();
if ($res->num_rows === 0) {
    echo "Provider not found";
    exit();
}
$p = $res->fetch_assoc();
$stmt->close();
?>
<!doctype html>
<html>
<head>
    <meta charset="utf-8">
    <title>Provider Details</title>
    <link rel="stylesheet" href="css/style.css" type="text/css" media="all" />
    <link rel="stylesheet" href="css/custom_admin.css" type="text/css" media="all" />
    <style>
        .detail-grid{display:grid;grid-template-columns:1fr 1fr;gap:12px}
        .detail-item{background:#fff;padding:12px;border-radius:6px;border:1px solid #eee}
        .detail-label{font-size:12px;color:#666;margin-bottom:6px}
        .detail-value{font-size:14px;color:#222}
    </style>
</head>
<body>
<div id="header"><div class="shell"><?php include 'menu.php'; ?></div></div>
<div id="container"><div class="shell">
    <div class="small-nav"><a href="index.php">Dashboard</a> <span>></span> Provider Details</div>
    <br />
    <div class="box">
        <div class="box-head"><h2>Provider Details</h2></div>
        <div style="padding:16px">
            <div class="detail-grid">
                <div class="detail-item"><div class="detail-label">Full Name</div><div class="detail-value"><?php echo htmlspecialchars($p['full_name']); ?></div></div>
                <div class="detail-item"><div class="detail-label">Username / Email</div><div class="detail-value"><?php echo htmlspecialchars($p['username'].' / '.$p['email']); ?></div></div>
                <div class="detail-item"><div class="detail-label">Phone</div><div class="detail-value"><?php echo htmlspecialchars($p['phone']); ?></div></div>
                <div class="detail-item"><div class="detail-label">Business</div><div class="detail-value"><?php echo htmlspecialchars($p['business_name']); ?></div></div>
                <div class="detail-item"><div class="detail-label">Aadhar No</div><div class="detail-value"><?php echo htmlspecialchars($p['aadhar_no']); ?></div></div>
                <div class="detail-item"><div class="detail-label">Driving License No</div><div class="detail-value"><?php echo htmlspecialchars($p['driving_license_no']); ?></div></div>
                <div class="detail-item"><div class="detail-label">Location</div><div class="detail-value"><?php echo htmlspecialchars($p['location']); ?></div></div>
                <div class="detail-item"><div class="detail-label">Verification Status</div><div class="detail-value"><?php echo htmlspecialchars($p['verification_status']); ?></div></div>
            </div>
            <div style="margin-top:18px">
                <a href="provider_accounts.php" class="action-btn" style="background:#6c757d;padding:8px 14px;color:#fff;border-radius:6px;text-decoration:none">Back</a>
                <?php if($p['verification_status']=='pending'): ?>
                    <a href="provider_verify.php?id=<?php echo $p['id']; ?>&action=verify" class="action-btn" style="background:#28a745;padding:8px 14px;color:#fff;border-radius:6px;text-decoration:none">Verify</a>
                    <a href="provider_verify.php?id=<?php echo $p['id']; ?>&action=reject" class="action-btn" style="background:#dc3545;padding:8px 14px;color:#fff;border-radius:6px;text-decoration:none">Reject</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div></div>
</body>
</html>
