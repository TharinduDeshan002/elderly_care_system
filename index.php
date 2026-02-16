<?php
require_once 'includes/auth.php';

$auth = new Auth();

// Redirect to appropriate dashboard if already logged in
if ($auth->isLoggedIn()) {
    $user_type = $auth->getUserType();
    switch($user_type) {
        case 'elderly':
            header("Location: elderly_dashboard.php");
            break;
        case 'family':
            header("Location: family_dashboard.php");
            break;
        case 'caregiver':
            header("Location: caregiver_dashboard.php");
            break;
        default:
            header("Location: login.php");
    }
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Elderly Care Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
        }
        .hero-section {
            color: white;
            text-align: center;
            padding: 4rem 0;
        }
        .feature-card {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: 15px;
            padding: 2rem;
            margin: 1rem 0;
            transition: transform 0.3s ease;
        }
        .feature-card:hover {
            transform: translateY(-5px);
        }
        .login-btn {
            background: rgba(255, 255, 255, 0.2);
            border: 2px solid white;
            color: white;
            padding: 12px 30px;
            border-radius: 50px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        .login-btn:hover {
            background: white;
            color: #667eea;
            transform: translateY(-2px);
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="hero-section">
            <div class="row">
                <div class="col-lg-8 mx-auto">
                    <h1 class="display-4 mb-4">
                        <i class="fas fa-heart-pulse me-3"></i>
                        Elderly Care Management System
                    </h1>
                    <p class="lead mb-5">
                        A comprehensive platform for managing elderly care, medication schedules, 
                        health monitoring, and family communication.
                    </p>
                    <a href="login.php" class="login-btn">
                        <i class="fas fa-sign-in-alt me-2"></i>Login to Dashboard
                    </a>
                    <a href="signup.php" class="login-btn ms-3">
                        <i class="fas fa-user-plus me-2"></i>Create Account
                    </a>
                </div>
            </div>
        </div>

        <div class="row mt-5">
            <div class="col-lg-4">
                <div class="feature-card">
                    <div class="text-center">
                        <i class="fas fa-user fa-3x mb-3"></i>
                        <h4>Elderly Dashboard</h4>
                        <p>Easy-to-use interface for elderly users to manage medications, view health summaries, and send emergency alerts.</p>
                    </div>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="feature-card">
                    <div class="text-center">
                        <i class="fas fa-users fa-3x mb-3"></i>
                        <h4>Family Monitoring</h4>
                        <p>Real-time monitoring of elderly family members' health status, medication adherence, and emergency alerts.</p>
                    </div>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="feature-card">
                    <div class="text-center">
                        <i class="fas fa-user-md fa-3x mb-3"></i>
                        <h4>Caregiver Tools</h4>
                        <p>Comprehensive task management, vital signs recording, and communication tools for professional caregivers.</p>
                    </div>
                </div>
            </div>
        </div>

        <div class="row mt-4">
            <div class="col-lg-12">
                <div class="feature-card">
                    <h4 class="text-center mb-4">
                        <i class="fas fa-star me-2"></i>Key Features
                    </h4>
                    <div class="row">
                        <div class="col-md-3 text-center mb-3">
                            <i class="fas fa-pills fa-2x mb-2"></i>
                            <h6>Medication Management</h6>
                            <small>Automated reminders and tracking</small>
                        </div>
                        <div class="col-md-3 text-center mb-3">
                            <i class="fas fa-heartbeat fa-2x mb-2"></i>
                            <h6>Health Monitoring</h6>
                            <small>Vital signs and health tracking</small>
                        </div>
                        <div class="col-md-3 text-center mb-3">
                            <i class="fas fa-exclamation-triangle fa-2x mb-2"></i>
                            <h6>Emergency Alerts</h6>
                            <small>SOS button and instant notifications</small>
                        </div>
                        <div class="col-md-3 text-center mb-3">
                            <i class="fas fa-comments fa-2x mb-2"></i>
                            <h6>Family Communication</h6>
                            <small>Real-time updates and messaging</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
