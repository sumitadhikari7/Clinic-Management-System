<?php

function h($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function redirect(string $page, int $status = 303): void
{
    header('Location: ' . $page, true, $status);
    exit;
}

function csrfField(): string
{
    $_SESSION['csrf_token'] ??= bin2hex(random_bytes(32));
    return '<input type="hidden" name="csrf_token" value="' . h($_SESSION['csrf_token']) . '">';
}

function requireCsrf(): void
{
    $token = $_POST['csrf_token'] ?? null;
    if (!is_string($token) || !isset($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
        http_response_code(403);
        exit('Please reload the form and try again.');
    }
}

function recordId($value): int
{
    $id = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($id === false) {
        http_response_code(400);
        exit('A valid record ID is required.');
    }

    return $id;
}

function saveRecord(mysqli $conn, string $sql, array $values, string $page): void
{
    try {
        $conn->execute_query($sql, $values);
    } catch (mysqli_sql_exception $error) {
        recordSaveFailure($error);
    }

    redirect($page);
}

function recordSaveFailure(mysqli_sql_exception $error): never
{
    if (!in_array($error->getSqlState(), ['22001', '22003', '22007', '23000'], true)) {
        throw $error;
    }

    http_response_code(422);
    exit('The record could not be saved. Check the field values and any related records.');
}

function postValue(string $field, bool $optional = false): ?string
{
    $value = $_POST[$field] ?? '';
    if (!is_string($value) || (!$optional && trim($value) === '')) {
        http_response_code(422);
        exit('Please fill in all required fields.');
    }

    return $value === '' ? null : $value;
}

function statusBadge(string $status): string
{
    $tone = match (strtolower($status)) {
        'active', 'available', 'completed', 'confirmed' => 'positive',
        'scheduled' => 'info',
        'low stock', 'on leave', 'pending' => 'warning',
        'cancelled', 'expired' => 'danger',
        default => 'neutral',
    };

    return '<span class="status-badge status-badge--' . $tone . '">' . h(ucwords(strtolower($status))) . '</span>';
}

function recordFilterValue(string $field): string
{
    $value = $_GET[$field] ?? '';
    return is_string($value) ? $value : '';
}

function recordsUrl(string $page, string $field): string
{
    $value = recordFilterValue($field);
    return $value === '' ? $page : $page . '?' . http_build_query([$field => $value]);
}
