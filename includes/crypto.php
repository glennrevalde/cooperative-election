<?php
/*
 * Cryptography built on the PHP sodium extension.
 */

const CODE_ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

function app_key(): string
{
    $hex = (string) cfg('secret_key');
    if (!preg_match('/^[0-9a-f]{64}$/', $hex)) {
        throw new RuntimeException('secret_key is not configured.');
    }
    return hex2bin($hex);
}

/** Encrypts a short secret (2FA secrets, stored passwords) with the app key. */
function secret_encrypt(string $plain): string
{
    $nonce = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
    return base64_encode($nonce . sodium_crypto_secretbox($plain, $nonce, app_key()));
}

function secret_decrypt(string $stored): ?string
{
    if ($stored === '') {
        return '';
    }
    if (strpos($stored, 'plain:') === 0) {
        // Seed data only: re-encrypted with the app key on first use.
        return substr($stored, 6);
    }
    $raw = base64_decode($stored, true);
    if ($raw === false || strlen($raw) <= SODIUM_CRYPTO_SECRETBOX_NONCEBYTES) {
        return null;
    }
    $nonce = substr($raw, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
    $plain = sodium_crypto_secretbox_open(substr($raw, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES), $nonce, app_key());
    return $plain === false ? null : $plain;
}

/** Keyed hash for PINs, one-time codes and kiosk passes (stops offline guessing). */
function hmac_code(string $value): string
{
    return hash_hmac('sha256', $value, app_key());
}

function passphrase_key(string $passphrase, string $salt): string
{
    return sodium_crypto_pwhash(
        SODIUM_CRYPTO_SECRETBOX_KEYBYTES,
        $passphrase,
        $salt,
        SODIUM_CRYPTO_PWHASH_OPSLIMIT_INTERACTIVE,
        SODIUM_CRYPTO_PWHASH_MEMLIMIT_INTERACTIVE,
        SODIUM_CRYPTO_PWHASH_ALG_ARGON2ID13
    );
}

/**
 * Creates a personal key pair for an Election Committee member.
 * The secret half is locked with the member's own passphrase.
 */
function keyholder_create(string $passphrase): array
{
    $kp = sodium_crypto_box_keypair();
    $salt = random_bytes(SODIUM_CRYPTO_PWHASH_SALTBYTES);
    $nonce = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
    $key = passphrase_key($passphrase, $salt);
    $enc = sodium_crypto_secretbox(sodium_crypto_box_secretkey($kp), $nonce, $key);
    $out = [
        'public_key' => base64_encode(sodium_crypto_box_publickey($kp)),
        'secret_enc' => base64_encode($enc),
        'salt' => base64_encode($salt),
        'nonce' => base64_encode($nonce),
    ];
    sodium_memzero($kp);
    sodium_memzero($key);
    return $out;
}

/** Returns the holder's full key pair, or null when the passphrase is wrong. */
function keyholder_open(array $holder, string $passphrase): ?string
{
    $key = passphrase_key($passphrase, base64_decode($holder['salt']));
    $secret = sodium_crypto_secretbox_open(base64_decode($holder['secret_enc']), base64_decode($holder['nonce']), $key);
    sodium_memzero($key);
    if ($secret === false) {
        return null;
    }
    $public = base64_decode($holder['public_key']);
    return sodium_crypto_box_keypair_from_secretkey_and_publickey($secret, $public);
}

/** Encrypts ballot selections for the election public key. Padded so length reveals nothing. */
function ballot_seal(array $payload, string $publicKeyB64): string
{
    $json = json_encode($payload);
    $padded = sodium_pad($json, 512);
    return base64_encode(sodium_crypto_box_seal($padded, base64_decode($publicKeyB64)));
}

function ballot_open(string $ciphertextB64, string $keypair): ?array
{
    $raw = base64_decode($ciphertextB64, true);
    if ($raw === false) {
        return null;
    }
    $padded = sodium_crypto_box_seal_open($raw, $keypair);
    if ($padded === false) {
        return null;
    }
    try {
        $json = sodium_unpad($padded, 512);
    } catch (Throwable $e) {
        return null;
    }
    $data = json_decode($json, true);
    return is_array($data) ? $data : null;
}

function tracking_code_new(): string
{
    return random_from_alphabet(12, CODE_ALPHABET);
}

/** Public fingerprint of a tracking code. Plain SHA-256 so anyone can check it. */
function tracking_hash(string $code): string
{
    return hash('sha256', normalize_code($code));
}
