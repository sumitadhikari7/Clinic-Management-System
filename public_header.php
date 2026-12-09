<?php
require_once __DIR__ . '/app.php';
$clinic = require __DIR__ . '/public_clinic.php';

if (session_status() === PHP_SESSION_NONE && isset($_COOKIE[session_name()])) {
    session_start(['read_and_close' => true]);
}

$workspace = match ($_SESSION['role'] ?? null) {
    'admin' => 'admin_dashboard.php',
    'staff' => 'staff_dashboard.php',
    default => null,
};
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="<?= h($pageDescription) ?>">
    <title><?= h($pageTitle) ?> | <?= h($clinic['name']) ?></title>
    <script src="theme.js"></script>
    <?php if (isset($pageScript)): ?>
        <script src="<?= h($pageScript) ?>" defer></script>
    <?php endif; ?>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="home.css">
</head>
<body class="public-page">
    <a class="skip-link" href="#main-content">Skip to main content</a>
    <header class="public-header" id="top">
        <div class="public-shell public-header__inner">
            <a class="brand" href="./" <?= $isHome ? 'aria-current="page"' : '' ?>>
                <span class="brand-mark" aria-hidden="true"></span> <?= h($clinic['name']) ?>
            </a>
            <nav class="public-nav" aria-label="Patient information">
                <a href="./#services">Services</a>
                <a href="./#visit-info">Visit information</a>
                <a href="care_team.php" <?= $pageTitle === 'Meet the care team' ? 'aria-current="page"' : '' ?>>Care team</a>
                <a href="book_appointment.php" <?= $pageTitle === 'Request an appointment' ? 'aria-current="page"' : '' ?>>Book a visit</a>
                <?php require __DIR__ . '/theme_toggle.php'; ?>
            </nav>
            <a class="button button--secondary public-staff-link" href="<?= $workspace ?? 'login.php' ?>">
                <?= $workspace ? 'Open workspace' : 'Staff sign in' ?> <span aria-hidden="true">↗</span>
            </a>
        </div>
    </header>
