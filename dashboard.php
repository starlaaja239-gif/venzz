<?php
session_start();
if (!isset($_SESSION['admin_id'])) {
    die("ACCESS DENIED");
}

require "db.php";

$id = (int)$_SESSION['admin_id'];
$stmtAuth = $db->prepare("SELECT role, username, credit FROM admin WHERE id = ? LIMIT 1");
$stmtAuth->bind_param("i", $id);
$stmtAuth->execute();
$authRes = $stmtAuth->get_result();

if ($authRes->num_rows === 0) {
    session_unset();
    session_destroy();
    header("Location: login.php");
    exit;
}

$row = $authRes->fetch_assoc();
$_SESSION['role'] = $row['role'];
$_SESSION['username'] = $row['username'];
$_SESSION['credit'] = $row['credit'];

date_default_timezone_set("Asia/Jakarta");

$role = $_SESSION['role'];
$ownerId = (int)$_SESSION['admin_id'];
$now = strtotime("now");

if ($role === 'ADMIN') {
    $usersRes = $db->query("SELECT * FROM users ORDER BY expire ASC");
    $totalUsers = $db->query("SELECT COUNT(*) as total FROM users")->fetch_assoc()['total'];
    $activeUsers = $db->query("SELECT COUNT(*) as total FROM users WHERE expire > NOW()")->fetch_assoc()['total'];
    $totalAdmins = $db->query("SELECT COUNT(*) as total FROM admin")->fetch_assoc()['total'];
} else {
    $stmt = $db->prepare("SELECT * FROM users WHERE owner_id = ? ORDER BY expire ASC");
    $stmt->bind_param("i", $ownerId);
    $stmt->execute();
    $usersRes = $stmt->get_result();
    
    $stmt = $db->prepare("SELECT COUNT(*) as total FROM users WHERE owner_id = ?");
    $stmt->bind_param("i", $ownerId);
    $stmt->execute();
    $totalUsers = $stmt->get_result()->fetch_assoc()['total'];
    
    $stmt = $db->prepare("SELECT COUNT(*) as total FROM users WHERE owner_id = ? AND expire > NOW()");
    $stmt->bind_param("i", $ownerId);
    $stmt->execute();
    $activeUsers = $stmt->get_result()->fetch_assoc()['total'];
    
    $totalAdmins = 0;
}
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>dilxVXII | Dashboard</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap-dark-5@1.1.3/dist/css/bootstrap-dark.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.4/css/dataTables.bootstrap5.min.css">
<style>
    :root {
        --primary-gradient: linear-gradient(135deg, #2d00f7 0%, #8900f2 100%);
        --dark-bg: #0a0a0f;
        --darker-bg: #050508;
        --card-bg: rgba(20, 20, 30, 0.9);
    }
    
    body {
        background: var(--dark-bg);
        color: #e0e0e0;
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        min-height: 100vh;
    }
    
    .sidebar {
        background: var(--darker-bg);
        width: 250px;
        min-height: 100vh;
        position: fixed;
        left: 0;
        top: 0;
        border-right: 1px solid rgba(255, 255, 255, 0.05);
        padding: 20px 0;
    }
    
    .main-content {
        margin-left: 250px;
        padding: 20px;
    }
    
    .nav-logo {
        padding: 20px;
        text-align: center;
        border-bottom: 1px solid rgba(255, 255, 255, 0.05);
        margin-bottom: 20px;
    }
    
    .logo-text {
        font-family: 'Arial Black', sans-serif;
        font-size: 1.8rem;
        background: var(--primary-gradient);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        background-clip: text;
    }
    
    .nav-link {
        color: #b0b0b0;
        padding: 12px 20px;
        margin: 5px 10px;
        border-radius: 8px;
        transition: all 0.3s ease;
    }
    
    .nav-link:hover, .nav-link.active {
        background: var(--primary-gradient);
        color: white;
        transform: translateX(5px);
    }
    
    .nav-link i {
        width: 20px;
        margin-right: 10px;
    }
    
    .stat-card {
        background: var(--card-bg);
        border-radius: 12px;
        padding: 20px;
        border: 1px solid rgba(255, 255, 255, 0.05);
        transition: transform 0.3s ease;
    }
    
    .stat-card:hover {
        transform: translateY(-5px);
        border-color: rgba(45, 0, 247, 0.3);
    }
    
    .stat-icon {
        width: 50px;
        height: 50px;
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.5rem;
        margin-bottom: 15px;
    }
    
    .stat-value {
        font-size: 2rem;
        font-weight: bold;
        background: var(--primary-gradient);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        background-clip: text;
    }
    
    .table-dark {
        background: var(--card-bg);
        border-radius: 10px;
        overflow: hidden;
    }
    
    .table-dark th {
        background: rgba(45, 0, 247, 0.1);
        border: none;
        padding: 15px;
        color: #8900f2;
        font-weight: 600;
    }
    
    .table-dark td {
        border-color: rgba(255, 255, 255, 0.05);
        padding: 12px 15px;
        vertical-align: middle;
    }
    
    .badge-status {
        padding: 5px 12px;
        border-radius: 20px;
        font-size: 0.85em;
        font-weight: 500;
    }
    
    .badge-active {
        background: rgba(0, 200, 83, 0.1);
        color: #00c853;
    }
    
    .badge-expired {
        background: rgba(244, 67, 54, 0.1);
        color: #f44336;
    }
    
    .btn-action {
        padding: 5px 12px;
        border-radius: 6px;
        font-size: 0.85em;
        transition: all 0.3s ease;
    }
    
    .btn-reset {
        background: rgba(255, 152, 0, 0.1);
        color: #ff9800;
        border: 1px solid rgba(255, 152, 0, 0.3);
    }
    
    .btn-reset:hover {
        background: #ff9800;
        color: white;
    }
    
    .btn-delete {
        background: rgba(244, 67, 54, 0.1);
        color: #f44336;
        border: 1px solid rgba(244, 67, 54, 0.3);
    }
    
    .btn-delete:hover {
        background: #f44336;
        color: white;
    }
    
    .user-avatar {
        width: 40px;
        height: 40px;
        border-radius: 50%;
        background: var(--primary-gradient);
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        font-weight: bold;
    }
    
    @media (max-width: 768px) {
        .sidebar {
            width: 100%;
            position: relative;
            min-height: auto;
        }
        .main-content {
            margin-left: 0;
        }
    }
</style>
</head>
<body>
    <div class="sidebar d-none d-md-block">
        <div class="nav-logo">
            <div class="logo-text">dilxVXII</div>
            <small class="text-white-50">Admin Panel</small>
        </div>
        
        <div class="user-info text-center mb-4">
            <div class="user-avatar d-inline-flex">
                <?= strtoupper(substr($_SESSION['username'], 0, 1)) ?>
            </div>
            <h6 class="mt-2 mb-1"><?= htmlspecialchars($_SESSION['username']) ?></h6>
            <small class="text-white-50"><?= $_SESSION['role'] ?></small>
        </div>
        
        <nav class="nav flex-column">
            <a href="dashboard.php" class="nav-link active">
                <i class="bi bi-speedometer2"></i> Dashboard
            </a>
            <a href="add_user.php" class="nav-link">
                <i class="bi bi-person-plus"></i> Add User
            </a>
            <?php if ($role === 'ADMIN'): ?>
            <a href="add_admin.php" class="nav-link">
                <i class="bi bi-shield-plus"></i> Add Admin/Reseller
            </a>
            <?php endif; ?>
            <a href="credit.php" class="nav-link">
                <i class="bi bi-credit-card"></i> Credit
            </a>
            <a href="reports.php" class="nav-link">
                <i class="bi bi-bar-chart"></i> Reports
            </a>
            <a href="settings.php" class="nav-link">
                <i class="bi bi-gear"></i> Settings
            </a>
            <div class="mt-4"></div>
            <a href="logout.php" class="nav-link text-danger">
                <i class="bi bi-box-arrow-right"></i> Logout
            </a>
        </nav>
    </div>

    <div class="main-content">
        <div class="d-md-none d-flex justify-content-between align-items-center mb-4">
            <button class="btn btn-outline-primary" type="button" data-bs-toggle="offcanvas" data-bs-target="#mobileSidebar">
                <i class="bi bi-list"></i>
            </button>
            <div class="logo-text">dilxVXII</div>
            <div class="user-avatar">
                <?= strtoupper(substr($_SESSION['username'], 0, 1)) ?>
            </div>
        </div>

        <div class="row g-4 mb-4">
            <div class="col-md-3 col-6">
                <div class="stat-card">
                    <div class="stat-icon" style="background: rgba(45, 0, 247, 0.1); color: #2d00f7;">
                        <i class="bi bi-people-fill"></i>
                    </div>
                    <h6 class="text-white-50 mb-2">Total Users</h6>
                    <div class="stat-value"><?= $totalUsers ?></div>
                </div>
            </div>
            
            <div class="col-md-3 col-6">
                <div class="stat-card">
                    <div class="stat-icon" style="background: rgba(0, 200, 83, 0.1); color: #00c853;">
                        <i class="bi bi-check-circle-fill"></i>
                    </div>
                    <h6 class="text-white-50 mb-2">Active Users</h6>
                    <div class="stat-value"><?= $activeUsers ?></div>
                </div>
            </div>
            
            <div class="col-md-3 col-6">
                <div class="stat-card">
                    <div class="stat-icon" style="background: rgba(137, 0, 242, 0.1); color: #8900f2;">
                        <i class="bi bi-shield-fill"></i>
                    </div>
                    <h6 class="text-white-50 mb-2">Total Admins</h6>
                    <div class="stat-value"><?= $totalAdmins ?></div>
                </div>
            </div>
            
            <div class="col-md-3 col-6">
                <div class="stat-card">
                    <div class="stat-icon" style="background: rgba(255, 193, 7, 0.1); color: #ffc107;">
                        <i class="bi bi-currency-dollar"></i>
                    </div>
                    <h6 class="text-white-50 mb-2">Your Credit</h6>
                    <div class="stat-value">$<?= number_format($_SESSION['credit'], 2) ?></div>
                </div>
            </div>
        </div>

        <div class="card border-0 shadow-sm mb-4" style="background: var(--card-bg);">
            <div class="card-header border-0 d-flex justify-content-between align-items-center">
                <h5 class="mb-0"><i class="bi bi-list-ul me-2"></i>User Management</h5>
                <div>
                    <?php if ($role === 'ADMIN'): ?>
                        <a href="add_user.php" class="btn btn-sm btn-primary me-2">
                            <i class="bi bi-person-plus"></i> Add User
                        </a>
                        <a href="add_admin.php" class="btn btn-sm btn-outline-primary">
                            <i class="bi bi-shield-plus"></i> Add Admin
                        </a>
                    <?php elseif ($role === 'RESELLER'): ?>
                        <a href="add_user.php" class="btn btn-sm btn-primary">
                            <i class="bi bi-person-plus"></i> Add User
                        </a>
                    <?php endif; ?>
                </div>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-dark table-hover" id="userTable">
                        <thead>
                            <tr>
                                <th>Username</th>
                                <th>Expire Date</th>
                                <th>Status</th>
                                <th>Devices</th>
                                <th>Limit</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($u = $usersRes->fetch_assoc()): ?>
                            <?php
                                $expireTs = strtotime($u['expire']);
                                $isExpired = ($expireTs <= $now);
                                
                                $stmtDev = $db->prepare("SELECT COUNT(*) AS total FROM user_devices WHERE user_id = ?");
                                $stmtDev->bind_param("i", $u['id']);
                                $stmtDev->execute();
                                $devRes = $stmtDev->get_result()->fetch_assoc();
                                $deviceCount = (int)$devRes['total'];
                            ?>
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <div class="user-avatar me-3" style="width: 30px; height: 30px; font-size: 0.8rem;">
                                            <?= strtoupper(substr($u['username'], 0, 1)) ?>
                                        </div>
                                        <div>
                                            <strong><?= htmlspecialchars($u['username']) ?></strong>
                                            <br>
                                            <small class="text-white-50">ID: <?= $u['id'] ?></small>
                                        </div>
                                    </div>
                                </td>
                                
                                <td>
                                    <span class="d-block"><?= date('d M Y', strtotime($u['expire'])) ?></span>
                                    <small class="text-white-50"><?= date('H:i:s', strtotime($u['expire'])) ?></small>
                                </td>
                                
                                <td>
                                    <span class="badge-status <?= $isExpired ? 'badge-expired' : 'badge-active' ?>">
                                        <i class="bi <?= $isExpired ? 'bi-x-circle' : 'bi-check-circle' ?> me-1"></i>
                                        <?= $isExpired ? 'Expired' : 'Active' ?>
                                    </span>
                                </td>
                                
                                <td>
                                    <div class="progress" style="height: 8px; width: 100px;">
                                        <div class="progress-bar <?= $deviceCount >= $u['device_limit'] ? 'bg-danger' : 'bg-success' ?>" 
                                             role="progressbar" 
                                             style="width: <?= min(100, ($deviceCount / $u['device_limit']) * 100) ?>%">
                                        </div>
                                    </div>
                                    <small><?= $deviceCount ?> / <?= $u['device_limit'] ?></small>
                                </td>
                                
                                <td>
                                    <span class="badge bg-dark"><?= $u['device_limit'] ?></span>
                                </td>
                                
                                <td>
                                    <?php if ($role === 'ADMIN'): ?>
                                    <div class="btn-group btn-group-sm">
                                        <a href="reset.php?id=<?= $u['id'] ?>" class="btn btn-action btn-reset" title="Reset Devices">
                                            <i class="bi bi-arrow-clockwise"></i>
                                        </a>
                                        <a href="extend.php?id=<?= $u['id'] ?>" class="btn btn-action" style="background: rgba(33, 150, 243, 0.1); color: #2196f3; border: 1px solid rgba(33, 150, 243, 0.3);" title="Extend">
                                            <i class="bi bi-calendar-plus"></i>
                                        </a>
                                        <a href="delete.php?id=<?= $u['id'] ?>" 
                                           class="btn btn-action btn-delete" 
                                           title="Delete"
                                           onclick="return confirm('Delete user?')">
                                            <i class="bi bi-trash"></i>
                                        </a>
                                    </div>
                                    <?php else: ?>
                                    <span class="text-white-50">-</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="row g-4">
            <div class="col-md-6">
                <div class="stat-card">
                    <h6><i class="bi bi-info-circle me-2"></i>System Information</h6>
                    <hr class="my-2">
                    <div class="row">
                        <div class="col-6">
                            <small class="text-white-50">Server Time</small>
                            <div class="fw-bold"><?= date('Y-m-d H:i:s') ?></div>
                        </div>
                        <div class="col-6">
                            <small class="text-white-50">Timezone</small>
                            <div class="fw-bold">Asia/Jakarta (WIB)</div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-md-6">
                <div class="stat-card">
                    <h6><i class="bi bi-graph-up me-2"></i>Quick Actions</h6>
                    <hr class="my-2">
                    <div class="d-grid gap-2">
                        <a href="add_user.php" class="btn btn-primary btn-sm">
                            <i class="bi bi-plus-circle"></i> Create New User
                        </a>
                        <a href="reports.php" class="btn btn-outline-primary btn-sm">
                            <i class="bi bi-download"></i> Export Report
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="offcanvas offcanvas-start d-md-none" tabindex="-1" id="mobileSidebar" style="background: var(--darker-bg);">
        <div class="offcanvas-header border-bottom">
            <div class="logo-text">dilxVXII</div>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas"></button>
        </div>
        <div class="offcanvas-body">
            <div class="user-info text-center mb-4">
                <div class="user-avatar d-inline-flex">
                    <?= strtoupper(substr($_SESSION['username'], 0, 1)) ?>
                </div>
                <h6 class="mt-2 mb-1"><?= htmlspecialchars($_SESSION['username']) ?></h6>
                <small class="text-white-50"><?= $_SESSION['role'] ?></small>
            </div>
            
            <nav class="nav flex-column">
                <a href="dashboard.php" class="nav-link active" data-bs-dismiss="offcanvas">
                    <i class="bi bi-speedometer2"></i> Dashboard
                </a>
                <a href="add_user.php" class="nav-link" data-bs-dismiss="offcanvas">
                    <i class="bi bi-person-plus"></i> Add User
                </a>
                <?php if ($role === 'ADMIN'): ?>
                <a href="add_admin.php" class="nav-link" data-bs-dismiss="offcanvas">
                    <i class="bi bi-shield-plus"></i> Add Admin/Reseller
                </a>
                <?php endif; ?>
                <a href="credit.php" class="nav-link" data-bs-dismiss="offcanvas">
                    <i class="bi bi-credit-card"></i> Credit
                </a>
                <a href="reports.php" class="nav-link" data-bs-dismiss="offcanvas">
                    <i class="bi bi-bar-chart"></i> Reports
                </a>
                <a href="settings.php" class="nav-link" data-bs-dismiss="offcanvas">
                    <i class="bi bi-gear"></i> Settings
                </a>
                <div class="mt-4"></div>
                <a href="logout.php" class="nav-link text-danger" data-bs-dismiss="offcanvas">
                    <i class="bi bi-box-arrow-right"></i> Logout
                </a>
            </nav>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.4/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.4/js/dataTables.bootstrap5.min.js"></script>
    <script>
        $(document).ready(function() {
            $('#userTable').DataTable({
                pageLength: 10,
                order: [[1, 'asc']],
                language: {
                    search: "Search users:",
                    lengthMenu: "Show _MENU_ entries",
                    info: "Showing _START_ to _END_ of _TOTAL_ users"
                }
            });
        });
    </script>
</body>
</html>