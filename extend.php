<?php
require "auth_admin.php";
require "db.php";

if ($_SESSION['role'] !== 'ADMIN') {
    die("ACCESS DENIED");
}

$userId = (int)$_GET['id'] ?? 0;
$error = '';
$success = '';

$user = $db->query("SELECT * FROM users WHERE id = $userId")->fetch_assoc();

if (!$user) {
    die("User not found");
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $days = (int)$_POST['days'];
    
    if ($days <= 0) {
        $error = "Invalid number of days";
    } else {
        $newExpire = date('Y-m-d H:i:s', strtotime($user['expire'] . " + $days days"));
        
        $stmt = $db->prepare("UPDATE users SET expire = ? WHERE id = ?");
        $stmt->bind_param("si", $newExpire, $userId);
        
        if ($stmt->execute()) {
            $success = "Subscription extended successfully!";
            $db->query("
                INSERT INTO credit_transactions (admin_id, target_id, amount, type, description, created_at)
                VALUES ({$_SESSION['admin_id']}, {$user['admin_id']}, 0, 'EXTEND', 'Extended subscription by $days days', NOW())
            ");
        } else {
            $error = "Failed to extend subscription";
        }
    }
}
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>dilxVXII | Extend Subscription</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap-dark-5@1.1.3/dist/css/bootstrap-dark.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
<style>
    body {
        background: linear-gradient(135deg, #0f0f23 0%, #1a1a2e 100%);
        min-height: 100vh;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    
    .extend-card {
        background: rgba(25, 25, 35, 0.95);
        border-radius: 15px;
        border: 1px solid rgba(255, 255, 255, 0.1);
        padding: 30px;
        width: 100%;
        max-width: 500px;
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.5);
    }
    
    .user-info {
        background: rgba(255, 255, 255, 0.05);
        border-radius: 10px;
        padding: 15px;
        margin-bottom: 20px;
    }
    
    .btn-extend {
        background: linear-gradient(135deg, #2d00f7 0%, #8900f2 100%);
        border: none;
        padding: 12px;
        font-weight: 600;
        width: 100%;
        margin-top: 20px;
    }
</style>
</head>
<body>
    <div class="extend-card">
        <h3 class="text-center mb-4">
            <i class="bi bi-calendar-plus text-primary me-2"></i>Extend Subscription
        </h3>
        
        <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <?= htmlspecialchars($error) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <?= htmlspecialchars($success) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <div class="user-info">
            <h5><?= htmlspecialchars($user['username']) ?></h5>
            <div class="row">
                <div class="col-6">
                    <small class="text-white-50">Current Expiry</small>
                    <div class="fw-bold"><?= date('d M Y H:i', strtotime($user['expire'])) ?></div>
                </div>
                <div class="col-6">
                    <small class="text-white-50">Status</small>
                    <div class="fw-bold <?= strtotime($user['expire']) > time() ? 'text-success' : 'text-danger' ?>">
                        <?= strtotime($user['expire']) > time() ? 'Active' : 'Expired' ?>
                    </div>
                </div>
            </div>
        </div>
        
        <form method="post">
            <div class="mb-4">
                <label class="form-label text-white-50">Extend by (days)</label>
                <select class="form-select" name="days" required>
                    <option value="1">1 Day</option>
                    <option value="3">3 Days</option>
                    <option value="7">7 Days</option>
                    <option value="15">15 Days</option>
                    <option value="30">30 Days</option>
                    <option value="60">60 Days</option>
                    <option value="90">90 Days</option>
                    <option value="180">180 Days</option>
                    <option value="365">365 Days</option>
                </select>
            </div>
            
            <div class="mb-4">
                <div class="card bg-dark border-secondary">
                    <div class="card-body">
                        <h6>New Expiry Date</h6>
                        <div id="newExpiry" class="fw-bold text-success">
                            <?= date('d M Y H:i', strtotime($user['expire'] . ' + 1 day')) ?>
                        </div>
                        <small class="text-white-50">Preview based on selected days</small>
                    </div>
                </div>
            </div>
            
            <div class="d-flex gap-3">
                <a href="dashboard.php" class="btn btn-outline-secondary flex-grow-1">
                    <i class="bi bi-arrow-left me-2"></i>Cancel
                </a>
                <button type="submit" class="btn btn-extend flex-grow-1">
                    <i class="bi bi-check-circle me-2"></i>Extend
                </button>
            </div>
        </form>
    </div>

    <script>
        document.querySelector('select[name="days"]').addEventListener('change', function() {
            const currentExpiry = '<?= $user['expire'] ?>';
            const days = parseInt(this.value);
            
            const currentDate = new Date(currentExpiry);
            currentDate.setDate(currentDate.getDate() + days);
            
            const formattedDate = currentDate.toLocaleDateString('en-US', {
                day: 'numeric',
                month: 'short',
                year: 'numeric',
                hour: '2-digit',
                minute: '2-digit'
            });
            
            document.getElementById('newExpiry').textContent = formattedDate;
        });
    </script>
</body>
</html>