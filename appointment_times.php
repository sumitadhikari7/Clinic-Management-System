<?php
session_start(['read_and_close' => true]);
require_once __DIR__ . '/app.php';
require_once __DIR__ . '/bookings.php';

if (!isset($_SESSION['username']) || !in_array($_SESSION['role'] ?? null, ['admin', 'staff'], true)) {
    http_response_code(401);
    exit;
}

$clinic = require __DIR__ . '/public_clinic.php';
$timezone = new DateTimeZone($clinic['timezone']);
$date = $_GET['date'] ?? '';
$day = is_string($date) ? bookingTime($date, '00:00', $timezone) : null;
if (!$day) {
    http_response_code(400);
    exit;
}

require __DIR__ . '/dbconnect.php';
$current = null;
if (isset($_GET['appointment_id'])) {
    $current = $conn->execute_query(
        'SELECT appointment_id, appointment_date, appointment_time FROM appointments WHERE appointment_id = ?',
        [recordId($_GET['appointment_id'])]
    )->fetch_assoc();
    if (!$current) {
        http_response_code(404);
        exit;
    }
}

header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store');
echo json_encode(staffTimeOptions($conn, $day, $clinic, new DateTimeImmutable('now', $timezone), $current));
