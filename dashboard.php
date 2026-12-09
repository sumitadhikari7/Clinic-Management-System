<?php
if (!isset($_SESSION['username'])) {
    http_response_code(404);
    exit;
}

require 'dbconnect.php';

$sections = [
    'patients' => [
        'title' => 'Patients', 'icon' => 'people', 'href' => 'patient_view.php',
        'headline' => 'Active patients', 'headlineStatus' => 'active',
        'statuses' => ['Discharged', 'Inactive', 'Deceased'],
    ],
    'appointments' => [
        'title' => 'Appointments', 'icon' => 'calendar', 'href' => 'appoint_view.php',
        'headline' => 'Scheduled appointments', 'headlineStatus' => 'scheduled',
        'statuses' => ['Completed', 'Cancelled'],
    ],
    'inventory' => [
        'title' => 'Inventory', 'icon' => 'box', 'href' => 'inventory_view.php',
        'headline' => 'Inventory items',
        'statuses' => ['Available', 'Low stock', 'Expired'],
    ],
];
if ($_SESSION['role'] === 'admin') {
    $sections['staffs'] = [
        'title' => 'Staff', 'icon' => 'staff', 'href' => 'staff_view.php',
        'headline' => 'Staff members',
        'statuses' => ['Available', 'On leave'],
    ];
}

foreach ($sections as $table => $section) {
    $counts = $conn->query("SELECT LOWER(status), COUNT(*) FROM `$table` GROUP BY LOWER(status)")->fetch_all();
    $sections[$table]['counts'] = array_column($counts, 1, 0);
}

$quickActions = [
    ['inventory.php', 'box', 'Add inventory item'],
    ['report.php', 'report', 'Generate a report'],
];
if ($_SESSION['role'] === 'admin') {
    $quickActions[] = ['staff.php', 'staff', 'Add staff member'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Dashboard | HealthTrack</title>
    <script src="theme.js"></script>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <?php include 'navbar.php'; ?>
    <main class="main dashboard" id="main-content" tabindex="-1">
        <section class="dashboard-hero" aria-labelledby="dashboard-title">
            <div class="dashboard-hero__content">
                <h1 id="dashboard-title">Clinic overview</h1>
                <p>Track patients, appointments, and supplies from your dashboard.</p>
                <div class="dashboard-hero__actions">
                    <a class="button button--white" href="appoint.php">Schedule appointment <span aria-hidden="true">↗</span></a>
                    <a class="button button--outline" href="patient.php">Add patient</a>
                </div>
            </div>
            <div class="clinic-pattern" aria-hidden="true"><span class="clinic-cross"></span></div>
        </section>
        <section class="dashboard-section" aria-labelledby="status-heading">
            <h2 id="status-heading">At a glance</h2>
            <div class="metric-grid">
                <?php foreach ($sections as $section): ?>
                    <?php
                    $counts = $section['counts'];
                    $total = array_sum($counts);
                    $value = isset($section['headlineStatus']) ? ($counts[$section['headlineStatus']] ?? 0) : $total;
                    ?>
                    <article class="metric-card">
                        <div class="metric-header">
                            <span class="metric-icon metric-icon--<?= $section['icon'] ?>">
                                <span class="icon icon--<?= $section['icon'] ?>" aria-hidden="true"></span>
                            </span>
                            <a href="<?= $section['href'] ?>" aria-label="Manage <?= strtolower($section['title']) ?>" class="metric-link">↗</a>
                        </div>
                        <p class="metric-number"><?= $value ?></p>
                        <h3><?= $section['headline'] ?></h3>
                        <dl class="metric-breakdown">
                            <?php foreach ($section['statuses'] as $status): ?>
                                <?php $count = $counts[strtolower($status)] ?? 0; ?>
                                <div class="metric-row">
                                    <dt><?= $status ?></dt>
                                    <dd>
                                        <progress max="<?= max(1, $total) ?>" value="<?= $count ?>" aria-label="<?= $status ?>"></progress>
                                        <span><?= $count ?></span>
                                    </dd>
                                </div>
                            <?php endforeach; ?>
                        </dl>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>
        <section class="dashboard-section" aria-labelledby="quick-actions">
            <h2 id="quick-actions">Quick actions</h2>
            <div class="quick-actions">
                <?php foreach ($quickActions as [$href, $icon, $label]): ?>
                    <a class="quick-action" href="<?= $href ?>">
                        <span class="metric-icon metric-icon--<?= $icon ?>"><span class="icon icon--<?= $icon ?>" aria-hidden="true"></span></span>
                        <?= $label ?>
                        <span class="quick-action__arrow" aria-hidden="true">→</span>
                    </a>
                <?php endforeach; ?>
            </div>
        </section>
    </main>
</body>
</html>
