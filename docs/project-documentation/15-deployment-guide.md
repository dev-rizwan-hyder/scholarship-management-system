# Part 15: Deployment and Configuration

## System Requirements

### PHP Requirements
- **PHP Version:** 8.2 or higher
- **Extensions Required:**
  - `php-mbstring` (string handling)
  - `php-json` (JSON parsing)
  - `php-pdo` (database)
  - `php-pdo_mysql` (MySQL driver)
  - `php-pdo_sqlite` (SQLite driver)
  - `php-bcmath` (Bcrypt hashing)
  - `php-ctype` (character handling)
  - `php-fileinfo` (file type detection)
  - `php-openssl` (encryption)
  - `php-tokenizer` (Laravel internals)
  - `php-xml` (XML parsing)

### Database Requirements
- **MySQL:** 8.0 or higher
- **Alternative:** PostgreSQL 10+, SQLite 3
- **Storage:** Minimum 1GB for initial setup
- **Backups:** Encrypted daily backups

### Server Requirements
- **CPU:** 2+ cores recommended
- **RAM:** 2GB minimum, 4GB recommended
- **Disk:** 10GB free (data + files)
- **Network:** Stable internet for email delivery
- **SSL/TLS:** Valid HTTPS certificate required

---

## Laravel Version and Key Dependencies

**Laravel Framework:** 12.0  
**PHP:** 8.2+

**Core Dependencies:**
```json
{
  "laravel/framework": "^12.0",
  "laravel/sanctum": "^4.5",
  "laravel/tinker": "^2.10.1"
}
```

**Development Dependencies:**
```json
{
  "fakerphp/faker": "^1.23",
  "laravel/pail": "^1.2.2",
  "laravel/pint": "^1.24",
  "laravel/sail": "^1.41",
  "mockery/mockery": "^1.6",
  "phpunit/phpunit": "^11.5.50"
}
```

---

## Environment Configuration (.env)

### Critical Variables

**Application:**
```
APP_NAME="Scholarship Management System"
APP_ENV=production                    # production, local, testing
APP_KEY=base64:xxxxxxxxxxxx          # Generated with php artisan key:generate
APP_DEBUG=false                       # NEVER true in production
APP_URL=https://scholarships.example.com
APP_LOCALE=en
APP_TIMEZONE=UTC
```

**Database:**
```
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=scholarship_db
DB_USERNAME=scholarship_user
DB_PASSWORD=strong_password_here
```

**Session & Cache:**
```
SESSION_DRIVER=database
SESSION_LIFETIME=120
SESSION_SECURE_COOKIES=true          # HTTPS only
SESSION_HTTP_ONLY=true               # No JavaScript access
CACHE_STORE=database
```

**Queue & Jobs:**
```
QUEUE_CONNECTION=database
```

**Mail Configuration:**
```
MAIL_MAILER=smtp
MAIL_HOST=smtp.mailtrap.io           # Your SMTP server
MAIL_PORT=587                        # 587 for TLS, 465 for SSL
MAIL_USERNAME=your_username
MAIL_PASSWORD=your_password
MAIL_ENCRYPTION=tls                  # or ssl
MAIL_FROM_ADDRESS=noreply@scholarships.example.com
MAIL_FROM_NAME="Scholarship System"
```

**Security:**
```
BCRYPT_ROUNDS=12                     # Password hashing strength
```

---

## Installation Steps

### 1. Server Preparation

```bash
# Update system
sudo apt update && sudo apt upgrade -y

# Install PHP and extensions
sudo apt install php8.2 php8.2-{mbstring,json,pdo,mysql,bcmath,ctype,fileinfo,openssl,tokenizer,xml} -y

# Install Composer
curl -sS https://getcomposer.org/installer | php
sudo mv composer.phar /usr/local/bin/composer
chmod +x /usr/local/bin/composer

# Install Node.js (for frontend build)
curl -fsSL https://deb.nodesource.com/setup_18.x | sudo -E bash -
sudo apt install nodejs -y

# Install MySQL
sudo apt install mysql-server -y
```

### 2. Database Setup

```bash
# Log in to MySQL
mysql -u root -p

# Create database and user
CREATE DATABASE scholarship_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'scholarship_user'@'localhost' IDENTIFIED BY 'strong_password';
GRANT ALL PRIVILEGES ON scholarship_db.* TO 'scholarship_user'@'localhost';
FLUSH PRIVILEGES;
EXIT;
```

### 3. Application Setup

```bash
# Clone repository
git clone https://github.com/your-org/scholarship-laravel.git
cd scholarship-laravel

# Install PHP dependencies
composer install --optimize-autoloader --no-dev

# Copy environment file
cp .env.example .env

# Generate application key
php artisan key:generate

# Update .env with database and mail configuration

# Run migrations
php artisan migrate --force

# Create symbolic link for storage
php artisan storage:link

# Install frontend dependencies
npm install
npm run build

# Set permissions
sudo chown -R www-data:www-data /path/to/scholarship-laravel
sudo chmod -R 775 storage bootstrap/cache
```

### 4. Web Server Configuration

**Nginx Configuration:**
```nginx
server {
    listen 443 ssl http2;
    server_name scholarships.example.com;
    
    ssl_certificate /etc/ssl/certs/certificate.crt;
    ssl_certificate_key /etc/ssl/private/key.key;
    
    root /var/www/scholarship-laravel/public;
    index index.php;
    
    client_max_body_size 5M;
    
    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }
    
    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php8.2-fpm.sock;
        fastcgi_index index.php;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
    }
    
    location ~ /\. {
        deny all;
    }
}

# HTTP to HTTPS redirect
server {
    listen 80;
    server_name scholarships.example.com;
    return 301 https://$server_name$request_uri;
}
```

**Apache Configuration (.htaccess):**
```apache
<IfModule mod_rewrite.c>
    RewriteEngine On
    RewriteBase /
    
    # Remove trailing slashes
    RewriteRule ^(.+?)/+$ /$1 [R,L]
    
    # Remove index.php
    RewriteCond %{REQUEST_FILENAME} !-f
    RewriteCond %{REQUEST_FILENAME} !-d
    RewriteRule ^ index.php [L]
</IfModule>
```

### 5. Queue Worker Setup

**Systemd Service (`/etc/systemd/system/scholarship-queue.service`):**
```ini
[Unit]
Description=Scholarship Queue Worker
After=network.target

[Service]
Type=simple
User=www-data
WorkingDirectory=/var/www/scholarship-laravel
ExecStart=/usr/bin/php artisan queue:listen --tries=3 --timeout=60
Restart=always

[Install]
WantedBy=multi-user.target
```

**Start Service:**
```bash
sudo systemctl daemon-reload
sudo systemctl enable scholarship-queue
sudo systemctl start scholarship-queue
```

### 6. Logging and Monitoring

**Log Rotation (`/etc/logrotate.d/scholarship`):**
```
/var/www/scholarship-laravel/storage/logs/*.log {
    daily
    rotate 14
    compress
    delaycompress
    notifempty
    missingok
    postrotate
        systemctl reload php-fpm
    endscript
}
```

**Monitor Logs:**
```bash
# Real-time logs
tail -f storage/logs/laravel.log

# Using pail
php artisan pail
```

---

## Post-Deployment Verification Checklist

- [ ] Database migrations completed successfully
- [ ] Application key generated and in .env
- [ ] Database credentials correct
- [ ] SMTP configuration tested (send test email)
- [ ] File permissions set correctly (storage/ writable)
- [ ] HTTPS/SSL certificate installed and valid
- [ ] APP_DEBUG=false in production
- [ ] Queue worker running and processing jobs
- [ ] Cron job set up (if using schedule:run)
- [ ] Backups configured and tested
- [ ] Error logging and monitoring active
- [ ] Rate limiting configured
- [ ] Admin user created and tested
- [ ] Welcome email sends successfully

---

## Maintenance and Operations

### Regular Maintenance

**Daily:**
- Monitor error logs
- Check queue for failures
- Verify backups completed

**Weekly:**
- Review security logs
- Check database size
- Test backup restoration

**Monthly:**
- Update PHP packages
- Update Laravel dependencies
- Security audit
- Performance review

**Quarterly:**
- Full security assessment
- Database optimization
- Disaster recovery drill

### Backup Strategy

**Backup What:**
1. Database (full backup)
2. /storage directory (uploaded files)
3. .env file (keep secure, encrypted)
4. Source code (git repository)

**Backup When:**
- Daily full backup
- Hourly incremental (optional)
- After major changes

**Backup Where:**
- Off-site cloud storage (AWS S3, GCS)
- Encrypted local storage
- Tape archive (for long-term)

**Restore Process:**
```bash
# Restore database
mysql scholarship_db < backup.sql

# Restore files
aws s3 sync s3://backups/files storage/app/documents

# Verify application
php artisan migrate:status
```

---

## Scaling Considerations

**When You Need to Scale:**

1. **Database Optimization:**
   - Add indexes on frequently queried columns
   - Archive old data (completed scholarships)
   - Consider read replicas for reports

2. **Caching:**
   - Use Redis for cache (not database)
   - Cache scholarship listings
   - Cache merit calculations

3. **Load Balancing:**
   - Multiple application servers
   - Session stored in Redis (not database)
   - Sticky sessions for specific features

4. **Queue Scaling:**
   - Multiple queue workers
   - Priority queues (high priority emails)
   - Consider AWS SQS for large scale

---

## Security Hardening

**Network:**
- Configure firewall (allow only 80, 443, 22)
- SSH key-based authentication only
- Fail2ban for brute force protection

**Application:**
- Weekly security updates
- SSL/TLS latest version
- HSTS header enabled
- CSP headers configured

**Database:**
- Encrypted connections
- Strong passwords (20+ characters)
- Limited user privileges
- Backup encryption

---

## Troubleshooting

**Queue Jobs Not Processing:**
```bash
# Check queue worker status
systemctl status scholarship-queue

# Check failed jobs
php artisan queue:failed

# Retry failed jobs
php artisan queue:retry all
```

**Emails Not Sending:**
```bash
# Check mail configuration
php artisan tinker
> config('mail')

# Test email
> Mail::raw('Test', fn($msg) => $msg->to('test@example.com'))

# Check logs
tail -f storage/logs/laravel.log | grep -i mail
```

**High Database Load:**
```bash
# Check slow queries
mysql> SET GLOBAL slow_query_log=1;

# Analyze queries
php artisan optimize:queries

# Add indexes
php artisan tinker
> DB::statement('CREATE INDEX idx_name ON table(column)');
```

---

**Next Section:** [16-final-system-summary.md](16-final-system-summary.md)
