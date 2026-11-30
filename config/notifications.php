<?php

class AgreaNotificationException extends RuntimeException
{
}

$localConfigPath = __DIR__ . "/notifications.local.php";
if (is_file($localConfigPath)) {
    $localConfig = require $localConfigPath;
    if (!is_array($localConfig)) {
        throw new RuntimeException("config/notifications.local.php must return an array.");
    }
    foreach ([
        "AGREA_BASE_URL",
        "AGREA_MAIL_FROM",
    ] as $key) {
        if (getenv($key) === false && isset($localConfig[$key]) && is_string($localConfig[$key])) {
            putenv($key . "=" . $localConfig[$key]);
        }
    }
}

function agrea_base_url(): string
{
    $configured = getenv("AGREA_BASE_URL");
    if ($configured === false || trim($configured) === "") {
        throw new AgreaNotificationException("Set AGREA_BASE_URL to the public URL of this installation.");
    }

    $configured = trim($configured);
    $parts = parse_url($configured);
    if (!filter_var($configured, FILTER_VALIDATE_URL)
        || !is_array($parts)
        || !in_array($parts["scheme"] ?? "", ["http", "https"], true)
        || empty($parts["host"])
        || isset($parts["user"])
        || isset($parts["pass"])
        || isset($parts["query"])
        || isset($parts["fragment"])) {
        throw new AgreaNotificationException("AGREA_BASE_URL must be an absolute http or https URL without credentials, query, or fragment.");
    }

    return rtrim($configured, "/");
}

function agrea_send_email(string $recipient, string $subject, string $body): void
{
    $sender = getenv("AGREA_MAIL_FROM");
    if ($sender === false || !filter_var($sender, FILTER_VALIDATE_EMAIL)) {
        throw new AgreaNotificationException("Email delivery is not configured. Set AGREA_MAIL_FROM in config/notifications.local.php and configure XAMPP SMTP.");
    }

    $headers = "From: AGREA <" . $sender . ">\r\n"
        . "Content-Type: text/plain; charset=UTF-8\r\n"
        . "X-Mailer: PHP/" . PHP_VERSION;

    if (!mail($recipient, $subject, $body, $headers)) {
        throw new AgreaNotificationException("The email could not be sent. Check the PHP mail/SMTP settings.");
    }





}