<?php
$pageTitle = 'Meet the care team';
$pageDescription = 'View the clinician profiles the clinic has published.';
$isHome = false;
require __DIR__ . '/public_header.php';

$profiles = array_filter($clinic['clinicians'], static fn (array $profile): bool =>
    ($profile['published'] ?? false) === true
    && trim($profile['name'] ?? '') !== ''
    && trim($profile['department'] ?? '') !== ''
);
?>
    <main class="public-shell public-team" id="main-content" tabindex="-1">
        <header class="public-team__heading">
            <h1>Meet the care team</h1>
            <a class="back-link" href="./#visit-info">Plan your visit <span aria-hidden="true">→</span></a>
        </header>

        <?php if (!$profiles): ?>
            <p class="public-step">Clinician profiles will appear here once the clinic publishes them.</p>
        <?php else: ?>
            <div class="public-steps public-team__profiles">
                <?php foreach ($profiles as $profile): ?>
                    <article class="public-step">
                        <span class="metric-icon"><span class="icon icon--people" aria-hidden="true"></span></span>
                        <h2><?= h($profile['name']) ?></h2>
                        <p><?= h($profile['department']) ?></p>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </main>
<?php require __DIR__ . '/public_footer.php'; ?>
