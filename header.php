<?php
require_once __DIR__ . '/../config/config.php';
$pageTitle = $pageTitle ?? APP_NAME;
$role = $_SESSION['role'] ?? null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle) ?> - <?= APP_NAME ?></title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
</head>
<body>
<div class="app-wrapper">
    <?php if (isset($_SESSION['user_id'])): ?>
    <aside class="sidebar">
        <div class="brand"><?= APP_NAME ?></div>
        <nav class="nav-links">
            <?php if ($role === 'admin'): ?>
                <a href="<?= BASE_URL ?>/admin/dashboard.php">Dashboard</a>
                <a href="<?= BASE_URL ?>/admin/students.php">Students</a>
                <a href="<?= BASE_URL ?>/admin/courses.php">Courses</a>
                <a href="<?= BASE_URL ?>/admin/enrollments.php">Enrollments & Marks</a>
            <?php elseif ($role === 'student'): ?>
                <a href="<?= BASE_URL ?>/student/dashboard.php">Dashboard</a>
                <a href="<?= BASE_URL ?>/student/profile.php">My Profile</a>
            <?php endif; ?>
            <a href="<?= BASE_URL ?>/auth/logout.php" class="logout-link">Logout</a>
        </nav>
    </aside>
    <?php endif; ?>

    <main class="main-content <?= isset($_SESSION['user_id']) ? 'with-sidebar' : 'full-width' ?>">
        <?php if (isset($_SESSION['user_id'])): ?>
        <header class="topbar">
            <div class="topbar-title"><?= htmlspecialchars($pageTitle) ?></div>
            <div class="topbar-user">
                <span><?= htmlspecialchars($_SESSION['email'] ?? '') ?></span>
                <span class="badge"><?= strtoupper(htmlspecialchars($role ?? '')) ?></span>
            </div>
        </header>
        <?php endif; ?>
        <div class="page-body">