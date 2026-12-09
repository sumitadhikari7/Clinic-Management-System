<?php

// Keep the SQL dumps and other non-public files outside the local server's URL space.
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if ($path === '/') {
    require __DIR__ . '/index.php';
    return true;
}

if (is_string($path)
    && preg_match('~^/[a-z_]+\.(?:php|css|js|png|webp)$~D', $path)
    && !in_array($path, ['/app.php', '/appointment_attendee_fields.php', '/appointment_slot_fields.php', '/dashboard.php', '/dbconnect.php', '/navbar.php', '/public_clinic.php', '/public_header.php', '/public_footer.php',
        '/record_filter.php', '/router.php', '/staff_photo_upload.php', '/booking_available_times.php', '/booking_receipt.php', '/booking_review_entries.php', '/bookings.php', '/theme_toggle.php'], true)
    && is_file(__DIR__ . $path)
) {
    return false;
}

http_response_code(404);
echo 'Page not found.';
