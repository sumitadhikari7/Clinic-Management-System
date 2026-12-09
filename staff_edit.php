<?php
require_once 'app.php';

redirect(recordsUrl('staff_view.php', 'role'), $_SERVER['REQUEST_METHOD'] === 'POST' ? 307 : 302);
