<?php
require "auth_admin.php";
require "db.php";

$adminId = (int)$_SESSION['admin_id'];
$role = $_SESSION['role'];

$admin = $db->query("SELECT * FROM admin WHERE id = $adminId")->fetch_assoc();

if ($role === 'ADMIN') {
    $transactions = $db->query("
        SELECT * FROM credit_transactions 
        ORDER BY created_at DESC 
        LIMIT 50
    ");
} else {
    $transactions = $db->query("
        SELECT * FROM credit_transactions 
        WHERE admin_id = $adminId 
        ORDER BY created_at DESC 
        LIMIT 50
    ");
}

if ($role === 'ADMIN' && isset($_POST['add_credit'])) {
    $targetId = (int)$_POST['target_id'];
    $amount = (float)$_POST['amount'];
    $description = trim($_POST['description']);
    
    $db->begin_transaction();
    try {
        $db->query("UPDATE admin SET credit = credit + $amount WHERE id = $targetId");
        
        $stmt = $db->prepare("
            INSERT INTO credit_transactions (admin_id, target_id, amount, type, description, created_at)
            VALUES (?, ?, ?, 'ADD', ?, NOW())
        ");
        $stmt->bind_param("iids", $adminId, $targetId, $amount, $description);
        $stmt->execute();
        
        $db->commit();
        header("Location: credit.php");
        exit;
    } catch (Exception $e) {
        $db->rollback();
        $error = "Failed to add credit";
    }
}

$allAdmins = [];
if ($role === 'ADMIN') {
    $allAdmins = $db->query("SELECT id, username, role, credit FROM admin ORDER BY role DESC, username ASC");
}
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>dilxVXII | Credit Management</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap-dark-5@1.1.3/dist/css/bootstrap-dark.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
<style>
    body {
        background: linear-gradient(135deg, #0f0f23 0%, #1a1a2e 100%);
        min-height: 100vh;
    }
    
    .main-container {
        max-width: 1200px;
        margin: 0 auto;
        padding: 20px;
    }
    
    .stat-card {
        background: rgba(25, 25, 35, 0.95);
        border-radius: 15px;
        border: 1px solid rgba(255, 255, 255, 0.1);
        padding: 25px;
        margin-bottom: 20px;
        transition: transform 0.3s ease;
    }
    
    .stat-card:hover {
        transform: translateY(-5px);
        border-color: rgba(45, 0, 247, 0.3);
    }
    
    .credit-display {
        font-size: 2.5rem;
        font-weight: bold;
        background: linear-gradient(90deg, #2d00f7, #8900f2);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        background-clip: text;
    }
    
    .table-dark {
        background: rgba(25, 25, 35, 0.95);
        border-radius: 10px;
        overflow: hidden;
    }
    
    .badge-add {
        background: rgba(0, 200, 83, 0.1);
        color: #00c853;
    }
    
    .badge-deduct {
        background: rgba(244, 67, 54, 0.1);
        color: #f44336;
    }
</style>
</head>
<body>
    <div class="main-container">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h1 class="logo-text mb-0" style="font-family: 'Arial Black', sans-serif; font-size: 2rem; background: linear-gradient(90deg, #2d00f7, #8900f2); -webkit-background-clip: text; -webkit-text-fill-color: transparent; background-clip: text;">
                    dilxVXII
                </h1>
                <p class="text-white-50 mb-0">Credit Management</p>
            </div>
            <a href="dashboard.php" class="btn btn-outline-primary">
                <i class="bi bi-arrow-left me-2"></i>Back to Dashboard
            </a>
        </div>

        <div class="row g-4 mb-4">
            <div class="col-md-6">
                <div class="stat-card">
                    <h5><i class="bi bi-wallet2 me-2"></i>Your Credit Balance</h5>
                    <div class="credit-display mt-3">$<?= number_format($admin['credit'], 2) ?></div>
                    <div class="text-white-50 mt-2">
                        <i class="bi bi-person-badge me-1"></i><?= $_SESSION['role'] ?>
                    </div>
                </div>
            </div>
            
            <?php if ($role === 'ADMIN'): ?>
            <div class="col-md-6">
                <div class="stat-card">
                    <h5><i class="bi bi-plus-circle me-2"></i>Add Credit</h5>
                    <form method="post" class="mt-3">
                        <div class="mb-3">
                            <select class="form-select" name="target_id" required>
                                <option value="">Select User</option>
                                <?php while ($adm = $allAdmins->fetch_assoc()): ?>
                                <option value="<?= $adm['id'] ?>">
                                    <?= htmlspecialchars($adm['username']) ?> (<?= $adm['role'] ?>) - $<?= number_format($adm['credit'], 2) ?>
                                </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <input type="number" step="0.01" min="0.01" class="form-control" 
                                   name="amount" placeholder="Amount (USD)" required>
                        </div>
                        <div class="mb-3">
                            <textarea class="form-control" name="description" 
                                      placeholder="Description" rows="2"></textarea>
                        </div>
                        <button type="submit" name="add_credit" class="btn btn-primary w-100">
                            <i class="bi bi-plus-lg me-2"></i>Add Credit
                        </button>
                    </form>
                </div>
            </div>
            <?php endif; ?>
        </div>

        <div class="stat-card">
            <h5><i class="bi bi-clock-history me-2"></i>Transaction History</h5>
            <div class="table-responsive mt-3">
                <table class="table table-dark table-hover">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <?php if ($role === 'ADMIN'): ?><th>User</th><?php endif; ?>
                            <th>Type</th>
                            <th>Amount</th>
                            <th>Description</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($transactions->num_rows > 0): ?>
                            <?php while ($trans = $transactions->fetch_assoc()): ?>
                            <tr>
                                <td><?= date('Y-m-d H:i', strtotime($trans['created_at'])) ?></td>
                                <?php if ($role === 'ADMIN'): ?>
                                <td>
                                    <?php 
                                    $target = $db->query("SELECT username FROM admin WHERE id = " . $trans['target_id'])->fetch_assoc();
                                    echo htmlspecialchars($target['username'] ?? 'N/A');
                                    ?>
                                </td>
                                <?php endif; ?>
                                <td>
                                    <span class="badge <?= $trans['type'] === 'ADD' ? 'badge-add' : 'badge-deduct' ?>">
                                        <?= $trans['type'] ?>
                                    </span>
                                </td>
                                <td class="<?= $trans['type'] === 'ADD' ? 'text-success' : 'text-danger' ?>">
                                    <?= $trans['type'] === 'ADD' ? '+' : '-' ?>$<?= number_format($trans['amount'], 2) ?>
                                </td>
                                <td><?= htmlspecialchars($trans['description']) ?></td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="<?= $role === 'ADMIN' ? '5' : '4' ?>" class="text-center text-white-50">
                                    No transactions found
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>