# VEHICLE_RENTAL_SYSTEM - Setup & Deployment Guide

A comprehensive guide for setting up and deploying the Car Rental System.

## 📋 Table of Contents
1. [Local Development Setup](#local-development-setup)
2. [Production Deployment](#production-deployment)
3. [Docker Deployment](#docker-deployment)
4. [Troubleshooting](#troubleshooting)
5. [Security Checklist](#security-checklist)

---

## Local Development Setup

### Prerequisites
- **PHP**: 7.4 or higher
- **MySQL**: 5.7 or higher
- **Python**: 3.8 or higher
- **Apache**: with mod_rewrite enabled
- **Git**: for version control

### Step 1: Clone Repository

```bash
git clone https://github.com/sanket7107/VEHICLE_RENTAL_SYSTEM.git
cd VEHICLE_RENTAL_SYSTEM
```

### Step 2: Database Setup

#### Create Database
```sql
CREATE DATABASE vehicle_rental_system CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

#### Import Schema
```bash
mysql -u root -p vehicle_rental_system < database/database_complete.sql
```

#### Verify Installation
```sql
USE vehicle_rental_system;
SHOW TABLES;  -- Should list 20+ tables
```

### Step 3: PHP Configuration

```bash
# Copy config file
cp includes/config_example.php includes/config.php
```

Edit `includes/config.php`:
```php
<?php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASSWORD', 'your_password');
define('DB_NAME', 'vehicle_rental_system');
define('DB_PORT', 3306);

// Optional: Set application timezone
date_default_timezone_set('UTC');

// Optional: Logging
define('LOG_FILE', '/path/to/logs/app.log');
?>
```

### Step 4: Directory Permissions

```bash
# Create required directories
mkdir -p uploads/{user_photos,user_documents,provider_documents,driver_documents}
mkdir -p logs
mkdir -p temp

# Set permissions (Linux/Mac)
chmod 755 uploads
chmod 755 uploads/*
chmod 755 logs
chmod 755 temp

# Windows: Use ICACLS or GUI to set permissions
```

### Step 5: Python ML Service Setup

```bash
cd fraud_detection_ml

# Create virtual environment
python -m venv venv

# Activate environment
# Windows:
venv\Scripts\activate
# Linux/Mac:
source venv/bin/activate

# Install dependencies
pip install -r requirements.txt

# Configure environment
cp .env.example .env
```

Edit `fraud_detection_ml/.env`:
```env
FLASK_ENV=development
DEBUG=True
DB_HOST=localhost
DB_USER=root
DB_PASSWORD=your_password
DB_NAME=vehicle_rental_system
DB_PORT=3306
LOG_LEVEL=DEBUG
FLASK_PORT=5001
```

### Step 6: Start Services

**Terminal 1 - Start Apache & MySQL:**
```bash
# Windows (XAMPP):
# Start XAMPP Control Panel

# Linux:
sudo systemctl start apache2
sudo systemctl start mysql

# macOS:
brew services start apache2
brew services start mysql
```

**Terminal 2 - Start Python ML Service:**
```bash
cd fraud_detection_ml
source venv/bin/activate  # or venv\Scripts\activate on Windows
python app.py
```

### Step 7: Verify Installation

1. **Check web access:**
   - Open http://localhost/VEHICLE_RENTAL_SYSTEM
   - Should display home page

2. **Check ML service:**
   - Open http://localhost:5001/api/health
   - Should return: `{"status": "healthy", "service": "fraud_detection_ml"}`

3. **Test admin login:**
   - Go to http://localhost/VEHICLE_RENTAL_SYSTEM/Adminlogin.php
   - Username: `admin`
   - Password: `admin123`
   - ⚠️ Change immediately after first login!

---

## Production Deployment

### Prerequisites
- Domain name
- SSL/TLS certificate
- Production server with 2GB+ RAM
- 20GB+ disk space
- Dedicated MySQL database

### Step 1: Server Preparation

```bash
# Update system
sudo apt-get update
sudo apt-get upgrade -y

# Install required packages
sudo apt-get install -y apache2 mysql-server php-fpm php-mysql php-gd php-curl php-json php-mbstring python3 python3-pip python3-venv

# Enable Apache modules
sudo a2enmod rewrite
sudo a2enmod proxy
sudo a2enmod proxy_http
sudo systemctl restart apache2
```

### Step 2: Clone & Setup Application

```bash
# Create application directory
sudo mkdir -p /var/www/car-rental-system
cd /var/www/car-rental-system

# Clone repository
sudo git clone https://github.com/sanket7107/VEHICLE_RENTAL_SYSTEM.git .

# Set permissions
sudo chown -R www-data:www-data /var/www/car-rental-system
sudo chmod -R 755 /var/www/car-rental-system
sudo chmod -R 775 /var/www/car-rental-system/uploads
sudo chmod -R 775 /var/www/car-rental-system/logs
```

### Step 3: Configure Virtual Host

Create `/etc/apache2/sites-available/VEHICLE_RENTAL_SYSTEM.conf`:

```apache
<VirtualHost *:80>
    ServerName yourdomain.com
    ServerAlias www.yourdomain.com
    ServerAdmin admin@yourdomain.com
    
    DocumentRoot /var/www/car-rental-system
    
    <Directory /var/www/car-rental-system>
        Options Indexes FollowSymLinks
        AllowOverride All
        Require all granted
    </Directory>
    
    # Proxy to Python ML service
    ProxyPreserveHost On
    ProxyPass /api/fraud http://localhost:5001/api/fraud
    ProxyPassReverse /api/fraud http://localhost:5001/api/fraud
    
    # Logs
    ErrorLog ${APACHE_LOG_DIR}/car-rental-error.log
    CustomLog ${APACHE_LOG_DIR}/car-rental-access.log combined
</VirtualHost>
```

Enable the virtual host:
```bash
sudo a2ensite car-rental-system.conf
sudo apache2ctl configtest  # Should return "Syntax OK"
sudo systemctl restart apache2
```

### Step 4: SSL/TLS Certificate

Using Let's Encrypt with Certbot:

```bash
sudo apt-get install certbot python3-certbot-apache
sudo certbot --apache -d yourdomain.com -d www.yourdomain.com
sudo systemctl restart apache2
```

### Step 5: Database Setup

```bash
# Create database
mysql -u root -p

CREATE DATABASE vehicle_rental_system CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'rental_user'@'localhost' IDENTIFIED BY 'strong_password_here';
GRANT ALL PRIVILEGES ON vehicle_rental_system.* TO 'rental_user'@'localhost';
FLUSH PRIVILEGES;
EXIT;

# Import schema
mysql -u rental_user -p vehicle_rental_system < database/database_complete.sql
```

### Step 6: Configure Production Environment

Edit `includes/config.php`:
```php
<?php
define('DB_HOST', 'localhost');
define('DB_USER', 'rental_user');
define('DB_PASSWORD', 'strong_password_here');
define('DB_NAME', 'vehicle_rental_system');

// Production settings
define('DEBUG', false);
define('ENVIRONMENT', 'production');
define('SECURE_COOKIES', true);
define('SESSION_TIMEOUT', 3600);

// Logging
define('LOG_FILE', '/var/log/car-rental/app.log');
define('LOG_LEVEL', 'WARNING');

// Security
define('ENABLE_HTTPS', true);
define('ENABLE_CORS', false);
?>
```

### Step 7: Setup Python ML Service (Systemd)

Create `/etc/systemd/system/car-rental-ml.service`:

```ini
[Unit]
Description=Car Rental System ML Service
After=network.target

[Service]
Type=simple
User=www-data
WorkingDirectory=/var/www/car-rental-system/fraud_detection_ml
ExecStart=/var/www/car-rental-system/fraud_detection_ml/venv/bin/python app.py
Restart=always
RestartSec=10

[Install]
WantedBy=multi-user.target
```

Enable and start:
```bash
sudo systemctl daemon-reload
sudo systemctl enable car-rental-ml.service
sudo systemctl start car-rental-ml.service
sudo systemctl status car-rental-ml.service
```

### Step 8: Configure Firewall

```bash
sudo ufw allow 22/tcp
sudo ufw allow 80/tcp
sudo ufw allow 443/tcp
sudo ufw allow 5001/tcp  # ML service (internal only)
sudo ufw enable
```

### Step 9: Backup Strategy

```bash
# Daily database backup
cat > /etc/cron.daily/car-rental-backup << 'EOF'
#!/bin/bash
BACKUP_DIR="/var/backups/car-rental"
TIMESTAMP=$(date +%Y%m%d_%H%M%S)
mkdir -p $BACKUP_DIR

mysqldump -u rental_user -p'strong_password_here' vehicle_rental_system | gzip > $BACKUP_DIR/db_$TIMESTAMP.sql.gz

# Keep only last 30 days
find $BACKUP_DIR -name "db_*.sql.gz" -mtime +30 -delete
EOF

chmod +x /etc/cron.daily/car-rental-backup
```

### Step 10: Monitoring & Logs

```bash
# View logs
sudo tail -f /var/log/apache2/car-rental-error.log
sudo tail -f /var/log/apache2/car-rental-access.log

# Monitor services
sudo systemctl status apache2
sudo systemctl status mysql
sudo systemctl status car-rental-ml.service
```

---

## Docker Deployment

### Prerequisites
- Docker installed
- Docker Compose installed

### Step 1: Create Dockerfile

```dockerfile
FROM php:7.4-apache

# Install required extensions
RUN docker-php-ext-install mysqli pdo pdo_mysql

# Enable mod_rewrite
RUN a2enmod rewrite

# Copy application
COPY . /var/www/html

# Set permissions
RUN chown -R www-data:www-data /var/www/html

EXPOSE 80
```

### Step 2: Create docker-compose.yml

```yaml
version: '3.8'

services:
  web:
    build: .
    ports:
      - "80:80"
    volumes:
      - ./uploads:/var/www/html/uploads
      - ./logs:/var/www/html/logs
    environment:
      DB_HOST: mysql
      DB_USER: rental_user
      DB_PASSWORD: strong_password
      DB_NAME: vehicle_rental_system
    depends_on:
      - mysql
    networks:
      - car-rental

  mysql:
    image: mysql:5.7
    environment:
      MYSQL_ROOT_PASSWORD: root_password
      MYSQL_DATABASE: vehicle_rental_system
      MYSQL_USER: rental_user
      MYSQL_PASSWORD: strong_password
    volumes:
      - mysql_data:/var/lib/mysql
      - ./database:/docker-entrypoint-initdb.d
    networks:
      - car-rental

  ml-service:
    build: ./fraud_detection_ml
    ports:
      - "5001:5001"
    environment:
      DB_HOST: mysql
      DB_USER: rental_user
      DB_PASSWORD: strong_password
      DB_NAME: vehicle_rental_system
    depends_on:
      - mysql
    networks:
      - car-rental

volumes:
  mysql_data:

networks:
  car-rental:
    driver: bridge
```

### Step 3: Deploy with Docker

```bash
# Build and run
docker-compose up -d

# Check status
docker-compose ps

# View logs
docker-compose logs -f

# Stop services
docker-compose down
```

---

## Troubleshooting

### Common Issues & Solutions

#### 1. Database Connection Error
```
Error: Connection refused (port 3306)
```

**Solution:**
```bash
# Check MySQL is running
sudo systemctl status mysql

# Verify credentials
mysql -u root -p

# Check port
sudo netstat -tlnp | grep mysql
```

#### 2. PHP Extensions Missing
```
Error: Call to undefined function mysqli_connect()
```

**Solution:**
```bash
# Check extensions
php -m | grep mysqli

# Install missing extensions
sudo apt-get install php-mysql
sudo systemctl restart apache2
```

#### 3. File Upload Issues
```
Error: Cannot write to uploads directory
```

**Solution:**
```bash
# Fix permissions
sudo chown -R www-data:www-data uploads/
sudo chmod -R 775 uploads/
```

#### 4. ML Service Not Responding
```
Error: Connection refused (port 5001)
```

**Solution:**
```bash
# Check service status
sudo systemctl status car-rental-ml.service

# View logs
sudo journalctl -u car-rental-ml.service -n 50

# Restart service
sudo systemctl restart car-rental-ml.service
```

#### 5. SSL Certificate Issues
```
Error: SSL certificate problem
```

**Solution:**
```bash
# Renew certificate
sudo certbot renew --dry-run
sudo certbot renew

# Restart Apache
sudo systemctl restart apache2
```

---

## Security Checklist

### Pre-Launch Security
- [ ] Change admin default password
- [ ] Enable HTTPS/SSL
- [ ] Configure firewall
- [ ] Set secure file permissions
- [ ] Enable error logging (not display)
- [ ] Disable debug mode in production
- [ ] Update all dependencies
- [ ] Configure secure headers
- [ ] Setup regular backups
- [ ] Configure database backups
- [ ] Enable two-factor authentication
- [ ] Review database access controls
- [ ] Test SQL injection prevention
- [ ] Test XSS prevention
- [ ] Configure CORS properly
- [ ] Setup rate limiting
- [ ] Enable CSRF protection
- [ ] Review API security
- [ ] Setup monitoring
- [ ] Configure alerts

### Ongoing Security
- [ ] Monitor error logs daily
- [ ] Review access logs weekly
- [ ] Update dependencies monthly
- [ ] Audit database permissions
- [ ] Review user access
- [ ] Test backup restoration
- [ ] Update SSL certificate before expiry
- [ ] Monitor suspicious activities
- [ ] Review fraud detection alerts
- [ ] Update security policies

---

## Performance Optimization

### Database Optimization
```sql
-- Add indexes for faster queries
CREATE INDEX idx_user_email ON users(email);
CREATE INDEX idx_booking_user ON bookings(user_id);
CREATE INDEX idx_booking_date ON bookings(start_date, end_date);
```

### Caching
```php
// Enable PHP caching
header('Cache-Control: max-age=3600, public');
header('Expires: ' . gmdate('D, d M Y H:i:s', time() + 3600) . ' GMT');
```

### PHP-FPM Configuration
Edit `/etc/php/7.4/fpm/php.ini`:
```ini
max_execution_time = 30
memory_limit = 256M
upload_max_filesize = 100M
post_max_size = 100M
```

---

## Monitoring & Logging

### Setup ELK Stack (Optional)
```bash
# Install Elasticsearch, Logstash, Kibana for centralized logging
docker pull docker.elastic.co/elasticsearch/elasticsearch:7.17.0
docker pull docker.elastic.co/kibana/kibana:7.17.0
```

### Application Logging
Logs are stored in:
- `/var/log/apache2/car-rental-error.log` - PHP/Apache errors
- `/var/log/apache2/car-rental-access.log` - Request logs
- `/var/log/car-rental/app.log` - Application logs

---

## Upgrade Guide

From previous versions:

```bash
# Backup current installation
sudo cp -r /var/www/car-rental-system /var/www/car-rental-system.backup

# Pull latest version
cd /var/www/car-rental-system
sudo git fetch origin
sudo git checkout main

# Update database schema
mysql -u rental_user -p vehicle_rental_system < database/migrations/latest.sql

# Restart services
sudo systemctl restart apache2
sudo systemctl restart car-rental-ml.service
```

---

## Support & Resources

- **Documentation**: https://github.com/sanket7107/VEHICLE_RENTAL_SYSTEM/wiki
- **Issues**: https://github.com/sanket7107/VEHICLE_RENTAL_SYSTEM/issues
- **Discussions**: https://github.com/sanket7107/VEHICLE_RENTAL_SYSTEM/discussions
- **Email**: support@carrentalsystem.com

---

Last Updated: May 10, 2026
