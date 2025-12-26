<?php
session_start();
require "db.php";

$error = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $u = $_POST['user'] ?? '';
    $p = $_POST['pass'] ?? '';

    $stmt = $db->prepare("SELECT * FROM admin WHERE username=? AND password=?");
    $stmt->bind_param("ss", $u, $p);
    $stmt->execute();
    $res = $stmt->get_result()->fetch_assoc();

    if ($res) {
        $_SESSION['admin_id'] = $res['id'];

        // ===== FIX UTAMA =====
        $_SESSION['role'] = $res['role']; // ADMIN / RESELLER
        // ====================

        header("Location: dashboard.php");
        exit;
    } else {
        $error = true;
    }
}
?>
<!doctype html>
<html lang="en">
<head>

<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">

<title>Venz Mod Pane - Login</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
<link href="https://mrlightdva.online/assets/css/natacode.css" rel="stylesheet">

<script src="https://code.jquery.com/jquery-3.6.0.js"></script>

</head>

<body class="d-flex flex-column min-vh-100">

<nav class="navbar navbar-expand-md navbar-dark bg-primary shadow-sm">
    <div class="container px-3">
        <span class="navbar-brand d-flex align-items-center">
            <i class="bi bi-box px-2"></i> Venz Mod Panel
        </span>
    </div>
</nav>

<main class="flex-grow-1">
<div class="container p-3 py-4 mb-3" id="content">
<div class="row justify-content-center pt-5">
<div class="col-lg-4">

<?php if (!$error): ?>
<div class="alert alert-secondary alert-dismissible fade show" role="alert">
    Welcome Friend
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<?php if ($error): ?>
<div class="alert alert-danger">
    Login gagal
</div>
<?php endif; ?>

<div class="card shadow-sm mb-5">
<div class="card-header h5 p-3">
    Login
</div>

<div class="card-body">
<form method="post">

<div class="form-group mb-3">
    <label>Username</label>
    <input type="text" class="form-control mt-2" name="user" required>
</div>

<div class="form-group mb-3">
    <label>Password</label>
    <input type="password" class="form-control mt-2" name="pass" required>
</div>

<div class="form-group mb-2">
    <button type="submit" class="btn btn-outline-secondary w-100">
        <i class="bi bi-box-arrow-in-right"></i> Login
    </button>
</div>

</form>
</div>
</div>

</div>
</div>
</div>
</main>

<footer class="bg-light border-top py-3 text-muted mt-auto">
<div class="container d-flex justify-content-center">
    <small>&copy; <?= date('Y') ?> VENZ XITERZ</small>
</div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>