# Elderly Care Management System

A comprehensive web-based platform for managing elderly care, medication schedules, health monitoring, and family communication.

## Features

### 🏠 Elderly Dashboard
- **Medication Management**: View daily medication schedule with "Taken" button
- **Health Summary**: Display recent vital signs and health information
- **Emergency SOS**: One-click emergency alert system
- **Medication Reminders**: Visual indicators for missed/pending medications

### 👨‍👩‍👧‍👦 Family Dashboard
- **Real-time Monitoring**: View elderly family member's health status
- **Medication Tracking**: Monitor medication adherence and history
- **Alert Management**: Receive and manage health alerts
- **Caregiver Communication**: Direct messaging with assigned caregivers

### 👩‍⚕️ Caregiver Dashboard
- **Task Management**: View and complete daily assigned tasks
- **Vital Signs Recording**: Record and track health metrics
- **Alert Response**: Acknowledge and respond to health alerts
- **Report Generation**: Generate task completion reports

## Installation Instructions

### Prerequisites
- XAMPP (Apache, MySQL, PHP 7.4+)
- Web browser (Chrome, Firefox, Safari, Edge)

### Step 1: Setup XAMPP
1. Download and install XAMPP from https://www.apachefriends.org/
2. Start Apache and MySQL services in XAMPP Control Panel

### Step 2: Database Setup
1. Open phpMyAdmin (http://localhost/phpmyadmin)
2. Create a new database called `elderly_care_system`
3. Import the `database_schema.sql` file:
   - Click on the database name
   - Go to "Import" tab
   - Choose the `database_schema.sql` file
   - Click "Go" to import

### Step 3: File Setup
1. Copy all project files to `C:\xampp\htdocs\Dias\`
2. Ensure the following directory structure:
   ```
   Dias/
   ├── config/
   ├── includes/
   ├── logs/
   ├── database_schema.sql
   ├── index.php
   ├── login.php
   └── ... (other files)
   ```

### Step 4: Configure Database Connection
1. Open `config/database.php`
2. Update database credentials if needed:
   ```php
   private $host = 'localhost';
   private $db_name = 'elderly_care_system';
   private $username = 'root';
   private $password = '';
   ```

### Step 5: Set Up Cron Jobs (Optional)
1. Open Command Prompt as Administrator
2. Run: `schtasks /create /tn "ElderlyCareCron" /tr "php C:\xampp\htdocs\Dias\cron_jobs.php" /sc minute /mo 15`
3. This will check for missed medications every 15 minutes

## Testing Instructions

### Demo Credentials
The system comes with pre-configured demo accounts:

| User Type | Username | Password | Dashboard |
|-----------|----------|----------|-----------|
| Elderly | elderly1 | password | Elderly Dashboard |
| Family | family1 | password | Family Dashboard |
| Caregiver | caregiver1 | password | Caregiver Dashboard |

### Test Scenarios

#### 1. Elderly Dashboard Testing
1. **Login as Elderly**:
   - Go to http://localhost/Dias/login.php
   - Username: `elderly1`, Password: `password`
   - Should redirect to elderly dashboard

2. **Medication Management**:
   - View today's medications
   - Click "Mark as Taken" for medications
   - Verify status changes to "Taken"

3. **Emergency SOS**:
   - Click the red "SOS EMERGENCY" button
   - Confirm in the modal dialog
   - Should create emergency alert

#### 2. Family Dashboard Testing
1. **Login as Family**:
   - Username: `family1`, Password: `password`
   - Should see linked elderly family member

2. **Monitor Health**:
   - View elderly's vital signs
   - Check medication status
   - Review active alerts

3. **Communication**:
   - Click "Send Message" to contact caregiver
   - Send test message

#### 3. Caregiver Dashboard Testing
1. **Login as Caregiver**:
   - Username: `caregiver1`, Password: `password`
   - Should see assigned elderly

2. **Task Management**:
   - View today's tasks
   - Mark tasks as completed
   - Add task notes

3. **Record Vitals**:
   - Click "Record Vitals" button
   - Fill in vital signs form
   - Submit and verify recording

4. **Alert Management**:
   - View active alerts
   - Acknowledge alerts
   - Respond to emergency situations

### Workflow Testing

#### Complete Medication Workflow
1. **Elderly logs in** → Views medication schedule
2. **Marks medication as taken** → Status updates
3. **Family member logs in** → Sees updated medication status
4. **Caregiver logs in** → Can view medication history

#### Emergency Workflow
1. **Elderly triggers SOS** → Emergency alert created
2. **Family receives alert** → Can view emergency details
3. **Caregiver receives alert** → Can acknowledge and respond

#### Task Management Workflow
1. **Caregiver views tasks** → Sees assigned tasks
2. **Completes task** → Marks as completed with notes
3. **Family views reports** → Can see task completion history

## File Structure

```
Dias/
├── config/
│   └── database.php          # Database configuration
├── includes/
│   ├── auth.php              # Authentication system
│   ├── elderly_functions.php # Elderly dashboard functions
│   ├── family_functions.php  # Family dashboard functions
│   ├── caregiver_functions.php # Caregiver dashboard functions
│   └── notification_system.php # Notification system
├── logs/                     # Log files directory
├── database_schema.sql       # Database schema
├── index.php                 # Home page
├── login.php                 # Login page
├── logout.php                # Logout handler
├── unauthorized.php          # Unauthorized access page
├── elderly_dashboard.php     # Elderly dashboard
├── family_dashboard.php      # Family dashboard
├── caregiver_dashboard.php    # Caregiver dashboard
├── cron_jobs.php            # Automated tasks
└── README.md                # This file
```

## Troubleshooting

### Common Issues

1. **Database Connection Error**:
   - Check if MySQL is running in XAMPP
   - Verify database credentials in `config/database.php`
   - Ensure database `elderly_care_system` exists

2. **Login Issues**:
   - Verify demo credentials are correct
   - Check if database was imported properly
   - Clear browser cache and cookies

3. **File Not Found Errors**:
   - Ensure all files are in correct directory structure
   - Check file permissions
   - Verify XAMPP document root is set correctly

4. **Cron Job Not Working**:
   - Check if PHP is in system PATH
   - Verify file paths in cron job command
   - Check logs in `logs/cron_jobs.log`

### Performance Optimization

1. **Database Indexing**:
   - Add indexes on frequently queried columns
   - Monitor slow query log

2. **Caching**:
   - Implement session caching for user data
   - Cache frequently accessed medication schedules

3. **Security**:
   - Use HTTPS in production
   - Implement rate limiting for login attempts
   - Regular security updates

## Security Considerations

- All passwords are hashed using PHP's `password_hash()`
- SQL injection protection with prepared statements
- Session management for user authentication
- Input validation and sanitization
- Access control based on user types

## Future Enhancements

- Real-time notifications using WebSockets
- Mobile app integration
- GPS location tracking
- Video calling features
- Advanced health analytics
- Integration with medical devices
- Multi-language support
- Advanced reporting and analytics

## Support

For technical support or questions:
1. Check the troubleshooting section above
2. Review the code comments for implementation details
3. Test with the provided demo credentials
4. Verify all prerequisites are met

## License

This project is created for educational and demonstration purposes.
