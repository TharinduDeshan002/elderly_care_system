<?php
require_once 'includes/auth.php';
require_once 'config/database.php';

$auth = new Auth();
$auth->requireUserType(['admin']);

$db = new Database();
$conn = $db->getConnection();

$success_message = '';
$error_message = '';

$allowed_roles = ['elderly','family','caregiver','admin'];
$filter = $_GET['filter'] ?? 'all';
if ($filter !== 'all' && !in_array($filter, $allowed_roles, true)) {
    $filter = 'all';
}

// Handle delete
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_user'])) {
    $user_id = (int)($_POST['user_id'] ?? 0);
    if ($user_id <= 0) {
        $error_message = 'Invalid user.';
    } elseif ($user_id === (int)$_SESSION['user_id']) {
        $error_message = 'You cannot delete your own account.';
    } else {
        try {
            $stmt = $conn->prepare("DELETE FROM users WHERE id = :id");
            $stmt->bindParam(':id', $user_id);
            if ($stmt->execute()) {
                $success_message = 'User deleted successfully.';
            } else {
                $error_message = 'Failed to delete user.';
            }
        } catch (Exception $e) {
            $error_message = 'Delete failed: ' . $e->getMessage();
        }
    }
}

// Handle save (edit)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_user'])) {
    $user_id = (int)($_POST['user_id'] ?? 0);
    $full_name = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $user_type = $_POST['user_type'] ?? '';
    $is_active = isset($_POST['is_active']) ? 1 : 0;

    // Validations
    if ($user_id <= 0) {
        $error_message = 'Invalid user.';
    } elseif ($full_name === '' || preg_match('/\d/', $full_name)) {
        $error_message = 'Full name is required and cannot contain numbers.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error_message = 'Invalid email address.';
    } elseif ($phone !== '' && !preg_match('/^\d{10}$/', $phone)) {
        $error_message = 'Phone must be exactly 10 digits or left empty.';
    } elseif (!in_array($user_type, $allowed_roles, true)) {
        $error_message = 'Invalid role selected.';
    } else {
        try {
            $sql = "UPDATE users SET full_name = :full_name, email = :email, phone = :phone, user_type = :user_type, is_active = :is_active WHERE id = :id";
            $stmt = $conn->prepare($sql);
            $stmt->bindParam(':full_name', $full_name);
            $stmt->bindParam(':email', $email);
            $stmt->bindParam(':phone', $phone);
            $stmt->bindParam(':user_type', $user_type);
            $stmt->bindParam(':is_active', $is_active, PDO::PARAM_INT);
            $stmt->bindParam(':id', $user_id);
            if ($stmt->execute()) {
                $success_message = 'User updated successfully.';
            } else {
                $error_message = 'Failed to update user.';
            }
        } catch (Exception $e) {
            $error_message = 'Update failed: ' . $e->getMessage();
        }
    }
}

// If editing, fetch that user
$edit_user = null;
if (isset($_GET['edit'])) {
    $edit_id = (int)$_GET['edit'];
    if ($edit_id > 0) {
        $stmt = $conn->prepare("SELECT id, username, email, full_name, phone, user_type, is_active FROM users WHERE id = :id");
        $stmt->bindParam(':id', $edit_id);
        $stmt->execute();
        $edit_user = $stmt->fetch(PDO::FETCH_ASSOC);
    }
}

// List users
if ($filter === 'all') {
    $listStmt = $conn->prepare("SELECT id, username, email, full_name, phone, user_type, is_active, created_at FROM users ORDER BY id DESC");
} else {
    $listStmt = $conn->prepare("SELECT id, username, email, full_name, phone, user_type, is_active, created_at FROM users WHERE user_type = :ut ORDER BY id DESC");
    $listStmt->bindParam(':ut', $filter);
}
$listStmt->execute();
$users = $listStmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Users - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container">
            <a class="navbar-brand" href="admin_dashboard.php"><i class="fas fa-shield-alt me-2"></i>Admin</a>
            <div class="navbar-nav ms-auto">
                <a class="btn btn-outline-light btn-sm" href="logout.php"><i class="fas fa-sign-out-alt me-1"></i>Logout</a>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h3 class="mb-0"><i class="fas fa-users me-2"></i>Users <?php echo $filter !== 'all' ? '(' . htmlspecialchars(ucfirst($filter)) . ')' : ''; ?></h3>
            <div>
                <a href="admin_users.php?filter=all" class="btn btn-sm btn-outline-secondary">All</a>
                <a href="admin_users.php?filter=elderly" class="btn btn-sm btn-outline-secondary">Elderly</a>
                <a href="admin_users.php?filter=family" class="btn btn-sm btn-outline-secondary">Family</a>
                <a href="admin_users.php?filter=caregiver" class="btn btn-sm btn-outline-secondary">Caregivers</a>
                <a href="admin_users.php?filter=admin" class="btn btn-sm btn-outline-secondary">Admins</a>
            </div>
        </div>

        <?php if ($success_message): ?>
            <div class="alert alert-success"><i class="fas fa-check-circle me-2"></i><?php echo htmlspecialchars($success_message); ?></div>
        <?php endif; ?>
        <?php if ($error_message): ?>
            <div class="alert alert-danger"><i class="fas fa-exclamation-triangle me-2"></i><?php echo htmlspecialchars($error_message); ?></div>
        <?php endif; ?>

        <?php if ($edit_user): ?>
            <div class="card mb-4">
                <div class="card-header"><i class="fas fa-edit me-2"></i>Edit User (ID: <?php echo (int)$edit_user['id']; ?>)</div>
                <div class="card-body">
                    <form method="POST">
                        <input type="hidden" name="user_id" value="<?php echo (int)$edit_user['id']; ?>">
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label">Username</label>
                                <input type="text" class="form-control" value="<?php echo htmlspecialchars($edit_user['username']); ?>" disabled>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Full Name</label>
                                <input type="text" class="form-control" name="full_name" required pattern="^[A-Za-z\s'.-]+$" value="<?php echo htmlspecialchars($edit_user['full_name']); ?>">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Email</label>
                                <input type="email" class="form-control" name="email" required value="<?php echo htmlspecialchars($edit_user['email']); ?>">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Phone</label>
                                <input type="tel" class="form-control" name="phone" inputmode="numeric" pattern="^\d{10}$" maxlength="10" value="<?php echo htmlspecialchars($edit_user['phone']); ?>">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Role</label>
                                <select class="form-select" name="user_type" required>
                                    <?php foreach ($allowed_roles as $r): ?>
                                        <option value="<?php echo $r; ?>" <?php echo $edit_user['user_type']===$r?'selected':''; ?>><?php echo ucfirst($r); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-4 d-flex align-items-end">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="is_active" name="is_active" <?php echo ((int)$edit_user['is_active']===1)?'checked':''; ?>>
                                    <label class="form-check-label" for="is_active">Active</label>
                                </div>
                            </div>
                        </div>
                        <div class="mt-3">
                            <button type="submit" class="btn btn-primary" name="save_user"><i class="fas fa-save me-1"></i>Save</button>
                            <a href="admin_users.php?filter=<?php echo urlencode($filter); ?>" class="btn btn-secondary"><i class="fas fa-times me-1"></i>Cancel</a>
                        </div>
                    </form>
                </div>
            </div>
        <?php endif; ?>

        <div class="card">
            <div class="card-header"><i class="fas fa-list me-2"></i>Registered Users</div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-sm align-middle">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Username</th>
                                <th>Full Name</th>
                                <th>Email</th>
                                <th>Phone</th>
                                <th>Role</th>
                                <th>Status</th>
                                <th>Created</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($users as $u): ?>
                                <tr>
                                    <td><?php echo (int)$u['id']; ?></td>
                                    <td><?php echo htmlspecialchars($u['username']); ?></td>
                                    <td><?php echo htmlspecialchars($u['full_name']); ?></td>
                                    <td><?php echo htmlspecialchars($u['email']); ?></td>
                                    <td><?php echo htmlspecialchars($u['phone']); ?></td>
                                    <td><span class="badge bg-secondary"><?php echo htmlspecialchars(ucfirst($u['user_type'])); ?></span></td>
                                    <td><?php echo ((int)$u['is_active']===1)?'<span class="badge bg-success">Active</span>':'<span class="badge bg-danger">Inactive</span>'; ?></td>
                                    <td><?php echo htmlspecialchars($u['created_at']); ?></td>
                                    <td class="text-end">
                                        <a class="btn btn-sm btn-outline-primary" href="admin_users.php?filter=<?php echo urlencode($filter); ?>&edit=<?php echo (int)$u['id']; ?>"><i class="fas fa-edit"></i></a>
                                        <?php if ((int)$u['id'] !== (int)$_SESSION['user_id']): ?>
                                            <form method="POST" class="d-inline" onsubmit="return confirm('Delete this user?');">
                                                <input type="hidden" name="user_id" value="<?php echo (int)$u['id']; ?>">
                                                <button type="submit" name="delete_user" class="btn btn-sm btn-outline-danger"><i class="fas fa-trash"></i></button>
                                            </form>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>


