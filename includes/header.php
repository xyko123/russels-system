<?php
/**
 * HTML Head & Global Assets Header
 * Russel's Glass, Wood and Metals
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/security.php';
require_once __DIR__ . '/functions.php';

$pageTitle = $pageTitle ?? APP_NAME;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> | <?= APP_SHORT_NAME ?></title>

    <!-- Bootstrap 5.3 CSS (Local Offline) -->
    <link href="<?= BASE_URL ?>/assets/vendor/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- FontAwesome 6 Icons (Local Offline) -->
    <link href="<?= BASE_URL ?>/assets/vendor/css/fontawesome.min.css" rel="stylesheet">
    
    <!-- DataTables Bootstrap 5 CSS (Local Offline) -->
    <link href="<?= BASE_URL ?>/assets/vendor/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <link href="<?= BASE_URL ?>/assets/vendor/css/responsive.bootstrap5.min.css" rel="stylesheet">
    
    <!-- Custom Application CSS -->
    <link href="<?= BASE_URL ?>/assets/css/style.css?v=20261216b" rel="stylesheet">

    <!-- Immediate Theme Application (Prevents White Flash) -->
    <script>
        (function() {
            var savedTheme = localStorage.getItem('russels_theme');
            if (savedTheme === 'dark') {
                document.documentElement.classList.add('dark-mode');
            }
        })();
    </script>
</head>
<body>
<script>
    if (localStorage.getItem('russels_theme') === 'dark') {
        document.body.classList.add('dark-mode');
    }
</script>
<div id="wrapper">
    <!-- Sidebar Navigation -->
    <?php include __DIR__ . '/sidebar.php'; ?>

    <!-- Main Content Container -->
    <div id="content-wrapper">
        <!-- Top Navbar -->
        <?php include __DIR__ . '/navbar.php'; ?>

        <!-- Main Page Content Body -->
        <main class="main-content">
            <!-- Flash Message Alerts -->
            <?php foreach (getFlashes() as $flash): ?>
                <div class="alert alert-<?= e($flash['type']) ?> alert-dismissible fade show shadow-sm" role="alert">
                    <?= e($flash['message']) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endforeach; ?>
