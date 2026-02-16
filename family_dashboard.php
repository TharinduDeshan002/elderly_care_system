<?php
require_once 'includes/auth.php';
require_once 'includes/family_functions.php';

$auth = new Auth();
$auth->requireUserType(['family']);

$family = new FamilyFunctions($auth->getUserId());

// Handle message to caregiver
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['send_message'])) {
    $elderly_id = $_POST['elderly_id'];
    $subject = $_POST['subject'];
    $message = $_POST['message'];
    
    if ($family->sendMessageToCaregiver($elderly_id, $subject, $message)) {
        $success_message = "Message sent to caregiver successfully!";
    } else {
        $error_message = "Failed to send message to caregiver.";
    }
}

$linked_elderly = $family->getLinkedElderly();
$all_alerts = $family->getActiveAlerts();

// Get selected elderly data
$selected_elderly_id = $_GET['elderly_id'] ?? ($linked_elderly[0]['id'] ?? null);
$selected_elderly = null;
$vitals = [];
$medications = [];
$medication_history = [];
$caregiver_info = [];

if ($selected_elderly_id) {
    $selected_elderly = array_filter($linked_elderly, function($elderly) use ($selected_elderly_id) {
        return $elderly['id'] == $selected_elderly_id;
    });
    $selected_elderly = reset($selected_elderly);
    
    $vitals = $family->getElderlyVitals($selected_elderly_id);
    $medications = $family->getElderlyMedications($selected_elderly_id);
    $medication_history = $family->getMedicationHistory($selected_elderly_id);
    $caregiver_info = $family->getCaregiverInfo($selected_elderly_id);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Family Dashboard - Care System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #f8f9fa;
        }
        .dashboard-header {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            color: white;
            padding: 2rem 0;
        }
        .elderly-card {
            border-left: 4px solid #28a745;
            transition: transform 0.2s;
        }
        .elderly-card:hover {
            transform: translateY(-2px);
        }
        .vital-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        .alert-critical {
            border-left: 4px solid #dc3545;
        }
        .alert-high {
            border-left: 4px solid #fd7e14;
        }
        .medication-taken {
            color: #28a745;
        }
        .medication-missed {
            color: #dc3545;
        }
        .medication-pending {
            color: #ffc107;
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container">
            <a class="navbar-brand" href="#">
                <i class="fas fa-users me-2"></i>Family Dashboard
            </a>
            <div class="navbar-nav ms-auto">
                <span class="navbar-text me-3">
                    <i class="fas fa-user me-1"></i>Welcome, <?php echo htmlspecialchars($_SESSION['full_name']); ?>
                </span>
                <a class="btn btn-outline-light btn-sm" href="logout.php">
                    <i class="fas fa-sign-out-alt me-1"></i>Logout
                </a>
            </div>
        </div>
    </nav>

    <!-- Dashboard Header -->
    <div class="dashboard-header">
        <div class="container">
            <h1><i class="fas fa-users me-2"></i>Family Monitoring Dashboard</h1>
            <p class="lead">Monitor your loved one's health and well-being</p>
        </div>
    </div>

    <div class="container mt-4">
        <!-- Messages -->
        <?php if (isset($success_message)): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="fas fa-check-circle me-2"></i><?php echo $success_message; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if (isset($error_message)): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="fas fa-exclamation-triangle me-2"></i><?php echo $error_message; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="row">
            <!-- Elderly Selection -->
            <div class="col-lg-3">
                <div class="card mb-4">
                    <div class="card-header">
                        <h5><i class="fas fa-user-friends me-2"></i>Family Members</h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($linked_elderly)): ?>
                            <p class="text-muted">No elderly family members linked to your account.</p>
                        <?php else: ?>
                            <?php foreach ($linked_elderly as $elderly): ?>
                                <a href="?elderly_id=<?php echo $elderly['id']; ?>" 
                                   class="text-decoration-none">
                                    <div class="card elderly-card mb-2 <?php echo $selected_elderly_id == $elderly['id'] ? 'bg-light' : ''; ?>">
                                        <div class="card-body p-3">
                                            <h6 class="card-title"><?php echo htmlspecialchars($elderly['full_name']); ?></h6>
                                            <small class="text-muted">
                                                <i class="fas fa-phone me-1"></i><?php echo htmlspecialchars($elderly['phone']); ?>
                                            </small>
                                        </div>
                                    </div>
                                </a>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Caregiver Contact -->
                <?php if ($caregiver_info): ?>
                    <div class="card mb-4">
                        <div class="card-header">
                            <h5><i class="fas fa-user-md me-2"></i>Primary Caregiver</h5>
                        </div>
                        <div class="card-body">
                            <h6><?php echo htmlspecialchars($caregiver_info['full_name']); ?></h6>
                            <p class="mb-1">
                                <i class="fas fa-phone me-1"></i><?php echo htmlspecialchars($caregiver_info['phone']); ?>
                            </p>
                            <p class="mb-2">
                                <i class="fas fa-envelope me-1"></i><?php echo htmlspecialchars($caregiver_info['email']); ?>
                            </p>
                            <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#messageModal">
                                <i class="fas fa-comment me-1"></i>Send Message
                            </button>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Main Content -->
            <div class="col-lg-9">
                <?php if ($selected_elderly): ?>
                    <!-- Current Status -->
                    <div class="row mb-4">
                        <div class="col-md-6">
                            <div class="card">
                                <div class="card-header">
                                    <h5><i class="fas fa-heartbeat me-2"></i>Latest Vitals</h5>
                                </div>
                                <div class="card-body">
                                    <?php if (empty($vitals)): ?>
                                        <p class="text-muted">No recent vital signs recorded.</p>
                                    <?php else: ?>
                                        <?php $latest_vital = $vitals[0]; ?>
                                        <div class="vital-card card mb-2">
                                            <div class="card-body p-3">
                                                <div class="row">
                                                    <div class="col-4">
                                                        <strong>BP:</strong><br>
                                                        <span><?php echo $latest_vital['blood_pressure_systolic'] . '/' . $latest_vital['blood_pressure_diastolic']; ?></span>
                                                    </div>
                                                    <div class="col-4">
                                                        <strong>HR:</strong><br>
                                                        <span><?php echo $latest_vital['heart_rate']; ?> bpm</span>
                                                    </div>
                                                    <div class="col-4">
                                                        <strong>Temp:</strong><br>
                                                        <span><?php echo $latest_vital['temperature']; ?>°F</span>
                                                    </div>
                                                </div>
                                                <small class="text-muted">
                                                    Recorded: <?php echo date('M j, Y g:i A', strtotime($latest_vital['recorded_at'])); ?>
                                                </small>
                                            </div>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="card">
                                <div class="card-header">
                                    <h5><i class="fas fa-pills me-2"></i>Today's Medications</h5>
                                </div>
                                <div class="card-body">
                                    <?php if (empty($medications)): ?>
                                        <p class="text-muted">No medications scheduled for today.</p>
                                    <?php else: ?>
                                        <?php foreach ($medications as $med): ?>
                                            <div class="d-flex justify-content-between align-items-center mb-2">
                                                <span><?php echo htmlspecialchars($med['medication_name']); ?></span>
                                                <span class="badge <?php echo $med['status'] == 'taken' ? 'bg-success' : ($med['status'] == 'missed' ? 'bg-danger' : 'bg-warning'); ?>">
                                                    <?php echo ucfirst($med['status']); ?>
                                                </span>
                                            </div>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Alerts -->
                    <?php 
                    $elderly_alerts = $family->getActiveAlerts($selected_elderly_id);
                    if (!empty($elderly_alerts)): 
                    ?>
                        <div class="card mb-4">
                            <div class="card-header">
                                <h5><i class="fas fa-bell me-2"></i>Active Alerts</h5>
                            </div>
                            <div class="card-body">
                                <?php foreach ($elderly_alerts as $alert): ?>
                                    <div class="alert alert-<?php echo $alert['priority'] == 'critical' ? 'danger' : ($alert['priority'] == 'high' ? 'warning' : 'info'); ?> alert-<?php echo $alert['priority']; ?>">
                                        <h6><?php echo htmlspecialchars($alert['title']); ?></h6>
                                        <p class="mb-0"><?php echo htmlspecialchars($alert['message']); ?></p>
                                        <small class="text-muted">
                                            <?php echo date('M j, Y g:i A', strtotime($alert['created_at'])); ?>
                                        </small>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>

                    <!-- Medication History -->
                    <div class="card mb-4">
                        <div class="card-header">
                            <h5><i class="fas fa-history me-2"></i>Medication History (Last 7 Days)</h5>
                        </div>
                        <div class="card-body">
                            <?php if (empty($medication_history)): ?>
                                <p class="text-muted">No medication history available.</p>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="table table-sm">
                                        <thead>
                                            <tr>
                                                <th>Medication</th>
                                                <th>Status</th>
                                                <th>Date/Time</th>
                                                <th>Confirmed By</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($medication_history as $log): ?>
                                                <tr>
                                                    <td><?php echo htmlspecialchars($log['medication_name']); ?></td>
                                                    <td>
                                                        <span class="badge <?php echo $log['status'] == 'taken' ? 'bg-success' : 'bg-danger'; ?>">
                                                            <?php echo ucfirst($log['status']); ?>
                                                        </span>
                                                    </td>
                                                    <td><?php echo date('M j, Y g:i A', strtotime($log['taken_at'])); ?></td>
                                                    <td><?php echo ucfirst($log['confirmed_by']); ?></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="card">
                        <div class="card-body text-center">
                            <i class="fas fa-user-friends fa-3x text-muted mb-3"></i>
                            <h5>No Elderly Family Member Selected</h5>
                            <p class="text-muted">Please select a family member from the sidebar to view their information.</p>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Message Modal -->
    <div class="modal fade" id="messageModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Send Message to Caregiver</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="elderly_id" value="<?php echo $selected_elderly_id; ?>">
                        <div class="mb-3">
                            <label for="subject" class="form-label">Subject</label>
                            <input type="text" class="form-control" id="subject" name="subject" required>
                        </div>
                        <div class="mb-3">
                            <label for="message" class="form-label">Message</label>
                            <textarea class="form-control" id="message" name="message" rows="4" required></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="send_message" class="btn btn-primary">Send Message</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
