<?php
include '../includes/config.php';

if (!isset($_GET['id']) || empty($_GET['id'])) {
    echo "<p>Invalid user ID</p>";
    exit;
}

$user_id = (int)$_GET['id'];

$stmt = $conn->prepare("SELECT * FROM users WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo "<p>User not found</p>";
    exit;
}

$user = $result->fetch_assoc();
$stmt->close();
?>

<?php if(!empty($user['photo']) && file_exists($user['photo'])){ ?>
    <img src="<?php echo $user['photo']; ?>" alt="User Photo" class="large-photo">
<?php } else { ?>
    <img src="../img/user_placeholder.png" alt="No Photo" class="large-photo" style="background:#eee;">
<?php } ?>

<div class="detail-grid">
    <div class="detail-item">
        <div class="detail-label">Full Name</div>
        <div class="detail-value"><?php echo htmlspecialchars($user['full_name']); ?></div>
    </div>
    
    <div class="detail-item">
        <div class="detail-label">Date of Birth</div>
        <div class="detail-value"><?php echo !empty($user['dob']) ? date('d F Y', strtotime($user['dob'])) : 'Not provided'; ?></div>
    </div>
    
    <div class="detail-item">
        <div class="detail-label">Gender</div>
        <div class="detail-value"><?php echo htmlspecialchars($user['gender']); ?></div>
    </div>
    
    <div class="detail-item">
        <div class="detail-label">Occupation</div>
        <div class="detail-value"><?php echo !empty($user['occupation']) ? htmlspecialchars($user['occupation']) : 'Not provided'; ?></div>
    </div>
    
    <div class="detail-item">
        <div class="detail-label">Email</div>
        <div class="detail-value"><?php echo htmlspecialchars($user['email']); ?></div>
    </div>
    
    <div class="detail-item">
        <div class="detail-label">Phone</div>
        <div class="detail-value"><?php echo htmlspecialchars($user['phone']); ?></div>
    </div>
    
    <div class="detail-item" style="grid-column: span 2;">
        <div class="detail-label">Address</div>
        <div class="detail-value"><?php echo !empty($user['address']) ? nl2br(htmlspecialchars($user['address'])) : 'Not provided'; ?></div>
    </div>
    
    <div class="detail-item">
        <div class="detail-label">Location/City</div>
        <div class="detail-value"><?php echo htmlspecialchars($user['location']); ?></div>
    </div>
    
    <div class="detail-item">
        <div class="detail-label">ID Type</div>
        <div class="detail-value"><?php echo !empty($user['id_type']) ? ucfirst(str_replace('_', ' ', $user['id_type'])) : 'Not provided'; ?></div>
    </div>
    
    <div class="detail-item">
        <div class="detail-label">ID Number</div>
        <div class="detail-value"><?php echo !empty($user['id_no']) ? htmlspecialchars($user['id_no']) : 'Not provided'; ?></div>
    </div>
    
    <div class="detail-item">
        <div class="detail-label">Aadhar Card Number</div>
        <div class="detail-value"><?php echo !empty($user['aadhar_no']) ? htmlspecialchars($user['aadhar_no']) : 'Not provided'; ?></div>
    </div>
    
    <div class="detail-item">
        <div class="detail-label">Driving License Number</div>
        <div class="detail-value"><?php echo !empty($user['driving_license_no']) ? htmlspecialchars($user['driving_license_no']) : 'Not provided'; ?></div>
    </div>
    
    <div class="detail-item">
        <div class="detail-label">Emergency Contact Name</div>
        <div class="detail-value"><?php echo !empty($user['emergency_contact_name']) ? htmlspecialchars($user['emergency_contact_name']) : 'Not provided'; ?></div>
    </div>
    
    <div class="detail-item">
        <div class="detail-label">Emergency Contact Phone</div>
        <div class="detail-value"><?php echo !empty($user['emergency_contact_phone']) ? htmlspecialchars($user['emergency_contact_phone']) : 'Not provided'; ?></div>
    </div>
    
    <div class="detail-item">
        <div class="detail-label">Verification Status</div>
        <div class="detail-value">
            <?php 
            $status = $user['verification_status'];
            $color = ($status == 'verified') ? '#28a745' : (($status == 'rejected') ? '#dc3545' : '#ffc107');
            echo "<span style='color:$color; font-weight:bold;'>" . ucfirst($status) . "</span>";
            ?>
        </div>
    </div>
    
    <div class="detail-item">
        <div class="detail-label">Registered On</div>
        <div class="detail-value"><?php echo date('d F Y, h:i A', strtotime($user['created_at'])); ?></div>
    </div>
</div>

<div style="margin-top:25px; text-align:center;">
    <?php if($user['verification_status'] == 'pending'){ ?>
        <a href="verify_user.php?id=<?php echo $user['user_id']; ?>&action=verify" class="action-btn btn-verify" style="padding:12px 30px; font-size:14px;" onclick="return confirm('Verify this user?')">✓ Verify User</a>
        <a href="verify_user.php?id=<?php echo $user['user_id']; ?>&action=reject" class="action-btn btn-reject" style="padding:12px 30px; font-size:14px;" onclick="return confirm('Reject this user?')">✗ Reject User</a>
    <?php } elseif($user['verification_status'] == 'verified'){ ?>
        <a href="verify_user.php?id=<?php echo $user['user_id']; ?>&action=reject" class="action-btn btn-reject" style="padding:12px 30px; font-size:14px;" onclick="return confirm('Reject this user?')">✗ Reject User</a>
    <?php } elseif($user['verification_status'] == 'rejected'){ ?>
        <a href="verify_user.php?id=<?php echo $user['user_id']; ?>&action=verify" class="action-btn btn-verify" style="padding:12px 30px; font-size:14px;" onclick="return confirm('Verify this user?')">✓ Verify User</a>
    <?php } ?>
</div>

