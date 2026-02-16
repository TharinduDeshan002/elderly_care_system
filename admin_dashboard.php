<?php
require_once 'includes/auth.php';

$auth = new Auth();
$auth->requireUserType(['admin']);

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Care System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body { background-color: #f8f9fa; }
        .dashboard-header { background: linear-gradient(135deg, #343a40 0%, #212529 100%); color: white; padding: 2rem 0; }
        .card-stat { border-left: 4px solid #0d6efd; }
    </style>
<?php
// Fetch some quick stats
require_once 'config/database.php';
$db = new Database();
$conn = $db->getConnection();

$counts = [
    'users' => 0,
    'elderly' => 0,
    'family' => 0,
    'caregiver' => 0,
    'admin' => 0,
    'alerts' => 0,
    'tasks' => 0,
];

try {
    $counts['users'] = (int)$conn->query("SELECT COUNT(*) FROM users")->fetchColumn();
    foreach (['elderly','family','caregiver','admin'] as $role) {
        $stmt = $conn->prepare("SELECT COUNT(*) FROM users WHERE user_type = :r");
        $stmt->bindParam(':r', $role);
        $stmt->execute();
        $counts[$role] = (int)$stmt->fetchColumn();
    }
    $counts['alerts'] = (int)$conn->query("SELECT COUNT(*) FROM alerts")->fetchColumn();
    $counts['tasks'] = (int)$conn->query("SELECT COUNT(*) FROM tasks")->fetchColumn();
} catch (Exception $e) {
    // ignore
}
?>
<?php
// Analytics data: Users registered per month (last 12 months)
$userTrendLabels = [];
$userTrendCounts = [];
try {
    $trendStmt = $conn->query("SELECT DATE_FORMAT(created_at, '%Y-%m') as ym, COUNT(*) as total FROM users GROUP BY ym ORDER BY ym DESC LIMIT 12");
    $trendRows = $trendStmt->fetchAll(PDO::FETCH_ASSOC);
    $trendRows = array_reverse($trendRows);
    foreach ($trendRows as $row) {
        $userTrendLabels[] = date('M Y', strtotime($row['ym'] . '-01'));
        $userTrendCounts[] = (int)$row['total'];
    }
} catch (Exception $e) {}
?>
<?php
// User type labels and counts for chart
$userTypeLabels = ['Elderly', 'Family', 'Caregiver', 'Admin'];
$userTypeData = [
    (int)$counts['elderly'],
    (int)$counts['family'],
    (int)$counts['caregiver'],
    (int)$counts['admin'],
];
?>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container">
            <a class="navbar-brand" href="#"><i class="fas fa-shield-alt me-2"></i>Admin Dashboard</a>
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

    <div class="dashboard-header">
        <div class="container">
            <h1><i class="fas fa-tools me-2"></i>System Administration</h1>
            <p class="lead mb-0">Manage users, tasks, and alerts</p>
        </div>
    </div>

    <div class="container mt-4">
        <div class="card mb-4">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0"><i class="fas fa-chart-pie me-2"></i>User Type Distribution</h5>
            </div>
            <div class="card-body">
                <canvas id="userTypeChart" height="70"></canvas>
            </div>
        </div>
        <div class="card mb-4">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0"><i class="fas fa-chart-line me-2"></i>User Registration Trend (Last 12 months)</h5>
            </div>
            <div class="card-body">
                <canvas id="userTrendChart" height="70"></canvas>
            </div>
        </div>
        <div class="row g-3">
            <div class="col-md-3">
                <a class="text-decoration-none" href="admin_users.php?filter=all">
                    <div class="card card-stat">
                        <div class="card-body">
                            <h6>Total Users</h6>
                            <h3><?php echo (int)$counts['users']; ?></h3>
                        </div>
                    </div>
                </a>
            </div>
            <div class="col-md-3">
                <a class="text-decoration-none" href="admin_users.php?filter=elderly">
                    <div class="card card-stat">
                        <div class="card-body">
                            <h6>Elderly</h6>
                            <h3><?php echo (int)$counts['elderly']; ?></h3>
                        </div>
                    </div>
                </a>
            </div>
            <div class="col-md-3">
                <a class="text-decoration-none" href="admin_users.php?filter=family">
                    <div class="card card-stat">
                        <div class="card-body">
                            <h6>Family</h6>
                            <h3><?php echo (int)$counts['family']; ?></h3>
                        </div>
                    </div>
                </a>
            </div>
            <div class="col-md-3">
                <a class="text-decoration-none" href="admin_users.php?filter=caregiver">
                    <div class="card card-stat">
                        <div class="card-body">
                            <h6>Caregivers</h6>
                            <h3><?php echo (int)$counts['caregiver']; ?></h3>
                        </div>
                    </div>
                </a>
            </div>
        </div>

        <div class="row g-3 mt-1">
            <div class="col-md-3">
                <a class="text-decoration-none" href="admin_users.php?filter=admin">
                    <div class="card card-stat">
                        <div class="card-body">
                            <h6>Admins</h6>
                            <h3><?php echo (int)$counts['admin']; ?></h3>
                        </div>
                    </div>
                </a>
            </div>
            <div class="col-md-3">
                <div class="card card-stat">
                    <div class="card-body">
                        <h6>Total Tasks</h6>
                        <h3><?php echo (int)$counts['tasks']; ?></h3>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card card-stat">
                    <div class="card-body">
                        <h6>Total Alerts</h6>
                        <h3><?php echo (int)$counts['alerts']; ?></h3>
                    </div>
                </div>
            </div>
        </div>

        <div class="card mt-4">
            <div class="card-header">
                <h5><i class="fas fa-compass me-2"></i>Navigation</h5>
            </div>
            <div class="card-body">
                <div class="row g-2">
                    <div class="col-md-3"><a class="btn btn-outline-primary w-100" href="elderly_dashboard.php">Elderly Dashboard</a></div>
                    <div class="col-md-3"><a class="btn btn-outline-primary w-100" href="family_dashboard.php">Family Dashboard</a></div>
                    <div class="col-md-3"><a class="btn btn-outline-primary w-100" href="caregiver_dashboard.php">Caregiver Dashboard</a></div>
                    <div class="col-md-3"><a class="btn btn-outline-secondary w-100" href="index.php">Home</a></div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.3.0/dist/chart.umd.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const ctx = document.getElementById('userTypeChart').getContext('2d');
            new window.Chart(ctx, {
                type: 'bar', // change to 'pie' if you want pie chart
                data: {
                    labels: <?php echo json_encode($userTypeLabels); ?>,
                    datasets: [{
                        label: 'Number of Users',
                        data: <?php echo json_encode($userTypeData); ?>,
                        backgroundColor: [
                            'rgba(13,110,253,0.7)', // blue
                            'rgba(40,167,69,0.7)',  // green
                            'rgba(255,193,7,0.7)',  // yellow
                            'rgba(108,117,125,0.7)' // gray
                        ],
                        borderColor: [
                            '#0d6efd','#28a745','#ffc107','#6c757d'
                        ],
                        borderWidth: 1
                    }]
                },
                options: {
                    plugins: {
                        legend: { display: false }
                    },
                    scales: {
                        y: { beginAtZero: true, ticks: { color: '#212529' }, grid: { color: '#e9ecef' } },
                        x: { ticks: { color: '#212529' }, grid: { display: false } }
                    }
                }
            });

            const userTrendCtx = document.getElementById('userTrendChart').getContext('2d');
            new window.Chart(userTrendCtx, {
                type: 'line',
                data: {
                    labels: <?php echo json_encode($userTrendLabels); ?>,
                    datasets: [{
                        label: 'Users Registered',
                        data: <?php echo json_encode($userTrendCounts); ?>,
                        borderColor: '#0d6efd',
                        backgroundColor: 'rgba(13,110,253,0.1)',
                        fill: true,
                        tension: 0.3,
                        pointBackgroundColor: '#fff',
                        pointBorderColor: '#0d6efd',
                        pointRadius: 5,
                    }]
                },
                options: {
                    plugins: {
                        legend: { display: false },
                    },
                    scales: {
                        y: { beginAtZero: true, ticks: { color: '#212529' }, grid: { color: '#e9ecef' } },
                        x: { ticks: { color: '#212529' }, grid: { display: false } }
                    }
                }
            });
        });
    </script>
</body>
</html>


