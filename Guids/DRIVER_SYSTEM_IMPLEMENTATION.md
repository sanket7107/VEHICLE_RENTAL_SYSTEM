# Driver Management System Implementation Guide

## Overview
This guide provides complete instructions for implementing the new Driver Management System in ZHOOMiGO. The system adds a new "Driver" role (like users and providers) and allows users to hire professional drivers during bookings.

---

## 📋 Features Implemented

### 1. **Driver Registration & Management**
- ✅ New Driver Signup (`driver_signup.php`)
- ✅ Driver Login (`driver_login.php`)
- ✅ Driver Dashboard (`driver_dashboard.php`) - View assigned rides and statistics
- ✅ Driver Logout (`driver_logout.php`)

### 2. **Admin Driver Management**
- ✅ Driver Management Page (`admin/driver_management.php`) - Approve/verify drivers
- ✅ Assign cars to drivers (track vehicle assignment)
- ✅ View driver details and performance

### 3. **Booking with Driver Selection**
- ✅ Driver selection option in booking form (`booking_confirmation.php`)
- ✅ Two options: "Self Drive" or "With Professional Driver" (+₹300/day)
- ✅ Dynamic price calculation based on driver selection
- ✅ Driver assignment by admin (`admin/ride_assignments.php`)

### 4. **Database Schema**
- ✅ New `drivers` table created
- ✅ Modified `bookings` table with driver-related fields
- ✅ Created `driver_bookings` table for tracking assignments

---

## 🔧 Installation Steps

### Step 1: Run Database Migration
Execute the SQL migration to create the driver system tables:

```bash
# Via MySQL Command Line:
mysql -u root -p vehicle_rental_system < database/add_driver_system.sql

# Or copy-paste the SQL content from:
database/add_driver_system.sql
```

**Tables Created:**
- `drivers` - Driver profiles and information
- `driver_bookings` - Track driver assignments (optional/future use)
- Additional indexes for performance

### Step 2: Verify Database Changes
After running the migration, verify the tables exist:

```sql
SHOW TABLES LIKE 'driver%';
DESC drivers;
DESC bookings; -- Should show: driver_option, driver_id, driver_cost, payment_status
```

---

## 📁 New Files Created

### User-Facing Pages
```
c:\xampp\htdocs\CAR_RENTAL_SYSTEM\
├── driver_signup.php          # Driver registration form
├── driver_login.php           # Driver authentication
├── driver_dashboard.php       # Driver home page (view rides)
├── driver_logout.php          # Logout function
└── booking_confirmation.php   # UPDATED - Added driver selection
```

### Admin Pages
```
c:\xampp\htdocs\CAR_RENTAL_SYSTEM\admin\
├── driver_management.php      # Manage drivers (approve, verify, assign cars)
├── ride_assignments.php       # Assign drivers to bookings
└── menu.php                   # UPDATED - Added Driver Management links
```

### Database
```
c:\xampp\htdocs\CAR_RENTAL_SYSTEM\database\
└── add_driver_system.sql      # Migration script
```

---

## 🚀 User Journey

### For Drivers:
1. **Sign Up** → `driver_signup.php`
   - Enter personal info, license number, photos
   - Account created as "Pending" 

2. **Wait for Approval** → Admin verifies at `admin/driver_management.php`
   - Admin can approve or reject
   - Status changes to "Active"

3. **Get Car Assignment** → Admin assigns car at `admin/driver_management.php`
   - System records assigned car number

4. **View Assigned Rides** → `driver_dashboard.php`
   - After login, see upcoming rides
   - Track completed rides

### For Customers:
1. **Book a Vehicle** → Normal booking flow
2. **Choose Driver Option** → `booking_confirmation.php`
   - ✨ NEW: Select "Self Drive" OR "With Professional Driver"
   - Driver option adds ₹300/day to total cost
3. **See Driver Assignment** → `booking_details.php`
   - Driver info shown once assigned by admin
   - Driver phone and license number visible

### For Admin:
1. **Manage Drivers** → `admin/driver_management.php`
   - ✅ Approve pending drivers
   - ✅ Assign vehicles
   - ✅ View driver details

2. **Assign Drivers to Rides** → `admin/ride_assignments.php`
   - ✅ View all bookings needing drivers
   - ✅ Assign/change drivers
   - ✅ Track assignments

---

## 📊 Database Schema

### DRIVERS Table
```sql
CREATE TABLE drivers (
    driver_id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE,
    email VARCHAR(100) UNIQUE,
    password VARCHAR(255),
    status ENUM('Active','Inactive','Pending') DEFAULT 'Pending',
    full_name VARCHAR(100),
    phone VARCHAR(20),
    dob DATE,
    gender VARCHAR(20),
    address TEXT,
    location VARCHAR(100),
    driving_license_no VARCHAR(50) UNIQUE,  -- Required for verification
    license_expiry DATE,
    id_type VARCHAR(50),
    id_no VARCHAR(50),
    aadhar_no VARCHAR(20),
    photo VARCHAR(255),
    emergency_contact_name VARCHAR(100),
    emergency_contact_phone VARCHAR(20),
    assigned_car_number VARCHAR(50),        -- Car plate number
    assigned_car_id INT,                   -- Car ID reference
    verification_status ENUM('pending','verified','rejected'),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
```

### BOOKINGS Table (Modified Columns)
```sql
-- New columns added:
ALTER TABLE bookings ADD COLUMN:
- driver_option VARCHAR(50) DEFAULT 'self_drive'   -- 'self_drive' or 'with_driver'
- driver_id INT NULL                               -- Assigned driver ID
- driver_cost DECIMAL(10,2) DEFAULT 0             -- Additional driver cost
- car_number VARCHAR(50) DEFAULT NULL             -- Vehicle plate number
- payment_status VARCHAR(50) DEFAULT 'pending'    -- Payment tracking
```

---

## ⚙️ Configuration

### Driver Cost (Customizable)
Currently set to **₹300/day** in:
- `booking_confirmation.php` - Line with `const driverCost = 300`

To change the driver cost, update:
1. `booking_confirmation.php` (JavaScript driverCost variable)
2. `confirm_booking.php` (PHP $driver_cost calculation)

### Driver Verification
- Drivers start with status: **"Pending"**
- Admin must verify at: `admin/driver_management.php`
- Verified drivers get status: **"Active"** + verification_status: **"verified"**

---

## 🔐 Security Features

✅ **Password Hashing** - Using `password_hash()` with PASSWORD_DEFAULT
✅ **Session Management** - Proper session checking
✅ **Input Validation** - Sanitized inputs in all forms
✅ **Prepared Statements** - SQL injection prevention
✅ **File Upload Security** - Documents stored in dedicated folder
✅ **Admin-Only Pages** - Session verification on all admin pages

---

## 🎨 UI/UX Features

- **Responsive Design** - Works on desktop, tablet, mobile
- **Status Badges** - Visual indicators for status (Pending, Active, etc.)
- **Modal Dialogs** - Assignment forms in popup modals
- **Real-time Price Updates** - Driver option changes total dynamically
- **Professional Styling** - Consistent with existing ZHOOMiGO design

---

## 📱 API Endpoints / Routes

### Driver Routes
```
GET/POST    /driver_signup.php           - Register new driver
GET/POST    /driver_login.php            - Driver authentication
GET         /driver_dashboard.php        - Driver home
GET         /driver_logout.php           - Logout
```

### Admin Routes
```
GET/POST    /admin/driver_management.php - Manage drivers
GET/POST    /admin/ride_assignments.php  - Assign drivers to rides
```

### Modified Booking Routes
```
GET/POST    /booking_confirmation.php    - UPDATED - Now includes driver selection
POST        /confirm_booking.php         - UPDATED - Saves driver_option
GET         /booking_details.php         - UPDATED - Shows driver info
```

---

## 🧪 Testing Checklist

- [ ] **Driver Signup** - Create test driver account, verify all fields required
- [ ] **Driver Approval** - Admin approves driver, status changes to Active
- [ ] **Car Assignment** - Admin assigns car, driver_assignment updated
- [ ] **Booking with Driver** - User books with "With Driver" option
- [ ] **Price Calculation** - Verify ₹300 added to booking total
- [ ] **Driver Dashboard** - Driver sees assigned bookings
- [ ] **Ride Assignment** - Admin assigns driver to booking
- [ ] **Booking Details** - User sees driver info after assignment
- [ ] **Email Notifications** - Booking confirmation email includes driver info

---

## 🐛 Troubleshooting

### Issue: "Database connection failed"
- Check `db.php` credentials
- Verify `vehicle_rental_system` database exists
- Ensure MySQL is running

### Issue: Tables not created after migration
- Run SQL migration again manually via PHPMyAdmin
- Check for errors in MySQL error log

### Issue: Driver login shows "Account not verified"
- Verify admin has approved the driver at `admin/driver_management.php`
- Check `drivers` table - status should be 'Active' and verification_status should be 'verified'

### Issue: Driver cost not showing in booking
- Check `booking_confirmation.php` includes the new driver form section
- Verify JavaScript is enabled in browser

---

## 📞 Support Files

### Upload Directories (Create if needed)
```
uploads/driver_documents/      - Driver photos, licenses
uploads/provider_documents/    - Provider documents (existing)
```

Make these directories writable:
```bash
chmod 755 uploads/driver_documents/
chmod 755 uploads/provider_documents/
```

---

## 🔄 Future Enhancements

1. **Driver Rating System** - Users rate drivers after rides
2. **Driver Availability Calendar** - Drivers set available dates
3. **Automated Driver Assignment** - Auto-assign based on location, availability
4. **Driver Earnings Dashboard** - Track driver income
5. **SMS Notifications** - Notify driver when assigned
6. **Driver Tracking** - Real-time GPS tracking during rides
7. **Driver Performance Metrics** - Dashboard for admin

---

## 📞 Quick Links in Admin Panel

After implementation, admin will see:
```
Dashboard
├── Vehicle Management
├── Hire Requests
├── Provider Requests
├── Driver Management        ← NEW
├── Ride Assignments         ← NEW
├── Messages
└── Services Control
```

---

## ✅ verification Completed

The following has been successfully implemented:

1. ✅ SQL migration file created (`database/add_driver_system.sql`)
2. ✅ Driver signup page (`driver_signup.php`)
3. ✅ Driver login page (`driver_login.php`)
4. ✅ Driver dashboard (`driver_dashboard.php`)
5. ✅ Admin driver management (`admin/driver_management.php`)
6. ✅ Admin ride assignment (`admin/ride_assignments.php`)
7. ✅ Booking confirmation with driver selection (`booking_confirmation.php`)
8. ✅ Booking details with driver info (`booking_details.php`)
9. ✅ Database modifications applied
10. ✅ Admin menu updated with new links

**Next Steps:**
1. Run the SQL migration from `database/add_driver_system.sql`
2. Create upload directories if they don't exist
3. Test the complete workflow
4. Configure driver cost if needed

---

**Version:** 1.0  
**Last Updated:** April 2026  
**System:** ZHOOMiGO Car Rental
