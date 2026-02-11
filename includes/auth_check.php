<?php
require_once 'config.php';

if(!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit;
}

// Role-based access control
$allowed_roles = ['admin']; // Default to admin pages
if(strpos($_SERVER['PHP_SELF'], '/teacher/') !== false) {
    $allowed_roles = ['teacher','admin'];
}

if(!in_array($_SESSION['role'], $allowed_roles)) {
    header("HTTP/1.1 403 Forbidden");
    exit("Access denied");
}
?>