<?php
session_start(['read_and_close' => true]);
require_once __DIR__ . '/app.php';

if (!isset($_SESSION['username']) || ($_SESSION['role'] ?? null) !== 'admin') {
    http_response_code(404);
    exit;
}

$id = recordId($_GET['staff_id'] ?? null);
require __DIR__ . '/dbconnect.php';

$photo = $conn->execute_query(
    'SELECT mime_type, photo FROM staff_photos WHERE staff_id = ?',
    [$id]
)->fetch_assoc();

if (!$photo) {
    http_response_code(404);
    exit;
}

header('Content-Type: ' . $photo['mime_type']);
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, no-store');
echo $photo['photo'];
