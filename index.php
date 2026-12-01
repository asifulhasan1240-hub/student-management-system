<?php
require_once __DIR__ . '/includes/auth.php';

if (isLoggedIn()) {
    if (currentUserRole() === 'admin') {
        header("Location: " . BASE_URL . "/admin/dashboard.php");
    } else {
        header("Location: " . BASE_URL . "/student/dashboard.php");
    }
    exit;
}

header("Location: " . BASE_URL . "/auth/login.php");
exit;