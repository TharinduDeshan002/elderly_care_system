<?php
require_once 'includes/auth.php';
require_once 'config/database.php';

$auth = new Auth();
$error_message = '';

// Ensure admin role and default admin user exist (one-time bootstrap)
try {
    $db = new Database();
    $conn = $db->getConnection();
    // Extend enum to include 'admin' if missing
    $enumCheck = $conn->query("SHOW COLUMNS FROM users LIKE 'user_type'")->fetch(PDO::FETCH_ASSOC);
    if ($enumCheck && isset($enumCheck['Type']) && strpos($enumCheck['Type'], "'admin'") === false) {
        $conn->exec("ALTER TABLE users MODIFY user_type ENUM('elderly','family','caregiver','admin') NOT NULL");
    }
    // Create default admin if not exists
    $stmt = $conn->prepare("SELECT id FROM users WHERE user_type='admin' LIMIT 1");
    $stmt->execute();
    if ($stmt->rowCount() === 0) {
        $defaultUsername = 'admin';
        $defaultEmail = 'admin@example.com';
        $defaultPasswordHash = password_hash('Admin@123', PASSWORD_DEFAULT);
        $insert = $conn->prepare("INSERT INTO users (username, password, email, full_name, phone, user_type) VALUES (:u, :p, :e, :n, :ph, 'admin')");
        $fullName = 'System Administrator';
        $phone = '';
        $insert->bindParam(':u', $defaultUsername);
        $insert->bindParam(':p', $defaultPasswordHash);
        $insert->bindParam(':e', $defaultEmail);
        $insert->bindParam(':n', $fullName);
        $insert->bindParam(':ph', $phone);
        $insert->execute();
    }
} catch (Exception $e) {
    // Silently ignore bootstrap errors to avoid blocking login
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';
    
    if ($auth->login($username, $password)) {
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
            case 'admin':
                header("Location: admin_dashboard.php");
                break;
            default:
                header("Location: index.php");
        }
        exit();
    } else {
        $error_message = "Invalid username or password";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Elderly Care System - Login</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
        }
        .login-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            overflow: hidden;
        }
        .login-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 2rem;
            text-align: center;
        }
        .login-body {
            padding: 2rem;
        }
        .btn-login {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            padding: 12px;
            font-weight: 600;
        }
        .demo-credentials {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 1rem;
            margin-top: 1rem;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-6 col-lg-4">
                <div class="login-card">
                    <div class="login-header">
                        <h3><i class="fas fa-heart-pulse me-2"></i>Elderly Care System</h3>
                        <p class="mb-0">Secure Login Portal</p>
                    </div>
                    <div class="login-body">
                        <?php if ($error_message): ?>
                            <div class="alert alert-danger" role="alert">
                                <i class="fas fa-exclamation-triangle me-2"></i><?php echo $error_message; ?>
                            </div>
                        <?php endif; ?>
                        
                        <form method="POST">
                            <div class="mb-3">
                                <label for="username" class="form-label">Username</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="fas fa-user"></i></span>
                                    <input type="text" class="form-control" id="username" name="username" required>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label for="password" class="form-label">Password</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="fas fa-lock"></i></span>
                                    <input type="password" class="form-control" id="password" name="password" required>
                                </div>
                            </div>
                            
                            <button type="submit" class="btn btn-primary btn-login w-100">
                                <i class="fas fa-sign-in-alt me-2"></i>Login
                            </button>
                        </form>
                        
                        
                        <div class="text-center mt-3">
                            <p class="mb-0">Don't have an account? 
                                <a href="signup.php" class="text-decoration-none">
                                    <i class="fas fa-user-plus me-1"></i>Sign up here
                                </a>
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
