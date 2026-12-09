<?php
session_start();
require_once 'app.php';

if (!isset($_SESSION['username']) || ($_SESSION['role'] ?? null) !== 'admin') {
    redirect('login.php', 302);
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    exit;
}

requireCsrf();
$id = recordId($_POST['staff_id'] ?? null);
require 'dbconnect.php';
saveRecord($conn, 'DELETE FROM staffs WHERE staff_id = ?', [$id], 'staff_view.php');
