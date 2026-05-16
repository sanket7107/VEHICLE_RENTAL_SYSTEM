<?php
/**
 * Receipt History - View all past receipts for logged-in user
 */

require_once 'includes/session_helper.php';
require_once 'includes/config.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: account.php');
    exit;
}

$user_id = (int) $_SESSION['user_id'];

// Get user info
$user_query = $conn->prepare("SELECT full_name, email FROM users WHERE user_id = ?");
$user_query->bind_param('i', $user_id);
$user_query->execute();
$user = $user_query->get_result()->fetch_assoc();
$user_query->close();

// Get all receipts for this user
$receipts_query = $conn->prepare("
    SELECT 
        rl.receipt_id,
        rl.receipt_no,
        rl.booking_id,
        rl.vehicle_type,
        rl.receipt_amount,
        rl.receipt_status,
        rl.receipt_generated_at,
        rl.download_count,
        b.status as booking_status
    FROM receipt_logs rl
    JOIN bookings b ON rl.booking_id = b.booking_id
    WHERE rl.user_id = ?
    ORDER BY rl.receipt_generated_at DESC
");
$receipts_query->bind_param('i', $user_id);
$receipts_query->execute();
$receipts = $receipts_query->get_result()->fetch_all(MYSQLI_ASSOC);
$receipts_query->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Receipt History - ZHOOMiGO</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f5f7fa;
            color: #333;
        }

        .container {
            max-width: 1200px;
            margin: 30px auto;
            padding: 0 20px;
        }

        h1 {
            color: #667eea;
            margin-bottom: 30px;
            text-align: center;
        }

        .card {
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            overflow: hidden;
            margin-bottom: 20px;
        }

        .card-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .receipt-info h3 {
            font-size: 16px;
            margin-bottom: 5px;
        }

        .receipt-info p {
            font-size: 12px;
            opacity: 0.9;
        }

        .amount {
            font-size: 24px;
            font-weight: bold;
        }

        .card-body {
            padding: 20px;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
        }

        .detail {
            display: flex;
            justify-content: space-between;
            padding: 10px 0;
            border-bottom: 1px solid #eee;
        }

        .detail-label {
            font-weight: 600;
            color: #666;
        }

        .detail-value {
            color: #333;
        }

        .actions {
            display: flex;
            gap: 10px;
            margin-top: 20px;
        }

        .btn {
            padding: 10px 15px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 13px;
            text-decoration: none;
            display: inline-block;
            transition: all 0.3s ease;
        }

        .btn-view {
            background: #667eea;
            color: white;
        }

        .btn-view:hover {
            background: #5568d3;
            transform: translateY(-2px);
        }

        .btn-download {
            background: #28a745;
            color: white;
        }

        .btn-download:hover {
            background: #218838;
            transform: translateY(-2px);
        }

        .status-badge {
            display: inline-block;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            background: #e8f5e9;
            color: #2e7d32;
        }

        .status-badge.pending {
            background: #fff3e0;
            color: #e65100;
        }

        .empty-state {
            text-align: center;
            padding: 40px 20px;
            color: #999;
        }

        .empty-state svg {
            width: 80px;
            height: 80px;
            margin-bottom: 20px;
            opacity: 0.5;
        }

        @media (max-width: 768px) {
            .card-header {
                flex-direction: column;
                align-items: flex-start;
            }

            .amount {
                margin-top: 10px;
            }

            .card-body {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <?php if (file_exists('headerin.php')) include 'headerin.php'; ?>

    <div class="container">
        <h1>📋 Receipt History</h1>

        <?php if (empty($receipts)): ?>
            <div class="card">
                <div class="empty-state">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                        <polyline points="14 2 14 8 20 8"></polyline>
                    </svg>
                    <h3>No Receipts Yet</h3>
                    <p>You haven't made any bookings yet. Visit our vehicle pages to make your first booking!</p>
                    <a href="dashboard.php" style="color: #667eea; text-decoration: none; font-weight: 600;">← Go to Dashboard</a>
                </div>
            </div>
        <?php else: ?>
            <?php foreach ($receipts as $receipt): ?>
                <div class="card">
                    <div class="card-header">
                        <div class="receipt-info">
                            <h3>Receipt #<?php echo htmlspecialchars($receipt['receipt_no']); ?></h3>
                            <p>Booking ID: #<?php echo $receipt['booking_id']; ?> | Generated: <?php echo date('d-M-Y', strtotime($receipt['receipt_generated_at'])); ?></p>
                        </div>
                        <div class="amount">₹<?php echo number_format($receipt['receipt_amount'], 2); ?></div>
                    </div>

                    <div class="card-body">
                        <div class="detail">
                            <span class="detail-label">Vehicle Type:</span>
                            <span class="detail-value"><?php echo ucfirst($receipt['vehicle_type']); ?></span>
                        </div>

                        <div class="detail">
                            <span class="detail-label">Receipt Status:</span>
                            <span class="detail-value">
                                <span class="status-badge">✓ <?php echo htmlspecialchars($receipt['receipt_status']); ?></span>
                            </span>
                        </div>

                        <div class="detail">
                            <span class="detail-label">Booking Status:</span>
                            <span class="detail-value">
                                <span class="status-badge <?php echo strtolower($receipt['booking_status']) === 'confirmed' ? '' : 'pending'; ?>">
                                    <?php echo htmlspecialchars($receipt['booking_status']); ?>
                                </span>
                            </span>
                        </div>

                        <div class="detail">
                            <span class="detail-label">Downloads:</span>
                            <span class="detail-value"><?php echo (int) $receipt['download_count']; ?></span>
                        </div>
                    </div>

                    <div style="padding: 0 20px 20px;">
                        <div class="actions">
                            <a href="javascript:viewReceipt(<?php echo $receipt['booking_id']; ?>)" class="btn btn-view">👁️ View Receipt</a>
                            <button class="btn btn-download" onclick="downloadReceipt(<?php echo $receipt['booking_id']; ?>)">📥 Download PDF</button>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <?php if (file_exists('footerin.php')) include 'footerin.php'; ?>

    <script>
        function viewReceipt(bookingId) {
            // In development - redirect to receipt view
            alert('Loading receipt for booking #' + bookingId);
            // window.location.href = 'receipt_enhanced.php?booking_id=' + bookingId;
        }

        function downloadReceipt(bookingId) {
            alert('PDF download coming soon for booking #' + bookingId);
            // window.location.href = 'generate_receipt_pdf.php?booking_id=' + bookingId;
        }
    </script>
</body>
</html>
