<?php
$pageTitle = 'Planning your clinic visit';
$pageDescription = 'Explore clinic services, opening hours, and what to bring to your visit.';
$isHome = true;
require __DIR__ . '/public_header.php';

$phone = preg_replace('/[^0-9+]/', '', $clinic['reception_phone']);
$email = filter_var($clinic['reception_email'], FILTER_VALIDATE_EMAIL);
$directions = filter_var($clinic['directions_url'], FILTER_VALIDATE_URL);
$hasDirections = $directions && in_array(parse_url($directions, PHP_URL_SCHEME), ['http', 'https'], true);
?>
    <main id="main-content" tabindex="-1">
        <section class="public-shell public-hero" aria-labelledby="visit-title">
            <div class="public-hero__content">
                <h1 id="visit-title">Prepare for your clinic visit.</h1>
                <p>Know what to bring, where to check in, and what to ask before you leave.</p>
                <a class="button button--primary" href="#prepare">See the visit checklist <span aria-hidden="true">↓</span></a>
            </div>
            <img class="public-hero__image" src="clinic_visit.webp" width="1000" height="1000"
                alt="A clinician listening to a patient during a consultation." fetchpriority="high">
        </section>

        <section class="public-services public-shell" id="services" aria-labelledby="services-title">
            <h2 id="services-title">Clinic services</h2>
            <div class="public-steps">
                <article class="public-step">
                    <span class="metric-icon"><span class="icon icon--people" aria-hidden="true"></span></span>
                    <h3>Clinic visits</h3>
                    <p>Meet with a clinician to discuss why you came in and what to do next.</p>
                </article>
                <article class="public-step">
                    <span class="metric-icon metric-icon--calendar"><span class="icon icon--calendar" aria-hidden="true"></span></span>
                    <h3>Appointments</h3>
                    <p>Check with reception about booking, confirming, or changing your visit.</p>
                </article>
                <article class="public-step">
                    <span class="metric-icon metric-icon--staff"><span class="icon icon--report" aria-hidden="true"></span></span>
                    <h3>Follow-up visits</h3>
                    <p>Bring any earlier notes or results you have and review your next steps with your clinician.</p>
                </article>
            </div>
        </section>

        <section class="public-expect" id="what-to-expect" aria-labelledby="expect-title">
            <div class="public-shell">
                <h2 id="expect-title">What to expect</h2>
                <div class="public-steps">
                    <article class="public-step">
                        <span class="metric-icon"><span class="icon icon--calendar" aria-hidden="true"></span></span>
                        <h3>Check in at reception</h3>
                        <p>Give your name and, if you have one, your appointment time. Let reception know if this is your first visit.</p>
                    </article>
                    <article class="public-step">
                        <span class="metric-icon"><span class="icon icon--people" aria-hidden="true"></span></span>
                        <h3>Talk with your care team</h3>
                        <p>Explain what brought you in and bring up any questions you want to discuss.</p>
                    </article>
                    <article class="public-step">
                        <span class="metric-icon"><span class="icon icon--report" aria-hidden="true"></span></span>
                        <h3>Confirm your next steps</h3>
                        <p>Before you leave, ask whether you need a follow-up and how the clinic will share any results.</p>
                    </article>
                </div>
            </div>
        </section>

        <section class="public-shell public-prepare" id="prepare" aria-labelledby="prepare-title">
            <div class="public-checklist">
                <h2 id="prepare-title">What to bring</h2>
                <ul>
                    <li>Any appointment confirmation or referral you received</li>
                    <li>A list of your current medicines and any known allergies</li>
                    <li>Relevant test results or notes from earlier visits, if available</li>
                    <li>Questions you want to discuss with your care team</li>
                </ul>
            </div>
            <div class="public-appointment">
                <h3>Need to book or change an appointment?</h3>
                <p>Contact the clinic directly to check availability, confirm your visit, or reschedule.</p>
                <a class="button button--outline" href="book_appointment.php">Choose an available time <span aria-hidden="true">→</span></a>
            </div>
        </section>
        <section class="public-visit" id="visit-info" aria-labelledby="visit-info-title">
            <div class="public-shell">
                <h2 id="visit-info-title">Visit information</h2>
                <div class="public-steps">
                    <article class="public-step">
                        <h3>Opening hours</h3>
                        <p class="public-visit__hours"><?= h($clinic['hours']) ?></p>
                        <p><?= h($clinic['opening_days'] ?: 'Check with the clinic to confirm opening days.') ?></p>
                    </article>
                    <article class="public-step">
                        <h3>Location</h3>
                        <?php if ($clinic['address']): ?>
                            <address><?= implode('<br>', array_map('h', $clinic['address'])) ?></address>
                        <?php else: ?>
                            <p>The clinic address hasn’t been published yet.</p>
                        <?php endif; ?>
                        <?php if ($hasDirections): ?>
                            <a class="back-link" href="<?= h($directions) ?>">Get directions <span aria-hidden="true">↗</span></a>
                        <?php endif; ?>
                    </article>
                    <article class="public-step">
                        <h3>Reception</h3>
                        <?php if ($phone): ?>
                            <p><a href="tel:<?= h($phone) ?>"><?= h($clinic['reception_phone']) ?></a></p>
                        <?php endif; ?>
                        <?php if ($email): ?>
                            <p><a href="mailto:<?= h($email) ?>"><?= h($email) ?></a></p>
                        <?php endif; ?>
                        <?php if (!$phone && !$email): ?>
                            <p>Reception contact details haven’t been published yet.</p>
                        <?php endif; ?>
                    </article>
                </div>
            </div>
        </section>
    </main>
<?php require __DIR__ . '/public_footer.php'; ?>
