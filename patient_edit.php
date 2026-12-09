<?php
require_once 'app.php';

redirect(recordsUrl('patient_view.php', 'status'), $_SERVER['REQUEST_METHOD'] === 'POST' ? 307 : 302);
