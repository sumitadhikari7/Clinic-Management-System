<?php
$role = $_SESSION['role'] ?? null;
$dashboardLink = $role === 'admin' ? 'admin_dashboard.php' : 'staff_dashboard.php';
$currentPage = basename($_SERVER['SCRIPT_NAME']);
$navSections = [
    'Patients' => ['icon' => 'people', 'add' => 'patient.php', 'records' => 'patient_view.php', 'update' => 'updt_patient.php'],
    'Appointments' => ['icon' => 'calendar', 'add' => 'appoint.php', 'records' => 'appoint_view.php', 'update' => 'updt_appoint.php', 'bookings' => 'booking_review.php'],
    'Inventory' => ['icon' => 'box', 'add' => 'inventory.php', 'records' => 'inventory_view.php', 'update' => 'updt_inventory.php'],
];
if ($role === 'admin') {
    $navSections['Staff'] = ['icon' => 'staff', 'add' => 'staff.php', 'records' => 'staff_view.php', 'update' => 'updt_staff.php'];
}
$currentSection = $currentPage === 'report.php' ? 'Reports' : 'Dashboard';
foreach ($navSections as $section => $links) {
    if (in_array($currentPage, $links, true)) {
        $currentSection = $section;
        break;
    }
}
?>
<a class="skip-link" href="#main-content">Skip to main content</a>
<header class="topbar">
    <button class="menu-toggle" type="button" aria-expanded="false" aria-controls="workspace-nav" hidden>
        <span class="icon icon--menu" aria-hidden="true"></span> Menu
    </button>
    <a class="brand brand--mobile" href="<?= $dashboardLink ?>" aria-label="HealthTrack dashboard">
        <span class="brand-mark" aria-hidden="true"></span><span class="workspace-brand-name">HealthTrack</span>
    </a>
    <div class="breadcrumbs"><span>Clinic workspace</span><span aria-hidden="true">/</span><strong><?= $currentSection ?></strong></div>
    <span class="account-role"><?= ucfirst($role ?? '') ?></span>
    <a class="button button--secondary workspace-home" href="./">
        <span aria-hidden="true">←</span> Homepage
    </a>
    <?php require __DIR__ . '/theme_toggle.php'; ?>
</header>
<aside class="sidebar" id="workspace-nav">
    <a class="brand brand--sidebar" href="<?= $dashboardLink ?>">
        <span class="brand-mark" aria-hidden="true"></span> HealthTrack
    </a>
    <nav class="navigation" aria-label="Clinic workspace">
        <a class="nav-link" href="<?= $dashboardLink ?>" <?= $currentSection === 'Dashboard' ? 'aria-current="page"' : '' ?>>
            <span class="icon icon--grid" aria-hidden="true"></span> Dashboard
        </a>
        <?php foreach ($navSections as $section => $links): ?>
            <?php $current = $currentPage === $links['records'] ? 'page' : 'location'; ?>
            <a class="nav-link" href="<?= $links['records'] ?>" <?= $currentSection === $section ? 'aria-current="' . $current . '"' : '' ?>>
                <span class="icon icon--<?= $links['icon'] ?>" aria-hidden="true"></span> <?= $section ?>
            </a>
        <?php endforeach; ?>
        <a class="nav-link" href="report.php" <?= $currentPage === 'report.php' ? 'aria-current="page"' : '' ?>>
            <span class="icon icon--report" aria-hidden="true"></span> Reports
        </a>
    </nav>
    <div class="sidebar-footer">
        <a class="nav-link" href="logout.php"><span class="icon icon--logout" aria-hidden="true"></span> Sign out</a>
    </div>
</aside>
<script src="navigation.js" defer></script>
