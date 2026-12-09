<?php

try {
    if (!extension_loaded('mysqli')) {
        throw new RuntimeException('The PHP mysqli extension is required.');
    }

    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    $conn = new mysqli(
        getenv('CLINIC_DB_HOST') ?: 'localhost',
        getenv('CLINIC_DB_USER') ?: 'root',
        getenv('CLINIC_DB_PASSWORD') ?: '',
        getenv('CLINIC_DB_NAME') ?: 'clinic_db',
        (int) (getenv('CLINIC_DB_PORT') ?: 3306),
        getenv('CLINIC_DB_SOCKET') ?: null
    );
    $conn->set_charset('utf8mb4');
} catch (RuntimeException $error) {
    error_log('HealthTrack database connection failed: ' . $error->getMessage());
    http_response_code(503);
    exit('The clinic database is unavailable. Check the server configuration.');
}
