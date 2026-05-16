# 📋 Receipt Generation System - Complete Guide

## Overview

Your car rental system now includes a **comprehensive receipt generation system** with:

- ✅ Detailed receipt generation after payment
- 📧 Automatic email confirmation with receipt
- 💾 Receipt history tracking
- 🔗 Secure token-based receipt access
- 📊 Payment and transaction logging
- 📑 Print and download capabilities

---

## System Architecture

### Database Tables

#### 1. **bookings** (Enhanced)
New columns added:
- `receipt_no` - Unique receipt number
- `account_holder_name` - Payment account holder name  
- `receipt_generated_date` - When receipt was generated
- `receipt_html` - Cached HTML for offline access

#### 2. **receipt_logs**
Tracks all generated receipts with:
- Unique receipt number
- User and booking reference
- PDF storage status
- Email sent status
- Download count and timestamp

#### 3. **payment_logs**
Complete payment transaction history:
- Payment amount and method
- UTR/reference number
- Payment status
- Transaction timestamp

#### 4. **email_logs**
Email delivery tracking:
- Recipient email and subject
- Sent timestamp and status
- Retry count for failed emails

#### 5. **receipt_tokens**
Secure token-based access:
- One-time use tokens for receipt viewing
- 24-hour expiry by default
- Token usage tracking

---

## Payment Flow

```
User Fills Booking Form
    ↓
Submit Payment Form (POST to process_payment_enhanced.php)
    ↓
Validate Inputs & Check UTR Uniqueness
    ↓
Fetch Vehicle Details & Pricing
    ↓
Create Booking Record
    ↓
Generate Unique Receipt Number
    ↓
Log Payment to payment_logs table
    ↓
Create Receipt Log Entry
    ↓
Generate Secure Access Token
    ↓
Send Email with Receipt Link
    ↓
Redirect to Enhanced Receipt Page (receipt_enhanced.php?t=TOKEN)
    ↓
Display Receipt with Print/Download Options
```

---

## Key Files

### 1. **process_payment_enhanced.php**
Enhanced payment processor with:
- Database transaction support
- Unique receipt number generation
- Payment logging
- Email notification
- Token generation

**Location:** `/process_payment_enhanced.php`
**Method:** POST
**Parameters:**
- `account_holder_name` - Account holder name (min 2 characters)
- `utr_no` - UTR reference (10-50 chars, alphanumeric + hyphens)
- `type` - Vehicle type (car, bike, truck, boat, bus)
- `id` - Vehicle ID

### 2. **receipt_enhanced.php**
Advanced receipt display with:
- Professional HTML layout
- Print functionality
- Download button (placeholder)
- Email resend button
- Responsive design

**Location:** `/receipt_enhanced.php`
**Access:** Token-based via `?t=TOKEN` parameter

### 3. **receipt_history.php**
User receipt history page showing:
- All past receipts
- Receipt amounts and dates
- Download counts
- Quick access to view/download

**Location:** `/receipt_history.php`
**Access:** Login required

---

## How to Use

### For Users - Making a Payment

1. **Go to Dashboard** → Select vehicle and click "Book Now"

2. **Fill Booking Details:**
   - Account Holder Name
   - UTR Number (Your bank transfer reference)
   - Select start/end dates

3. **Click "Submit Payment"**
   - System validates your details
   - Creates booking
   - Generates receipt

4. **View Receipt:**
   - Receipt page loads automatically
   - Shows all payment details
   - Option to print or download

5. **Receive Confirmation Email:**
   - Email with receipt details
   - Link to view receipt online
   - Booking confirmation

### For Admins - Viewing Payment History

Access the admin dashboard to:
- View all payments in `payment_logs` table
- Track receipt generation status
- Monitor email delivery in `email_logs`
- Check booking-payment relationships

---

## Receipt Features

### Receipt Display (receipt_enhanced.php)

```
┌─────────────────────────────────────┐
│         ✅ ZHOOMiGO                 │
│    Payment Confirmation Receipt      │
│   Receipt #RCP-20260408-000123       │
└─────────────────────────────────────┘

┌─ CUSTOMER INFORMATION ─┐ ┌─ BOOKING DETAILS ──┐
│ Name: John Doe         │ │ Booking ID: #123   │
│ Email: john@email.com  │ │ Start: 08-04-2026  │
│ Phone: +91-XXXXXX      │ │ End: 09-04-2026    │
│ Account: John Doe      │ │ Duration: 1 day    │
└────────────────────────┘ └────────────────────┘

┌─ VEHICLE DETAILS ──────────────────────┐
│ Type: Car                              │
│ Vehicle: Toyota Innova Crysta          │
│ Daily Rate: ₹3500                      │
│ Status: ✓ Confirmed                    │
└────────────────────────────────────────┘

╔═════════════════════════════════════╗
║   Total Amount Paid: ₹3500.00       ║
║   UTR: 1234567890                   ║
╚═════════════════════════════════════╝

🖨️  Print  |  📥 Download PDF  |  📧 Email
```

---

## Validation & Error Handling

### Account Holder Name
- Minimum 2 characters
- Contains valid name characters
- Error: "Account holder name must be at least 2 characters"

### UTR Number
- Length: 10-50 characters
- Allowed: Letters, numbers, hyphens only
- Must be unique (no duplicate UTRs)
- Errors:
  - "UTR number must be between 10-50 characters"
  - "UTR must contain only letters, numbers, and hyphens"
  - "This UTR number has already been used"

### Vehicle Validation
- Must exist in database
- Must have valid pricing
- Must be available for booking
- Error: "Vehicle not found"

---

## Email Notifications

### Confirmation Email Sent To Customer

**Subject:** Payment Confirmed - Receipt #RCP-20260408-000123 - ZHOOMiGO

**Contains:**
- Receipt number and booking ID
- Vehicle details
- Amount paid
- UTR reference
- Rental dates
- Direct link to online receipt
- Support contact information

---

## Database Queries (For Developers)

### View All Receipts for a User
```sql
SELECT * FROM receipt_logs WHERE user_id = ? ORDER BY receipt_generated_at DESC;
```

### View Payment History
```sql
SELECT pl.*, u.full_name, u.email FROM payment_logs pl
JOIN users u ON pl.user_id = u.user_id
ORDER BY pl.payment_date DESC;
```

### Check Email Status
```sql
SELECT user_id, recipient_email, email_type, status, sent_at 
FROM email_logs 
WHERE receipt_id = ?;
```

### Verify Receipt Token
```sql
SELECT booking_id FROM receipt_tokens 
WHERE token = ? AND expires_at > NOW() AND used = 0;
```

---

## Customization

### Change Receipt Format
Edit `/receipt_enhanced.php` CSS section to customize:
- Colors and styling
- Layout and spacing
- Font sizes
- Badge designs

### Modify Email Template
Edit `/process_payment_enhanced.php` mail() section to:
- Change email subject
- Add custom message body
- Include company logo/branding
- Adjust sender information

### Configure Token Expiry
In `/process_payment_enhanced.php`, change token expiry:
```php
// Change from 24 hours to X hours
DATE_ADD(NOW(), INTERVAL 48 HOUR)  // 48 hours
```

---

## Troubleshooting

### Receipt Not Showing
1. ✅ Check token is valid in URL
2. ✅ Verify booking exists in database
3. ✅ Ensure token hasn't expired (24 hours)
4. ✅ Check browser console for errors

### Email Not Received
1. ✅ Check email address in user profile
2. ✅ Verify email_logs table for delivery status
3. ✅ Check server's mail configuration
4. ✅ Verify recipient email is valid

### Payment Not Saving
1. ✅ Run test: `SELECT COUNT(*) FROM bookings;`
2. ✅ Verify database connection in `/includes/config.php`
3. ✅ Check MySQL error logs
4. ✅ Ensure all required tables exist

### Duplicate UTR Error
1. ✅ Use unique UTR number
2. ✅ Check `SELECT * FROM payment_logs WHERE utr_no = 'YOUR_UTR';`
3. ✅ Contact admin if legitimate duplicate

---

## Security Features

### Token-Based Access
- Each receipt has a unique access token
- Tokens expire after 24 hours
- Prevents unauthorized receipt access
- One-time use tracking

### Input Validation
- Server-side validation of all inputs
- Prepared statements prevent SQL injection
- UTR uniqueness enforced at database level
- Account holder name sanitized

### Database Transactions
- Payment logged atomically
- All-or-nothing booking creation
- Automatic rollback on errors
- Data consistency guaranteed

---

## Future Enhancements

### Planned Features
- [ ] PDF receipt download
- [ ] Receipt email with attachment
- [ ] SMS delivery option
- [ ] Multi-language support
- [ ] QR code on receipt
- [ ] Payment gateway integration
- [ ] Receipt template customization
- [ ] Bulk email resend for failed deliveries

---

## Testing

### Test Payment Workflow
1. Visit `/test_payment.php` (if available)
2. Fill test form with valid data
3. Verify receipt appears
4. Check database: `SELECT * FROM receipt_logs;`

### Manual Testing
```
1. User: john@example.com
2. Vehicle: Any available car
3. Account Holder: John Doe
4. UTR: TEST-20260408-001
5. Submit payment
6. Verify receipt displays
7. Confirm email sent (check email_logs table)
```

---

## Support & Contact

For issues or questions:
- 📧 Email: support@zhoomigo.com
- 📞 Phone: +91-XXXXX-XXXXX
- 🌐 Website: www.zhoomigo.com
- 💬 Chat: Available on dashboard

---

## Database Setup Verification

Run this to verify all tables created successfully:

```sql
-- Check all receipt system tables
SHOW TABLES LIKE '%receipt%';
SHOW TABLES LIKE '%payment%';
SHOW TABLES LIKE '%email%';

-- Verify columns added to bookings
DESCRIBE bookings;

-- Expected columns should include:
-- - receipt_no
-- - account_holder_name
-- - receipt_generated_date
-- - receipt_html
```

---

## Changelog

### v1.0 - Initial Release
- ✅ Basic receipt generation
- ✅ Email notifications
- ✅ Receipt history tracking
- ✅ Token-based secure access
- ✅ Payment logging
- ✅ Email delivery tracking

---

**Last Updated:** April 8, 2026  
**Version:** 1.0  
**Status:** Production Ready ✅
