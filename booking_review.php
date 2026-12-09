<?php
session_start();
require_once __DIR__ . '/app.php';
require_once __DIR__ . '/bookings.php';

if (!isset($_SESSION['username']) || !in_array($_SESSION['role'] ?? null, ['admin', 'staff'], true)) {
    if (($_GET['fragment'] ?? null) === '1') {
        http_response_code(401);
        exit;
    }
    redirect('login.php', 302);
}

require __DIR__ . '/dbconnect.php';
$clinic = require __DIR__ . '/public_clinic.php';
$timezone = new DateTimeZone($clinic['timezone']);
$now = new DateTimeImmutable('now', $timezone);
$error = '';
$fragment = $_SERVER['REQUEST_METHOD'] === 'GET' && ($_GET['fragment'] ?? null) === '1';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf();

    try {
        $action = postValue('action');
        if ($action === 'cancel') {
            $appointment = recordId($_POST['appointment_id'] ?? null);
            $startText = postValue('starts_at');
            $start = bookingTime(substr($startText, 0, 10), substr($startText, 11), $timezone);
            if (!$start || $start->format('Y-m-d H:i:s') !== $startText) {
                throw new BookingConflict('This booking time is no longer valid.');
            }
            bookingTransaction($conn, function () use ($conn, $appointment, $start): void {
                lockBookingDay($conn, $start->format('Y-m-d'));
                $conn->execute_query(
                    "UPDATE appointments SET status = 'cancelled'
                     WHERE appointment_id = ? AND appointment_date = ? AND appointment_time = ?
                       AND booking_slot_id IS NOT NULL AND status = 'scheduled'",
                    [$appointment, $start->format('Y-m-d'), $start->format('H:i:s')]
                );
                if ($conn->affected_rows !== 1) {
                    throw new BookingConflict('The booking has changed. Review the updated list.');
                }
            });
            $notice = 'Booking cancelled.';
        } else {
            $id = recordId($_POST['slot_id'] ?? null);
            $revision = filter_var($_POST['revision'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
            $date = $conn->execute_query('SELECT DATE(starts_at) AS date FROM booking_slots WHERE slot_id = ?', [$id])
                ->fetch_assoc()['date'] ?? null;
            if (!$date || $revision === false) {
                throw new BookingConflict('This booking is no longer available for review.');
            }

            $notice = bookingTransaction($conn, function () use ($conn, $id, $action, $revision, $date, $clinic, $timezone): string {
                lockBookingDay($conn, $date);
                $slot = $conn->execute_query(
                    'SELECT starts_at, guest_status, guest_name, guest_phone, revision FROM booking_slots WHERE slot_id = ?',
                    [$id]
                )->fetch_assoc();
                if (!$slot || (int) $slot['revision'] !== $revision || $slot['guest_status'] !== 'pending') {
                    throw new BookingConflict('The booking has changed. Review the updated list.');
                }

                $notice = match ($action) {
                    'confirm' => 'Booking confirmed and added to Appointments. Call the visitor to share the confirmation.',
                    'decline' => 'Request declined.',
                    default => throw new BookingConflict('Choose a booking review action.'),
                };
                if ($action === 'confirm') {
                    $start = new DateTimeImmutable($slot['starts_at'], $timezone);
                    $busyStarts = busyBookingStarts($conn, $date, 0, $id);
                    if ($start <= new DateTimeImmutable('now', $timezone)
                        || !bookingTimeIsFree($start, (int) $clinic['booking_slot_minutes'], $busyStarts)) {
                        throw new BookingConflict('The booking time has passed or is no longer available.');
                    }

                    $conn->execute_query(
                        "INSERT INTO appointments (
                            visitor_name, appointment_date, appointment_time, status,
                            booking_slot_id, booking_request_revision, booking_phone
                        ) VALUES (?, ?, ?, 'scheduled', ?, ?, ?)",
                        [$slot['guest_name'], $date, $start->format('H:i:s'), $id, $revision, $slot['guest_phone']]
                    );
                }

                $conn->execute_query(
                    'UPDATE booking_slots SET guest_status = NULL, guest_name = NULL, guest_phone = NULL, revision = revision + 1 WHERE slot_id = ?',
                    [$id]
                );
                return $notice;
            });
        }

        $_SESSION['booking_review_notice'] = $notice;
        redirect('booking_review.php');
    } catch (BookingConflict $conflict) {
        $error = $conflict->getMessage();
        http_response_code(409);
    }
}

$entries = $conn->execute_query(
    "SELECT slot_id AS id, starts_at,
            CONVERT(guest_name USING utf8mb4) COLLATE utf8mb4_general_ci AS name,
            CONVERT(guest_phone USING utf8mb4) COLLATE utf8mb4_general_ci AS phone,
            CONVERT(guest_status USING utf8mb4) COLLATE utf8mb4_general_ci AS status, revision, 0 AS sort_group
     FROM booking_slots WHERE guest_status = 'pending'
     UNION ALL
     SELECT a.appointment_id, TIMESTAMP(a.appointment_date, a.appointment_time),
            CONVERT(COALESCE(p.name, a.visitor_name) USING utf8mb4) COLLATE utf8mb4_general_ci,
            CONVERT(a.booking_phone USING utf8mb4) COLLATE utf8mb4_general_ci,
            CONVERT(a.status USING utf8mb4) COLLATE utf8mb4_general_ci, NULL, 1
     FROM appointments a
     LEFT JOIN patients p ON p.id = a.patient_id
     WHERE a.booking_slot_id IS NOT NULL AND a.status IN ('scheduled', 'completed')
       AND TIMESTAMP(a.appointment_date, a.appointment_time) > ?
     ORDER BY sort_group, starts_at",
    [$now->format('Y-m-d H:i:s')]
);

if ($fragment) {
    header('Cache-Control: no-store');
    require __DIR__ . '/booking_review_entries.php';
    exit;
}

$notice = $_SESSION['booking_review_notice'] ?? '';
unset($_SESSION['booking_review_notice']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Online bookings | HealthTrack</title>
    <script src="theme.js"></script>
    <script src="booking_live.js" defer></script>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <?php require __DIR__ . '/navbar.php'; ?>
    <main class="main" id="main-content" tabindex="-1">
        <header class="page-heading">
            <h1>Online bookings</h1>
            <a class="back-link" href="appoint_view.php">Back to appointments</a>
        </header>
        <?php if ($notice): ?><p class="booking-notice" role="status"><?= h($notice) ?></p><?php endif; ?>
        <?php if ($error): ?><p class="form-alert booking-summary" role="alert"><?= h($error) ?></p><?php endif; ?>

        <section class="dashboard-section" aria-labelledby="booking-list-heading"
            data-live-booking="review" data-socket-url="<?= h(getenv('BOOKING_WEBSOCKET_URL') ?: '') ?>">
            <?php require __DIR__ . '/booking_review_entries.php'; ?>
        </section>
        <p class="booking-live-message" id="booking-live-message" role="status"></p>
    </main>
</body>
</html>
