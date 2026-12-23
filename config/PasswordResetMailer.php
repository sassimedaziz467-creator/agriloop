<?php

declare(strict_types=1);

final class PasswordResetMailer
{
    public static function send(string $recipient, string $resetUrl): void
    {
        $host = trim((string) getenv('AGRILOOP_SMTP_HOST'));
        $port = (int) (getenv('AGRILOOP_SMTP_PORT') ?: 587);
        $security = strtolower(trim((string) (getenv('AGRILOOP_SMTP_SECURITY') ?: 'tls')));
        $username = (string) getenv('AGRILOOP_SMTP_USERNAME');
        $password = (string) getenv('AGRILOOP_SMTP_PASSWORD');
        $fromEmail = trim((string) getenv('AGRILOOP_MAIL_FROM'));
        $fromName = trim((string) (getenv('AGRILOOP_MAIL_FROM_NAME') ?: 'AgriLoop'));

        if ($host === '' || !preg_match('/^[a-zA-Z0-9.-]+$/', $host)
            || $port < 1 || $port > 65535
            || !in_array($security, ['tls', 'ssl'], true)
            || !filter_var($fromEmail, FILTER_VALIDATE_EMAIL)
            || !filter_var($recipient, FILTER_VALIDATE_EMAIL)
            || (($username === '') !== ($password === ''))) {
            throw new RuntimeException('La configuration SMTP AgriLoop est incomplete ou invalide.');
        }

        $transport = $security === 'ssl' ? 'ssl://' : 'tcp://';
        $context = stream_context_create([
            'ssl' => [
                'verify_peer' => true,
                'verify_peer_name' => true,
                'peer_name' => $host,
            ],
        ]);
        $socket = stream_socket_client(
            $transport . $host . ':' . $port,
            $errorCode,
            $errorMessage,
            10,
            STREAM_CLIENT_CONNECT,
            $context
        );
        if ($socket === false) {
            throw new RuntimeException('Connexion au serveur SMTP impossible (' . $errorCode . ').');
        }

        stream_set_timeout($socket, 10);
        try {
            self::readResponse($socket, [220]);
            self::command($socket, 'EHLO agriloop.local', [250]);

            if ($security === 'tls') {
                self::command($socket, 'STARTTLS', [220]);
                if (stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT) !== true) {
                    throw new RuntimeException('La connexion TLS au serveur SMTP a echoue.');
                }
                self::command($socket, 'EHLO agriloop.local', [250]);
            }

            if ($username !== '') {
                self::command($socket, 'AUTH LOGIN', [334]);
                self::command($socket, base64_encode($username), [334]);
                self::command($socket, base64_encode($password), [235]);
            }

            self::command($socket, 'MAIL FROM:<' . $fromEmail . '>', [250]);
            self::command($socket, 'RCPT TO:<' . $recipient . '>', [250, 251]);
            self::command($socket, 'DATA', [354]);

            $encodedName = '=?UTF-8?B?' . base64_encode($fromName) . '?=';
            $messageIdDomain = filter_var($host, FILTER_VALIDATE_IP) ? 'localhost' : $host;
            $headers = [
                'Date: ' . gmdate('D, d M Y H:i:s') . ' +0000',
                'From: ' . $encodedName . ' <' . $fromEmail . '>',
                'To: <' . $recipient . '>',
                'Subject: =?UTF-8?B?' . base64_encode('Reinitialisation du mot de passe AgriLoop') . '?=',
                'Message-ID: <' . bin2hex(random_bytes(12)) . '@' . $messageIdDomain . '>',
                'MIME-Version: 1.0',
                'Content-Type: text/plain; charset=UTF-8',
                'Content-Transfer-Encoding: quoted-printable',
            ];
            $body = "Bonjour,\n\nPour choisir un nouveau mot de passe, ouvrez ce lien (valable une heure) :\n"
                . $resetUrl
                . "\n\nSi vous n'etes pas a l'origine de cette demande, ignorez cet email.";
            $message = implode("\r\n", $headers) . "\r\n\r\n"
                . quoted_printable_encode(str_replace(["\r\n", "\r"], "\n", $body));
            $message = preg_replace('/(?m)^\./', '..', str_replace(["\r\n", "\r"], "\n", $message));
            if ($message === null) {
                throw new RuntimeException('Impossible d\'envoyer le message au serveur SMTP.');
            }
            self::writeAll($socket, str_replace("\n", "\r\n", $message) . "\r\n.\r\n");
            self::readResponse($socket, [250]);
            self::command($socket, 'QUIT', [221]);
        } finally {
            fclose($socket);
        }
    }

    private static function command($socket, string $command, array $expectedCodes): string
    {
        self::writeAll($socket, $command . "\r\n");
        return self::readResponse($socket, $expectedCodes);
    }

    private static function writeAll($socket, string $data): void
    {
        $offset = 0;
        $length = strlen($data);
        while ($offset < $length) {
            $written = fwrite($socket, substr($data, $offset));
            if ($written === false || $written === 0) {
                throw new RuntimeException('Ecriture SMTP impossible.');
            }
            $offset += $written;
        }
    }

    private static function readResponse($socket, array $expectedCodes): string
    {
        $response = '';
        do {
            $line = fgets($socket, 515);
            if ($line === false) {
                throw new RuntimeException('Le serveur SMTP n\'a pas repondu.');
            }
            $response .= $line;
        } while (isset($line[3]) && $line[3] === '-');

        $code = (int) substr($response, 0, 3);
        if (!in_array($code, $expectedCodes, true)) {
            throw new RuntimeException('Le serveur SMTP a refuse une etape (code ' . $code . ').');
        }

        return $response;
    }
}
