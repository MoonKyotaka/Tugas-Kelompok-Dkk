<?php
require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm_logout'])) {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    session_unset();
    session_destroy();
    header('Location: login.php');
    exit;
}

$backUrl = $_GET['from'] ?? $_POST['from'] ?? (($_SESSION['role'] ?? '') === 'admin' ? 'admin_dashboard.php' : 'student_dashboard.php');
$safeBackUrl = basename(parse_url((string)$backUrl, PHP_URL_PATH) ?: '');
if ($safeBackUrl === '' || $safeBackUrl === 'logout.php') {
    $safeBackUrl = (($_SESSION['role'] ?? '') === 'admin') ? 'admin_dashboard.php' : 'student_dashboard.php';
}

header('Location: ' . $safeBackUrl);
exit;