<?php
session_start();

/* Unset all session variables */
$_SESSION = [];

/* Destroy session */
session_destroy();

/* Delete session cookie (THIS IS THE KEY FIX) */
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params["path"],
        $params["domain"],
        $params["secure"],
        $params["httponly"]
    );
}
?>
<!DOCTYPE html>
<html>
<head>
    <script>
        alert("User Logged Out");
        window.location.href = "/CAR_RENTAL_SYSTEM/index.php";
    </script>
</head>
</html>
