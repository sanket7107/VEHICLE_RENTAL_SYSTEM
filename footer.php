<!-- Footer Section -->
<footer class="main-footer">
    <div class="footer-container">
        <div class="footer-section about">
            <h3>About ZHOOMiGO</h3>
            <p>
                ZHOOMiGO is your trusted partner for renting cars, bikes, trucks, and more — 
                offering affordable and premium rides for every need.
            </p>
        </div>

        <div class="footer-section links">
            <h3>Quick Links</h3>
            <ul>
                
                <li><a href="about.php">About Us</a></li>
                <li><a href="contact.php">Contact</a></li>
                
            </ul>
        </div>

        <div class="footer-section vehicles">
            <h3>Our Vehicles</h3>
            <ul>
                <li><a>Cars</a></li>
                <li><a>Bikes</a></li>
                <li><a>Trucks</a></li>
                <li><a>Boats</a></li>
            </ul>
        </div>

        <div class="footer-section contact">
            <h3>Contact Info</h3>
            <p>Email: support@zhoomigo.com</p>
            <p>Phone: +91 7770042101</p>
            <div class="social-links">
                <a href="facebook.php"><img src="img/faceboo.png" alt="Facebook"></a>
                <a href="twitter.php"><img src="img/twitte.png" alt="Twitter"></a>
                <a href="instagram.php"><img src="img/instagra.png" alt="instagram"></a>
                <a href="contact-gmail.php"><img src="img/gmai.png" alt="Gmail"></a>
            </div>
        </div>
    </div>

    <div class="footer-bottom">
        <p>© <?php echo date("Y"); ?> ZHOOMiGO | All Rights Reserved.</p>
    </div>
</footer>

<!-- Footer Styles -->
<style>
.main-footer {
    background-color: #003366;
    color: #fff;
    padding: 50px 0 20px;
    margin-top: 50px;
    box-shadow: 0 -3px 10px rgba(0,0,0,0.2);
}

.footer-container {
    max-width: 1200px;
    margin: auto;
    display: flex;
    flex-wrap: wrap;
    justify-content: space-between;
    gap: 40px;
    padding: 0 20px;
}

.footer-section {
    flex: 1 1 250px;
}

.footer-section h3 {
    border-left: 4px solid #07f251;
    padding-left: 10px;
    font-size: 20px;
    margin-bottom: 15px;
}

.footer-section p {
    font-size: 15px;
    line-height: 1.6;
    color: #e0e6ef;
}

.footer-section ul {
    list-style: none;
    padding: 0;
}

.footer-section ul li {
    margin: 8px 0;
}

.footer-section ul li a {
    text-decoration: none;
    color: #e0e6ef;
    transition: 0.3s;
}

.footer-section ul li a:hover {
    color: #07f251;
}

.social-links {
    margin-top: 10px;
}

.social-links a {
    display: inline-block;
    margin-right: 10px;
    transition: transform 0.3s;
}

.social-links img {
    width: 40px;
    height: 40px;
    filter: brightness(0) invert(1);
}

.social-links a:hover {
    transform: scale(1.1);
}

.footer-bottom {
    text-align: center;
    border-top: 1px solid rgba(255,255,255,0.2);
    margin-top: 30px;
    padding-top: 15px;
    font-size: 14px;
    color: #cfd8e3;
}

@media (max-width: 768px) {
    .footer-container {
        flex-direction: column;
        align-items: center;
        text-align: center;
    }

    .footer-section h3 {
        border: none;
        padding: 0;
    }
}
</style>
