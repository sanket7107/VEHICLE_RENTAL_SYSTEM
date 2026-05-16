<?php include_once __DIR__ . '/includes/session_helper.php'; ?>

<!-- Modern & Responsive Header -->
<header class="main-header">
    <div class="wrapper">
        <div class="logo">
            <a href="index.php"><img src="img/logo.png" alt="ZHOOMiGO"></a>
            ZHOOMiGO
        </div>
        <nav class="navbar" id="navbar">
            <ul class="nav-links">
                
                <li><a href="about.php">About</a></li>
                <li><a href="contact.php">Contact</a></li>
        
                <?php if (isset($_SESSION['email'])): ?>
                    <li><a href="profile.php">Account</a></li>
                    <li><a href="logout.php">Logout</a></li>
                <?php else: ?>
                    <li><a href="account.php">Login</a></li>
                    <li><a href="Adminlogin.php">Admin Login</a></li>
                <?php endif; ?>
            </ul>
            <div class="toggle-button" onclick="toggleMenu()">☰</div>
        </nav>
    </div>
    <script src="js/chatbot.js"></script>
</header>

<!-- Responsive Header CSS -->
<style>
    * {
        margin: 0;
        padding: 0;
        box-sizing: border-box;
    }

    html, body {
        margin: 0;
        padding: 0;
    }

    .main-header {
        background-color: #003366;
        padding: 15px 0;
        box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        position: sticky;
        top: 0;
        z-index: 1000;
    }

    .wrapper {
        max-width: 1200px;
        margin: auto;
        padding: 0 20px;
        display: flex;
        align-items: center;
        justify-content: space-between;
    }

    .logo img {
        height: 50px;
        vertical-align: middle;
    }

    .navbar {
        display: flex;
        align-items: center;
    }

    .nav-links {
        display: flex;
        gap: 25px;
        list-style: none;
        margin: 0;
        padding: 0;
    }

    .nav-links li a {
        color: white;
        text-decoration: none;
        font-weight: 600;
        font-size: 16px;
        transition: color 0.3s ease;
    }

    .nav-links li a:hover {
        color: #07f251ff;
    }

    .toggle-button {
        display: none;
        font-size: 28px;
        color: white;
        cursor: pointer;
        margin-left: 20px;
    }

    @media (max-width: 768px) {
        .nav-links {
            display: none;
            flex-direction: column;
            background-color: #003366;
            position: absolute;
            top: 70px;
            right: 20px;
            width: 200px;
            padding: 15px;
            border-radius: 8px;
            box-shadow: 0 4px 8px rgba(0,0,0,0.2);
        }

        .nav-links.show {
            display: flex;
        }

        .toggle-button {
            display: block;
        }
    }




</style>

<!-- Mobile Menu Script -->
<script>
    function toggleMenu() {
        const navLinks = document.querySelector('.nav-links');
        navLinks.classList.toggle('show');
    }
</script>
