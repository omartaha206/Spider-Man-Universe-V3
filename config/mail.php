<?php

/**
 * Load mail configuration strictly from environment variables (never hardcoded credentials).
 *
 * @return array{
 *   host: string,
 *   port: int,
 *   username: string,
 *   password: string,
 *   encryption: string,
 *   from_address: string,
 *   from_name: string,
 *   app_base_url: string
 * }
 */
function getMailConfig(): array
{
    $readEnv = static function (string $key, string $default = ""): string {
        $val = getenv($key);
        if ($val === false && isset($_ENV[$key])) {
            $val = (string) $_ENV[$key];
        }
        return $val !== false ? trim((string) $val) : $default;
    };

    $port = (int) $readEnv("SMTP_PORT", "587");
    if ($port <= 0 || $port > 65535) {
        $port = 587;
    }

    $encryption = strtolower($readEnv("SMTP_ENCRYPTION", "tls"));
    if (!in_array($encryption, ["tls", "ssl", "none"], true)) {
        $encryption = "tls";
    }

    $baseUrl = rtrim($readEnv("APP_BASE_URL", "http://localhost"), "/");

    return [
        "host" => $readEnv("SMTP_HOST"),
        "port" => $port,
        "username" => $readEnv("SMTP_USERNAME"),
        "password" => $readEnv("SMTP_PASSWORD"),
        "encryption" => $encryption,
        "from_address" => $readEnv("MAIL_FROM_ADDRESS"),
        "from_name" => $readEnv("MAIL_FROM_NAME", "Spider-Man Universe V3"),
        "app_base_url" => $baseUrl,
    ];
}

/**
 * Determine whether valid SMTP configuration is available.
 */
function isMailConfigured(?array $config = null): bool
{
    $cfg = $config ?? getMailConfig();

    return $cfg["host"] !== ""
        && $cfg["username"] !== ""
        && $cfg["password"] !== ""
        && filter_var($cfg["from_address"], FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * Read a multi-line SMTP server response and return its numeric status code.
 */
function readSmtpResponse($socket): int
{
    $response = "";
    while (($line = fgets($socket, 515)) !== false) {
        $response .= $line;
        if (strlen($line) < 4 || $line[3] === " ") {
            break;
        }
    }

    return preg_match('/^(\d{3})/', $response, $m) ? (int) $m[1] : 0;
}

/**
 * Send an SMTP command and verify the expected status code(s).
 *
 * @param int[] $expectedCodes
 */
function sendSmtpCommand($socket, string $command, array $expectedCodes): bool
{
    if (fwrite($socket, $command . "\r\n") === false) {
        return false;
    }

    return in_array(readSmtpResponse($socket), $expectedCodes, true);
}

/**
 * Send a plain-text transactional email via configurable SMTP when credentials exist.
 * Never fabricates delivery if SMTP is unconfigured or fails.
 *
 * @return array{sent: bool, reason: string}
 */
function sendAppEmail(string $toEmail, string $subject, string $body): array
{
    if (!filter_var($toEmail, FILTER_VALIDATE_EMAIL)) {
        return ["sent" => false, "reason" => "invalid_recipient"];
    }

    $cfg = getMailConfig();
    if (!isMailConfigured($cfg)) {
        return ["sent" => false, "reason" => "not_configured"];
    }

    $safeSubject = str_replace(["\r", "\n"], "", $subject);
    $safeFromName = str_replace(["\r", "\n", '"'], "", $cfg["from_name"]);
    $transportHost = ($cfg["encryption"] === "ssl" ? "ssl://" : "tcp://") . $cfg["host"];

    $socket = @stream_socket_client(
        $transportHost . ":" . $cfg["port"],
        $errno,
        $errstr,
        10
    );

    if (!$socket) {
        return ["sent" => false, "reason" => "connection_failed"];
    }

    stream_set_timeout($socket, 10);

    try {
        if (readSmtpResponse($socket) !== 220) {
            return ["sent" => false, "reason" => "greeting_failed"];
        }

        if (!sendSmtpCommand($socket, "EHLO localhost", [250])) {
            return ["sent" => false, "reason" => "ehlo_failed"];
        }

        if ($cfg["encryption"] === "tls") {
            if (!sendSmtpCommand($socket, "STARTTLS", [220])) {
                return ["sent" => false, "reason" => "starttls_failed"];
            }
            if (!stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                return ["sent" => false, "reason" => "tls_handshake_failed"];
            }
            if (!sendSmtpCommand($socket, "EHLO localhost", [250])) {
                return ["sent" => false, "reason" => "ehlo_tls_failed"];
            }
        }

        if (!sendSmtpCommand($socket, "AUTH LOGIN", [334])) {
            return ["sent" => false, "reason" => "auth_failed"];
        }
        if (!sendSmtpCommand($socket, base64_encode($cfg["username"]), [334])) {
            return ["sent" => false, "reason" => "auth_user_failed"];
        }
        if (!sendSmtpCommand($socket, base64_encode($cfg["password"]), [235])) {
            return ["sent" => false, "reason" => "auth_pass_failed"];
        }

        if (!sendSmtpCommand($socket, "MAIL FROM:<" . $cfg["from_address"] . ">", [250])) {
            return ["sent" => false, "reason" => "mail_from_failed"];
        }
        if (!sendSmtpCommand($socket, "RCPT TO:<" . $toEmail . ">", [250, 251])) {
            return ["sent" => false, "reason" => "rcpt_to_failed"];
        }
        if (!sendSmtpCommand($socket, "DATA", [354])) {
            return ["sent" => false, "reason" => "data_failed"];
        }

        $headers = [
            "From: \"" . $safeFromName . "\" <" . $cfg["from_address"] . ">",
            "To: <" . $toEmail . ">",
            "Subject: " . $safeSubject,
            "MIME-Version: 1.0",
            "Content-Type: text/plain; charset=UTF-8",
        ];
        // Dot-stuff lines beginning with "." per RFC 5321.
        $normalizedBody = str_replace(["\r\n", "\r"], "\n", $body);
        $dotStuffedBody = preg_replace('/^\./m', '..', $normalizedBody);
        $payload = implode("\r\n", $headers) . "\r\n\r\n" . str_replace("\n", "\r\n", (string) $dotStuffedBody) . "\r\n.";

        if (!sendSmtpCommand($socket, $payload, [250])) {
            return ["sent" => false, "reason" => "send_failed"];
        }

        sendSmtpCommand($socket, "QUIT", [221]);
        return ["sent" => true, "reason" => "sent"];
    } finally {
        fclose($socket);
    }
}
