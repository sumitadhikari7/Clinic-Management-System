<?php

function uploadedStaffPhoto(): ?array
{
    $upload = $_FILES['photo'] ?? null;
    if (!$upload || $upload['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    if ($upload['error'] !== UPLOAD_ERR_OK || $upload['size'] > 2 * 1024 * 1024
        || !is_uploaded_file($upload['tmp_name'])) {
        http_response_code(422);
        exit('Choose a JPEG, PNG, or WebP image up to 2 MB.');
    }

    $bytes = file_get_contents($upload['tmp_name']);
    $info = $bytes === false ? false : @getimagesizefromstring($bytes);
    if (!$info || !in_array($info['mime'], ['image/jpeg', 'image/png', 'image/webp'], true)
        || $info[0] > 4096 || $info[1] > 4096) {
        http_response_code(422);
        exit('Choose a valid JPEG, PNG, or WebP image up to 4096 pixels on each side.');
    }

    return [$info['mime'], $bytes];
}

function saveStaffRecord(mysqli $conn, string $sql, array $values, ?int $id, string $page): void
{
    $photo = uploadedStaffPhoto();
    if (!$photo) {
        saveRecord($conn, $sql, $values, $page);
    }

    $conn->begin_transaction();
    try {
        $conn->execute_query($sql, $values);
        $id ??= $conn->insert_id;
        $conn->execute_query(
            'INSERT INTO staff_photos (staff_id, mime_type, photo) VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE mime_type = VALUES(mime_type), photo = VALUES(photo)',
            [$id, ...$photo]
        );
        $conn->commit();
    } catch (mysqli_sql_exception $error) {
        $conn->rollback();
        recordSaveFailure($error);
    }

    redirect($page);
}
