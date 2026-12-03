<?php
// ============================================
// SMTP Mailer Helper (Zero-Dependency)
// SIM-MAGANG ICON+
// ============================================

require_once __DIR__ . '/../config/mail.php';

/**
 * Baca response multi-baris dari server SMTP dan validasi kode status.
 */
function smtpReadResponse($socket, array $expectedCodes): array {
    $response = '';
    while (($line = fgets($socket, 515)) !== false) {
        $response .= $line;
        if (strlen($line) < 4 || $line[3] === ' ') {
            break;
        }
    }

    $code = (int)substr($response, 0, 3);
    if (!in_array($code, $expectedCodes, true)) {
        return [
            'ok'       => false,
            'code'     => $code,
            'response' => trim($response),
        ];
    }

    return ['ok' => true, 'code' => $code, 'response' => trim($response)];
}

/**
 * Kirim perintah SMTP dan cek response.
 */
function smtpCommand($socket, string $command, array $expectedCodes): array {
    fwrite($socket, $command . "\r\n");
    return smtpReadResponse($socket, $expectedCodes);
}

/**
 * Encode header UTF-8 (Subject, Nama pengirim/penerima).
 */
function encodeMailHeader(string $text): string {
    if (preg_match('/[^\x20-\x7E]/', $text)) {
        return '=?UTF-8?B?' . base64_encode($text) . '?=';
    }
    return $text;
}

/**
 * Kirim email HTML ke inbox penerima melalui SMTP (atau PHP mail() jika sendmail lokal tersedia).
 *
 * @return array{success: bool, message: string}
 */
function sendEmail(string $toEmail, string $toName, string $subject, string $htmlBody, string $textBody = ''): array {
    $toEmail = trim($toEmail);
    if (!filter_var($toEmail, FILTER_VALIDATE_EMAIL)) {
        return ['success' => false, 'message' => 'Alamat email tujuan tidak valid.'];
    }

    $fromEmail = MAIL_FROM_EMAIL ?: MAIL_USERNAME;
    if (!filter_var($fromEmail, FILTER_VALIDATE_EMAIL)) {
        return ['success' => false, 'message' => 'Alamat email pengirim (MAIL_FROM_EMAIL) tidak valid.'];
    }

    $fromName = str_replace(["\r", "\n"], '', MAIL_FROM_NAME);
    $toName   = str_replace(["\r", "\n"], '', $toName);
    $subject  = str_replace(["\r", "\n"], '', $subject);

    if ($textBody === '') {
        $textBody = trim(strip_tags(str_replace(['<br>', '<br/>', '<br />', '</p>'], "\n", $htmlBody)));
    }

    // Jika BREVO_API_KEY diisi, kirim lewat HTTPS API Brevo (cukup verifikasi 1 alamat pengirim, tanpa domain).
    $brevoKey = (string)getenv('BREVO_API_KEY');
    if ($brevoKey !== '') {
        $brevoFrom = trim((string)getenv('BREVO_FROM_EMAIL'), " \t\n\r\"'");
        if (preg_match('/<([^<>\s]+@[^<>\s]+)>/', $brevoFrom, $bm)) {
            $brevoFrom = $bm[1];
        }
        if (!filter_var($brevoFrom, FILTER_VALIDATE_EMAIL)) {
            return ['success' => false, 'message' => 'BREVO_FROM_EMAIL belum diisi atau tidak valid; isi dengan alamat pengirim yang sudah diverifikasi di Brevo.'];
        }
        $brevoName = trim(preg_replace('/[^\p{L}\p{N} .\-]/u', '', $fromName)) ?: 'SIM-MAGANG';
        $payload = json_encode([
            'sender'      => ['name' => $brevoName, 'email' => $brevoFrom],
            'to'          => [['email' => $toEmail, 'name' => $toName !== '' ? $toName : $toEmail]],
            'subject'     => $subject,
            'htmlContent' => $htmlBody,
            'textContent' => $textBody,
        ]);
        $ctx = stream_context_create(['http' => [
            'method'        => 'POST',
            'header'        => "api-key: {$brevoKey}\r\nContent-Type: application/json\r\nAccept: application/json\r\n",
            'content'       => $payload,
            'timeout'       => 20,
            'ignore_errors' => true,
        ]]);
        $body = @file_get_contents('https://api.brevo.com/v3/smtp/email', false, $ctx);
        $code = 0;
        if (!empty($http_response_header[0]) && preg_match('/\s(\d{3})\s/', $http_response_header[0], $m)) {
            $code = (int)$m[1];
        }
        if ($code >= 200 && $code < 300) {
            return ['success' => true, 'message' => 'Email berhasil dikirim.'];
        }
        $err = json_decode((string)$body, true)['message'] ?? 'tidak ada respons dari Brevo';
        return ['success' => false, 'message' => 'Gagal mengirim email via Brevo: ' . $err];
    }

    // Jika RESEND_API_KEY diisi (mis. di Railway yang memblokir SMTP), kirim lewat HTTPS API Resend.
    $resendKey = (string)getenv('RESEND_API_KEY');
    if ($resendKey !== '') {
        $rawFrom = trim((string)(getenv('RESEND_FROM_EMAIL') ?: 'onboarding@resend.dev'), " \t\n\r\"'");
        // Terima "email@domain" maupun "Nama <email@domain>"; ambil alamat emailnya saja.
        if (preg_match('/<([^<>\s]+@[^<>\s]+)>/', $rawFrom, $fm)) {
            $resendFrom = $fm[1];
        } else {
            $resendFrom = $rawFrom;
        }
        if (!filter_var($resendFrom, FILTER_VALIDATE_EMAIL)) {
            return ['success' => false, 'message' => 'RESEND_FROM_EMAIL tidak valid; isi dengan format noreply@domainanda.com.'];
        }
        $displayName = trim(preg_replace('/[^\p{L}\p{N} .\-]/u', '', $fromName)) ?: 'SIM-MAGANG';
        $payload = json_encode([
            'from'    => "{$displayName} <{$resendFrom}>",
            'to'      => [$toEmail],
            'subject' => $subject,
            'html'    => $htmlBody,
            'text'    => $textBody,
        ]);
        $ctx = stream_context_create(['http' => [
            'method'        => 'POST',
            'header'        => "Authorization: Bearer {$resendKey}\r\nContent-Type: application/json\r\n",
            'content'       => $payload,
            'timeout'       => 20,
            'ignore_errors' => true,
        ]]);
        $body = @file_get_contents('https://api.resend.com/emails', false, $ctx);
        $code = 0;
        if (!empty($http_response_header[0]) && preg_match('/\s(\d{3})\s/', $http_response_header[0], $m)) {
            $code = (int)$m[1];
        }
        if ($code >= 200 && $code < 300) {
            return ['success' => true, 'message' => 'Email berhasil dikirim.'];
        }
        $err = json_decode((string)$body, true)['message'] ?? 'tidak ada respons dari Resend';
        return ['success' => false, 'message' => 'Gagal mengirim email via Resend: ' . $err];
    }

    // Jika SMTP credentials belum diisi, coba sendmail lokal bila tersedia; jika tidak, beri pesan jelas.
    if (MAIL_USERNAME === '' || MAIL_PASSWORD === '') {
        $sendmailPath = trim((string)ini_get('sendmail_path'));
        if ($sendmailPath !== '') {
            $headers = implode("\r\n", [
                'MIME-Version: 1.0',
                'Content-Type: text/html; charset=UTF-8',
                'From: ' . encodeMailHeader($fromName) . " <{$fromEmail}>",
            ]);
            $sent = @mail($toEmail, encodeMailHeader($subject), $htmlBody, $headers);
            return $sent
                ? ['success' => true, 'message' => 'Email berhasil dikirim.']
                : ['success' => false, 'message' => 'Gagal mengirim email melalui sendmail lokal.'];
        }

        return [
            'success' => false,
            'message' => 'Konfigurasi SMTP belum diisi di config/mail.php (MAIL_USERNAME dan MAIL_PASSWORD).',
        ];
    }

    $host       = MAIL_HOST;
    $port       = (int)MAIL_PORT;
    $encryption = strtolower((string)MAIL_ENCRYPTION);
    $transport  = ($encryption === 'ssl') ? "ssl://{$host}:{$port}" : "tcp://{$host}:{$port}";

    $context = stream_context_create([
        'ssl' => [
            'verify_peer'       => true,
            'verify_peer_name'  => true,
            'allow_self_signed' => false,
        ],
    ]);

    $errno  = 0;
    $errstr = '';
    $socket = @stream_socket_client($transport, $errno, $errstr, 15, STREAM_CLIENT_CONNECT, $context);
    if (!$socket) {
        return [
            'success' => false,
            'message' => "Gagal terhubung ke server SMTP ({$host}:{$port}): {$errstr}",
        ];
    }

    stream_set_timeout($socket, 15);

    try {
        $res = smtpReadResponse($socket, [220]);
        if (!$res['ok']) {
            return ['success' => false, 'message' => 'Server SMTP menolak koneksi: ' . $res['response']];
        }

        $ehloHost = $_SERVER['SERVER_NAME'] ?? 'localhost';
        $res = smtpCommand($socket, "EHLO {$ehloHost}", [250]);
        if (!$res['ok']) {
            return ['success' => false, 'message' => 'EHLO gagal: ' . $res['response']];
        }

        if ($encryption === 'tls') {
            $res = smtpCommand($socket, 'STARTTLS', [220]);
            if (!$res['ok']) {
                return ['success' => false, 'message' => 'STARTTLS gagal: ' . $res['response']];
            }
            $cryptoOk = @stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT | STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT);
            if (!$cryptoOk) {
                return ['success' => false, 'message' => 'Gagal mengaktifkan enkripsi TLS ke server SMTP.'];
            }
            $res = smtpCommand($socket, "EHLO {$ehloHost}", [250]);
            if (!$res['ok']) {
                return ['success' => false, 'message' => 'EHLO setelah TLS gagal: ' . $res['response']];
            }
        }

        $res = smtpCommand($socket, 'AUTH LOGIN', [334]);
        if (!$res['ok']) {
            return ['success' => false, 'message' => 'AUTH LOGIN gagal: ' . $res['response']];
        }
        $res = smtpCommand($socket, base64_encode(MAIL_USERNAME), [334]);
        if (!$res['ok']) {
            return ['success' => false, 'message' => 'Username SMTP ditolak: ' . $res['response']];
        }
        $res = smtpCommand($socket, base64_encode(MAIL_PASSWORD), [235]);
        if (!$res['ok']) {
            return ['success' => false, 'message' => 'Autentikasi SMTP gagal (cek username/App Password): ' . $res['response']];
        }

        $res = smtpCommand($socket, "MAIL FROM:<{$fromEmail}>", [250]);
        if (!$res['ok']) {
            return ['success' => false, 'message' => 'MAIL FROM ditolak: ' . $res['response']];
        }
        $res = smtpCommand($socket, "RCPT TO:<{$toEmail}>", [250, 251]);
        if (!$res['ok']) {
            return ['success' => false, 'message' => 'RCPT TO ditolak: ' . $res['response']];
        }

        $res = smtpCommand($socket, 'DATA', [354]);
        if (!$res['ok']) {
            return ['success' => false, 'message' => 'Perintah DATA ditolak: ' . $res['response']];
        }

        $boundary = '=_Part_' . bin2hex(random_bytes(12));
        $messageId = '<' . bin2hex(random_bytes(16)) . '@' . $ehloHost . '>';
        $toHeader  = $toName !== '' ? encodeMailHeader($toName) . " <{$toEmail}>" : $toEmail;

        $rawHeaders = implode("\r\n", [
            'Date: ' . date('r'),
            'Message-ID: ' . $messageId,
            'From: ' . encodeMailHeader($fromName) . " <{$fromEmail}>",
            'To: ' . $toHeader,
            'Subject: ' . encodeMailHeader($subject),
            'MIME-Version: 1.0',
            "Content-Type: multipart/alternative; boundary=\"{$boundary}\"",
        ]);

        $body  = "--{$boundary}\r\n";
        $body .= "Content-Type: text/plain; charset=UTF-8\r\n";
        $body .= "Content-Transfer-Encoding: base64\r\n\r\n";
        $body .= chunk_split(base64_encode($textBody), 76, "\r\n");
        $body .= "\r\n--{$boundary}\r\n";
        $body .= "Content-Type: text/html; charset=UTF-8\r\n";
        $body .= "Content-Transfer-Encoding: base64\r\n\r\n";
        $body .= chunk_split(base64_encode($htmlBody), 76, "\r\n");
        $body .= "\r\n--{$boundary}--\r\n";

        fwrite($socket, $rawHeaders . "\r\n\r\n" . $body . "\r\n.\r\n");
        $res = smtpReadResponse($socket, [250]);
        if (!$res['ok']) {
            return ['success' => false, 'message' => 'Pengiriman email gagal: ' . $res['response']];
        }

        smtpCommand($socket, 'QUIT', [221, 250]);
        return ['success' => true, 'message' => 'Email berhasil dikirim ke inbox Anda.'];
    } finally {
        fclose($socket);
    }
}
