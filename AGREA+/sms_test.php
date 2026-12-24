<?php
/**
 * AGREA - SMS provider smoke test (CLI only).
 *
 *   php sms_test.php +216 12 345 678
 *
 * Sends one real message through whatever config/sms.local.php says, and prints
 * exactly what the provider answered, so the credentials can be validated before
 * the registration flow is used for real.
 */

if (PHP_SAPI !== "cli") {
    http_response_code(403);
    exit("Run this from the terminal: php sms_test.php +21612345678\n");
}

require __DIR__ . "/config/sms.php";

$raw = $argv[1] ?? "";
if (trim($raw) === "") {
    echo "Usage: php sms_test.php +21612345678\n";
    echo "Current driver: " . agrea_sms_driver() . "\n";
    exit(1);
}

$phone = agrea_normalize_phone($raw);
if ($phone === null) {
    echo "FAILED: '" . $raw . "' is not a usable phone number.\n";
    echo "Use an international format, for example +21612345678 (8 local digits are assumed Tunisian).\n";
    exit(1);
}

$driver = agrea_sms_driver();
echo "Driver  : " . $driver . "\n";
echo "To      : " . $phone . "\n";

if ($driver === "dev") {
    echo "\n'dev' writes the message to storage/logs/sms.log and never touches the network.\n";
    echo "Set \"driver\" => \"telegram\" (free, instant), \"twilio\" or \"vonage\" in config/sms.local.php\n";
    echo "with real credentials to test a provider.\n";
}

$code = (string)random_int(100000, 999999);
$body = "AGREA test message, code " . $code . ". If you did not ask for it, ignore this SMS.";

try {
    agrea_sms_send($phone, $body);
} catch (Throwable $exception) {
    echo "\nFAILED: " . $exception->getMessage() . "\n";
    echo "The provider answer (if any) is in C:\\xampp\\apache\\logs\\error_log and storage/logs/sms.log.\n";
    exit(1);
}

if ($driver === "dev") {
    echo "\nOK (simulated). The message is in storage/logs/sms.log:\n";
    echo "  code = " . $code . "\n";
} else {
    echo "\nOK: the provider accepted the message. Check the phone in a few seconds.\n";
}
