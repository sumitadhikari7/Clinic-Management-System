<?php
session_start();
require_once 'app.php';

if (!isset($_SESSION['username']) || ($_SESSION['role'] ?? null) !== 'staff') {
    redirect('login.php', 302);
}

require 'dashboard.php';
