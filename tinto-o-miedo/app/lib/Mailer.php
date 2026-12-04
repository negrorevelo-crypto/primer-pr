<?php
declare(strict_types=1);

/*
 * Correo de la aplicación.
 *
 * mail_driver:
 *   'log'      Solo local. Escribe el mensaje en storage/logs/mail.log (nunca en producción).
 *   'smtp'     SMTP autenticado (p. ej. buzón dedicado notificaciones@revelco.com.co, puerto 465 SSL).
 *              Pendiente de validación (D-010): no activar hasta crear el buzón y confirmar TLS,
 *              cuotas y SPF/DKIM/DMARC.
 *   'disabled' No envía nada (valor por defecto fuera de local).
 *
 * Resultado: 'sent', 'temporary' (reintentable) o 'permanent' (no se reintenta).
 */

function mailDriver(): string
{
    return (string) config('mail_driver', isLocal() ? 'log' : 'disabled');
}

function mailEnabled(): bool
{
    return mailDriver() !== 'disabled';
}

function sendMail(string $to, string $subject, string $body): string
{
    if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
        return 'permanent';
    }
    $subject = trim(preg_replace('/[\r\n]+/', ' ', $subject) ?? '');
    return match (mailDriver()) {
        'log' => mailToLog($to, $subject, $body),
        'smtp' => mailViaSmtp($to, $subject, $body),
        default => 'temporary',
    };
}

function mailToLog(string $to, string $subject, string $body): string
{
    if (!isLocal()) {
        return 'temporary';
    }
    $dir = APP_ROOT . '/storage/logs';
    if (!is_dir($dir)) {
        mkdir($dir, 0770, true);
    }
    $entry = "=== " . gmdate('c') . " UTC\nPara: {$to}\nAsunto: {$subject}\n\n{$body}\n\n";
    file_put_contents($dir . '/mail.log', $entry, FILE_APPEND | LOCK_EX);
    return 'sent';
}

function mailViaSmtp(string $to, string $subject, string $body): string
{
    $host = (string) config('smtp_host', '');
    $port = (int) config('smtp_port', 465);
    $user = (string) config('smtp_user', '');
    $pass = (string) config('smtp_password', '');
    $from = (string) config('mail_from', $user);
    $fromName = (string) config('mail_from_name', 'Tinto o Miedo');
    if ($host === '' || $user === '' || $pass === '' || !filter_var($from, FILTER_VALIDATE_EMAIL)) {
        error_log('[correo] SMTP sin configurar.');
        return 'temporary';
    }

    $remote = ($port === 465 ? 'ssl://' : 'tcp://') . $host . ':' . $port;
    $ctx = stream_context_create(['ssl' => ['verify_peer' => true, 'verify_peer_name' => true, 'peer_name' => $host]]);
    $fp = @stream_socket_client($remote, $errno, $errstr, 15, STREAM_CLIENT_CONNECT, $ctx);
    if (!$fp) {
        error_log('[correo] Sin conexión SMTP (' . $errno . ').');
        return 'temporary';
    }
    stream_set_timeout($fp, 20);

    $read = static function () use ($fp): array {
        $data = '';
        while (($line = fgets($fp, 515)) !== false) {
            $data .= $line;
            if (strlen($line) < 4 || $line[3] === ' ') {
                break;
            }
        }
        return [(int) substr($data, 0, 3), $data];
    };
    $cmd = static function (string $c) use ($fp, $read): array {
        fwrite($fp, $c . "\r\n");
        return $read();
    };
    $classify = static fn(int $code): string => $code >= 500 ? 'permanent' : 'temporary';

    try {
        [$code] = $read();
        if ($code !== 220) return $classify($code);
        $ehlo = parse_url(baseUrl(), PHP_URL_HOST) ?: 'localhost';
        [$code] = $cmd('EHLO ' . $ehlo);
        if ($code !== 250) return $classify($code);
        if ($port === 587) {
            [$code] = $cmd('STARTTLS');
            if ($code !== 220 || !stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT | STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT)) {
                return 'temporary';
            }
            [$code] = $cmd('EHLO ' . $ehlo);
            if ($code !== 250) return $classify($code);
        }
        [$code] = $cmd('AUTH LOGIN');
        if ($code !== 334) return 'temporary';
        [$code] = $cmd(base64_encode($user));
        if ($code !== 334) return 'temporary';
        [$code] = $cmd(base64_encode($pass));
        if ($code !== 235) {
            error_log('[correo] Autenticación SMTP rechazada.');
            return 'temporary';
        }
        [$code] = $cmd('MAIL FROM:<' . $from . '>');
        if ($code !== 250) return $classify($code);
        [$code] = $cmd('RCPT TO:<' . $to . '>');
        if ($code !== 250 && $code !== 251) return $classify($code);
        [$code] = $cmd('DATA');
        if ($code !== 354) return $classify($code);

        $headers = [
            'Date: ' . date(DATE_RFC2822),
            'From: =?UTF-8?B?' . base64_encode($fromName) . '?= <' . $from . '>',
            'To: <' . $to . '>',
            'Subject: =?UTF-8?B?' . base64_encode($subject) . '?=',
            'Message-ID: <' . bin2hex(random_bytes(12)) . '@' . substr(strrchr($from, '@') ?: '@localhost', 1) . '>',
            'MIME-Version: 1.0',
            'Content-Type: text/plain; charset=UTF-8',
            'Content-Transfer-Encoding: base64',
            'Auto-Submitted: auto-generated',
        ];
        $message = implode("\r\n", $headers) . "\r\n\r\n" . chunk_split(base64_encode($body)) . "\r\n.";
        [$code] = $cmd($message);
        $cmd('QUIT');
        return $code === 250 ? 'sent' : $classify($code);
    } finally {
        fclose($fp);
    }
}

/** Encola un correo genérico (recordatorios). Nunca incluir enlaces de llamada ni detalles de la cita. */
function queueEmail(int $userId, string $purpose, string $subject, string $body, ?string $dedupe = null): void
{
    q(
        'INSERT IGNORE INTO email_outbox (user_id, purpose, subject, body, next_attempt_at, dedupe_key, created_at)
         VALUES (?, ?, ?, ?, ?, ?, ?)',
        [$userId, $purpose, $subject, $body, nowUtc(), $dedupe, nowUtc()]
    );
}

/**
 * Procesa la cola: hasta 2 reintentos adicionales (15 y 60 min) ante fallos temporales,
 * ninguno ante fallos permanentes (D-036).
 */
function processOutbox(int $limit = 50): array
{
    $stats = ['sent' => 0, 'retry' => 0, 'failed' => 0];
    if (!mailEnabled()) {
        return $stats;
    }
    $rows = q(
        "SELECT o.id, o.subject, o.body, o.attempts, u.email, u.email_reminders, u.status
         FROM email_outbox o JOIN users u ON u.id = o.user_id
         WHERE o.status = 'pending' AND o.next_attempt_at <= ? ORDER BY o.id LIMIT " . (int) $limit,
        [nowUtc()]
    )->fetchAll();
    foreach ($rows as $row) {
        if ((int) $row['email_reminders'] !== 1 || $row['status'] !== 'active') {
            q("UPDATE email_outbox SET status = 'cancelled' WHERE id = ?", [$row['id']]);
            continue;
        }
        $result = sendMail($row['email'], $row['subject'], $row['body']);
        $attempts = (int) $row['attempts'] + 1;
        if ($result === 'sent') {
            q("UPDATE email_outbox SET status = 'sent', attempts = ?, sent_at = ? WHERE id = ?", [$attempts, nowUtc(), $row['id']]);
            $stats['sent']++;
        } elseif ($result === 'temporary' && $attempts < 3) {
            $delay = $attempts === 1 ? '+15 minutes' : '+60 minutes';
            q("UPDATE email_outbox SET attempts = ?, next_attempt_at = ?, last_error = 'temporal' WHERE id = ?", [$attempts, utcPlus($delay), $row['id']]);
            $stats['retry']++;
        } else {
            q("UPDATE email_outbox SET status = 'failed', attempts = ?, last_error = ? WHERE id = ?", [$attempts, $result, $row['id']]);
            $stats['failed']++;
        }
    }
    return $stats;
}
