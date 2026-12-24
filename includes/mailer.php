<?php
/*
 * Minimal SMTP client (SSL or STARTTLS, AUTH LOGIN). Settings come from
 * Settings > Messaging. In development, mail is written to storage/logs/mail.log.
 */

function mail_send(string $to, string $subject, string $body): array
{
    $host = setting('smtp_host');
    if ($host === '' || !is_production()) {
        $line = '[' . now() . "] TO: $to | SUBJECT: $subject\n$body\n---\n";
        @file_put_contents(storage_path('logs/mail.log'), $line, FILE_APPEND);
        return $host === '' && is_production() ? ['ok' => false, 'error' => 'Email is not configured.'] : ['ok' => true, 'error' => ''];
    }
    return smtp_send($host, (int) setting('smtp_port', '587'), setting('smtp_secure', 'tls'), setting('smtp_user'), setting_secret('smtp_pass'), setting('mail_from'), setting('mail_from_name'), $to, $subject, $body);
}

function smtp_send(string $host, int $port, string $secure, string $user, string $pass, string $from, string $fromName, string $to, string $subject, string $body): array
{
    $errno = 0;
    $errstr = '';
    $remote = ($secure === 'ssl' ? 'ssl://' : 'tcp://') . $host . ':' . $port;
    $fp = @stream_socket_client($remote, $errno, $errstr, 15);
    if (!$fp) {
        return ['ok' => false, 'error' => "SMTP connect failed: $errstr"];
    }
    stream_set_timeout($fp, 15);
    $read = function () use ($fp) {
        $data = '';
        while (($line = fgets($fp, 515)) !== false) {
            $data .= $line;
            if (strlen($line) < 4 || $line[3] === ' ') {
                break;
            }
        }
        return $data;
    };
    $cmd = function (string $c, array $okCodes) use ($fp, $read) {
        fwrite($fp, $c . "\r\n");
        $resp = $read();
        if (!in_array((int) substr($resp, 0, 3), $okCodes, true)) {
            throw new RuntimeException(trim($resp));
        }
        return $resp;
    };
    try {
        $greet = $read();
        if ((int) substr($greet, 0, 3) !== 220) {
            throw new RuntimeException(trim($greet));
        }
        $local = gethostname() ?: 'localhost';
        $cmd('EHLO ' . $local, [250]);
        if ($secure === 'tls') {
            $cmd('STARTTLS', [220]);
            if (!stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT)) {
                throw new RuntimeException('STARTTLS failed');
            }
            $cmd('EHLO ' . $local, [250]);
        }
        if ($user !== '') {
            $cmd('AUTH LOGIN', [334]);
            $cmd(base64_encode($user), [334]);
            $cmd(base64_encode($pass), [235]);
        }
        $cmd('MAIL FROM:<' . $from . '>', [250]);
        $cmd('RCPT TO:<' . $to . '>', [250, 251]);
        $cmd('DATA', [354]);
        $headers = [
            'From: ' . mb_encode_mimeheader($fromName ?: $from) . ' <' . $from . '>',
            'To: <' . $to . '>',
            'Subject: ' . mb_encode_mimeheader($subject),
            'Date: ' . date('r'),
            'MIME-Version: 1.0',
            'Content-Type: text/plain; charset=UTF-8',
            'Content-Transfer-Encoding: 8bit',
        ];
        $msg = implode("\r\n", $headers) . "\r\n\r\n" . preg_replace('/^\./m', '..', str_replace(["\r\n", "\n"], "\r\n", $body));
        $cmd($msg . "\r\n.", [250]);
        $cmd('QUIT', [221, 250]);
        fclose($fp);
        return ['ok' => true, 'error' => ''];
    } catch (Throwable $e) {
        @fclose($fp);
        return ['ok' => false, 'error' => 'SMTP: ' . mb_substr($e->getMessage(), 0, 200)];
    }
}
