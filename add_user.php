<?php
require "auth_admin.php";
require "db.php";

$PRICE_USD = [
    1  => 0.70,
    3  => 1.40,
    5  => 2.10,
    7  => 2.40,
    10 => 4.30,
    30 => 6.80
];

$adminId = (int)$_SESSION['admin_id'];
$admin = $db->query("SELECT id, credit, role FROM admin WHERE id=$adminId")->fetch_assoc();

if (!$admin) {
    die("ADMIN INVALID");
}

$owner_id = ($admin['role'] === 'RESELLER') ? $adminId : 0;
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user  = trim($_POST['user'] ?? '');
    $pass  = trim($_POST['pass'] ?? '');
    $days  = (int)($_POST['days'] ?? 0);
    $limit = (int)($_POST['limit'] ?? 1);
    $role  = $_POST['role'] ?? 'BR_MODS';

    if (!$user || !$pass || $days <= 0 || $limit <= 0) {
        $error = "Form tidak valid";
    } elseif (!isset($PRICE_USD[$days])) {
        $error = "Paket tidak tersedia";
    } else {
        $price = $PRICE_USD[$days];

        if ($admin['credit'] < $price) {
            $error = "SALDO USD tidak cukup";
        } else {
            $db->begin_transaction();
            try {
                $stmt = $db->prepare("
                    INSERT INTO users (owner_id, admin_id, username, password, expire, device_limit, role)
                    VALUES (?, ?, ?, ?, DATE_ADD(NOW(), INTERVAL ? DAY), ?, ?)
                ");
                $stmt->bind_param("iisssis", $owner_id, $adminId, $user, $pass, $days, $limit, $role);
                $stmt->execute();

                $db->query("UPDATE admin SET credit = credit - $price WHERE id = $adminId");
                $db->commit();
                header("Location: dashboard.php");
                exit;
            } catch (Exception $e) {
                $db->rollback();
                $error = "Gagal membuat user";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>dilxVXII | Add User</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap-dark-5@1.1.3/dist/css/bootstrap-dark.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
<style>
    body {
        background: linear-gradient(135deg, #0f0f23 0%, #1a1a2e 100%);
        min-height: 100vh;
    }
    
    .main-container {
        max-width: 600px;
        margin: 0 auto;
        padding: 20px;
    }
    
    .form-card {
        background: rgba(25, 25, 35, 0.95);
        border-radius: 15px;
        border: 1px solid rgba(255, 255, 255, 0.1);
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.5);
        padding: 30px;
    }
    
    .form-header {
        text-align: center;
        margin-bottom: 30px;
        padding-bottom: 20px;
        border-bottom: 1px solid rgba(255, 255, 255, 0.1);
    }
    
    .logo-text {
        font-family: 'Arial Black', sans-serif;
        font-size: 1.8rem;
        background: linear-gradient(90deg, #2d00f7, #8900f2);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        background-clip: text;
    }
    
    .credit-badge {
        background: linear-gradient(135deg, #2d00f7 0%, #8900f2 100%);
        color: white;
        padding: 8px 16px;
        border-radius: 20px;
        font-weight: bold;
        display: inline-block;
        margin: 10px 0;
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
    
    .package-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
        gap: 10px;
        margin: 20px 0;
    }
    
    .package-option {
        background: rgba(255, 255, 255, 0.03);
        border: 2px solid rgba(255, 255, 255, 0.1);
        border-radius: 10px;
        padding: 15px;
        text-align: center;
        cursor: pointer;
        transition: all 0.3s ease;
    }
    
    .package-option:hover {
        border-color: #2d00f7;
        transform: translateY(-2px);
    }
    
    .package-option.selected {
        border-color: #2d00f7;
        background: rgba(45, 0, 247, 0.1);
    }
    
    .btn-submit {
        background: linear-gradient(135deg, #2d00f7 0%, #8900f2 100%);
        border: none;
        padding: 12px;
        font-weight: 600;
        width: 100%;
        margin-top: 20px;
        transition: all 0.3s ease;
    }
    
    .btn-submit:hover {
        transform: translateY(-2px);
        box-shadow: 0 5px 20px rgba(45, 0, 247, 0.4);
    }
    
    .price-tag {
        color: #00c853;
        font-weight: bold;
        margin-top: 5px;
    }
</style>
</head>
<body>
    <div class="main-container">
        <div class="form-card">
            <div class="form-header">
                <div class="logo-text">dilxVXII</div>
                <p class="text-white-50 mb-2">Add New User</p>
                <div class="credit-badge">
                    <i class="bi bi-wallet2 me-2"></i> Balance: $<?= number_format($admin['credit'], 2) ?>
                </div>
            </div>

            <?php if ($error): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="bi bi-exclamation-triangle-fill me-2"></i><?= htmlspecialchars($error) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <form method="post" id="addUserForm">
                <div class="mb-4">
                    <label class="form-label text-white-50">Username</label>
                    <div class="input-group">
                        <span class="input-group-text bg-dark border-end-0">
                            <i class="bi bi-person-fill text-primary"></i>
                        </span>
                        <input type="text" class="form-control border-start-0" name="user" required>
                    </div>
                </div>

                <div class="mb-4">
                    <label class="form-label text-white-50">Password</label>
                    <div class="input-group">
                        <span class="input-group-text bg-dark border-end-0">
                            <i class="bi bi-lock-fill text-primary"></i>
                        </span>
                        <input type="password" class="form-control border-start-0" name="pass" required>
                    </div>
                </div>

                <div class="mb-4">
                    <label class="form-label text-white-50">Select Package</label>
                    <div class="package-grid">
                        <?php foreach ($PRICE_USD as $days => $price): ?>
                        <div class="package-option" data-days="<?= $days ?>">
                            <div class="fw-bold"><?= $days ?> Day<?= $days > 1 ? 's' : '' ?></div>
                            <div class="price-tag">$<?= number_format($price, 2) ?></div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <input type="hidden" name="days" id="selectedDays" value="1" required>
                </div>

                <div class="row g-3 mb-4">
                    <div class="col-md-6">
                        <label class="form-label text-white-50">Device Limit</label>
                        <div class="input-group">
                            <span class="input-group-text bg-dark border-end-0">
                                <i class="bi bi-phone-fill text-primary"></i>
                            </span>
                            <input type="number" class="form-control border-start-0" name="limit" 
                                   value="1" min="1" max="10" required>
                        </div>
                    </div>
                    
                    <div class="col-md-6">
                        <label class="form-label text-white-50">Role/Type</label>
                        <select class="form-select" name="role">
                            <option value="BR_MODS" selected>BR MODS</option>
                            <option value="VIP_MODS">VIP MODS</option>
                            <option value="PREMIUM">PREMIUM</option>
                        </select>
                    </div>
                </div>

                <div class="mb-4">
                    <div class="card bg-dark border-secondary">
                        <div class="card-body">
                            <h6 class="card-title"><i class="bi bi-receipt me-2"></i>Order Summary</h6>
                            <hr class="my-2">
                            <div class="d-flex justify-content-between mb-2">
                                <span class="text-white-50">Package:</span>
                                <span id="summaryDays">1 Day</span>
                            </div>
                            <div class="d-flex justify-content-between mb-2">
                                <span class="text-white-50">Price:</span>
                                <span class="text-success fw-bold" id="summaryPrice">$0.70</span>
                            </div>
                            <div class="d-flex justify-content-between mb-2">
                                <span class="text-white-50">Your Balance:</span>
                                <span>$<?= number_format($admin['credit'], 2) ?></span>
                            </div>
                            <hr class="my-2">
                            <div class="d-flex justify-content-between">
                                <span class="fw-bold">Remaining Balance:</span>
                                <span class="fw-bold" id="remainingBalance">$<?= number_format($admin['credit'] - 0.70, 2) ?></span>
                            </div>
                        </div>
                    </div>
                </div>

                <button type="submit" class="btn btn-submit">
                    <i class="bi bi-person-plus-fill me-2"></i>Create User
                </button>

                <div class="text-center mt-3">
                    <a href="dashboard.php" class="text-primary text-decoration-none">
                        <i class="bi bi-arrow-left me-1"></i>Back to Dashboard
                    </a>
                </div>
            </form>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const PRICES = <?= json_encode($PRICE_USD) ?>;
        const userCredit = <?= $admin['credit'] ?>;
        
        document.querySelectorAll('.package-option').forEach(option => {
            option.addEventListener('click', function() {
                document.querySelectorAll('.package-option').forEach(opt => {
                    opt.classList.remove('selected');
                });
                
                this.classList.add('selected');
                
                const days = this.dataset.days;
                document.getElementById('selectedDays').value = days;
                
                const price = PRICES[days];
                document.getElementById('summaryDays').textContent = days + ' Day' + (days > 1 ? 's' : '');
                document.getElementById('summaryPrice').textContent = '$' + price.toFixed(2);
                document.getElementById('remainingBalance').textContent = '$' + (userCredit - price).toFixed(2);
            });
        });
        
        document.querySelector('.package-option').click();
        
        document.querySelector('input[name="limit"]').addEventListener('input', function() {
            if (this.value > 10) this.value = 10;
            if (this.value < 1) this.value = 1;
        });
    </script>
</body>
</html>