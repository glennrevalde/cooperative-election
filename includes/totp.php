<?php
/*
 * Time-based one-time passwords (RFC 6238), compatible with Google
 * Authenticator, Microsoft Authenticator and similar apps.
 */

function base32_encode(string $data): string
{
    $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    $bits = '';
    foreach (str_split($data) as $c) {
        $bits .= str_pad(decbin(ord($c)), 8, '0', STR_PAD_LEFT);
    }
    $out = '';
    foreach (str_split($bits, 5) as $chunk) {
        $out .= $alphabet[bindec(str_pad($chunk, 5, '0'))];
    }
    return $out;
}

function base32_decode(string $b32): string
{
    $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    $b32 = strtoupper(preg_replace('/[^A-Za-z2-7]/', '', $b32));
    $bits = '';
    foreach (str_split($b32) as $c) {
        $pos = strpos($alphabet, $c);
        if ($pos === false) {
            continue;
        }
        $bits .= str_pad(decbin($pos), 5, '0', STR_PAD_LEFT);
    }
    $out = '';
    foreach (str_split($bits, 8) as $byte) {
        if (strlen($byte) === 8) {
            $out .= chr(bindec($byte));
        }
    }
    return $out;
}

function totp_new_secret(): string
{
    return base32_encode(random_bytes(20));
}

function totp_code(string $secretB32, int $step): string
{
    $key = base32_decode($secretB32);
    $msg = pack('N*', 0) . pack('N*', $step);
    $hash = hash_hmac('sha1', $msg, $key, true);
    $offset = ord($hash[19]) & 0x0f;
    $bin = ((ord($hash[$offset]) & 0x7f) << 24) | ((ord($hash[$offset + 1]) & 0xff) << 16)
        | ((ord($hash[$offset + 2]) & 0xff) << 8) | (ord($hash[$offset + 3]) & 0xff);
    return str_pad((string) ($bin % 1000000), 6, '0', STR_PAD_LEFT);
}

/**
 * Checks a code with one step of clock drift either way. Returns the matched
 * time step, or 0. Steps at or before $lastStep are refused (no replay).
 */
function totp_verify(string $secretB32, string $code, int $lastStep = 0, ?int $now = null): int
{
    $code = preg_replace('/\D/', '', $code);
    if (strlen($code) !== 6) {
        return 0;
    }
    $step = intdiv($now ?? time(), 30);
    foreach ([0, -1, 1] as $d) {
        $s = $step + $d;
        if ($s > $lastStep && hash_equals(totp_code($secretB32, $s), $code)) {
            return $s;
        }
    }
    return 0;
}

function totp_uri(string $issuer, string $account, string $secretB32): string
{
    return 'otpauth://totp/' . rawurlencode($issuer . ':' . $account) . '?secret=' . $secretB32
        . '&issuer=' . rawurlencode($issuer) . '&algorithm=SHA1&digits=6&period=30';
}
