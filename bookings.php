<?php

final class BookingConflict extends RuntimeException
{
}

function bookingTime(string $date, string $time, DateTimeZone $timezone): ?DateTimeImmutable
{
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/D', $date) !== 1
        || preg_match('/^\d{2}:\d{2}(:\d{2})?$/D', $time) !== 1) {
        return null;
    }

    $format = strlen($time) === 5 ? 'Y-m-d H:i' : 'Y-m-d H:i:s';
    $input = $date . ' ' . $time;
    $value = DateTimeImmutable::createFromFormat('!' . $format, $input, $timezone);
    return $value && $value->format($format) === $input ? $value : null;
}

function bookingTransaction(mysqli $conn, callable $work): mixed
{
    $conn->begin_transaction();
    try {
        $result = $work();
        $conn->query('UPDATE booking_updates SET revision = revision + 1 WHERE id = 1');
        $conn->commit();
        return $result;
    } catch (Throwable $error) {
        $conn->rollback();
        throw $error;
    }
}

function saveBookingChange(mysqli $conn, string $sql, array $values, string $page): void
{
    try {
        bookingTransaction($conn, static fn () => $conn->execute_query($sql, $values));
    } catch (mysqli_sql_exception $error) {
        recordSaveFailure($error);
    }

    redirect($page);
}

function lockBookingDay(mysqli $conn, string $date): void
{
    // Take the same exclusive date lock before changing guest or internal bookings.
    $conn->execute_query(
        'INSERT INTO booking_day_locks (booking_date) VALUES (?)
         ON DUPLICATE KEY UPDATE booking_date = VALUES(booking_date)',
        [$date]
    );
}

function busyBookingStarts(mysqli $conn, string $date, int $exceptAppointment = 0, int $exceptSlot = 0): array
{
    return array_column($conn->execute_query(
        "SELECT CONCAT(appointment_date, ' ', appointment_time) AS starts_at
         FROM appointments
         WHERE appointment_date = ? AND status IN ('scheduled', 'completed') AND appointment_id <> ?
         UNION ALL
         SELECT starts_at FROM booking_slots
         WHERE starts_at BETWEEN CAST(CONCAT(?, ' 00:00:00') AS DATETIME) AND CAST(CONCAT(?, ' 23:59:59') AS DATETIME)
           AND guest_status = 'pending' AND slot_id <> ?",
        [$date, $exceptAppointment, $date, $date, $exceptSlot]
    )->fetch_all(MYSQLI_ASSOC), 'starts_at');
}

function bookingTimeIsFree(DateTimeImmutable $start, int $minutes, array $busyStarts): bool
{
    $duration = $minutes * 60;
    $timestamp = $start->getTimestamp();
    foreach ($busyStarts as $busyStart) {
        $busy = (new DateTimeImmutable($busyStart, $start->getTimezone()))->getTimestamp();
        if ($timestamp < $busy + $duration && $busy < $timestamp + $duration) {
            return false;
        }
    }
    return true;
}

function scheduledBookingTimes(DateTimeImmutable $day, array $clinic, DateTimeImmutable $now): array
{
    if (!in_array((int) $day->format('N'), $clinic['booking_weekdays'], true)) {
        return [];
    }

    $date = $day->format('Y-m-d');
    $start = bookingTime($date, $clinic['booking_opens'], $day->getTimezone());
    $close = bookingTime($date, $clinic['booking_closes'], $day->getTimezone());
    $minutes = (int) $clinic['booking_slot_minutes'];
    if (!$start || !$close || $minutes <= 0) {
        return [];
    }

    $step = new DateInterval('PT' . $minutes . 'M');
    $times = [];
    for ($time = $start; $time->add($step) <= $close; $time = $time->add($step)) {
        if ($time > $now) {
            $times[$time->format('H:i')] = $time;
        }
    }
    return $times;
}

function availableBookingTimes(mysqli $conn, DateTimeImmutable $day, array $clinic, DateTimeImmutable $now, int $exceptAppointment = 0): array
{
    $times = scheduledBookingTimes($day, $clinic, $now);
    if (!$times) {
        return [];
    }

    $date = $day->format('Y-m-d');
    $busyStarts = busyBookingStarts($conn, $date, $exceptAppointment);
    $minutes = (int) $clinic['booking_slot_minutes'];

    return array_filter($times, static fn (DateTimeImmutable $time): bool => bookingTimeIsFree($time, $minutes, $busyStarts));
}

function appointmentTimeValue(string $time): string
{
    return str_ends_with($time, ':00') && strlen($time) === 8 ? substr($time, 0, 5) : $time;
}

function staffTimeOptions(mysqli $conn, DateTimeImmutable $day, array $clinic, DateTimeImmutable $now, ?array $current): array
{
    $times = availableBookingTimes($conn, $day, $clinic, $now, (int) ($current['appointment_id'] ?? 0));
    $options = array_map(static fn (DateTimeImmutable $time): string => $time->format('g:i A'), $times);

    if ($current && $current['appointment_date'] === $day->format('Y-m-d')) {
        $value = appointmentTimeValue($current['appointment_time']);
        $start = bookingTime($current['appointment_date'], $value, $day->getTimezone());
        if ($start && !isset($options[$value])) {
            $options[$value] = $start->format('g:i A') . ' (current appointment)';
            ksort($options);
        }
    }

    return $options;
}

function defaultBookingDay(DateTimeImmutable $now, array $clinic): DateTimeImmutable
{
    $today = $now->setTime(0, 0);
    return scheduledBookingTimes($today, $clinic, $now) ? $today : nextBookingDay($today, $clinic);
}

function nextBookingDay(DateTimeImmutable $day, array $clinic): DateTimeImmutable
{
    for ($offset = 1; $offset <= 7; $offset++) {
        $next = $day->modify('+' . $offset . ' days');
        if (in_array((int) $next->format('N'), $clinic['booking_weekdays'], true)) {
            return $next;
        }
    }

    return $day;
}

function appointmentAttendee(?string $patientId, string $visitorName): array
{
    if ($patientId !== null) {
        return [recordId($patientId), null];
    }
    if (!preg_match('/^.{1,100}$/uD', $visitorName)) {
        throw new InvalidArgumentException('Select an existing patient or enter the name for this appointment.');
    }

    return [null, $visitorName];
}

function saveAppointment(
    mysqli $conn,
    string $sql,
    array $values,
    string $date,
    string $time,
    string $status,
    ?int $appointmentId = null
): void {
    $clinic = require __DIR__ . '/public_clinic.php';
    $timezone = new DateTimeZone($clinic['timezone']);
    $startsAt = bookingTime($date, $time, $timezone);
    if (!$startsAt) {
        http_response_code(422);
        exit('Choose a valid appointment date and time.');
    }

    try {
        bookingTransaction($conn, function () use ($conn, $sql, $values, $date, $startsAt, $timezone, $status, $clinic, $appointmentId): void {
            lockBookingDay($conn, $date);
            $current = null;
            if ($appointmentId !== null) {
                $current = $conn->execute_query(
                    'SELECT appointment_date, appointment_time, status FROM appointments WHERE appointment_id = ? FOR UPDATE',
                    [$appointmentId]
                )->fetch_assoc();
                if (!$current) {
                    throw new BookingConflict('This appointment is no longer available to edit.');
                }
            }

            $now = new DateTimeImmutable('now', $timezone);
            $sameTime = $current && $current['appointment_date'] === $date
                && $current['appointment_time'] === $startsAt->format('H:i:s');
            if (!$sameTime && ($startsAt->format('s') !== '00'
                || !isset(scheduledBookingTimes($startsAt, $clinic, $now)[$startsAt->format('H:i')]))) {
                throw new BookingConflict('Choose a time from the available slots.');
            }

            $alreadyReserved = $sameTime && $current['status'] !== 'cancelled';
            $minutes = (int) $clinic['booking_slot_minutes'];
            if (!$alreadyReserved && (!$sameTime || $status !== 'cancelled') && $startsAt->modify('+' . $minutes . ' minutes') > $now) {
                $busyStarts = busyBookingStarts($conn, $date, $appointmentId ?? 0);
                if (!bookingTimeIsFree($startsAt, $minutes, $busyStarts)) {
                    throw new BookingConflict('That time is no longer available. Choose another time.');
                }
            }

            $conn->execute_query($sql, $values);
        });
    } catch (mysqli_sql_exception $error) {
        recordSaveFailure($error);
    }
}
