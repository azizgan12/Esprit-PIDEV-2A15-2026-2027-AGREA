<?php
/**
 * AGREA - SMS delivery for one-time phone codes.
 *
 * Drivers
 *   dev     writes the message to storage/logs/sms.log and the PHP error log;
 *           no network, no credentials. Used until a real provider is set up.
 *   twilio  Twilio REST API (Account SID + Auth Token + sender number).
 *   vonage  Vonage (ex-Nexmo) REST API (API key + secret + sender name).
 *
 * Configuration: config/sms.local.php (ignored by Git) or the AGREA_SMS_DRIVER
 * environment variable. Credentials belong in the local file only.
 */

class AgreaSmsException extends RuntimeException
{
}

function agrea_sms_config(): array
{
    static $config = null;
    if (is_array($config)) {
        return $config;
    }

    $config = [
        "driver" => "dev",
        "twilio_sid" => "",
        "twilio_token" => "",
        "twilio_from" => "",
        "vonage_key" => "",
        "vonage_secret" => "",
        "vonage_from" => "AGREA",
        "telegram_token" => "",
        "telegram_chat_id" => "",
        "timeout" => 10,
    ];

    $localFile = __DIR__ . "/sms.local.php";
    if (is_file($localFile)) {
        $local = require $localFile;
        if (!is_array($local)) {
            throw new RuntimeException("config/sms.local.php must return an array.");
        }
        $config = array_merge($config, array_intersect_key($local, $config));
    }

    $driver = getenv("AGREA_SMS_DRIVER");
    if ($driver !== false && trim($driver) !== "") {
        $config["driver"] = $driver;
    }

    $config["driver"] = strtolower(trim((string)$config["driver"]));

    return $config;
}

function agrea_sms_driver(): string
{
    $config = agrea_sms_config();
    return $config["driver"];
}

function agrea_sms_is_dev(): bool
{
    return agrea_sms_driver() === "dev";
}

/** Human name of the delivery channel, for the interface. */
function agrea_sms_channel_label(): string
{
    switch (agrea_sms_driver()) {
        case "twilio":
        case "vonage":
            return "SMS";
        case "telegram":
            return "Telegram";
        default:
            return "demo";
    }
}

/**
 * Explains where the code actually went. The Telegram driver is a single shared
 * chat: it never texts the number the member typed, so the interface must say so.
 */
function agrea_sms_delivery_hint(string $phone): string
{
    $masked = agrea_mask_phone($phone);

    switch (agrea_sms_driver()) {
        case "telegram":
            return "Demo channel: the code is delivered to the AGREA bot chat on Telegram, not as an SMS to "
                . $masked . ". The message starts with the number it was requested for.";
        case "twilio":
        case "vonage":
            return "The code was texted by SMS to " . $masked . ".";
        default:
            return "Demo mode: no SMS is sent. The code is shown below and written to storage/logs/sms.log.";
    }
}

/** Short sentence for the registration form. */
function agrea_sms_channel_note(): string
{
    switch (agrea_sms_driver()) {
        case "twilio":
        case "vonage":
            return "We send a one-time six-digit code by SMS to confirm this number.";
        case "telegram":
            return "In this demo the six-digit code is delivered through the AGREA Telegram bot, not by SMS.";
        default:
            return "In demo mode the six-digit code is shown on the next page, no SMS is sent.";
    }
}

/**
 * Normalises a phone number to E.164. A bare 8-digit number is treated as a
 * Tunisian mobile number and prefixed with +216. Returns null when the value
 * cannot be a phone number.
 */
function agrea_normalize_phone(string $phone): ?string
{
    $phone = trim($phone);
    if ($phone === "") {
        return null;
    }

    $digits = preg_replace("/[^0-9+]/", "", $phone);
    if ($digits === null || $digits === "") {
        return null;
    }

    if ($digits[0] === "+") {
        $e164 = "+" . preg_replace("/[^0-9]/", "", substr($digits, 1));
    } else {
        $bare = preg_replace("/[^0-9]/", "", $digits);
        $e164 = strlen($bare) === 8 ? "+216" . $bare : "+" . $bare;
    }

    return preg_match("/^\+[1-9][0-9]{7,14}$/D", $e164) === 1 ? $e164 : null;
}

/** Shows only the last two digits: +21698553512 -> +21698553**. */
function agrea_mask_phone(string $phone): string
{
    $length = strlen($phone);
    if ($length <= 2) {
        return $phone;
    }
    return substr($phone, 0, $length - 2) . str_repeat("*", 2);
}

function agrea_sms_send(string $phone, string $message): void
{
    $e164 = agrea_normalize_phone($phone);
    if ($e164 === null) {
        throw new AgreaSmsException("That phone number cannot receive SMS messages. Use an international format such as +216 12 345 678.");
    }

    $config = agrea_sms_config();

    switch ($config["driver"]) {
        case "dev":
            agrea_sms_log($e164, $message);
            return;
        case "twilio":
            agrea_sms_send_twilio($config, $e164, $message);
            return;
        case "vonage":
            agrea_sms_send_vonage($config, $e164, $message);
            return;
        case "telegram":
            agrea_sms_send_telegram($config, $e164, $message);
            return;
        default:
            throw new AgreaSmsException("Unknown SMS driver: " . $config["driver"] . ". Use dev, twilio, vonage or telegram.");
    }
}

function agrea_sms_log(string $e164, string $message): void
{
    $flat = str_replace(["\r", "\n"], " ", $message);
    $line = "[" . date("Y-m-d H:i:s") . "] to=" . $e164 . " body=" . $flat . PHP_EOL;

    $folder = __DIR__ . "/../storage/logs";
    if (!is_dir($folder) && !mkdir($folder, 0775, true) && !is_dir($folder)) {
        error_log("AGREA SMS (dev): " . trim($line));
        return;
    }

    if (@file_put_contents($folder . "/sms.log", $line, FILE_APPEND | LOCK_EX) === false) {
        error_log("AGREA SMS (dev): " . trim($line));
        return;
    }

    error_log("AGREA SMS (dev): " . trim($line));
}

function agrea_sms_send_twilio(array $config, string $to, string $message): void
{
    if ($config["twilio_sid"] === "" || $config["twilio_token"] === "" || $config["twilio_from"] === "") {
        throw new AgreaSmsException(
            "Twilio is not configured: set twilio_sid, twilio_token and twilio_from in config/sms.local.php."
        );
    }

    $url = "https://api.twilio.com/2010-04-01/Accounts/"
        . rawurlencode($config["twilio_sid"]) . "/Messages.json";

    $handle = curl_init($url);
    curl_setopt_array($handle, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => http_build_query([
            "To" => $to,
            "From" => $config["twilio_from"],
            "Body" => $message,
        ]),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_USERPWD => $config["twilio_sid"] . ":" . $config["twilio_token"],
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT => (int)$config["timeout"],
    ]);

    $response = curl_exec($handle);
    $status = (int)curl_getinfo($handle, CURLINFO_HTTP_CODE);
    $error = curl_error($handle);
    curl_close($handle);

    if ($response === false || $status < 200 || $status >= 300) {
        error_log("AGREA Twilio failure: " . ($error !== "" ? $error : "HTTP " . $status)
            . " " . substr((string)$response, 0, 300));
        throw new AgreaSmsException(
            "The SMS could not be sent. Check the Twilio configuration and the server error log."
        );
    }
}

function agrea_sms_send_vonage(array $config, string $to, string $message): void
{
    if ($config["vonage_key"] === "" || $config["vonage_secret"] === "") {
        throw new AgreaSmsException(
            "Vonage is not configured: set vonage_key and vonage_secret in config/sms.local.php."
        );
    }

    $handle = curl_init("https://rest.nexmo.com/sms/json");
    curl_setopt_array($handle, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => http_build_query([
            "api_key" => $config["vonage_key"],
            "api_secret" => $config["vonage_secret"],
            "from" => $config["vonage_from"],
            "to" => $to,
            "text" => $message,
        ]),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT => (int)$config["timeout"],
    ]);

    $response = curl_exec($handle);
    $status = (int)curl_getinfo($handle, CURLINFO_HTTP_CODE);
    $error = curl_error($handle);
    curl_close($handle);

    $result = json_decode((string)$response, true);
    $first = is_array($result) ? ($result["messages"][0] ?? null) : null;

    if ($response === false || $status !== 200 || !is_array($first) || (string)($first["status"] ?? "") !== "0") {
        error_log("AGREA Vonage failure: " . ($error !== "" ? $error : "HTTP " . $status)
            . " " . substr((string)$response, 0, 300));
        throw new AgreaSmsException(
            "The SMS could not be sent. Check the Vonage configuration and the server error log."
        );
    }
}

/**
 * Telegram Bot API delivery.
 *
 * Free and immediate, but it is a single channel: every code goes to the chat
 * configured in config/sms.local.php. Use it to see a real code arrive on a real
 * phone during a demo, or as a stop-gap; use Twilio/Vonage for per-user SMS.
 *
 * The bot token and the chat id are created with @BotFather / @userinfobot.
 */
function agrea_sms_send_telegram(array $config, string $to, string $message): void
{
    $token = trim((string)$config["telegram_token"]);
    $chat = trim((string)$config["telegram_chat_id"]);

    if ($token === "" || $chat === "") {
        throw new AgreaSmsException(
            "Telegram is not configured: set telegram_token and telegram_chat_id in config/sms.local.php."
        );
    }

    $text = "AGREA verification for " . $to . "\n" . $message;

    $handle = curl_init("https://api.telegram.org/bot" . $token . "/sendMessage");
    curl_setopt_array($handle, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => http_build_query([
            "chat_id" => $chat,
            "text" => $text,
            "disable_web_page_preview" => "true",
        ]),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT => (int)$config["timeout"],
    ]);

    $response = curl_exec($handle);
    $status = (int)curl_getinfo($handle, CURLINFO_HTTP_CODE);
    $error = curl_error($handle);
    curl_close($handle);

    // Never log the token: only the HTTP status and the provider message.
    $decoded = json_decode((string)$response, true);
    $ok = is_array($decoded) && ($decoded["ok"] ?? false) === true;

    if ($response === false || $status !== 200 || !$ok) {
        $reason = is_array($decoded) ? (string)($decoded["description"] ?? "unknown error") : "HTTP " . $status;
        error_log("AGREA Telegram failure: " . ($error !== "" ? $error : $reason));
        throw new AgreaSmsException(
            "Telegram refused the message (" . $reason . "). Check the bot token and the chat id."
        );
    }
}
