# Market Vendor Management System - Installation Guide

## Overview
The Market Vendor Management System is a PHP/MySQL web application designed to digitize vendor registration, stall allocation, payment tracking, and reporting for markets in Kigali, Rwanda.

## System Requirements

### Software Requirements
- **XAMPP** (or any AMP stack: Apache, MySQL, PHP)
  - Apache 2.4+
  - PHP 7.4+ (PHP 8.0+ recommended)
  - MySQL 5.7+ or MariaDB 10.3+
- **Web Browser**: Chrome, Firefox, Edge (latest versions)
- **Operating System**: Windows, Linux, or macOS

### PHP Extensions Required
- PDO
- PDO_MySQL
- mbstring
- json
- session

## Installation Steps

### Step 1: Install XAMPP
1. Download XAMPP from [apachefriends.org](https://www.apachefriends.org/)
2. Install XAMPP with default settings
3. Start Apache and MySQL services from XAMPP Control Panel

### Step 2: Project Setup
1. Navigate to the XAMPP `htdocs` directory:
   - **Windows**: `C:\xampp\htdocs\`
   - **Linux**: `/opt/lampp/htdocs/`
   - **macOS**: `/Applications/XAMPP/htdocs/`

2. Copy the entire `market-management-system` folder into `htdocs`:
   ```
   C:\xampp\htdocs\market-management-system\
   ```

### Step 3: Database Setup
1. Open phpMyAdmin: `http://localhost/phpmyadmin`
2. Click on the "Import" tab
3. Click "Choose File" and select `database/schema.sql`
4. Click "Go" to execute the schema
5. Repeat the process with `database/seed.sql` to import sample data

Alternatively, use the MySQL command line:
```sql
mysql -u root -p < database/schema.sql
mysql -u root -p < database/seed.sql
```

### Step 4: Configuration
1. Open `config/database.php`
2. Verify/modify database credentials if needed:
   ```php
   define('DB_HOST', 'localhost');
   define('DB_NAME', 'market_db');
   define('DB_USER', 'root');
   define('DB_PASS', '');
   ```

3. If Apache's `mod_rewrite` is not enabled, ensure `.htaccess` files work:
   - Open `httpd.conf` and uncomment: `LoadModule rewrite_module modules/mod_rewrite.so`
   - Set: `AllowOverride All` for the htdocs directory

### Step 5: Access the Application
1. Open your web browser
2. Navigate to: `http://localhost/market-management-system/auth/login.php`
3. Login with default credentials:

   | Username | Password | Role |
   |----------|----------|------|
   | `admin` | `admin123` | Administrator |
   | `officer1` | `officer123` | Officer |

### Step 6: Verify Installation
- Dashboard loads with statistics
- Vendor list displays sample data
- Charts render correctly
- Navigation works
- Reports export to Excel/CSV

## Troubleshooting

### "Database connection failed"
- Ensure MySQL is running in XAMPP
- Verify database credentials in `config/database.php`
- Run schema.sql first to create the database

### Blank page / 500 error
- Check PHP error logs: `C:\xampp\php\logs\php_error_log`
- Ensure all PHP extensions are enabled
- Check file permissions

### "403 Forbidden" on directories
- Ensure `.htaccess` is configured correctly
- Check Apache configuration for `AllowOverride`

### Chart.js not displaying
- Ensure internet access for CDN resources
- Or download Chart.js locally and update the link in `includes/header.php`

## Default Directory Structure
```
market-management-system/
├── config/           # Database and app configuration
├── assets/           # CSS, JavaScript, images
├── includes/         # Header, footer, sidebar, functions
├── auth/             # Login and logout
├── vendors/          # Vendor management CRUD
├── stalls/           # Stall management CRUD
├── allocations/      # Allocation management
├── payments/         # Payment management
├── users/            # User management (Admin only)
├── reports/          # Reports and exports
├── notifications/    # AJAX notification endpoints
├── database/         # SQL schema and seed data
└── documentation/    # System documentation
```

## Security Notes
- Default passwords should be changed immediately after first login
- The system uses `password_hash()` with bcrypt for password storage
- SQL injection is prevented via PDO prepared statements
- Role-based access control restricts admin functions
- Session timeout is set to 1 hour inactivity
- Sensitive directories are protected via `.htaccess`

## Support
For issues or questions, contact the system administrator.
