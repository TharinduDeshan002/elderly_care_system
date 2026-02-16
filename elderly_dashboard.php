<?php
require_once 'includes/auth.php';
require_once 'includes/elderly_functions.php';

$auth = new Auth();
$auth->requireUserType(['elderly']);

$elderly = new ElderlyFunctions($auth->getUserId());

// Handle medication taken
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['medication_taken'])) {
    $medication_id = $_POST['medication_id'];
    if ($elderly->markMedicationTaken($medication_id)) {
        $success_message = "Medication marked as taken successfully!";
    } else {
        $error_message = "Failed to mark medication as taken.";
    }
}

// Handle SOS emergency
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['emergency_sos'])) {
    if ($elderly->createEmergencyAlert()) {
        $emergency_message = "Emergency SOS alert sent to family and caregiver!";
    } else {
        $error_message = "Failed to send emergency alert.";
    }
}

$profile = $elderly->getElderlyProfile();
$medications = $elderly->getTodaysMedications();
$vitals = $elderly->getRecentVitals();
$alerts = $elderly->getActiveAlerts();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Elderly Dashboard - Care System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #f8f9fa;
        }
        .dashboard-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 2rem 0;
        }
        .medication-card {
            border-left: 4px solid #28a745;
        }
        .medication-missed {
            border-left-color: #dc3545;
        }
        .medication-pending {
            border-left-color: #ffc107;
        }
        .sos-button {
            background: linear-gradient(45deg, #dc3545, #c82333);
            border: none;
            border-radius: 50px;
            padding: 15px 30px;
            font-size: 1.2rem;
            font-weight: bold;
            color: white;
            box-shadow: 0 4px 15px rgba(220, 53, 69, 0.3);
            transition: all 0.3s ease;
        }
        .sos-button:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(220, 53, 69, 0.4);
        }
        .vital-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        .alert-card {
            border-left: 4px solid #dc3545;
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container">
            <a class="navbar-brand" href="#">
                <i class="fas fa-heart-pulse me-2"></i>Elderly Care System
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
            <div class="row">
                <div class="col-md-8">
                    <h1><i class="fas fa-home me-2"></i>My Dashboard</h1>
                    <p class="lead">Welcome back, <?php echo htmlspecialchars($profile['full_name']); ?>!</p>
                </div>
                <div class="col-md-4 text-end">
                    <button class="sos-button" data-bs-toggle="modal" data-bs-target="#sosModal">
                        <i class="fas fa-exclamation-triangle me-2"></i>SOS EMERGENCY
                    </button>
                </div>
            </div>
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

        <?php if (isset($emergency_message)): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="fas fa-exclamation-triangle me-2"></i><?php echo $emergency_message; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="row">
            <!-- Today's Medications -->
            <div class="col-lg-8">
                <div class="card mb-4">
                    <div class="card-header">
                        <h5><i class="fas fa-pills me-2"></i>Today's Medications</h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($medications)): ?>
                            <p class="text-muted">No medications scheduled for today.</p>
                        <?php else: ?>
                            <?php foreach ($medications as $med): ?>
                                <div class="card medication-card mb-3 <?php echo $med['status'] == 'missed' ? 'medication-missed' : ($med['status'] == 'taken' ? '' : 'medication-pending'); ?>">
                                    <div class="card-body">
                                        <div class="row align-items-center">
                                            <div class="col-md-6">
                                                <h6 class="card-title"><?php echo htmlspecialchars($med['medication_name']); ?></h6>
                                                <p class="card-text">
                                                    <small class="text-muted">
                                                        <i class="fas fa-clock me-1"></i>
                                                        <?php echo htmlspecialchars($med['dosage']); ?> - 
                                                        <?php echo htmlspecialchars($med['frequency']); ?>
                                                    </small>
                                                </p>
                                                <?php if ($med['instructions']): ?>
                                                    <p class="card-text"><small><?php echo htmlspecialchars($med['instructions']); ?></small></p>
                                                <?php endif; ?>
                                            </div>
                                            <div class="col-md-6 text-end">
                                                <?php if ($med['status'] == 'taken'): ?>
                                                    <span class="badge bg-success fs-6">
                                                        <i class="fas fa-check me-1"></i>Taken
                                                    </span>
                                                <?php elseif ($med['status'] == 'missed'): ?>
                                                    <span class="badge bg-danger fs-6">
                                                        <i class="fas fa-times me-1"></i>Missed
                                                    </span>
                                                <?php else: ?>
                                                    <form method="POST" class="d-inline">
                                                        <input type="hidden" name="medication_id" value="<?php echo $med['id']; ?>">
                                                        <button type="submit" name="medication_taken" class="btn btn-success btn-sm">
                                                            <i class="fas fa-check me-1"></i>Mark as Taken
                                                        </button>
                                                    </form>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Sidebar -->
            <div class="col-lg-4">
                <!-- Recent Vitals -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h5><i class="fas fa-heartbeat me-2"></i>Recent Vitals</h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($vitals)): ?>
                            <p class="text-muted">No recent vital signs recorded.</p>
                        <?php else: ?>
                            <?php foreach ($vitals as $vital): ?>
                                <div class="vital-card card mb-2">
                                    <div class="card-body p-3">
                                        <div class="row">
                                            <div class="col-6">
                                                <small>BP: <?php echo $vital['blood_pressure_systolic'] . '/' . $vital['blood_pressure_diastolic']; ?></small><br>
                                                <small>HR: <?php echo $vital['heart_rate']; ?> bpm</small>
                                            </div>
                                            <div class="col-6 text-end">
                                                <small><?php echo date('M j, Y', strtotime($vital['recorded_at'])); ?></small><br>
                                                <small>by <?php echo htmlspecialchars($vital['recorded_by_name']); ?></small>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Active Alerts -->
                <?php if (!empty($alerts)): ?>
                    <div class="card mb-4">
                        <div class="card-header">
                            <h5><i class="fas fa-bell me-2"></i>Active Alerts</h5>
                        </div>
                        <div class="card-body">
                            <?php foreach ($alerts as $alert): ?>
                                <div class="alert alert-card alert-warning">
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
            </div>
        </div>
    </div>

    <!-- SOS Emergency Modal -->
    <div class="modal fade" id="sosModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title">
                        <i class="fas fa-exclamation-triangle me-2"></i>Emergency SOS Alert
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-danger">
                        <h6><i class="fas fa-exclamation-triangle me-2"></i>Are you sure you need emergency assistance?</h6>
                        <p>This will immediately alert your family and caregiver about your emergency situation.</p>
                    </div>
                    <p><strong>Emergency Contact:</strong> <?php echo htmlspecialchars($profile['emergency_contact']); ?></p>
                    <p><strong>Phone:</strong> <?php echo htmlspecialchars($profile['emergency_phone']); ?></p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <form method="POST" class="d-inline">
                        <button type="submit" name="emergency_sos" class="btn btn-danger">
                            <i class="fas fa-exclamation-triangle me-2"></i>Send Emergency Alert
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
