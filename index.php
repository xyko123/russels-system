<?php
/**
 * Application Entry Point & Public Welcome Page
 * Russel's Glass, Wood and Metals
 */

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/security.php';

if (isLoggedIn()) {
    header("Location: " . BASE_URL . "/modules/dashboard/index.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= APP_NAME ?> — <?= APP_TAGLINE ?></title>
    <link href="<?= BASE_URL ?>/assets/vendor/css/bootstrap.min.css" rel="stylesheet">
    <link href="<?= BASE_URL ?>/assets/vendor/css/fontawesome.min.css" rel="stylesheet">
    <style>
        body {
            min-height: 100vh;
            background: linear-gradient(135deg, #0f172a 0%, #1e3a8a 100%);
            color: #f8fafc;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
        }
        .hero-card {
            max-width: 680px;
            width: 100%;
            background: rgba(15, 23, 42, 0.88);
            border: 1px solid rgba(148, 163, 184, 0.2);
            border-radius: 16px;
            padding: 40px 36px;
            box-shadow: 0 24px 48px rgba(0, 0, 0, 0.35);
        }
        .feature-pill {
            background: rgba(37, 99, 235, 0.16);
            border: 1px solid rgba(96, 165, 250, 0.3);
            color: #bfdbfe;
            border-radius: 999px;
            padding: 6px 14px;
            font-size: 0.82rem;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
    </style>
</head>
<body>
    <div class="hero-card text-center">
        <div class="mb-3">
            <span class="badge bg-warning text-dark px-3 py-2 rounded-pill fw-semibold">
                <i class="fa-solid fa-shapes me-1"></i> IT12/L Capstone Project • UM Digos College
            </span>
        </div>
        <h1 class="fw-bold mb-2" style="font-size: 1.9rem;"><?= APP_NAME ?></h1>
        <p class="text-info mb-3 fw-medium"><?= APP_TAGLINE ?></p>
        <p class="text-secondary mb-4" style="color: #cbd5e1 !important; font-size: 0.95rem;">
            Web-based workshop operations portal for <strong><?= SHOP_ADDRESS ?></strong>.
            Manage custom glass, wood, and metal quotations, fabrication job orders, raw material inventory, and collections in one system.
        </p>

        <div class="d-flex flex-wrap justify-content-center gap-2 mb-4">
            <span class="feature-pill"><i class="fa-solid fa-file-invoice-dollar"></i> Quotations &amp; Orders</span>
            <span class="feature-pill"><i class="fa-solid fa-boxes-stacked"></i> Inventory &amp; Stock Alerts</span>
            <span class="feature-pill"><i class="fa-solid fa-hammer"></i> Job Order Tracking</span>
            <span class="feature-pill"><i class="fa-solid fa-chart-line"></i> Sales &amp; Receivables</span>
        </div>

        <a href="<?= BASE_URL ?>/modules/auth/login.php" class="btn btn-primary btn-lg px-4 fw-semibold shadow">
            <i class="fa-solid fa-right-to-bracket me-2"></i> Proceed to Staff Login
        </a>

        <div class="mt-4 pt-3 border-top border-secondary border-opacity-25 small" style="color: #94a3b8;">
            Authorized Workshop Personnel Only • <?= SHOP_CONTACT ?>
        </div>
    </div>
</body>
</html>
