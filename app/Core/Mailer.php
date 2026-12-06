<?php
namespace Moothold\Core;

/** Outgoing email: messages are queued (JobQueue 'send_email', queue 'mail'); Worker delivers them. */
class Mailer
{
    private static function root(): string { return dirname(__DIR__, 2); }

    private static function clean(string $s): string { return trim(preg_replace('/[\r\n]+/', ' ', $s)); }

    /** Base URL for links in mails: configured site_url, else the request host (set site_url in production: Host headers can be forged). */
    public static function baseUrl(): string
    {
        $f = self::root() . '/storage/app.config.json';
        $cfg = is_file($f) ? (json_decode((string)file_get_contents($f), true) ?: []) : [];
        if (!empty($cfg['site_url'])) { return rtrim((string)$cfg['site_url'], '/'); }
        $h = preg_replace('/[^A-Za-z0-9.:\\-\\[\\]]/', '', (string)($_SERVER['HTTP_HOST'] ?? ''));
        if ($h === '') { return ''; }
        return ((!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https://' : 'http://') . $h;
    }

    /** Queue a mail. Returns the job id, or '' when the address is invalid. */
    public static function queue(string $to, string $subject, string $body): string
    {
        $to = self::clean($to);
        if (!filter_var($to, FILTER_VALIDATE_EMAIL)) { return ''; }
        $q = new JobQueue(self::root());
        $id = $q->enqueue('send_email', ['to' => $to, 'subject' => self::clean($subject), 'body' => $body], 0, 0, 3, 'mail');
        static $hooked = false;
        if (!$hooked) { $hooked = true; register_shutdown_function(function () { if (function_exists('fastcgi_finish_request')) { fastcgi_finish_request(); } try { Mailer::drain(5); } catch (\Throwable $e) {} }); }
        return $id;
    }

    /** Process up to $max queued mails (called at the end of a request and by the admin "run now" button). */
    public static function drain(int $max = 5): int
    {
        $w = new Worker(new JobQueue(self::root()));
        $n = 0;
        while ($n < $max) {
            $r = $w->runOnce('web-' . getmypid(), 'mail');
            if ($r['status'] === 'no_job') { break; }
            $n++;
        }
        return $n;
    }

    /** Actual delivery: SMTP when configured, otherwise PHP mail(); always logged to storage/mail/. */
    public static function deliver(string $to, string $subject, string $body): array
    {
        $cfg = [];
        foreach (['/storage/config/forum_config.json', '/storage/app.config.json'] as $rel) {
            $f = self::root() . $rel;
            if (is_file($f)) { $cfg = array_merge($cfg, json_decode((string)file_get_contents($f), true) ?: []); }
        }
        $to = self::clean($to); $subject = self::clean($subject);
        $from = self::clean((string)($cfg['from_email'] ?? ''));
        if (!filter_var($from, FILTER_VALIDATE_EMAIL)) { $from = 'noreply@localhost'; }
        $dir = self::root() . '/storage/mail'; @mkdir($dir, 0755, true);
        $log = ['to' => $to, 'from' => $from, 'subject' => $subject, 'body' => $body, 'sent_at' => time(), 'transport' => 'log'];
        $host = (string)($cfg['smtp_host'] ?? '');
        if ($host !== '') {
            self::smtp($cfg, $host, $from, $to, $subject, $body);
            $log['transport'] = 'smtp';
        } elseif (getenv('MOOTHOLD_MAIL_LOG_ONLY') !== '1' && function_exists('mail') && ($sp = (string)ini_get('sendmail_path')) !== '' && is_executable(strtok($sp, ' '))) {
            if (!@mail($to, '=?UTF-8?B?' . base64_encode($subject) . '?=', $body,
                "From: $from\r\nContent-Type: text/plain; charset=UTF-8\r\nMIME-Version: 1.0")) {
                throw new \RuntimeException('mail() failed');
            }
            $log['transport'] = 'mail';
        }
        file_put_contents($dir . '/' . uniqid('mail_', true) . '.json', json_encode($log, JSON_PRETTY_PRINT));
        return ['sent' => true, 'to' => $to, 'subject' => $subject, 'transport' => $log['transport']];
    }

    private static function smtp(array $cfg, string $host, string $from, string $to, string $subject, string $body): void
    {
        $port = (int)($cfg['smtp_port'] ?? 587);
        $fp = @stream_socket_client(($port === 465 ? 'ssl://' : 'tcp://') . $host . ':' . $port, $en, $es, 10);
        if (!$fp) { throw new \RuntimeException("SMTP connect failed: $es"); }
        stream_set_timeout($fp, 10);
        $read = function () use ($fp): string { $r = ''; while (($l = fgets($fp, 515)) !== false) { $r .= $l; if (strlen($l) < 4 || $l[3] === ' ') { break; } } return $r; };
        $cmd = function (string $c, string $ok) use ($fp, $read): string {
            if ($c !== '') { fwrite($fp, $c . "\r\n"); }
            $r = $read();
            if ($r === '' || $r[0] !== $ok[0]) { throw new \RuntimeException('SMTP error: ' . trim($r)); }
            return $r;
        };
        $cmd('', '2'); $cmd('EHLO moothold', '2');
        if ($port !== 465 && $port !== 25) {
            $cmd('STARTTLS', '2');
            if (!stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) { throw new \RuntimeException('STARTTLS failed'); }
            $cmd('EHLO moothold', '2');
        }
        if (($cfg['smtp_username'] ?? '') !== '') {
            $cmd('AUTH LOGIN', '3'); $cmd(base64_encode((string)$cfg['smtp_username']), '3'); $cmd(base64_encode((string)($cfg['smtp_password'] ?? '')), '2');
        }
        $cmd("MAIL FROM:<$from>", '2'); $cmd("RCPT TO:<$to>", '2'); $cmd('DATA', '3');
        $msg = "From: $from\r\nTo: $to\r\nSubject: =?UTF-8?B?" . base64_encode($subject) . "?=\r\nDate: " . date('r')
             . "\r\nMIME-Version: 1.0\r\nContent-Type: text/plain; charset=UTF-8\r\n\r\n" . str_replace("\n.", "\n..", str_replace(["\r\n", "\r"], "\n", $body));
        fwrite($fp, str_replace("\n", "\r\n", $msg) . "\r\n.\r\n"); $read();
        $cmd('QUIT', '2'); fclose($fp);
    }
}
