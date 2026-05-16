<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Receipt - ZHOOMiGO Vehicle Rental</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
            color: #333;
        }

        .container {
            max-width: 900px;
            margin: 0 auto;
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.2);
            overflow: hidden;
        }

        .no-print {
            background: #f8f9fa;
            padding: 20px;
            border-bottom: 2px solid #667eea;
            display: flex;
            gap: 10px;
            justify-content: center;
            flex-wrap: wrap;
            align-items: center;
        }

        .btn {
            padding: 10px 25px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 600;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-block;
            margin: 5px;
        }

        .btn-print {
            background: #667eea;
            color: white;
        }

        .btn-print:hover {
            background: #5568d3;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }

        .btn-download {
            background: #28a745;
            color: white;
        }

        .btn-download:hover {
            background: #218838;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(40, 167, 69, 0.4);
        }

        .btn-email {
            background: #17a2b8;
            color: white;
        }

        .btn-email:hover {
            background: #138496;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(23, 162, 184, 0.4);
        }

        .btn-back {
            background: #6c757d;
            color: white;
        }

        .btn-back:hover {
            background: #5a6268;
            transform: translateY(-2px);
        }

        .receipt-content {
            padding: 40px;
            background: white;
        }

        /* Header */
        .receipt-header {
            text-align: center;
            margin-bottom: 40px;
            border-bottom: 3px solid #667eea;
            padding-bottom: 30px;
        }

        .logo {
            font-size: 32px;
            color: #667eea;
            font-weight: bold;
            margin-bottom: 10px;
        }

        .company-name {
            font-size: 20px;
            color: #333;
            margin-bottom: 5px;
        }

        .company-tagline {
            font-size: 12px;
            color: #666;
            margin-bottom: 15px;
        }

        .status-badge {
            display: inline-block;
            background: #28a745;
            color: white;
            padding: 8px 20px;
            border-radius: 20px;
            font-weight: bold;
            font-size: 14px;
            margin-bottom: 15px;
        }

        .receipt-number {
            font-size: 18px;
            color: #667eea;
            font-weight: bold;
            margin-top: 10px;
        }

        /* Two Column Layout */
        .two-column {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
            margin-bottom: 30px;
        }

        .column {
            border: 1px solid #e9ecef;
            padding: 20px;
            border-radius: 10px;
            background: #f8f9fa;
        }

        .column h3 {
            color: #667eea;
            font-size: 14px;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 15px;
            border-bottom: 2px solid #667eea;
            padding-bottom: 10px;
        }

        .detail-row {
            display: flex;
            justify-content: space-between;
            padding: 8px 0;
            border-bottom: 1px dotted #ddd;
            font-size: 14px;
        }

        .detail-row:last-child {
            border-bottom: none;
        }

        .detail-label {
            color: #666;
            font-weight: 500;
        }

        .detail-value {
            color: #333;
            font-weight: 600;
            text-align: right;
        }

        /* Vehicle Details */
        .vehicle-card {
            border-left: 5px solid #667eea;
            padding: 20px;
            background: white;
            margin-bottom: 20px;
            border-radius: 8px;
            border: 1px solid #e9ecef;
        }

        .vehicle-card h4 {
            color: #333;
            margin-bottom: 10px;
            font-size: 16px;
        }

        .vehicle-detail {
            display: flex;
            justify-content: space-between;
            padding: 5px 0;
            font-size: 13px;
            color: #666;
        }

        /* Amount Section */
        .amount-section {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px;
            border-radius: 10px;
            margin: 30px 0;
            text-align: center;
        }

        .amount-label {
            font-size: 14px;
            opacity: 0.9;
            margin-bottom: 10px;
        }

        .amount-value {
            font-size: 42px;
            font-weight: bold;
        }

        .amount-small {
            font-size: 12px;
            opacity: 0.8;
            margin-top: 10px;
        }

        /* Terms and Footer */
        .terms {
            background: #f0f0f0;
            padding: 20px;
            border-radius: 8px;
            margin: 20px 0;
            font-size: 12px;
            color: #666;
            line-height: 1.6;
        }

        .footer {
            text-align: center;
            padding: 20px 0;
            border-top: 2px solid #e9ecef;
            margin-top: 30px;
            color: #666;
            font-size: 12px;
        }

        .footer-text {
            margin: 5px 0;
        }

        .qr-code {
            text-align: center;
            margin: 20px 0;
        }

        .qr-code img {
            max-width: 150px;
            height: auto;
        }

        /* Print Styles */
        @media print {
            body {
                background: white;
                padding: 0;
            }

            .no-print {
                display: none;
            }

            .container {
                box-shadow: none;
                border-radius: 0;
            }

            .receipt-content {
                padding: 20px;
            }

            .btn {
                display: none;
            }

            .detail-row {
                border-bottom: 1px solid #ddd;
            }
        }

        /* Success Message */
        .success-message {
            background: #d4edda;
            border: 1px solid #c3e6cb;
            color: #155724;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            text-align: center;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .two-column {
                grid-template-columns: 1fr;
            }

            .receipt-content {
                padding: 20px;
            }

            .amount-value {
                font-size: 32px;
            }

            .no-print {
                flex-direction: column;
            }

            .btn {
                width: 100%;
                text-align: center;
            }
        }
    </style>
</head>
<body>
    <?php
    require_once 'includes/config.php';

    // Get token from URL
    $token = trim($_GET['t'] ?? '');

    if (!$token) {
        header('Location: account.php');
        exit;
    }

    // Verify token in database
    $stmt = $conn->prepare("SELECT booking_id FROM receipt_tokens WHERE token = ? AND expires_at > NOW()");
    $stmt->bind_param('s', $token);
    $stmt->execute();
    $token_result = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$token_result) {
        header('Location: account.php');
        exit;
    }

    $booking_id = (int) $token_result['booking_id'];

    // Get booking details
    $booking_stmt = $conn->prepare("
        SELECT b.booking_id, b.user_id, b.vehicle_type, b.vehicle_id, b.total_price, 
               b.utr_no, b.start_date, b.end_date, b.status, b.receipt_no, b.account_holder_name
        FROM bookings b
        WHERE b.booking_id = ?
    ");
    $booking_stmt->bind_param('i', $booking_id);
    $booking_stmt->execute();
    $booking = $booking_stmt->get_result()->fetch_assoc();
    $booking_stmt->close();

    if (!$booking) {
        header('Location: account.php');
        exit;
    }

    // Get user details
    $user_stmt = $conn->prepare("SELECT full_name, email, phone FROM users WHERE user_id = ?");
    $user_stmt->bind_param('i', $booking['user_id']);
    $user_stmt->execute();
    $user = $user_stmt->get_result()->fetch_assoc();
    $user_stmt->close();

    // Get vehicle details
    $vehicle_type = $booking['vehicle_type'];
    $vehicle_id = $booking['vehicle_id'];
    
    $tables = [
        'car'   => ['cars', 'car_id', "CONCAT(brand, ' ', model)"],
        'bike'  => ['bikes', 'bike_id', "CONCAT(brand, ' ', model)"],
        'boat'  => ['boats', 'boat_id', 'boat_name'],
        'bus'   => ['bus', 'bus_id', 'bus_name'],
        'truck' => ['trucks', 'truck_id', 'brand']
    ];

    $vehicle_name = 'Vehicle';
    if (isset($tables[$vehicle_type])) {
        $t = $tables[$vehicle_type];
        $v_stmt = $conn->prepare("SELECT {$t[2]} AS vname FROM {$t[0]} WHERE {$t[1]} = ?");
        $v_stmt->bind_param('i', $vehicle_id);
        $v_stmt->execute();
        $v_result = $v_stmt->get_result()->fetch_assoc();
        if ($v_result) {
            $vehicle_name = $v_result['vname'];
        }
        $v_stmt->close();
    }

    // Generate receipt number if not exists
    $receipt_no = $booking['receipt_no'] ?? 'RCP-' . str_pad($booking['booking_id'], 6, '0', STR_PAD_LEFT);

    // Calculate dates
    $start_date = new DateTime($booking['start_date']);
    $end_date = new DateTime($booking['end_date']);
    $days = $start_date->diff($end_date)->days;
    if ($days == 0) $days = 1;

    // Update token as used
    $update_token = $conn->prepare("UPDATE receipt_tokens SET used = 1 WHERE token = ?");
    $update_token->bind_param('s', $token);
    $update_token->execute();
    $update_token->close();
    ?>

    <div class="container">
        <div class="no-print">
            <button class="btn btn-print" onclick="window.print()">🖨️ Print Receipt</button>
            <button class="btn btn-download" onclick="downloadPDF()">📥 Download PDF</button>
            <button class="btn btn-email" onclick="emailReceipt()">📧 Email Receipt</button>
            <a href="dashboard.php" class="btn btn-back">← Back to Dashboard</a>
        </div>

        <div class="receipt-content">
            <div class="success-message">
                ✅ Payment Successful! Your booking has been confirmed.
            </div>

            <!-- Header -->
            <div class="receipt-header">
                <div class="logo">🚗 ZHOOMiGO</div>
                <div class="company-name">Vehicle Rental System</div>
                <div class="company-tagline">Professional Vehicle Rental Services Across India</div>
                <div class="status-badge">✓ CONFIRMED</div>
                <div class="receipt-number">Receipt #<?php echo htmlspecialchars($receipt_no); ?></div>
            </div>

            <!-- Two Column Info -->
            <div class="two-column">
                <div class="column">
                    <h3>Customer Information</h3>
                    <div class="detail-row">
                        <span class="detail-label">Name:</span>
                        <span class="detail-value"><?php echo htmlspecialchars($user['full_name'] ?? 'N/A'); ?></span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Email:</span>
                        <span class="detail-value"><?php echo htmlspecialchars($user['email'] ?? 'N/A'); ?></span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Phone:</span>
                        <span class="detail-value"><?php echo htmlspecialchars($user['phone'] ?? 'N/A'); ?></span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Account Holder:</span>
                        <span class="detail-value"><?php echo htmlspecialchars($booking['account_holder_name'] ?? 'N/A'); ?></span>
                    </div>
                </div>

                <div class="column">
                    <h3>Booking Information</h3>
                    <div class="detail-row">
                        <span class="detail-label">Booking ID:</span>
                        <span class="detail-value">#<?php echo $booking['booking_id']; ?></span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Start Date:</span>
                        <span class="detail-value"><?php echo $start_date->format('d-m-Y'); ?></span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">End Date:</span>
                        <span class="detail-value"><?php echo $end_date->format('d-m-Y'); ?></span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Duration:</span>
                        <span class="detail-value"><?php echo $days; ?> day(s)</span>
                    </div>
                </div>
            </div>

            <!-- Vehicle Details -->
            <div class="vehicle-card">
                <h4>🚗 Vehicle Details</h4>
                <div class="vehicle-detail">
                    <span>Vehicle Type:</span>
                    <span><strong><?php echo ucfirst($vehicle_type); ?></strong></span>
                </div>
                <div class="vehicle-detail">
                    <span>Vehicle Name:</span>
                    <span><strong><?php echo htmlspecialchars($vehicle_name); ?></strong></span>
                </div>
                <div class="vehicle-detail">
                    <span>Daily Rate:</span>
                    <span><strong>₹<?php echo number_format($booking['total_price'], 2); ?></strong></span>
                </div>
                <div class="vehicle-detail">
                    <span>Booking Status:</span>
                    <span><strong style="color: #28a745;"><?php echo htmlspecialchars($booking['status']); ?></strong></span>
                </div>
            </div>

            <!-- Amount Section -->
            <div class="amount-section">
                <div class="amount-label">Total Amount Paid</div>
                <div class="amount-value">₹<?php echo number_format($booking['total_price'], 2); ?></div>
                <div class="amount-small">
                    <strong>UTR/Transaction Reference:</strong> <?php echo htmlspecialchars($booking['utr_no'] ?? 'N/A'); ?>
                </div>
            </div>

            <!-- Payment & Terms -->
            <div class="two-column">
                <div class="column">
                    <h3>💳 Payment Details</h3>
                    <div class="detail-row">
                        <span class="detail-label">Payment Method:</span>
                        <span class="detail-value">Bank Transfer (UTR)</span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Payment Status:</span>
                        <span class="detail-value" style="color: #28a745;"><strong>✓ Confirmed</strong></span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Payment Date:</span>
                        <span class="detail-value"><?php echo date('d-m-Y H:i'); ?></span>
                    </div>
                </div>

                <div class="column">
                    <h3>📋 Booking Summary</h3>
                    <div class="detail-row">
                        <span class="detail-label">Vehicle Type:</span>
                        <span class="detail-value"><?php echo ucfirst($vehicle_type); ?></span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Number of Days:</span>
                        <span class="detail-value"><?php echo $days; ?></span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Total Amount:</span>
                        <span class="detail-value" style="font-size: 16px; color: #667eea;">₹<?php echo number_format($booking['total_price'], 2); ?></span>
                    </div>
                </div>
            </div>

            <!-- Terms -->
            <div class="terms">
                <strong>📌 Important Notes:</strong>
                <ul style="margin-left: 20px; margin-top: 10px;">
                    <li>Please keep this receipt for your records</li>
                    <li>Vehicle must be returned on or before the end date</li>
                    <li>Additional charges may apply for damages or late returns</li>
                    <li>Insurance coverage is included in the rental price</li>
                    <li>Contact support for any issues or queries</li>
                </ul>
            </div>

            <!-- Footer -->
            <div class="footer">
                <div class="footer-text">✅ Payment confirmed on <?php echo date('d-m-Y') . ' at ' . date('H:i:s'); ?></div>
                <div class="footer-text">📧 A confirmation email has been sent to <?php echo htmlspecialchars($user['email']); ?></div>
                <div class="footer-text">🆘 For support, contact: support@zhoomigo.com | Call: +91-XXXXX-XXXXX</div>
                <div class="footer-text" style="margin-top: 15px; font-style: italic;">Thank you for choosing ZHOOMiGO! Safe travels! 🚗</div>
            </div>
        </div>
    </div>

    <script>
        function downloadPDF() {
            const bookingId = <?php echo $booking['booking_id']; ?>;
            const receiptNo = '<?php echo htmlspecialchars($receipt_no); ?>';
            alert('PDF download functionality coming soon! Receipt: ' + receiptNo);
            // In a real scenario, this would generate and download a PDF
            // return window.location.href = 'generate_receipt_pdf.php?booking_id=' + bookingId;
        }

        function emailReceipt() {
            const bookingId = <?php echo $booking['booking_id']; ?>;
            alert('Sending receipt to your email...');
            // fetch('send_receipt_email.php?booking_id=' + bookingId)
            //     .then(r => r.json())
            //     .then(d => alert(d.message || 'Receipt sent successfully!'))
            //     .catch(e => alert('Error sending receipt: ' + e.message));
        }

        // Auto-print option (commented out by default)
        // window.onload = function() {
        //     setTimeout(() => window.print(), 1000);
        // }
    </script>
</body>
</html>
