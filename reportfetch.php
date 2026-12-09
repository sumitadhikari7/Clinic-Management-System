<?php
session_start();
require_once 'app.php';

if (!isset($_SESSION['username']) || !in_array($_SESSION['role'] ?? null, ['admin', 'staff'], true)) {
    http_response_code(401);
    exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    exit;
}

$type = $_POST['type'] ?? '';
$start = $_POST['sdate'] ?? '';
$end = $_POST['edate'] ?? '';

function validReportDate($value): bool
{
    return is_string($value) && preg_match('/^\d{4}-\d{2}-\d{2}$/D', $value) === 1
        && ($date = DateTimeImmutable::createFromFormat('!Y-m-d', $value))
        && $date->format('Y-m-d') === $value;
}

if (!validReportDate($start) || !validReportDate($end) || $start > $end) {
    echo '<tr><td colspan="3">Select a valid date range.</td></tr>';
    exit;
}

$sql = match ($type) {
    'visits' => 'SELECT name, visit_date, diagnosis FROM patients
                WHERE visit_date BETWEEN ? AND ? ORDER BY visit_date, id',
    'appointments' => "SELECT COALESCE(p.name, a.visitor_name), COALESCE(s.name, 'Unassigned'),
                              CONCAT(a.appointment_date, ' ', a.appointment_time)
                       FROM appointments a
                       LEFT JOIN patients p ON a.patient_id = p.id
                       LEFT JOIN staffs s ON a.doctor = s.staff_id
                       WHERE a.appointment_date BETWEEN ? AND ?
                       ORDER BY a.appointment_date, a.appointment_time",
    'inventories' => 'SELECT item_name, quantity, expiry_date FROM inventory
                      WHERE expiry_date BETWEEN ? AND ? ORDER BY expiry_date, item_id',
    default => null,
};
if ($sql === null) {
    echo '<tr><td colspan="3">Invalid report type.</td></tr>';
    exit;
}

require 'dbconnect.php';
$result = $conn->execute_query($sql, [$start, $end]);
if ($result->num_rows === 0) {
    echo '<tr><td colspan="3">No records found.</td></tr>';
    exit;
}

while ($row = $result->fetch_row()) {
    echo '<tr><td>' . implode('</td><td>', array_map('h', $row)) . '</td></tr>';
}
