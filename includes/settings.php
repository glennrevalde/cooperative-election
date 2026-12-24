<?php
/*
 * Per-cooperative settings stored in the election database.
 */

function setting_defaults(): array
{
    return [
        'languages' => 'en,fil',
        'language_names' => 'en=English,fil=Filipino,ceb=Cebuano',
        'sms_url' => '',
        'sms_method' => 'POST',
        'sms_params' => 'apikey={key}&number={to}&message={message}&sendername={sender}',
        'sms_api_key' => '',
        'sms_sender' => '',
        'smtp_host' => '',
        'smtp_port' => '587',
        'smtp_secure' => 'tls',
        'smtp_user' => '',
        'smtp_pass' => '',
        'mail_from' => '',
        'mail_from_name' => '',
        'kiosk_warn_seconds' => '90',
        'kiosk_timeout_seconds' => '120',
        'kiosk_pass_minutes' => '10',
        'otp_minutes' => '5',
        'staff_idle_minutes' => '30',
        'help_poll_seconds' => '5',
    ];
}

function settings_all(): array
{
    static $cache = [];
    $key = (db_current()['code'] ?? '');
    if (!isset($cache[$key])) {
        $vals = setting_defaults();
        foreach (rows('SELECT skey, svalue FROM settings WHERE coop_id = ?', [coop_id()]) as $r) {
            $vals[$r['skey']] = (string) $r['svalue'];
        }
        $cache[$key] = $vals;
    }
    return $cache[$key];
}

function setting(string $key, string $default = ''): string
{
    $all = settings_all();
    return array_key_exists($key, $all) ? (string) $all[$key] : $default;
}

function setting_set(string $key, string $value): void
{
    q('INSERT INTO settings (coop_id, skey, svalue, updated_at) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE svalue = VALUES(svalue), updated_at = VALUES(updated_at)', [coop_id(), $key, $value, now()]);
}

/** Secret settings (API keys, SMTP password) are stored encrypted. */
function setting_secret(string $key): string
{
    $v = setting($key);
    return $v === '' ? '' : (string) secret_decrypt($v);
}

function setting_set_secret(string $key, string $value): void
{
    setting_set($key, $value === '' ? '' : secret_encrypt($value));
}
