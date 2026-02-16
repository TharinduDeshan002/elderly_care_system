# Elderly Care System - Installation Guide

## System Requirements

### Minimum Requirements
- **Operating System**: Windows 10/11, macOS 10.14+, or Linux
- **RAM**: 4GB minimum, 8GB recommended
- **Storage**: 2GB free space
- **Internet**: Required for downloading dependencies

### Software Requirements
- **XAMPP**: Version 7.4.0 or higher
- **PHP**: Version 7.4 or higher (included with XAMPP)
- **MySQL**: Version 5.7 or higher (included with XAMPP)
- **Web Browser**: Chrome, Firefox, Safari, or Edge (latest versions)

## Step-by-Step Installation

### Step 1: Download and Install XAMPP

1. **Download XAMPP**:
   - Go to https://www.apachefriends.org/download.html
   - Download XAMPP for your operating system
   - Choose the version with PHP 7.4+ and MySQL 5.7+

2. **Install XAMPP**:
   - **Windows**: Run the installer as Administrator
   - **macOS**: Drag XAMPP to Applications folder
   - **Linux**: Extract and follow installation instructions

3. **Start XAMPP Services**:
   - Open XAMPP Control Panel
   - Start **Apache** service
   - Start **MySQL** service
   - Verify both services show "Running" status

### Step 2: Download Project Files

1. **Create Project Directory**:
   ```
   Windows: C:\xampp\htdocs\Dias\
   macOS: /Applications/XAMPP/htdocs/Dias/
   Linux: /opt/lampp/htdocs/Dias/
   ```

2. **Copy All Project Files**:
   - Copy all files from the project to the Dias directory
   - Ensure the following structure:
   ```
   Dias/
   ├── config/
   ├── includes/
   ├── logs/
   ├── database_schema.sql
   ├── index.php
   ├── login.php
   └── ... (all other files)
   ```

### Step 3: Database Setup

1. **Open phpMyAdmin**:
   - Go to http://localhost/phpmyadmin
   - If you get an error, ensure MySQL is running in XAMPP

2. **Create Database**:
   - Click "New" in the left sidebar
   - Enter database name: `elderly_care_system`
   - Click "Create"

3. **Import Database Schema**:
   - Select the `elderly_care_system` database
   - Click "Import" tab
   - Click "Choose File" and select `database_schema.sql`
   - Click "Go" to import
   - **Expected**: Success message with imported tables

4. **Verify Database Setup**:
   - Check that the following tables exist:
     - users
     - elderly_profiles
     - medications
     - medication_logs
     - vital_signs
     - tasks
     - alerts
     - messages
     - emergency_contacts

### Step 4: Configure Database Connection

1. **Open Database Config**:
   - Navigate to `config/database.php`
   - Verify the following settings:

2. **Default Configuration** (usually works with XAMPP):
   ```php
   private $host = 'localhost';
   private $db_name = 'elderly_care_system';
   private $username = 'root';
   private $password = '';
   ```

3. **If Using Custom MySQL Setup**:
   - Update the credentials to match your MySQL setup
   - Ensure the database user has full privileges

### Step 5: Set Up Logging Directory

1. **Create Logs Directory**:
   - Navigate to your project folder
   - Create a `logs` directory
   - Ensure it has write permissions

2. **Verify Permissions**:
   - **Windows**: Right-click logs folder → Properties → Security → Full Control
   - **macOS/Linux**: `chmod 755 logs/`

### Step 6: Test Installation

1. **Access the Application**:
   - Open web browser
   - Go to http://localhost/Dias/
   - **Expected**: Home page loads with three feature cards

2. **Test Login**:
   - Click "Login to Dashboard"
   - Use demo credentials:
     - Username: `elderly1`, Password: `password`
   - **Expected**: Redirect to elderly dashboard

3. **Verify All Dashboards**:
   - Test login with all three user types
   - Ensure all dashboards load properly

## Optional: Automated Tasks Setup

### Windows (Task Scheduler)

1. **Open Task Scheduler**:
   - Press `Win + R`, type `taskschd.msc`
   - Click "Create Basic Task"

2. **Configure Task**:
   - **Name**: "Elderly Care Cron Job"
   - **Trigger**: Daily, repeat every 15 minutes
   - **Action**: Start a program
   - **Program**: `C:\xampp\php\php.exe`
   - **Arguments**: `C:\xampp\htdocs\Dias\cron_jobs.php`

### macOS/Linux (Cron)

1. **Open Terminal**:
   - Edit crontab: `crontab -e`

2. **Add Cron Job**:
   ```
   */15 * * * * /Applications/XAMPP/bin/php /Applications/XAMPP/htdocs/Dias/cron_jobs.php
   ```

## Troubleshooting Installation Issues

### Common Issues and Solutions

#### Issue: "Access Denied" when accessing localhost
**Solution**:
1. Check if Apache is running in XAMPP
2. Try accessing http://127.0.0.1/Dias/
3. Check Windows Firewall settings

#### Issue: "Database connection failed"
**Solution**:
1. Verify MySQL is running in XAMPP
2. Check database credentials in `config/database.php`
3. Ensure database `elderly_care_system` exists
4. Test connection in phpMyAdmin

#### Issue: "File not found" errors
**Solution**:
1. Verify all files are in correct directory structure
2. Check file permissions
3. Ensure XAMPP document root is correct

#### Issue: "Permission denied" for logs directory
**Solution**:
1. **Windows**: Right-click logs folder → Properties → Security → Add → Everyone → Full Control
2. **macOS/Linux**: `sudo chmod -R 755 logs/`

#### Issue: Login not working
**Solution**:
1. Verify database import was successful
2. Check if sample data exists in users table
3. Clear browser cache and cookies
4. Check PHP error logs

### PHP Error Logs

1. **Enable Error Logging**:
   - Open `php.ini` in XAMPP
   - Set `log_errors = On`
   - Set `error_log = "C:\xampp\php\logs\php_error_log"`

2. **Check Error Logs**:
   - Look in `C:\xampp\php\logs\php_error_log`
   - Check for any PHP errors

### MySQL Error Logs

1. **Check MySQL Logs**:
   - Look in `C:\xampp\mysql\data\*.err`
   - Check for database connection issues

## Security Configuration

### Production Environment

1. **Change Default Passwords**:
   - Update database passwords
   - Change default user passwords in database

2. **Enable HTTPS**:
   - Configure SSL certificates
   - Force HTTPS redirects

3. **File Permissions**:
   - Set appropriate file permissions
   - Restrict access to sensitive files

### Development Environment

1. **Enable Error Reporting**:
   ```php
   error_reporting(E_ALL);
   ini_set('display_errors', 1);
   ```

2. **Debug Mode**:
   - Add debug logging
   - Enable detailed error messages

## Performance Optimization

### Database Optimization

1. **Add Indexes**:
   ```sql
   CREATE INDEX idx_elderly_user_id ON elderly_profiles(user_id);
   CREATE INDEX idx_medication_elderly_id ON medications(elderly_id);
   CREATE INDEX idx_alerts_elderly_id ON alerts(elderly_id);
   ```

2. **Optimize Queries**:
   - Use prepared statements
   - Limit result sets
   - Add appropriate WHERE clauses

### PHP Optimization

1. **Increase Memory Limit**:
   ```php
   ini_set('memory_limit', '256M');
   ```

2. **Enable Caching**:
   - Use session caching
   - Implement query caching

## Backup and Maintenance

### Database Backup

1. **Manual Backup**:
   - Export database from phpMyAdmin
   - Save as `.sql` file

2. **Automated Backup**:
   - Create backup script
   - Schedule regular backups

### File Backup

1. **Backup Project Files**:
   - Copy entire project directory
   - Include configuration files

2. **Version Control**:
   - Use Git for version control
   - Regular commits and pushes

## Uninstallation

### Remove XAMPP

1. **Stop All Services**:
   - Stop Apache and MySQL in XAMPP Control Panel

2. **Uninstall XAMPP**:
   - Use Windows Add/Remove Programs
   - Or delete XAMPP directory

3. **Clean Up**:
   - Remove project files
   - Clear browser cache

### Remove Database

1. **Drop Database**:
   - Open phpMyAdmin
   - Select `elderly_care_system` database
   - Click "Drop" to delete

2. **Remove Files**:
   - Delete project directory
   - Clear logs directory

## Support and Maintenance

### Regular Maintenance

1. **Update Dependencies**:
   - Keep XAMPP updated
   - Update PHP and MySQL versions

2. **Monitor Logs**:
   - Check error logs regularly
   - Monitor system performance

3. **Backup Data**:
   - Regular database backups
   - File system backups

### Getting Help

1. **Check Documentation**:
   - Read README.md
   - Review TESTING_GUIDE.md

2. **Common Solutions**:
   - Restart XAMPP services
   - Clear browser cache
   - Check file permissions

3. **Debug Steps**:
   - Enable error reporting
   - Check PHP and MySQL logs
   - Verify database connection

## Installation Verification Checklist

- [ ] XAMPP installed and running
- [ ] Apache service started
- [ ] MySQL service started
- [ ] Database `elderly_care_system` created
- [ ] Database schema imported successfully
- [ ] All project files copied to correct directory
- [ ] Logs directory created with proper permissions
- [ ] Application accessible at http://localhost/Dias/
- [ ] Login works with demo credentials
- [ ] All three dashboards load properly
- [ ] Database operations work correctly
- [ ] Error handling works as expected

## Next Steps

After successful installation:

1. **Read the README.md** for system overview
2. **Follow TESTING_GUIDE.md** for comprehensive testing
3. **Customize the system** for your specific needs
4. **Set up automated tasks** for production use
5. **Configure security settings** for production environment
