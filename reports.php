<?php
require "auth_admin.php";
require "db.php";

$role = $_SESSION['role'];
$adminId = (int)$_SESSION['admin_id'];

$startDate = $_GET['start_date'] ?? date('Y-m-01');
$endDate = $_GET['end_date'] ?? date('Y-m-d');

if ($role === 'ADMIN') {
    $totalUsers = $db->query("SELECT COUNT(*) as total FROM users WHERE DATE(created_at) BETWEEN '$startDate' AND '$endDate'")->fetch_assoc()['total'];
    
    $activeUsers = $db->query("SELECT COUNT(*) as total FROM users WHERE expire > NOW() AND DATE(created_at) BETWEEN '$startDate' AND '$endDate'")->fetch_assoc()['total'];
    
    $revenue = $db->query("
        SELECT SUM(amount) as total 
        FROM credit_transactions 
        WHERE type = 'DEDUCT' 
        AND DATE(created_at) BETWEEN '$startDate' AND '$endDate'
    ")->fetch_assoc()['total'] ?? 0;
    
    $growthData = $db->query("
        SELECT DATE(created_at) as date, COUNT(*) as count 
        FROM users 
        WHERE DATE(created_at) BETWEEN '$startDate' AND '$endDate'
        GROUP BY DATE(created_at) 
        ORDER BY date ASC
    ");
} else {
    $totalUsers = $db->query("SELECT COUNT(*) as total FROM users WHERE owner_id = $adminId AND DATE(created_at) BETWEEN '$startDate' AND '$endDate'")->fetch_assoc()['total'];
    
    $activeUsers = $db->query("SELECT COUNT(*) as total FROM users WHERE owner_id = $adminId AND expire > NOW() AND DATE(created_at) BETWEEN '$startDate' AND '$endDate'")->fetch_assoc()['total'];
    
    $revenue = $db->query("
        SELECT SUM(amount) as total 
        FROM credit_transactions 
        WHERE target_id = $adminId 
        AND type = 'DEDUCT'
        AND DATE(created_at) BETWEEN '$startDate' AND '$endDate'
    ")->fetch_assoc()['total'] ?? 0;
    
    $growthData = $db->query("
        SELECT DATE(created_at) as date, COUNT(*) as count 
        FROM users 
        WHERE owner_id = $adminId 
        AND DATE(created_at) BETWEEN '$startDate' AND '$endDate'
        GROUP BY DATE(created_at) 
        ORDER BY date ASC
    ");
}

if (isset($_GET['export'])) {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="reports_' . date('Y-m-d') . '.csv"');
    
    $output = fopen('php://output', 'w');
    fputcsv($output, ['Date', 'New Users', 'Active Users', 'Revenue']);
    
    if ($role === 'ADMIN') {
        $exportData = $db->query("
            SELECT 
                DATE(created_at) as date,
                COUNT(*) as new_users,
                SUM(CASE WHEN expire > NOW() THEN 1 ELSE 0 END) as active_users,
                SUM(ct.amount) as revenue
            FROM users u
            LEFT JOIN credit_transactions ct ON DATE(u.created_at) = DATE(ct.created_at) AND ct.type = 'DEDUCT'
            WHERE DATE(u.created_at) BETWEEN '$startDate' AND '$endDate'
            GROUP BY DATE(u.created_at)
            ORDER BY date ASC
        ");
    } else {
        $exportData = $db->query("
            SELECT 
                DATE(created_at) as date,
                COUNT(*) as new_users,
                SUM(CASE WHEN expire > NOW() THEN 1 ELSE 0 END) as active_users,
                0 as revenue
            FROM users 
            WHERE owner_id = $adminId 
            AND DATE(created_at) BETWEEN '$startDate' AND '$endDate'
            GROUP BY DATE(created_at)
            ORDER BY date ASC
        ");
    }
    
    while ($row = $exportData->fetch_assoc()) {
        fputcsv($output, $row);
    }
    
    fclose($output);
    exit;
}
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>dilxVXII | Reports</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap-dark-5@1.1.3/dist/css/bootstrap-dark.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<style>
    body {
        background: linear-gradient(135deg, #0f0f23 0%, #1a1a2e 100%);
        min-height: 100vh;
    }
    
    .main-container {
        max-width: 1400px;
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
    
    .chart-container {
        position: relative;
        height: 300px;
        margin: 20px 0;
    }
    
    .filter-card {
        background: rgba(25, 25, 35, 0.95);
        border-radius: 10px;
        padding: 20px;
        margin-bottom: 20px;
    }
    
    .export-btn {
        background: linear-gradient(135deg, #2d00f7 0%, #8900f2 100%);
        border: none;
        padding: 10px 20px;
        border-radius: 8px;
        color: white;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        transition: all 0.3s ease;
    }
    
    .export-btn:hover {
        transform: translateY(-2px);
        box-shadow: 0 5px 20px rgba(45, 0, 247, 0.4);
        color: white;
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
                <p class="text-white-50 mb-0">Reports & Analytics</p>
            </div>
            <div>
                <a href="dashboard.php" class="btn btn-outline-primary me-2">
                    <i class="bi bi-arrow-left me-2"></i>Dashboard
                </a>
                <a href="reports.php?export=1&start_date=<?= $startDate ?>&end_date=<?= $endDate ?>" class="export-btn">
                    <i class="bi bi-download me-1"></i>Export CSV
                </a>
            </div>
        </div>

        <div class="filter-card">
            <form method="get" class="row g-3 align-items-end">
                <div class="col-md-4">
                    <label class="form-label text-white-50">Start Date</label>
                    <input type="date" class="form-control" name="start_date" value="<?= $startDate ?>" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label text-white-50">End Date</label>
                    <input type="date" class="form-control" name="end_date" value="<?= $endDate ?>" required>
                </div>
                <div class="col-md-4">
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="bi bi-filter me-2"></i>Apply Filter
                    </button>
                </div>
            </form>
        </div>

        <div class="row g-4 mb-4">
            <div class="col-md-4">
                <div class="stat-card text-center">
                    <i class="bi bi-people-fill text-primary" style="font-size: 2.5rem;"></i>
                    <h3 class="mt-3"><?= $totalUsers ?></h3>
                    <p class="text-white-50 mb-0">Total Users Created</p>
                    <small class="text-primary">Between <?= $startDate ?> to <?= $endDate ?></small>
                </div>
            </div>
            
            <div class="col-md-4">
                <div class="stat-card text-center">
                    <i class="bi bi-check-circle-fill text-success" style="font-size: 2.5rem;"></i>
                    <h3 class="mt-3"><?= $activeUsers ?></h3>
                    <p class="text-white-50 mb-0">Active Users</p>
                    <small class="text-success"><?= $totalUsers > 0 ? round(($activeUsers / $totalUsers) * 100, 2) : 0 ?>% Active Rate</small>
                </div>
            </div>
            
            <div class="col-md-4">
                <div class="stat-card text-center">
                    <i class="bi bi-currency-dollar text-warning" style="font-size: 2.5rem;"></i>
                    <h3 class="mt-3">$<?= number_format($revenue, 2) ?></h3>
                    <p class="text-white-50 mb-0">Total Revenue</p>
                    <?php if ($role === 'ADMIN'): ?>
                    <small class="text-warning">From all transactions</small>
                    <?php else: ?>
                    <small class="text-warning">Your credit usage</small>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="stat-card">
            <h5><i class="bi bi-table me-2"></i>Detailed Report</h5>
            <div class="table-responsive mt-3">
                <table class="table table-dark table-hover">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>New Users</th>
                            <th>Active Users</th>
                            <th>Expired Users</th>
                            <?php if ($role === 'ADMIN'): ?><th>Revenue</th><?php endif; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $growthData->data_seek(0);
                        while ($row = $growthData->fetch_assoc()): 
                            $expired = $db->query("
                                SELECT COUNT(*) as expired 
                                FROM users 
                                WHERE DATE(created_at) = '{$row['date']}' 
                                AND expire <= NOW()
                            ")->fetch_assoc()['expired'];
                        ?>
                        <tr>
                            <td><?= $row['date'] ?></td>
                            <td><?= $row['count'] ?></td>
                            <td class="text-success"><?= $row['count'] - $expired ?></td>
                            <td class="text-danger"><?= $expired ?></td>
                            <?php if ($role === 'ADMIN'): ?>
                            <td class="text-warning">
                                <?php
                                $dayRevenue = $db->query("
                                    SELECT SUM(amount) as total 
                                    FROM credit_transactions 
                                    WHERE DATE(created_at) = '{$row['date']}' 
                                    AND type = 'DEDUCT'
                                ")->fetch_assoc()['total'] ?? 0;
                                echo '$' . number_format($dayRevenue, 2);
                                ?>
                            </td>
                            <?php endif; ?>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>
</html>