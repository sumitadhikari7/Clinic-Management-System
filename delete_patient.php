<?php
session_start();
require_once 'app.php';

if (!isset($_SESSION['username']) || !in_array($_SESSION['role'] ?? null, ['admin', 'staff'], true)) {
    redirect('login.php', 302);
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    exit;
}

requireCsrf();
$id = recordId($_POST['id'] ?? null);
require 'dbconnect.php';
require __DIR__ . '/bookings.php';
saveBookingChange($conn, 'DELETE FROM patients WHERE id = ?', [$id], 'patient_view.php');
