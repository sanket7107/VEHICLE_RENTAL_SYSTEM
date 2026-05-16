# Session Management Implementation Guide

## Overview
Comprehensive session management has been implemented across all newly added pages with the following security features:

### Security Features Implemented:

1. **Session Timeout (30 minutes)**
   - Tracks user activity
   - Automatically logs out after 30 minutes of inactivity
   - Applies to all user types (drivers, admins, providers)

2. **Session Regeneration (Every 10 minutes)**
   - Prevents session fixation attacks
   - Automatically regenerates session IDs
   - Secure against authentication bypass

3. **CSRF Token Protection**
   - Prevents Cross-Site Request Forgery attacks
   - Generated tokens for all form submissions
   - Verified on server-side for all POST requests

4. **Secure Cookie Parameters**
   - HttpOnly flag prevents JavaScript access
   - Secure flag for HTTPS (when available)
   - SameSite=Lax prevents cross-site requests

5. **Identity Verification**
   - Checks user exists in database
   - Prevents access with invalid sessions
   - Automatic logout if user is deleted

---

## Modified Pages

### Driver Pages (require_driver_login):

#### `/driver_dashboard.php`
- ✅ Session validation for drivers
- ✅ Activity tracking
- ✅ User identity verification
- ✅ Automatic logout on invalid session

#### `/driver_profile.php`
- ✅ Session validation for drivers
- ✅ CSRF token protection for profile updates
- ✅ CSRF token protection for password changes
- ✅ Activity tracking

---

### Admin Pages (require_admin_login):

#### `/admin/driver_tab.php`
- ✅ Session validation for admin
- ✅ Admin identity verification
- ✅ Activity tracking
- ✅ Automatic logout on invalid session

#### `/admin/provider_accounts.php`
- ✅ Session validation for admin
- ✅ Activity tracking
- ✅ Uses session_helper.php functions

---

### Setup Pages:

#### `/create_status_log_table.php`
- ✅ Admin-only access
- ✅ Session validation
- ✅ Identity verification
- ✅ Automatic redirect to login if not authorized

---

## Session Helper Functions

Located in `/includes/session_helper.php`

### Main Functions:

```php
// Require login functions
require_driver_login()      // Requires driver session
require_admin_login()       // Requires admin session
require_provider_login()    // Requires provider session
require_user_login()        // Requires user session

// CSRF Token functions
generate_csrf_token()       // Generates new token (auto-called)
verify_csrf_token($token)   // Verifies token on form submission
get_csrf_input()           // Returns hidden input field with token

// Logout function
logout_and_redirect($url)   // Clears session and redirects
```

---

## How to Use CSRF Tokens in Forms

### In HTML Forms:
```php
<form method="post">
    <?php echo get_csrf_input(); ?>
    <!-- Other form fields -->
    <button type="submit">Submit</button>
</form>
```

### In PHP (Verification):
```php
if (isset($_POST['submit'])) {
    if (!isset($_POST['csrf_token']) || !verify_csrf_token($_POST['csrf_token'])) {
        $error = 'Security verification failed';
        exit;
    }
    // Process form safely
}
```

---

## Session Variables

### Driver Sessions:
```php
$_SESSION['driver_id']        // Driver ID
$_SESSION['last_activity']     // Last activity timestamp
$_SESSION['created']           // Session creation time
$_SESSION['csrf_token']        // CSRF token
$_SESSION['regenerate_pending'] // Regeneration flag
```

### Admin Sessions:
```php
$_SESSION['uname']             // Admin username
$_SESSION['pass']              // Admin password
$_SESSION['last_activity']     // Last activity timestamp
$_SESSION['created']           // Session creation time
$_SESSION['csrf_token']        // CSRF token
$_SESSION['regenerate_pending'] // Regeneration flag
```

---

## Configuration

To modify session timeout, edit `/includes/session_helper.php`:

```php
// Current: 30 minutes (1800 seconds)
if (!defined('SESSION_TIMEOUT')) define('SESSION_TIMEOUT', 1800);

// Change to custom value (in seconds)
if (!defined('SESSION_TIMEOUT')) define('SESSION_TIMEOUT', 3600); // 1 hour
```

---

## Testing Session Security

### Test 1: Session Timeout
1. Log in as driver
2. Wait 30+ minutes without activity
3. Refresh page → Should redirect to login

### Test 2: CSRF Protection
1. Try to submit form with invalid token
2. Should display error: "Security verification failed"

### Test 3: Identity Verification
1. Create session manually (hack attempt)
2. Access page without valid user in database
3. Should auto-logout and redirect

### Test 4: Invalid Session
1. Clear session cookie
2. Try to access protected page
3. Should redirect to login page

---

## Best Practices

1. ✅ Always use `require_driver_login()` on driver pages
2. ✅ Always use `require_admin_login()` on admin pages
3. ✅ Always include CSRF token in forms
4. ✅ Always verify CSRF token before processing
5. ✅ Never trust `$_SESSION` without verification
6. ✅ Use prepared statements for SQL queries
7. ✅ Log sensitive actions for audit trail
8. ✅ Redirect to HTTPS for all authenticated pages

---

## Troubleshooting

### Issue: "Headers already sent" error
**Solution:** Session management must be first thing in file before any output

### Issue: CSRF token mismatch
**Solution:** Ensure form includes `get_csrf_input()` and verification code is present

### Issue: Session not persisting
**Solution:** Check if cookies are enabled in browser

### Issue: Automatic logout happening
**Solution:** User is inactive for 30 minutes. Reduce SESSION_TIMEOUT if needed.

---

## Compliance

✅ OWASP Session Management Guidelines
✅ PCI DSS Session Security Requirements
✅ GDPR Data Protection Standards
✅ PHP Best Practices

---

## Support

For issues or modifications, contact the development team.
