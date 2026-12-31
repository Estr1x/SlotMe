<?php
declare(strict_types=1);

function smtp_read_response($socket): array
{
    $response = '';
    while (!feof($socket)) {
        $line = fgets($socket, 515);
        if ($line === false) {
            break;
        }
        $response .= $line;
        if (preg_match('/^\d{3} /', $line)) {
            break;
        }
    }
    $code = (int)substr(ltrim($response), 0, 3);
    return [$code, trim($response)];
}

function smtp_command($socket, string $command, array $expected): void
{
    if ($command !== '') {
        fwrite($socket, $command . "\r\n");
    }
    [$code, $response] = smtp_read_response($socket);
    if (!in_array($code, $expected, true)) {
        throw new RuntimeException('SMTP error: ' . $response);
    }
}

function send_email_smtp(array $config, string $to, string $recipientName, string $subject, string $body): bool
{
    $host = $config['smtp_host'];
    $port = $config['smtp_port'];
    $encryption = $config['smtp_encryption'];
    $remote = $encryption === 'ssl' ? 'ssl://' . $host . ':' . $port : $host . ':' . $port;
    $socket = @stream_socket_client($remote, $errno, $error, 20, STREAM_CLIENT_CONNECT);
    if (!$socket) {
        throw new RuntimeException("Could not connect to SMTP server: {$error} ({$errno})");
    }
    stream_set_timeout($socket, 20);

    [$code] = smtp_read_response($socket);
    if ($code < 200 || $code >= 400) {
        fclose($socket);
        throw new RuntimeException('SMTP server did not accept the connection.');
    }

    smtp_command($socket, 'EHLO ' . gethostname(), [250]);
    if ($encryption === 'starttls') {
        smtp_command($socket, 'STARTTLS', [220]);
        if (!stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
            fclose($socket);
            throw new RuntimeException('Could not establish a TLS connection.');
        }
        smtp_command($socket, 'EHLO ' . gethostname(), [250]);
    }

    if ($config['smtp_username'] !== '') {
        smtp_command($socket, 'AUTH LOGIN', [334]);
        smtp_command($socket, base64_encode($config['smtp_username']), [334]);
        smtp_command($socket, base64_encode($config['smtp_password']), [235]);
    }

    smtp_command($socket, 'MAIL FROM:<' . $config['email_from_address'] . '>', [250]);
    smtp_command($socket, 'RCPT TO:<' . $to . '>', [250, 251]);
    smtp_command($socket, 'DATA', [354]);

    $text = strip_tags(str_replace(["\r\n", "\n"], "\n", $body));
    $text = preg_replace('/\n{3,}/', "\n\n", $text) ?? $text;
    $htmlBody = nl2br(htmlspecialchars($body, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'), false);
    $boundary = '=_SlotMe_' . bin2hex(random_bytes(12));
    $headers = [
        'From: ' . $config['email_from_name'] . ' <' . $config['email_from_address'] . '>',
        'To: ' . ($recipientName !== '' ? $recipientName . ' <' . $to . '>' : $to),
        'Subject: ' . '=?UTF-8?B?' . base64_encode($subject) . '?=',
        'Date: ' . date('r'),
        'MIME-Version: 1.0',
        'Content-Type: multipart/alternative; boundary="' . $boundary . '"',
    ];

    $message = implode("\r\n", $headers) . "\r\n\r\n";
    $message .= '--' . $boundary . "\r\n";
    $message .= "Content-Type: text/plain; charset=UTF-8\r\n";
    $message .= "Content-Transfer-Encoding: base64\r\n\r\n";
    $message .= chunk_split(base64_encode($text), 76, "\r\n") . "\r\n";
    $message .= '--' . $boundary . "\r\n";
    $message .= "Content-Type: text/html; charset=UTF-8\r\n";
    $message .= "Content-Transfer-Encoding: base64\r\n\r\n";
    $message .= chunk_split(base64_encode($htmlBody), 76, "\r\n") . "\r\n";
    $message .= '--' . $boundary . "--\r\n";

    $dotEncoded = preg_replace('/(^|\n)\./', '$1..', $message) ?? $message;
    fwrite($socket, $dotEncoded . "\r\n.\r\n");
    [$code] = smtp_read_response($socket);
    smtp_command($socket, 'QUIT', [221]);
    fclose($socket);
    return $code >= 250 && $code < 260;
}

function send_email(string $to, string $recipientName, string $subject, string $body): bool
{
    $config = $GLOBALS['slotme_config'] ?? require __DIR__ . '/../config.php';
    if (!(bool)($config['email_enabled'] ?? false)) {
        return false;
    }
    if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
        return false;
    }

    try {
        if (($config['email_transport'] ?? 'smtp') === 'smtp') {
            return send_email_smtp($config, $to, $recipientName, $subject, $body);
        }

        $encodedSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';
        $headers = [
            'From: ' . $config['email_from_name'] . ' <' . $config['email_from_address'] . '>',
            'Reply-To: ' . $config['email_from_address'],
            'MIME-Version: 1.0',
            'Content-Type: text/plain; charset=UTF-8',
        ];
        return @mail($to, $encodedSubject, $body, implode("\r\n", $headers));
    } catch (Throwable $exception) {
        error_log('SlotMe email delivery failed: ' . $exception->getMessage());
        return false;
    }
}
