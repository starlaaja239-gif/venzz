<?php
require "auth_admin.php";
require "db.php";

if ($_SESSION['role'] !== 'ADMIN') {
    die("ACCESS DENIED");
}

$error = '';

if (isset($_POST['create'])) {
    $user   = trim($_POST['user'] ?? '');
    $pass   = trim($_POST['pass'] ?? '');
    $credit = (float)($_POST['credit'] ?? 0);
    $role   = $_POST['role'] ?? 'RESELLER';

    if (!$user || !$pass) {
        $error = "Form tidak valid";
    } else {
        $stmt = $db->prepare("
            INSERT INTO admin (username, password, credit, role, created_at)
            VALUES (?, ?, ?, ?, NOW())
        ");
        $stmt->bind_param("ssds", $user, $pass, $credit, $role);
        $stmt->execute();

        header("Location: add_admin.php");
        exit;
    }
}

if (isset($_POST['update_credit'])) {
    $id     = (int)$_POST['id'];
    $credit = (float)$_POST['credit'];

    $stmt = $db->prepare("UPDATE admin SET credit=? WHERE id=?");
    $stmt->bind_param("di", $credit, $id);
    $stmt->execute();

    header("Location: add_admin.php");
    exit;
}

if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];

    if ($id == $_SESSION['admin_id']) {
        die("CANNOT DELETE YOURSELF");
    }

    $db->query("DELETE FROM admin WHERE id=$id");
    header("Location: add_admin.php");
    exit;
}

$admins = $db->query("SELECT * FROM admin ORDER BY role DESC, id ASC");
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>dilxVXII | Add Admin</title>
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
    
    .form-card {
        background: rgba(25, 25, 35, 0.95);
        border-radius: 15px;
        border: 1px solid rgba(255, 255, 255, 0.1);
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.5);
        padding: 25px;
        margin-bottom: 20px;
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
    
    .table-dark {
        background: rgba(25, 25, 35, 0.95);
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
    
    .btn-del {
        background: rgba(244, 67, 54, 0.1);
        color: #f44336;
        border: 1px solid rgba(244, 67, 54, 0.3);
        padding: 6px 12px;
        border-radius: 6px;
        text-decoration: none;
        transition: all 0.3s ease;
    }
    
    .btn-del:hover {
        background: #f44336;
        color: white;
    }
    
    .save-btn {
        background: rgba(255, 152, 0, 0.1);
        color: #ff9800;
        border: 1px solid rgba(255, 152, 0, 0.3);
        padding: 6px 12px;
        border-radius: 6px;
        transition: all 0.3s ease;
    }
    
    .save-btn:hover {
        background: #ff9800;
        color: white;
    }
</style>
</head>
<body>
    <div class="main-container">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h1 class="logo-text mb-0">dilxVXII</h1>
                <p class="text-white-50 mb-0">Admin Management</p>
            </div>
            <a href="dashboard.php" class="btn btn-outline-primary">
                <i class="bi bi-arrow-left me-2"></i>Back to Dashboard
            </a>
        </div>

        <div class="form-card">
            <h4 class="mb-4"><i class="bi bi-shield-plus me-2"></i>Add New Admin / Reseller</h4>

            <?php if ($error): ?>
                <div class="alert alert-danger alert-dismissible fade show mb-4" role="alert">
                    <?= htmlspecialchars($error) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <form method="post" class="row g-3">
                <div class="col-md-3">
                    <input name="user" class="form-control" placeholder="Username" required>
                </div>
                <div class="col-md-3">
                    <input name="pass" class="form-control" placeholder="Password" required>
                </div>
                <div class="col-md-2">
                    <select name="role" class="form-select">
                        <option value="RESELLER">RESELLER</option>
                        <option value="ADMIN">ADMIN</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <input type="number" step="0.01" name="credit" class="form-control" placeholder="Credit USD" value="0">
                </div>
                <div class="col-md-2">
                    <button name="create" class="btn btn-primary w-100">Create</button>
                </div>
            </form>
        </div>

        <div class="form-card">
            <h4 class="mb-4"><i class="bi bi-people-fill me-2"></i>Admin / Reseller List</h4>
            
            <div class="table-responsive">
                <table class="table table-dark table-hover">
                    <thead>
                        <tr>
                            <th>Username</th>
                            <th>Role</th>
                            <th>Credit</th>
                            <th>Created</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($a = $admins->fetch_assoc()): ?>
                        <tr>
                            <td>
                                <div class="d-flex align-items-center">
                                    <div class="user-avatar me-3" style="width: 30px; height: 30px; border-radius: 50%; background: linear-gradient(135deg, #2d00f7 0%, #8900f2 100%); display: flex; align-items: center; justify-content: center; color: white; font-weight: bold;">
                                        <?= strtoupper(substr($a['username'], 0, 1)) ?>
                                    </div>
                                    <div>
                                        <strong><?= htmlspecialchars($a['username']) ?></strong>
                                        <?php if ($a['id'] == $_SESSION['admin_id']): ?>
                                        <span class="badge bg-primary ms-2">You</span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <span class="badge <?= $a['role'] === 'ADMIN' ? 'bg-primary' : 'bg-secondary' ?>">
                                    <?= $a['role'] ?>
                                </span>
                            </td>
                            <td>
                                <form method="post" class="d-flex gap-2">
                                    <input type="hidden" name="id" value="<?= $a['id'] ?>">
                                    <input type="number" step="0.01" name="credit" class="form-control form-control-sm" 
                                           value="<?= $a['credit'] ?>" style="max-width: 120px;">
                                    <button class="save-btn btn-sm" name="update_credit">Save</button>
                                </form>
                            </td>
                            <td>
                                <small class="text-white-50">
                                    <?= date('Y-m-d', strtotime($a['created_at'])) ?>
                                </small>
                            </td>
                            <td>
                                <?php if ($a['id'] != $_SESSION['admin_id']): ?>
                                <a class="btn-del btn-sm" 
                                   href="?delete=<?= $a['id'] ?>"
                                   onclick="return confirm('Delete admin/reseller?')">
                                    <i class="bi bi-trash me-1"></i>Delete
                                </a>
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

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>