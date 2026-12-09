<?php

header('Cache-Control: no-store');
header('Content-Type: application/json');

require __DIR__ . '/dbconnect.php';
$result = $conn->query('SELECT revision FROM booking_updates WHERE id = 1')->fetch_assoc();
echo json_encode(['revision' => (string) $result['revision']]);
