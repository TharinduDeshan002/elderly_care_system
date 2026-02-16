# Elderly Care System - Testing Guide

## Quick Start Testing

### 1. Initial Setup Test
1. **Start XAMPP** and ensure Apache and MySQL are running
2. **Open browser** and go to `http://localhost/Dias/`
3. **Verify** you see the home page with three feature cards
4. **Click "Login to Dashboard"** to proceed to login page

### 2. Database Connection Test
1. **Open phpMyAdmin** (`http://localhost/phpmyadmin`)
2. **Verify** database `elderly_care_system` exists
3. **Check** that all tables are created (users, elderly_profiles, medications, etc.)
4. **Verify** sample data is inserted (3 users, 1 elderly profile, 2 medications)

## User Role Testing

### Test Case 1: Elderly User Workflow

#### Login Test
- **URL**: `http://localhost/Dias/login.php`
- **Credentials**: Username: `elderly1`, Password: `password`
- **Expected**: Redirect to elderly dashboard
- **Verify**: Welcome message shows "John Smith"

#### Medication Management Test
1. **View Medications**:
   - Should see 2 medications: Metformin and Lisinopril
   - Metformin shows "Twice daily" with 8:00 AM and 8:00 PM times
   - Lisinopril shows "Once daily" with 8:00 AM time

2. **Mark Medication as Taken**:
   - Click "Mark as Taken" button for any medication
   - **Expected**: Button changes to green "Taken" badge
   - **Verify**: Status updates immediately

3. **Emergency SOS Test**:
   - Click red "SOS EMERGENCY" button
   - **Expected**: Modal dialog appears with emergency details
   - Click "Send Emergency Alert"
   - **Expected**: Success message appears
   - **Verify**: Alert is created in database

#### Health Summary Test
- **Recent Vitals**: Should show "No recent vital signs recorded"
- **Active Alerts**: Should show any emergency alerts created

### Test Case 2: Family User Workflow

#### Login Test
- **Credentials**: Username: `family1`, Password: `password`
- **Expected**: Redirect to family dashboard
- **Verify**: Shows "Jane Smith" as family member

#### Monitoring Test
1. **Select Elderly**:
   - Should see "John Smith" in family members list
   - Click on John Smith card
   - **Expected**: Shows John's health information

2. **View Health Data**:
   - **Latest Vitals**: Should show "No recent vital signs recorded"
   - **Today's Medications**: Should show medication status
   - **Medication History**: Should show recent medication logs

3. **Communication Test**:
   - Click "Send Message" button
   - **Expected**: Modal opens for messaging caregiver
   - Fill in subject and message
   - Click "Send Message"
   - **Expected**: Success message appears

#### Alert Monitoring Test
- **Active Alerts**: Should show any emergency alerts from elderly
- **Alert Priority**: Critical alerts should be highlighted in red

### Test Case 3: Caregiver User Workflow

#### Login Test
- **Credentials**: Username: `caregiver1`, Password: `password`
- **Expected**: Redirect to caregiver dashboard
- **Verify**: Shows "Dr. Sarah Johnson" as caregiver

#### Task Management Test
1. **View Assigned Elderly**:
   - Should see "John Smith" in assigned elderly list
   - Click on John Smith card
   - **Expected**: Shows John's tasks and information

2. **Today's Tasks**:
   - Should see 3 tasks: Morning Medication, Blood Pressure Check, Lunch Preparation
   - Tasks should be marked as "pending"

3. **Complete Task**:
   - Click "Mark Complete" for any task
   - Add optional notes
   - **Expected**: Task status changes to "Completed"
   - **Verify**: Completion time is recorded

#### Vital Signs Recording Test
1. **Record Vitals**:
   - Click "Record Vitals" button
   - **Expected**: Modal opens with vital signs form
   - Fill in sample data:
     - BP Systolic: 120
     - BP Diastolic: 80
     - Heart Rate: 72
     - Blood Sugar: 100
     - Temperature: 98.6
     - Weight: 150
   - Click "Record Vitals"
   - **Expected**: Success message appears

2. **Verify Recording**:
   - Go back to elderly dashboard
   - **Expected**: Vital signs now appear in "Recent Vitals" section

#### Alert Management Test
- **Active Alerts**: Should show any alerts from elderly
- **Acknowledge Alert**: Click "Acknowledge" button
- **Expected**: Alert status changes to acknowledged

## Integration Testing

### Complete Workflow Test

#### Scenario: Daily Medication Routine
1. **Elderly logs in** → Views morning medications
2. **Marks Metformin as taken** → Status updates to "Taken"
3. **Family logs in** → Sees updated medication status
4. **Caregiver logs in** → Can view medication history and complete tasks

#### Scenario: Emergency Situation
1. **Elderly triggers SOS** → Emergency alert created
2. **Family receives alert** → Can see emergency in alerts section
3. **Caregiver receives alert** → Can acknowledge and respond
4. **All parties can communicate** → Messages sent between family and caregiver

#### Scenario: Health Monitoring
1. **Caregiver records vitals** → Vital signs entered
2. **Elderly views vitals** → Can see recent health data
3. **Family monitors health** → Can track health trends
4. **Reports generated** → Task completion and health summaries

## Performance Testing

### Load Testing
1. **Multiple User Sessions**:
   - Open multiple browser tabs/windows
   - Login with different user types simultaneously
   - **Expected**: All dashboards work independently

2. **Database Performance**:
   - Add multiple medications and tasks
   - Record multiple vital signs
   - **Expected**: System remains responsive

### Browser Compatibility
- **Chrome**: Full functionality
- **Firefox**: Full functionality
- **Safari**: Full functionality
- **Edge**: Full functionality

## Error Handling Testing

### Invalid Login Test
1. **Wrong Username**: `wronguser` / `password`
   - **Expected**: "Invalid username or password" error

2. **Wrong Password**: `elderly1` / `wrongpass`
   - **Expected**: "Invalid username or password" error

3. **Empty Fields**: Leave username/password empty
   - **Expected**: Form validation prevents submission

### Database Error Test
1. **Stop MySQL service** in XAMPP
2. **Try to login**
   - **Expected**: Database connection error message

3. **Restart MySQL service**
4. **Login again**
   - **Expected**: Normal functionality restored

## Security Testing

### Session Management
1. **Login as elderly** → Navigate to dashboard
2. **Copy URL** and open in new tab
3. **Expected**: Should redirect to login page (session timeout)

### Access Control
1. **Login as elderly** → Try to access `family_dashboard.php` directly
2. **Expected**: Should redirect to unauthorized page

### SQL Injection Test
1. **Login form** with malicious input: `'; DROP TABLE users; --`
2. **Expected**: Input is sanitized, no database damage

## Mobile Responsiveness Test

### Responsive Design
1. **Resize browser window** to mobile size
2. **Expected**: Layout adapts to smaller screens
3. **Test on mobile device** if available
4. **Expected**: Touch-friendly interface

## Automated Testing

### Cron Job Test
1. **Manually run** `cron_jobs.php`:
   ```bash
   php C:\xampp\htdocs\Dias\cron_jobs.php
   ```
2. **Expected**: No errors, log file created
3. **Check logs** in `logs/cron_jobs.log`

### Notification System Test
1. **Create missed medication scenario**:
   - Add medication with past time slot
   - Run notification system
2. **Expected**: Alert created for missed medication

## Data Validation Testing

### Input Validation
1. **Vital Signs Form**:
   - Enter negative values
   - Enter extremely high values
   - **Expected**: Form accepts valid ranges

2. **Message Form**:
   - Enter very long messages
   - Enter special characters
   - **Expected**: Input is properly handled

### Data Integrity
1. **Delete user from database** directly
2. **Try to login** with deleted user
3. **Expected**: Login fails gracefully

## Backup and Recovery Test

### Database Backup
1. **Export database** from phpMyAdmin
2. **Delete some data** from tables
3. **Import backup**
4. **Expected**: Data is restored

## Troubleshooting Common Issues

### Issue: "Connection error" message
**Solution**: Check if MySQL is running in XAMPP Control Panel

### Issue: "File not found" errors
**Solution**: Verify all files are in correct directory structure

### Issue: Login not working
**Solution**: 
1. Check database import was successful
2. Verify demo credentials
3. Clear browser cache

### Issue: Dashboard not loading
**Solution**:
1. Check PHP error logs
2. Verify file permissions
3. Ensure all includes are working

## Test Results Documentation

### Test Execution Log
- **Date**: ___________
- **Tester**: ___________
- **Browser**: ___________
- **PHP Version**: ___________
- **MySQL Version**: ___________

### Test Results Summary
- [ ] Elderly Dashboard: ✅ Pass / ❌ Fail
- [ ] Family Dashboard: ✅ Pass / ❌ Fail  
- [ ] Caregiver Dashboard: ✅ Pass / ❌ Fail
- [ ] Authentication: ✅ Pass / ❌ Fail
- [ ] Database Operations: ✅ Pass / ❌ Fail
- [ ] Error Handling: ✅ Pass / ❌ Fail
- [ ] Mobile Responsiveness: ✅ Pass / ❌ Fail

### Issues Found
1. **Issue**: ___________
   **Severity**: High/Medium/Low
   **Status**: Open/Resolved

2. **Issue**: ___________
   **Severity**: High/Medium/Low
   **Status**: Open/Resolved

### Recommendations
1. ___________
2. ___________
3. ___________
