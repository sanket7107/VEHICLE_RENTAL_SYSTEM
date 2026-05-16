<?php include 'headerin.php'; ?>

<div class="social-page-container">
    <div class="social-page-content">
        <div class="social-icon-large">
            <img src="img/gmail.png" alt="Contact" style="width: 100px; height: 100px;">
        </div>
        <h1>Get In Touch With Us</h1>
        <p>We're here to help you 24/7:</p>
        <ul class="social-benefits">
            <li>Email support at support@zhoomigo.com</li>
            <li>Phone: +91 7770042101</li>
            <li>Live chat assistance available</li>
            <li>Quick response time to inquiries</li>
            <li>Professional and friendly support team</li>
        </ul>
        <a href="contact.php" class="social-btn">Send Us A Message</a>
        
    </div>
</div>

<style>
    .social-page-container {
        display: flex;
        justify-content: center;
        align-items: center;
        min-height: 70vh;
        background: linear-gradient(135deg, #00AFF0 0%, #0078D4 100%);
        padding: 25px;
    }
    
    .social-page-content {
        background: white;
        padding: 50px;
        border-radius: 10px;
        text-align: center;
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
        max-width: 600px;
        width: 100%;
    }
    
    .social-icon-large {
        margin-bottom: 30px;
    }
    
    .social-page-content h1 {
        color: #333;
        margin-bottom: 20px;
        font-size: 2.5em;
    }
    
    .social-page-content p {
        color: #666;
        font-size: 1.1em;
        margin-bottom: 25px;
    }
    
    .social-benefits {
        list-style: none;
        padding: 0;
        margin: 30px 0;
        text-align: left;
    }
    
    .social-benefits li {
        padding: 10px 0;
        border-bottom: 1px solid #eee;
        color: #555;
    }
    
    .social-benefits li:before {
        content: "✓ ";
        color: #0078D4;
        font-weight: bold;
        margin-right: 10px;
    }
    
    .social-btn {
        display: inline-block;
        background: #0078D4;
        color: white;
        padding: 12px 30px;
        margin-top: 25px;
        margin-right: 10px;
        border-radius: 5px;
        text-decoration: none;
        font-size: 1.1em;
        transition: background 0.3s;
    }
    
    .social-btn:hover {
        background: #005a9e;
    }
    
    /* Renamed to avoid header conflict */
    .social-back-btn {
        display: inline-block;
        background: #999;
        color: white;
        padding: 12px 30px;
        margin-top: 25px;
        border-radius: 5px;
        text-decoration: none;
        font-size: 1.1em;
        transition: background 0.3s;
    }
    
    .social-back-btn:hover {
        background: #777;
    }
</style>

<?php include 'footerin.php'; ?>
