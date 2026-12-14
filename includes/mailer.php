<?php
// includes/mailer.php - Lightweight Zero-Dependency PHP SMTP Mailer (STARTTLS)

if (!function_exists('zovio_smtp_read')) {
    function zovio_smtp_read($socket): string {
        $data = '';
        while ($line = fgets($socket, 515)) {
            $data .= $line;
            if (isset($line[3]) && $line[3] === ' ') {
                break;
            }
        }
        return $data;
    }
}

if (!function_exists('zovio_smtp_cmd')) {
    function zovio_smtp_cmd($socket, string $cmd, string $expectedCode): bool {
        fwrite($socket, $cmd . "\r\n");
        $resp = zovio_smtp_read($socket);
        return strpos($resp, $expectedCode) === 0;
    }
}

if (!function_exists('zovio_send_email')) {
    function zovio_send_email(string $to, string $subject, string $htmlBody): array {
        $local_cfg = file_exists(__DIR__ . '/../config/local.php') ? (require __DIR__ . '/../config/local.php') : [];
        $host      = getenv('ZOVIO_SMTP_HOST') ?: ($local_cfg['smtp_host'] ?? '');
        $port      = (int)(getenv('ZOVIO_SMTP_PORT') ?: ($local_cfg['smtp_port'] ?? 587));
        $user      = getenv('ZOVIO_SMTP_USER') ?: ($local_cfg['smtp_user'] ?? '');
        $pass      = getenv('ZOVIO_SMTP_PASS') ?: ($local_cfg['smtp_pass'] ?? '');
        $fromName  = $local_cfg['smtp_from_name'] ?? 'ZOVIO Restaurant';

        if ($host === '' || $user === '' || $pass === '') {
            return ['sent' => false, 'error' => 'SMTP credentials not configured in config/local.php'];
        }

        $socket = @stream_socket_client("tcp://{$host}:{$port}", $errno, $errstr, 12);
        if (!$socket) {
            return ['sent' => false, 'error' => "SMTP connect failed: {$errstr}"];
        }

        stream_set_timeout($socket, 12);
        $greeting = zovio_smtp_read($socket);
        if (strpos($greeting, '220') !== 0) {
            fclose($socket);
            return ['sent' => false, 'error' => 'Invalid SMTP greeting'];
        }

        if (!zovio_smtp_cmd($socket, "EHLO localhost", "250")) {
            fclose($socket);
            return ['sent' => false, 'error' => 'EHLO failed'];
        }

        if ($port === 587) {
            if (!zovio_smtp_cmd($socket, "STARTTLS", "220")) {
                fclose($socket);
                return ['sent' => false, 'error' => 'STARTTLS failed'];
            }
            if (!@stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                fclose($socket);
                return ['sent' => false, 'error' => 'TLS handshake failed'];
            }
            if (!zovio_smtp_cmd($socket, "EHLO localhost", "250")) {
                fclose($socket);
                return ['sent' => false, 'error' => 'Post-TLS EHLO failed'];
            }
        }

        if (!zovio_smtp_cmd($socket, "AUTH LOGIN", "334")
            || !zovio_smtp_cmd($socket, base64_encode($user), "334")
            || !zovio_smtp_cmd($socket, base64_encode($pass), "235")) {
            fclose($socket);
            return ['sent' => false, 'error' => 'SMTP authentication failed'];
        }

        if (!zovio_smtp_cmd($socket, "MAIL FROM:<{$user}>", "250")
            || !zovio_smtp_cmd($socket, "RCPT TO:<{$to}>", "250")
            || !zovio_smtp_cmd($socket, "DATA", "354")) {
            fclose($socket);
            return ['sent' => false, 'error' => 'SMTP envelope rejected'];
        }

        $headers  = "From: {$fromName} <{$user}>\r\n";
        $headers .= "To: <{$to}>\r\n";
        $headers .= "Subject: {$subject}\r\n";
        $headers .= "MIME-Version: 1.0\r\n";
        $headers .= "Content-Type: text/html; charset=UTF-8\r\n\r\n";

        fwrite($socket, $headers . $htmlBody . "\r\n.\r\n");
        $dataResp = zovio_smtp_read($socket);
        zovio_smtp_cmd($socket, "QUIT", "221");
        fclose($socket);

        if (strpos($dataResp, '250') !== 0) {
            return ['sent' => false, 'error' => 'SMTP message rejected'];
        }
        return ['sent' => true, 'error' => ''];
    }
}
