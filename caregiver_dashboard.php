<?php
require_once 'includes/auth.php';
require_once 'includes/caregiver_functions.php';

$auth = new Auth();
$auth->requireUserType(['caregiver']);

$caregiver = new CaregiverFunctions($auth->getUserId());

// Handle task completion
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['complete_task'])) {
    $task_id = $_POST['task_id'];
    $notes = $_POST['notes'] ?? '';
    
    if ($caregiver->markTaskCompleted($task_id, $notes)) {
        $success_message = "Task marked as completed successfully!";
    } else {
        $error_message = "Failed to mark task as completed.";
    }
}

// Handle vital signs recording with validation
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['record_vitals'])) {
    $elderly_id = $_POST['elderly_id'];

    // Initialize errors and cleaned values
    $validation_errors = [];
    $clean = [];

    // Helper to clean numeric input (allows floats)
    $getNumber = function($key) {
        if (!isset($_POST[$key]) || $_POST[$key] === '') { return null; }
        $val = is_numeric($_POST[$key]) ? 0 + $_POST[$key] : null;
        return $val;
    };

    // Define acceptable physiologic ranges
    $ranges = [
        'bp_systolic' => ['min' => 70,  'max' => 250, 'label' => 'Systolic BP'],
        'bp_diastolic'=> ['min' => 40,  'max' => 150, 'label' => 'Diastolic BP'],
        'heart_rate'  => ['min' => 30,  'max' => 220, 'label' => 'Heart rate'],
        'blood_sugar' => ['min' => 40,  'max' => 600, 'label' => 'Blood sugar'], // mg/dL
        'temperature' => ['min' => 90,  'max' => 110, 'label' => 'Temperature'], // Fahrenheit
        'weight'      => ['min' => 50,  'max' => 1000,'label' => 'Weight'],      // pounds
    ];

    // Read and validate optional fields: if provided, must be in range
    foreach ($ranges as $field => $range) {
        $value = $getNumber($field);
        if ($value === null) {
            $clean[$field] = null;
            continue;
        }
        if (!is_numeric($value)) {
            $validation_errors[$field] = $range['label'] . ' must be a number.';
            continue;
        }
        if ($value < $range['min'] || $value > $range['max']) {
            $validation_errors[$field] = $range['label'] . ' must be between ' . $range['min'] . ' and ' . $range['max'] . '.';
        } else {
            // coerce to appropriate types (ints where expected)
            if (in_array($field, ['bp_systolic','bp_diastolic','heart_rate'])) {
                $clean[$field] = (int)round($value);
            } else {
                $clean[$field] = (float)$value;
            }
        }
    }

    // Notes (trim and bound length)
    $clean['notes'] = isset($_POST['vital_notes']) ? trim($_POST['vital_notes']) : '';
    if (mb_strlen($clean['notes']) > 1000) {
        $validation_errors['vital_notes'] = 'Notes must be 1000 characters or fewer.';
    }

    // Require at least one vital to be provided
    $providedAny = false;
    foreach (['bp_systolic','bp_diastolic','heart_rate','blood_sugar','temperature','weight'] as $k) {
        if ($clean[$k] !== null) { $providedAny = true; break; }
    }
    if (!$providedAny) {
        $validation_errors['form'] = 'Please provide at least one vital sign to record.';
    }

    if (!empty($validation_errors)) {
        $error_message = 'Please fix the errors below and try again.';
        // Expose errors and keep posted values to re-populate the form
        $vitals_errors = $validation_errors;
        $vitals_old = [
            'bp_systolic' => $_POST['bp_systolic'] ?? '',
            'bp_diastolic' => $_POST['bp_diastolic'] ?? '',
            'heart_rate' => $_POST['heart_rate'] ?? '',
            'blood_sugar' => $_POST['blood_sugar'] ?? '',
            'temperature' => $_POST['temperature'] ?? '',
            'weight' => $_POST['weight'] ?? '',
            'vital_notes' => $_POST['vital_notes'] ?? '',
        ];
    } else {
        $vital_data = [
            'bp_systolic' => $clean['bp_systolic'],
            'bp_diastolic' => $clean['bp_diastolic'],
            'heart_rate' => $clean['heart_rate'],
            'blood_sugar' => $clean['blood_sugar'],
            'temperature' => $clean['temperature'],
            'weight' => $clean['weight'],
            'notes' => $clean['notes']
        ];
        if (empty($elderly_id) || !is_numeric($elderly_id)) {
            $error_message = 'No elderly person selected for recording vitals.';
        } else {
            if (empty($validation_errors)) {
                if ($caregiver->recordVitalSigns($elderly_id, $vital_data)) {
                    $success_message = "Vital signs recorded successfully!";
                } else {
                    $error_message = "Failed to record vital signs.";
                }
            }
        }
    }
}

// Handle alert acknowledgment
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['acknowledge_alert'])) {
    $alert_id = $_POST['alert_id'];
    
    if ($caregiver->acknowledgeAlert($alert_id)) {
        $success_message = "Alert acknowledged successfully!";
    } else {
        $error_message = "Failed to acknowledge alert.";
    }
}

$assigned_elderly = $caregiver->getAssignedElderly();
$all_tasks = $caregiver->getTodaysTasks();
$all_alerts = $caregiver->getActiveAlerts();
$messages = $caregiver->getMessages();

// Get selected elderly data
$selected_elderly_id = $_GET['elderly_id'] ?? ($assigned_elderly[0]['id'] ?? null);
$selected_elderly = null;
$elderly_tasks = [];
$elderly_alerts = [];
$task_reports = [];

if ($selected_elderly_id) {
    $selected_elderly = array_filter($assigned_elderly, function($elderly) use ($selected_elderly_id) {
        return $elderly['id'] == $selected_elderly_id;
    });
    $selected_elderly = reset($selected_elderly);
    
    $elderly_tasks = $caregiver->getTodaysTasks($selected_elderly_id);
    $elderly_alerts = $caregiver->getActiveAlerts($selected_elderly_id);
    $task_reports = $caregiver->getTaskReports($selected_elderly_id);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Caregiver Dashboard - Care System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #f8f9fa;
        }
        .dashboard-header {
            background: linear-gradient(135deg, #17a2b8 0%, #138496 100%);
            color: white;
            padding: 2rem 0;
        }
        .elderly-card {
            border-left: 4px solid #17a2b8;
            transition: transform 0.2s;
        }
        .elderly-card:hover {
            transform: translateY(-2px);
        }
        .task-card {
            border-left: 4px solid #28a745;
        }
        .task-pending {
            border-left-color: #ffc107;
        }
        .task-completed {
            border-left-color: #28a745;
        }
        .alert-critical {
            border-left: 4px solid #dc3545;
        }
        .alert-high {
            border-left: 4px solid #fd7e14;
        }
        .vital-form {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container">
            <a class="navbar-brand" href="#">
                <i class="fas fa-user-md me-2"></i>Caregiver Dashboard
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
            <h1><i class="fas fa-user-md me-2"></i>Caregiver Task Dashboard</h1>
            <p class="lead">Manage your assigned elderly and daily tasks</p>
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
                        <h5><i class="fas fa-users me-2"></i>Assigned Elderly</h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($assigned_elderly)): ?>
                            <p class="text-muted">No elderly assigned to your care.</p>
                        <?php else: ?>
                            <?php foreach ($assigned_elderly as $elderly): ?>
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

                <!-- Quick Actions -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h5><i class="fas fa-tools me-2"></i>Quick Actions</h5>
                    </div>
                    <div class="card-body">
                        <button class="btn btn-primary btn-sm w-100 mb-2" data-bs-toggle="modal" data-bs-target="#vitalsModal">
                            <i class="fas fa-heartbeat me-1"></i>Record Vitals
                        </button>
                        <button class="btn btn-info btn-sm w-100" data-bs-toggle="modal" data-bs-target="#taskModal">
                            <i class="fas fa-plus me-1"></i>Add Task
                        </button>
                    </div>
                </div>
            </div>

            <!-- Main Content -->
            <div class="col-lg-9">
                <?php if ($selected_elderly): ?>
                    <!-- Today's Tasks -->
                    <div class="card mb-4">
                        <div class="card-header">
                            <h5><i class="fas fa-tasks me-2"></i>Today's Tasks for <?php echo htmlspecialchars($selected_elderly['full_name']); ?></h5>
                        </div>
                        <div class="card-body">
                            <?php if (empty($elderly_tasks)): ?>
                                <p class="text-muted">No tasks scheduled for today.</p>
                            <?php else: ?>
                                <?php foreach ($elderly_tasks as $task): ?>
                                    <div class="card task-card mb-3 <?php echo $task['status'] == 'completed' ? 'task-completed' : 'task-pending'; ?>">
                                        <div class="card-body">
                                            <div class="row align-items-center">
                                                <div class="col-md-8">
                                                    <h6 class="card-title">
                                                        <i class="fas fa-<?php echo $task['task_type'] == 'medication' ? 'pills' : ($task['task_type'] == 'vitals' ? 'heartbeat' : 'check'); ?> me-2"></i>
                                                        <?php echo htmlspecialchars($task['title']); ?>
                                                    </h6>
                                                    <p class="card-text"><?php echo htmlspecialchars($task['description']); ?></p>
                                                    <small class="text-muted">
                                                        <i class="fas fa-clock me-1"></i>
                                                        <?php echo date('g:i A', strtotime($task['scheduled_time'])); ?>
                                                    </small>
                                                </div>
                                                <div class="col-md-4 text-end">
                                                    <?php if ($task['status'] == 'completed'): ?>
                                                        <span class="badge bg-success fs-6">
                                                            <i class="fas fa-check me-1"></i>Completed
                                                        </span>
                                                        <br><small class="text-muted">
                                                            <?php echo date('g:i A', strtotime($task['completed_at'])); ?>
                                                        </small>
                                                    <?php else: ?>
                                                        <form method="POST" class="d-inline">
                                                            <input type="hidden" name="task_id" value="<?php echo $task['id']; ?>">
                                                            <div class="mb-2">
                                                                <textarea class="form-control form-control-sm" name="notes" placeholder="Task notes (optional)" rows="2"></textarea>
                                                            </div>
                                                            <button type="submit" name="complete_task" class="btn btn-success btn-sm">
                                                                <i class="fas fa-check me-1"></i>Mark Complete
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

                    <!-- Active Alerts -->
                    <?php if (!empty($elderly_alerts)): ?>
                        <div class="card mb-4">
                            <div class="card-header">
                                <h5><i class="fas fa-bell me-2"></i>Active Alerts</h5>
                            </div>
                            <div class="card-body">
                                <?php foreach ($elderly_alerts as $alert): ?>
                                    <div class="alert alert-<?php echo $alert['priority'] == 'critical' ? 'danger' : ($alert['priority'] == 'high' ? 'warning' : 'info'); ?> alert-<?php echo $alert['priority']; ?>">
                                        <div class="d-flex justify-content-between align-items-start">
                                            <div>
                                                <h6><?php echo htmlspecialchars($alert['title']); ?></h6>
                                                <p class="mb-0"><?php echo htmlspecialchars($alert['message']); ?></p>
                                                <small class="text-muted">
                                                    <?php echo date('M j, Y g:i A', strtotime($alert['created_at'])); ?>
                                                </small>
                                            </div>
                                            <form method="POST" class="d-inline">
                                                <input type="hidden" name="alert_id" value="<?php echo $alert['id']; ?>">
                                                <button type="submit" name="acknowledge_alert" class="btn btn-sm btn-outline-primary">
                                                    <i class="fas fa-check me-1"></i>Acknowledge
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>

                    <!-- Recent Vital Signs -->
                    <?php
                        $recent_vitals = [];
                        if ($selected_elderly_id) {
                            $recent_vitals = $caregiver->getRecentVitals($selected_elderly_id);
                        }
                    ?>
                    <div class="card mb-4">
                        <div class="card-header">
                            <h5><i class="fas fa-heartbeat me-2"></i>Recent Vital Signs</h5>
                        </div>
                        <div class="card-body">
                            <?php if (empty($recent_vitals)): ?>
                                <p class="text-muted">No recent vital signs recorded.</p>
                            <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-bordered table-sm align-middle">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Date/Time</th>
                                            <th>Systolic</th>
                                            <th>Diastolic</th>
                                            <th>Heart Rate</th>
                                            <th>Blood Sugar</th>
                                            <th>Temp (°F)</th>
                                            <th>Weight (lbs)</th>
                                            <th>Notes</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                    <?php foreach ($recent_vitals as $v): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars(date('M j, Y g:i A', strtotime($v['recorded_at']))); ?></td>
                                            <td><?php echo htmlspecialchars($v['blood_pressure_systolic']); ?></td>
                                            <td><?php echo htmlspecialchars($v['blood_pressure_diastolic']); ?></td>
                                            <td><?php echo htmlspecialchars($v['heart_rate']); ?></td>
                                            <td><?php echo htmlspecialchars($v['blood_sugar']); ?></td>
                                            <td><?php echo htmlspecialchars($v['temperature']); ?></td>
                                            <td><?php echo htmlspecialchars($v['weight']); ?></td>
                                            <td><?php echo htmlspecialchars($v['notes']); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Task Reports -->
                    <div class="card mb-4">
                        <div class="card-header">
                            <h5><i class="fas fa-chart-bar me-2"></i>Recent Task Reports (Last 7 Days)</h5>
                        </div>
                        <div class="card-body">
                            <?php if (empty($task_reports)): ?>
                                <p class="text-muted">No recent task reports available.</p>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="table table-sm">
                                        <thead>
                                            <tr>
                                                <th>Task</th>
                                                <th>Date</th>
                                                <th>Time</th>
                                                <th>Status</th>
                                                <th>Notes</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($task_reports as $task): ?>
                                                <tr>
                                                    <td><?php echo htmlspecialchars($task['title']); ?></td>
                                                    <td><?php echo date('M j, Y', strtotime($task['scheduled_date'])); ?></td>
                                                    <td><?php echo date('g:i A', strtotime($task['scheduled_time'])); ?></td>
                                                    <td>
                                                        <span class="badge <?php echo $task['status'] == 'completed' ? 'bg-success' : 'bg-warning'; ?>">
                                                            <?php echo ucfirst($task['status']); ?>
                                                        </span>
                                                    </td>
                                                    <td><?php echo htmlspecialchars($task['notes']); ?></td>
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
                            <h5>No Elderly Assigned</h5>
                            <p class="text-muted">Please select an elderly person from the sidebar to view their tasks and information.</p>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Record Vitals Modal -->
    <div class="modal fade" id="vitalsModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header vital-form">
                    <h5 class="modal-title">
                        <i class="fas fa-heartbeat me-2"></i>Record Vital Signs
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" novalidate>
                    <div class="modal-body">
                        <input type="hidden" name="elderly_id" value="<?php echo (isset($selected_elderly_id) && is_numeric($selected_elderly_id)) ? htmlspecialchars($selected_elderly_id) : ''; ?>">
                        <?php if (!empty($vitals_errors['form'])): ?>
                            <div class="alert alert-warning">
                                <?php echo htmlspecialchars($vitals_errors['form']); ?>
                            </div>
                        <?php endif; ?>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="bp_systolic" class="form-label">Blood Pressure (Systolic)</label>
                                    <input type="number" class="form-control <?php echo !empty($vitals_errors['bp_systolic']) ? 'is-invalid' : ''; ?>" id="bp_systolic" name="bp_systolic" placeholder="120" min="70" max="250" step="1" value="<?php echo isset($vitals_old['bp_systolic']) ? htmlspecialchars($vitals_old['bp_systolic']) : ''; ?>">
                                    <?php if (!empty($vitals_errors['bp_systolic'])): ?>
                                        <div class="invalid-feedback"><?php echo htmlspecialchars($vitals_errors['bp_systolic']); ?></div>
                                    <?php endif; ?>
                                </div>
                                <div class="mb-3">
                                    <label for="bp_diastolic" class="form-label">Blood Pressure (Diastolic)</label>
                                    <input type="number" class="form-control <?php echo !empty($vitals_errors['bp_diastolic']) ? 'is-invalid' : ''; ?>" id="bp_diastolic" name="bp_diastolic" placeholder="80" min="40" max="150" step="1" value="<?php echo isset($vitals_old['bp_diastolic']) ? htmlspecialchars($vitals_old['bp_diastolic']) : ''; ?>">
                                    <?php if (!empty($vitals_errors['bp_diastolic'])): ?>
                                        <div class="invalid-feedback"><?php echo htmlspecialchars($vitals_errors['bp_diastolic']); ?></div>
                                    <?php endif; ?>
                                </div>
                                <div class="mb-3">
                                    <label for="heart_rate" class="form-label">Heart Rate (bpm)</label>
                                    <input type="number" class="form-control <?php echo !empty($vitals_errors['heart_rate']) ? 'is-invalid' : ''; ?>" id="heart_rate" name="heart_rate" placeholder="72" min="30" max="220" step="1" value="<?php echo isset($vitals_old['heart_rate']) ? htmlspecialchars($vitals_old['heart_rate']) : ''; ?>">
                                    <?php if (!empty($vitals_errors['heart_rate'])): ?>
                                        <div class="invalid-feedback"><?php echo htmlspecialchars($vitals_errors['heart_rate']); ?></div>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="blood_sugar" class="form-label">Blood Sugar (mg/dL)</label>
                                    <input type="number" step="0.1" class="form-control <?php echo !empty($vitals_errors['blood_sugar']) ? 'is-invalid' : ''; ?>" id="blood_sugar" name="blood_sugar" placeholder="100" min="40" max="600" value="<?php echo isset($vitals_old['blood_sugar']) ? htmlspecialchars($vitals_old['blood_sugar']) : ''; ?>">
                                    <?php if (!empty($vitals_errors['blood_sugar'])): ?>
                                        <div class="invalid-feedback"><?php echo htmlspecialchars($vitals_errors['blood_sugar']); ?></div>
                                    <?php endif; ?>
                                </div>
                                <div class="mb-3">
                                    <label for="temperature" class="form-label">Temperature (°F)</label>
                                    <input type="number" step="0.1" class="form-control <?php echo !empty($vitals_errors['temperature']) ? 'is-invalid' : ''; ?>" id="temperature" name="temperature" placeholder="98.6" min="90" max="110" value="<?php echo isset($vitals_old['temperature']) ? htmlspecialchars($vitals_old['temperature']) : ''; ?>">
                                    <?php if (!empty($vitals_errors['temperature'])): ?>
                                        <div class="invalid-feedback"><?php echo htmlspecialchars($vitals_errors['temperature']); ?></div>
                                    <?php endif; ?>
                                </div>
                                <div class="mb-3">
                                    <label for="weight" class="form-label">Weight (lbs)</label>
                                    <input type="number" step="0.1" class="form-control <?php echo !empty($vitals_errors['weight']) ? 'is-invalid' : ''; ?>" id="weight" name="weight" placeholder="150" min="50" max="1000" value="<?php echo isset($vitals_old['weight']) ? htmlspecialchars($vitals_old['weight']) : ''; ?>">
                                    <?php if (!empty($vitals_errors['weight'])): ?>
                                        <div class="invalid-feedback"><?php echo htmlspecialchars($vitals_errors['weight']); ?></div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label for="vital_notes" class="form-label">Notes</label>
                            <textarea class="form-control <?php echo !empty($vitals_errors['vital_notes']) ? 'is-invalid' : ''; ?>" id="vital_notes" name="vital_notes" rows="3" placeholder="Any additional observations..."><?php echo isset($vitals_old['vital_notes']) ? htmlspecialchars($vitals_old['vital_notes']) : ''; ?></textarea>
                            <?php if (!empty($vitals_errors['vital_notes'])): ?>
                                <div class="invalid-feedback"><?php echo htmlspecialchars($vitals_errors['vital_notes']); ?></div>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="record_vitals" class="btn btn-primary">Record Vitals</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
