<?php

require_once __DIR__ . '/../config/mail.php';

function send_mail(string $to, string $subject, string $text): void
{
    if (MAIL_DRIVER === 'log') {
        $dir = __DIR__ . '/../storage';

        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        file_put_contents(
            $dir . '/mail.log',
            date('Y-m-d H:i:s') . " TO: $to | $subject\n$text\n\n",
            FILE_APPEND | LOCK_EX
        );

        return;
    }

    smtp_send($to, $subject, $text);
}

function smtp_send(string $to, string $subject, string $text): void
{
    $socket = @stream_socket_client('ssl://' . SMTP_HOST . ':' . SMTP_PORT, $errno, $errstr, 15);

    if (!$socket) {
        throw new RuntimeException('Cannot connect to the mail server: ' . $errstr);
    }

    stream_set_timeout($socket, 15);

    $read = function () use ($socket) {
        $response = '';

        while (($line = fgets($socket, 515)) !== false) {
            $response .= $line;

            if (isset($line[3]) && $line[3] === ' ') {
                break;
            }
        }

        return $response;
    };

    $command = function (string $line, string $expected) use ($socket, $read) {
        fwrite($socket, $line . "\r\n");
        $response = $read();

        if (substr($response, 0, 3) !== $expected) {
            throw new RuntimeException('Mail server rejected the request: ' . trim($response));
        }
    };

    if (substr($read(), 0, 3) !== '220') {
        throw new RuntimeException('Mail server did not greet us.');
    }

    $command('EHLO localhost', '250');
    $command('AUTH LOGIN', '334');
    $command(base64_encode(SMTP_USER), '334');
    $command(base64_encode(str_replace(' ', '', SMTP_PASS)), '235');
    $command('MAIL FROM:<' . SMTP_USER . '>', '250');
    $command('RCPT TO:<' . $to . '>', '250');
    $command('DATA', '354');

    $headers = [
        'From: ' . MAIL_FROM_NAME . ' <' . SMTP_USER . '>',
        'To: <' . $to . '>',
        'Subject: ' . $subject,
        'MIME-Version: 1.0',
        'Content-Type: text/plain; charset=UTF-8',
        'Date: ' . date('r'),
    ];

    $body = preg_replace('/^\./m', '..', str_replace("\r", '', $text));
    fwrite($socket, implode("\r\n", $headers) . "\r\n\r\n" . str_replace("\n", "\r\n", $body) . "\r\n.\r\n");

    $response = $read();

    if (substr($response, 0, 3) !== '250') {
        throw new RuntimeException('Message was not accepted: ' . trim($response));
    }

    fwrite($socket, "QUIT\r\n");
    fclose($socket);
}
