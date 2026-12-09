<?php
require_once 'app.php';

redirect(recordsUrl('appoint_view.php', 'status'), $_SERVER['REQUEST_METHOD'] === 'POST' ? 307 : 302);
