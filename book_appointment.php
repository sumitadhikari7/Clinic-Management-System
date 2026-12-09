<?php
session_start();
require_once __DIR__ . '/app.php';
require_once __DIR__ . '/bookings.php';
require __DIR__ . '/dbconnect.php';

$clinic = require __DIR__ . '/public_clinic.php';
$timezone = new DateTimeZone($clinic['timezone']);
$now = new DateTimeImmutable('now', $timezone);
$today = $now->setTime(0, 0);
$defaultDay = defaultBookingDay($now, $clinic);
$isPost = $_SERVER['REQUEST_METHOD'] === 'POST';
$dateInput = ($isPost ? $_POST['date'] ?? '' : $_GET['date'] ?? '');
$parsedDay = is_string($dateInput) ? bookingTime($dateInput, '00:00', $timezone) : null;
$validDay = $parsedDay && $parsedDay >= $today;
$day = $validDay ? $parsedDay : $defaultDay;
$date = $day->format('Y-m-d');
$minutes = (int) $clinic['booking_slot_minutes'];
$error = '';
$name = '';
$phone = '';
$fragment = !$isPost && ($_GET['fragment'] ?? null) === '1';
$receipt = !$isPost && ($_GET['receipt'] ?? null) === '1' ? ($_SESSION['booking_receipt'] ?? null) : null;

if ($isPost) {
    requireCsrf();
    $name = trim(is_string($_POST['guest_name'] ?? null) ? $_POST['guest_name'] : '');
    $phone = trim(is_string($_POST['guest_phone'] ?? null) ? $_POST['guest_phone'] : '');
    $phoneDigits = preg_replace('/\D/', '', $phone);
    $time = is_string($_POST['time'] ?? null) ? $_POST['time'] : '';

    if (!$validDay || !preg_match('/^\d{2}:\d{2}$/D', $time) || !preg_match('/^.{1,100}$/uD', $name) || strlen($phone) > 24
        || !preg_match('/^\+?[0-9(). -]+$/D', $phone) || strlen($phoneDigits) < 7 || strlen($phoneDigits) > 15) {
        $error = 'Choose a date and time and enter your name and a valid phone number.';
        http_response_code(422);
    } else {
        try {
            $receipt = bookingTransaction($conn, function () use ($conn, $clinic, $day, $time, $date, $minutes, $name, $phone, $timezone): array {
                lockBookingDay($conn, $date);
                $start = scheduledBookingTimes($day, $clinic, new DateTimeImmutable('now', $timezone))[$time] ?? null;
                $busyStarts = busyBookingStarts($conn, $date);
                if (!$start || !bookingTimeIsFree($start, $minutes, $busyStarts)) {
                    throw new BookingConflict('That time is no longer available. Choose another time.');
                }

                $startsAt = $start->format('Y-m-d H:i:s');
                $conn->execute_query(
                    "INSERT INTO booking_slots (starts_at, guest_name, guest_phone, guest_status, revision)
                     VALUES (?, ?, ?, 'pending', 1)
                     ON DUPLICATE KEY UPDATE guest_name = VALUES(guest_name), guest_phone = VALUES(guest_phone),
                        guest_status = 'pending', revision = revision + 1",
                    [$startsAt, $name, $phone]
                );
                return $conn->execute_query(
                    'SELECT slot_id, revision, starts_at FROM booking_slots WHERE starts_at = ?',
                    [$startsAt]
                )->fetch_assoc();
            });

            $_SESSION['booking_receipt'] = $receipt;
            redirect('book_appointment.php?' . http_build_query(['date' => $date, 'receipt' => 1]));
        } catch (BookingConflict $conflict) {
            $error = $conflict->getMessage();
            http_response_code(409);
        }
    }
}

if ($receipt) {
    $result = $conn->execute_query(
        "SELECT CONCAT(a.appointment_date, ' ', a.appointment_time) AS starts_at, a.status,
                (s.revision = ? AND s.guest_status = 'pending') AS pending
         FROM booking_slots s
         LEFT JOIN appointments a ON a.booking_slot_id = s.slot_id AND a.booking_request_revision = ?
         WHERE s.slot_id = ?",
        [$receipt['revision'], $receipt['revision'], $receipt['slot_id']]
    )->fetch_assoc();
    $pending = !empty($result['pending']);
    $receiptTime = $result['starts_at'] ?? $receipt['starts_at'];
    [$receiptTitle, $receiptMessage] = match (true) {
        $pending => ['Request received', 'Clinic staff will review your request and call the number you provided to confirm.'],
        ($result['status'] ?? null) === 'scheduled' => ['Appointment confirmed', 'Clinic staff have approved your appointment.'],
        ($result['status'] ?? null) === 'completed' => ['Appointment completed', 'The clinic marked this appointment as completed.'],
        ($result['status'] ?? null) === 'cancelled' => ['Appointment cancelled', 'You can request another time if you still need an appointment.'],
        default => ['Request closed', 'This request is no longer active. You can request a different time.'],
    };
} else {
    $times = availableBookingTimes($conn, $day, $clinic, $now);
    $nextDay = nextBookingDay($day, $clinic)->format('Y-m-d');
    $isOpenDay = in_array((int) $day->format('N'), $clinic['booking_weekdays'], true);
}

if ($fragment) {
    header('Cache-Control: no-store');
    if (($_GET['receipt'] ?? null) === '1' && !$receipt) {
        http_response_code(404);
        exit;
    }
    require __DIR__ . ($receipt ? '/booking_receipt.php' : '/booking_available_times.php');
    exit;
}

$pageTitle = 'Request an appointment';
$pageDescription = 'Choose an available time and request an appointment with the clinic.';
$isHome = false;
$pageScript = 'booking_live.js';
require __DIR__ . '/public_header.php';
?>
    <main class="public-shell public-team" id="main-content" tabindex="-1">
        <header class="public-team__heading">
            <h1>Request an appointment</h1>
            <a class="back-link" href="./#visit-info">Visit information <span aria-hidden="true">→</span></a>
        </header>

        <?php if ($error): ?>
            <p class="form-alert booking-summary" role="alert"><?= h($error) ?></p>
        <?php endif; ?>

        <?php if ($receipt): ?>
            <section class="public-step booking-summary" data-live-booking="receipt" role="status"
                data-socket-url="<?= h(getenv('BOOKING_WEBSOCKET_URL') ?: '') ?>">
                <?php require __DIR__ . '/booking_receipt.php'; ?>
            </section>
            <a class="back-link" href="book_appointment.php">Request another appointment <span aria-hidden="true">→</span></a>
        <?php else: ?>
            <form method="get" class="record-form panel booking-summary booking-date">
                <div class="form-group">
                    <label for="date">Appointment date</label>
                    <input type="date" name="date" id="date" min="<?= h($today->format('Y-m-d')) ?>" max="9999-12-31" value="<?= h($date) ?>" required>
                </div>
                <button type="submit" class="button button--secondary">Show available times</button>
            </form>

            <form method="post" class="record-form panel booking-summary">
                <?= csrfField() ?>
                <input type="hidden" name="date" value="<?= h($date) ?>">
                <div class="booking-form__intro" data-live-booking="availability" data-booking-date="<?= h($date) ?>"
                    data-socket-url="<?= h(getenv('BOOKING_WEBSOCKET_URL') ?: '') ?>">
                    <?php require __DIR__ . '/booking_available_times.php'; ?>
                </div>
                <fieldset class="booking-details" id="booking-details" <?= $times ? '' : 'hidden disabled' ?>>
                    <div class="form-group">
                        <label for="guest_name">Full name</label>
                        <input type="text" name="guest_name" id="guest_name" autocomplete="name" maxlength="100" value="<?= h($name) ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="guest_phone">Phone for confirmation</label>
                        <input type="tel" name="guest_phone" id="guest_phone" autocomplete="tel" maxlength="24" value="<?= h($phone) ?>" required>
                    </div>
                    <p class="booking-form__intro">Your appointment is confirmed after staff review.</p>
                    <div class="form-actions">
                        <button type="submit" class="button button--primary">Send request</button>
                    </div>
                </fieldset>
            </form>
            <p class="booking-live-message" id="booking-live-message" role="status"></p>
        <?php endif; ?>
    </main>
<?php require __DIR__ . '/public_footer.php'; ?>
