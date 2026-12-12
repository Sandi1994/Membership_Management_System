<?php

function h(mixed $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function field(array $source, string $key): string
{
    $value = $source[$key] ?? '';
    return is_string($value) ? trim($value) : '';
}

function whole_number(string $value, int $min, int $max): ?int
{
    $result = filter_var($value, FILTER_VALIDATE_INT, [
        'options' => ['min_range' => $min, 'max_range' => $max],
    ]);
    return $result === false ? null : $result;
}

function form_token(): string
{
    return $_SESSION['csrf_token'] ??= bin2hex(random_bytes(32));
}

function check_form_token(): void
{
    if (!hash_equals(form_token(), field($_POST, 'csrf_token'))) {
        throw new DomainException('Refresh the page and submit the form again.');
    }
}

function flash_redirect(string $url, string $message): never
{
    $_SESSION['membership_message'] = $message;
    header('Location: ' . $url, true, 303);
    exit;
}

function request_error(Throwable $error): string
{
    if ($error instanceof DomainException) {
        return $error->getMessage();
    }
    error_log('Membership request: ' . $error->getMessage());
    return 'The request could not be saved. Please try again.';
}

function optional_proof(string $field, bool $required): ?array
{
    $upload = $_FILES[$field] ?? null;
    if (!$upload || ($upload['error'] ?? null) === UPLOAD_ERR_NO_FILE) {
        if ($required) {
            throw new DomainException('Attach a PDF, JPG or PNG as supporting evidence.');
        }
        return null;
    }
    if (($upload['error'] ?? null) !== UPLOAD_ERR_OK || $upload['size'] > 2 * 1024 * 1024 ||
        $upload['size'] < 1 || !is_uploaded_file($upload['tmp_name'])) {
        throw new DomainException('Upload a file up to 2 MB and try again.');
    }
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($upload['tmp_name']);
    if (!in_array($mime, ['application/pdf', 'image/jpeg', 'image/png'], true)) {
        throw new DomainException('Choose a PDF, JPG or PNG file.');
    }
    $name = basename(str_replace('\\', '/', $upload['name']));
    $name = preg_replace('/[[:cntrl:]]/', '', $name) ?: 'evidence';
    $data = file_get_contents($upload['tmp_name']);
    if ($data === false) {
        throw new DomainException('The file could not be read.');
    }
    return [mb_substr($name, 0, 160), $mime, $data];
}

function money(string|int|float|null $amount): string
{
    return 'LKR ' . number_format((float)$amount, 2);
}

function local_day(): DateTimeImmutable
{
    return new DateTimeImmutable('today');
}

function valid_day(string $value): bool
{
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
    return $date && $date->format('Y-m-d') === $value;
}

function date_label(?string $value): string
{
    return $value && valid_day(substr($value, 0, 10)) ? (new DateTimeImmutable($value))->format('j M Y') : '—';
}

function state_class(string $state): string
{
    return match ($state) {
        'Active', 'Success', 'Checked', 'Sent' => 'good',
        'Approved', 'Scheduled', 'Met' => 'info',
        'Pending', 'Pending payment', 'Expiring', 'Grace', 'On Hold' => 'warning',
        'Rejected', 'Decline', 'Lapsed', 'Failed' => 'bad',
        default => 'neutral',
    };
}

