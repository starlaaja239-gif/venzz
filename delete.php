<?php
session_start();
if (($_SESSION['role'] ?? '') !== 'ADMIN') {
    die("ACCESS DENIED");
}

require "auth_admin.php";
require "db.php";

if (!isset($_GET['id'])) {
    die("INVALID REQUEST");
}

$user_id = (int)$_GET['id'];

$db->begin_transaction();

try {
    $stmt = $db->prepare("DELETE FROM user_devices WHERE user_id=?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();

    $stmt = $db->prepare("DELETE FROM users WHERE id=?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();

    $db->commit();
} catch (Exception $e) {
    $db->rollback();
    die("FAILED");
}

header("Location: dashboard.php");
exit;
?>