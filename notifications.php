<?php
include_once __DIR__ . '/includes/session_helper.php';
require_user_login();
include 'includes/config.php';

// Ensure user_messages table exists (for notifications)
$conn->query("CREATE TABLE IF NOT EXISTS user_messages (
    message_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    booking_id INT NULL,
    message TEXT NOT NULL,
    message_type VARCHAR(50) DEFAULT 'notification',
    is_read TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

// Get user ID from session email
$email = $_SESSION['email'];
$user_stmt = $conn->prepare("SELECT user_id FROM users WHERE email = ?");
$user_stmt->bind_param("s", $email);
$user_stmt->execute();
$user_result = $user_stmt->get_result();
$user = $user_result->fetch_assoc();
$user_id = $user['user_id'] ?? 0;
$user_stmt->close();

// Mark message as read if requested
if (isset($_GET['mark_read']) && isset($_GET['msg_id'])) {
    $msg_id = (int)$_GET['msg_id'];
    $update_stmt = $conn->prepare("UPDATE user_messages SET is_read = 1 WHERE message_id = ? AND user_id = ?");
    $update_stmt->bind_param("ii", $msg_id, $user_id);
    $update_stmt->execute();
    $update_stmt->close();
    header("Location: notifications.php");
    exit();
}

// Fetch all messages for this user
$messages_stmt = $conn->prepare("SELECT * FROM user_messages WHERE user_id = ? ORDER BY created_at DESC");
$messages_stmt->bind_param("i", $user_id);
$messages_stmt->execute();
$messages_result = $messages_stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Notifications - ZHOOMiGO</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f4f6f9;
            margin: 0;
            padding: 0;
        }
        .header {
            background: #1c3655;
            color: #fff;
            padding: 15px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .header h1 {
            margin: 0;
            font-size: 24px;
        }
        .header a {
            color: #fff;
            text-decoration: none;
            padding: 8px 15px;
            background: rgba(255,255,255,0.2);
            border-radius: 4px;
        }
        .container {
            max-width: 900px;
            margin: 30px auto;
            padding: 0 20px;
        }
        .card {
            background: #fff;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 15px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            border-left: 4px solid #1c3655;
        }
        .card.unread {
            border-left-color: #28a745;
            background: #f8fff9;
        }
        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 10px;
        }
        .card-title {
            font-weight: bold;
            color: #1c3655;
            font-size: 16px;
        }
        .card-date {
            color: #666;
            font-size: 12px;
        }
        .card-message {
            color: #333;
            line-height: 1.6;
            margin: 10px 0;
        }
        .badge {
            display: inline-block;
            padding: 3px 8px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: bold;
            text-transform: uppercase;
        }
        .badge-confirmation {
            background: #d4edda;
            color: #155724;
        }
        .badge-unread {
            background: #ffc107;
            color: #856404;
        }
        .btn-mark-read {
            display: inline-block;
            padding: 5px 12px;
            background: #6c757d;
            color: #fff;
            text-decoration: none;
            border-radius: 4px;
            font-size: 12px;
            margin-top: 10px;
        }
        .btn-mark-read:hover {
            background: #5a6268;
        }
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #666;
        }
        .empty-state-icon {
            font-size: 64px;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
    <?php include 'headerin.php'; ?>

    <div class="container">
        <h2 style="margin-bottom: 20px; color: #1c3655;">📬 My Notifications</h2>

        <?php
        if ($messages_result->num_rows == 0) {
            echo '<div class="empty-state">
                    <div class="empty-state-icon">📭</div>
                    <h3>No notifications yet</h3>
                    <p>You will receive notifications here when your bookings are confirmed or updated.</p>
                  </div>';
        } else {
            while ($msg = $messages_result->fetch_assoc()) {
                $is_unread = $msg['is_read'] == 0;
                echo '<div class="card' . ($is_unread ? ' unread' : '') . '">';
                echo '<div class="card-header">';
                echo '<div>';
                echo '<span class="card-title">';
                if ($msg['message_type'] == 'booking_confirmation') {
                    echo '<span class="badge badge-confirmation">Booking Confirmed</span> ';
                }
                if ($is_unread) {
                    echo '<span class="badge badge-unread">New</span> ';
                }
                echo '</span>';
                echo '</div>';
                echo '<div class="card-date">' . date('d M Y, h:i A', strtotime($msg['created_at'])) . '</div>';
                echo '</div>';
                echo '<div class="card-message">' . nl2br(htmlspecialchars($msg['message'])) . '</div>';
                if ($is_unread) {
                    echo '<a href="notifications.php?mark_read=1&msg_id=' . $msg['message_id'] . '" class="btn-mark-read">Mark as Read</a>';
                }
                echo '</div>';
            }
        }
        $messages_stmt->close();
        ?>
    </div>

    <?php include 'footerin.php'; ?>
</body>
</html>
