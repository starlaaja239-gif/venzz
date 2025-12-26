<?php
require "auth_admin.php";
require "db.php";

$adminId = (int)$_SESSION['admin_id'];
$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_password'])) {
        $current = $_POST['current_password'] ?? '';
        $new = $_POST['new_password'] ?? '';
        $confirm = $_POST['confirm_password'] ?? '';
        
        if (empty($current) || empty($new) || empty($confirm)) {
            $error = "All fields are required";
        } elseif ($new !== $confirm) {
            $error = "New passwords don't match";
        } elseif (strlen($new) < 6) {
            $error = "Password must be at least 6 characters";
        } else {
            $stmt = $db->prepare("SELECT password FROM admin WHERE id = ?");
            $stmt->bind_param("i", $adminId);
            $stmt->execute();
            $result = $stmt->get_result()->fetch_assoc();
            
            if ($result && $current === $result['password']) {
                $stmt = $db->prepare("UPDATE admin SET password = ? WHERE id = ?");
                $stmt->bind_param("si", $new, $adminId);
                if ($stmt->execute()) {
                    $success = "Password updated successfully";
                } else {
                    $error = "Failed to update password";
                }
            } else {
                $error = "Current password is incorrect";
            }
        }
    }
}

$admin = $db->query("SELECT * FROM admin WHERE id = $adminId")->fetch_assoc();
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>dilxVXII | Settings</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap-dark-5@1.1.3/dist/css/bootstrap-dark.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
<style>
    body {
        background: linear-gradient(135deg, #0f0f23 0%, #1a1a2e 100%);
        min-height: 100vh;
    }
    
    .main-container {
        max-width: 800px;
        margin: 0 auto;
        padding: 20px;
    }
    
    .settings-card {
        background: rgba(25, 25, 35, 0.95);
        border-radius: 15px;
        border: 1px solid rgba(255, 255, 255, 0.1);
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.5);
        padding: 30px;
    }
    
    .logo-text {
        font-family: 'Arial Black', sans-serif;
        font-size: 1.8rem;
        background: linear-gradient(90deg, #2d00f7, #8900f2);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        background-clip: text;
    }
    
    .form-control {
        background: rgba(255, 255, 255, 0.05);
        border: 1px solid rgba(255, 255, 255, 0.1);
        color: #fff;
        padding: 12px 15px;
    }
    
    .form-control:focus {
        background: rgba(255, 255, 255, 0.08);
        border-color: #2d00f7;
        color: #fff;
        box-shadow: 0 0 0 0.25rem rgba(45, 0, 247, 0.25);
    }
    
    .btn-primary {
        background: linear-gradient(135deg, #2d00f7 0%, #8900f2 100%);
        border: none;
        padding: 12px;
        font-weight: 600;
        transition: all 0.3s ease;
    }
    
    .btn-primary:hover {
        transform: translateY(-2px);
        box-shadow: 0 5px 20px rgba(45, 0, 247, 0.4);
    }
    
    .profile-info {
        background: rgba(255, 255, 255, 0.05);
        border-radius: 10px;
        padding: 20px;
        margin-bottom: 30px;
    }
</style>
</head>
<body>
    <div class="main-container">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h1 class="logo-text mb-0">dilxVXII</h1>
                <p class="text-white-50 mb-0">Settings</p>
            </div>
            <a href="dashboard.php" class="btn btn-outline-primary">
                <i class="bi bi-arrow-left me-2"></i>Back to Dashboard
            </a>
        </div>
        
        <div class="settings-card">
            <?php if ($success): ?>
                <div class="alert alert-success alert-dismissible fade show mb-4" role="alert">
                    <?= htmlspecialchars($success) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            
            <?php if ($error): ?>
                <div class="alert alert-danger alert-dismissible fade show mb-4" role="alert">
                    <?= htmlspecialchars($error) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            
            <div class="profile-info">
                <h5 class="mb-3"><i class="bi bi-person-circle me-2"></i>Profile Information</h5>
                <div class="row">
                    <div class="col-md-6">
                        <small class="text-white-50">Username</small>
                        <div class="fw-bold"><?= htmlspecialchars($admin['username']) ?></div>
                    </div>
                    <div class="col-md-6">
                        <small class="text-white-50">Role</small>
                        <div class="fw-bold"><?= $admin['role'] ?></div>
                    </div>
                    <div class="col-md-6 mt-3">
                        <small class="text-white-50">Credit Balance</small>
                        <div class="fw-bold text-success">$<?= number_format($admin['credit'], 2) ?></div>
                    </div>
                    <div class="col-md-6 mt-3">
                        <small class="text-white-50">Account Created</small>
                        <div class="fw-bold"><?= date('Y-m-d', strtotime($admin['created_at'])) ?></div>
                    </div>
                </div>
            </div>
            
            <div class="mb-5">
                <h5 class="mb-4"><i class="bi bi-shield-lock me-2"></i>Change Password</h5>
                <form method="post">
                    <div class="row g-3">
                        <div class="col-md-12">
                            <input type="password" class="form-control" name="current_password" 
                                   placeholder="Current Password" required>
                        </div>
                        <div class="col-md-6">
                            <input type="password" class="form-control" name="new_password" 
                                   placeholder="New Password" required>
                        </div>
                        <div class="col-md-6">
                            <input type="password" class="form-control" name="confirm_password" 
                                   placeholder="Confirm New Password" required>
                        </div>
                        <div class="col-md-12">
                            <button type="submit" name="update_password" class="btn btn-primary w-100">
                                <i class="bi bi-key me-2"></i>Update Password
                            </button>
                        </div>
                    </div>
                </form>
            </div>
            
            <div class="mt-5 pt-4 border-top">
                <h5 class="mb-3"><i class="bi bi-info-circle me-2"></i>System Information</h5>
                <div class="row">
                    <div class="col-md-6">
                        <small class="text-white-50">PHP Version</small>
                        <div class="fw-bold"><?= phpversion() ?></div>
                    </div>
                    <div class="col-md-6">
                        <small class="text-white-50">Server Time</small>
                        <div class="fw-bold"><?= date('Y-m-d H:i:s') ?></div>
                    </div>
                    <div class="col-md-6 mt-3">
                        <small class="text-white-50">Timezone</small>
                        <div class="fw-bold">Asia/Jakarta (WIB)</div>
                    </div>
                    <div class="col-md-6 mt-3">
                        <small class="text-white-50">Session ID</small>
                        <div class="fw-bold"><?= session_id() ?></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>