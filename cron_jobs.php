<?php
/**
 * Cron Job Script for Elderly Care System
 * This script should be run every 15 minutes to check for missed medications
 * and other automated tasks.
 * 
 * To set up the cron job, add this line to your crontab:
 * */15 * * * * /usr/bin/php /path/to/your/project/cron_jobs.php
 */

require_once 'includes/notification_system.php';

// Set timezone
date_default_timezone_set('America/New_York');

// Log the cron job execution
$log_file = 'logs/cron_jobs.log';
$log_dir = dirname($log_file);

if (!is_dir($log_dir)) {
    mkdir($log_dir, 0755, true);
}

function logMessage($message) {
    global $log_file;
    $timestamp = date('Y-m-d H:i:s');
    file_put_contents($log_file, "[$timestamp] $message\n", FILE_APPEND | LOCK_EX);
}

try {
    logMessage("Starting cron job execution");
    
    $notification_system = new NotificationSystem();
    
    // Check for missed medications
    $missed_count = $notification_system->checkMissedMedications();
    logMessage("Checked for missed medications. Found: $missed_count");
    
    // Additional automated tasks can be added here
    // For example:
    // - Check for overdue tasks
    // - Send daily health summaries
    // - Generate reports
    
    logMessage("Cron job execution completed successfully");
    
} catch (Exception $e) {
    logMessage("Error in cron job: " . $e->getMessage());
}
?>
