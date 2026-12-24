<?php
/*
 * Input validation and normalisation.
 */

function v_email(string $v): bool
{
    return $v === '' || filter_var($v, FILTER_VALIDATE_EMAIL) !== false;
}

function v_date(string $v): bool
{
    if ($v === '') {
        return false;
    }
    $d = DateTime::createFromFormat('Y-m-d', $v);
    return $d && $d->format('Y-m-d') === $v;
}

function v_datetime_local(string $v): ?string
{
    if ($v === '') {
        return null;
    }
    $v = str_replace('T', ' ', $v);
    foreach (['Y-m-d H:i', 'Y-m-d H:i:s'] as $fmt) {
        $d = DateTime::createFromFormat($fmt, $v);
        if ($d) {
            return $d->format('Y-m-d H:i:s');
        }
    }
    return null;
}

function to_datetime_local(?string $v): string
{
    return $v ? date('Y-m-d\TH:i', strtotime($v)) : '';
}

function v_color(string $v): bool
{
    return (bool) preg_match('/^#[0-9a-fA-F]{6}$/', $v);
}

function v_code(string $v): bool
{
    return (bool) preg_match('/^[a-z0-9][a-z0-9_-]{1,39}$/', $v);
}

/** Philippine mobile numbers to 63XXXXXXXXXX. Returns '' if not valid. */
function normalize_mobile(string $v): string
{
    $d = preg_replace('/\D/', '', $v);
    if ($d === '') {
        return '';
    }
    if (strlen($d) === 11 && $d[0] === '0') {
        $d = '63' . substr($d, 1);
    } elseif (strlen($d) === 10 && $d[0] === '9') {
        $d = '63' . $d;
    }
    return preg_match('/^639\d{9}$/', $d) ? $d : '';
}

function parse_date_any($v): ?string
{
    $v = trim((string) $v);
    if ($v === '') {
        return null;
    }
    if (is_numeric($v) && (float) $v > 1000 && (float) $v < 80000) {
        // Excel serial date
        return date('Y-m-d', (int) round(((float) $v - 25569) * 86400));
    }
    foreach (['Y-m-d', 'm/d/Y', 'n/j/Y', 'd-m-Y', 'Y/m/d', 'M d, Y', 'F d, Y', 'm-d-Y'] as $fmt) {
        $d = DateTime::createFromFormat('!' . $fmt, $v);
        if ($d && $d->format($fmt) === $v) {
            return $d->format('Y-m-d');
        }
    }
    $ts = strtotime($v);
    return $ts ? date('Y-m-d', $ts) : null;
}

function clean_text(string $v, int $max = 255): string
{
    $v = trim(preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/u', '', $v));
    return mb_substr($v, 0, $max);
}

function password_problems(string $pw): array
{
    $p = [];
    if (strlen($pw) < 10) {
        $p[] = 'at least 10 characters';
    }
    if (!preg_match('/[A-Z]/', $pw) || !preg_match('/[a-z]/', $pw)) {
        $p[] = 'upper and lower case letters';
    }
    if (!preg_match('/\d/', $pw)) {
        $p[] = 'a number';
    }
    return $p;
}
