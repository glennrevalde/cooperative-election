<?php
/*
 * Generic HTTP SMS gateway. Works with most Philippine SMS providers:
 * set the API URL, method, parameter template, API key and sender name in
 * Settings > Messaging. Placeholders: {key} {to} {message} {sender}
 * In development, messages are written to storage/logs/sms.log.
 */

function sms_send(string $to, string $message): array
{
    $url = setting('sms_url');
    if ($url === '' || !is_production()) {
        @file_put_contents(storage_path('logs/sms.log'), '[' . now() . "] TO: $to\n$message\n---\n", FILE_APPEND);
        return $url === '' && is_production() ? ['ok' => false, 'error' => 'SMS is not configured.'] : ['ok' => true, 'error' => ''];
    }
    $vars = [
        '{key}' => rawurlencode(setting_secret('sms_api_key')),
        '{to}' => rawurlencode($to),
        '{message}' => rawurlencode($message),
        '{sender}' => rawurlencode(setting('sms_sender')),
    ];
    $params = strtr(setting('sms_params'), $vars);
    $method = strtoupper(setting('sms_method', 'POST'));
    $ch = curl_init();
    if ($method === 'GET') {
        curl_setopt($ch, CURLOPT_URL, $url . (strpos($url, '?') === false ? '?' : '&') . $params);
    } else {
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $params);
    }
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 20, CURLOPT_SSL_VERIFYPEER => true]);
    $resp = curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err = curl_error($ch);
    curl_close($ch);
    if ($resp === false || $code >= 400) {
        return ['ok' => false, 'error' => 'SMS gateway: ' . ($err ?: 'HTTP ' . $code . ' ' . mb_substr((string) $resp, 0, 150))];
    }
    return ['ok' => true, 'error' => ''];
}
