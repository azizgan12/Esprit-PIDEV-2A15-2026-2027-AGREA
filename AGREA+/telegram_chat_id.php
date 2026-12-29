<?php
/**
 * AGREA - Telegram chat id helper (CLI only).
 *
 *   php telegram_chat_id.php
 *
 * Reads the bot token from config/sms.local.php, checks it, and prints the chat
 * ids that recently talked to the bot. Send "/start" to your bot first, then run
 * this again: the numeric id it prints is what goes in "telegram_chat_id".
 */

if (PHP_SAPI !== "cli") {
    http_response_code(403);
    exit("Run this from the terminal: php telegram_chat_id.php\n");
}

require __DIR__ . "/config/sms.php";

$config = agrea_sms_config();
$token = trim((string)$config["telegram_token"]);

if ($token === "") {
    echo "Step 1: open Telegram, talk to @BotFather, send /newbot and copy the token.\n";
    echo "Step 2: put it in config/sms.local.php:\n";
    echo "    \"telegram_token\" => \"123456789:AAE...your-token...\",\n";
    echo "Step 3: run this script again.\n";
    exit(1);
}

function telegram_call(string $token, string $method): array
{
    $handle = curl_init("https://api.telegram.org/bot" . $token . "/" . $method);
    curl_setopt_array($handle, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 8,
        CURLOPT_TIMEOUT => 15,
    ]);
    $response = curl_exec($handle);
    $error = curl_error($handle);
    curl_close($handle);

    if ($response === false) {
        return ["ok" => false, "description" => "network error: " . $error];
    }

    $decoded = json_decode((string)$response, true);
    return is_array($decoded) ? $decoded : ["ok" => false, "description" => "unreadable answer from Telegram"];
}

$me = telegram_call($token, "getMe");
if (($me["ok"] ?? false) !== true) {
    echo "The token was refused: " . (string)($me["description"] ?? "unknown error") . "\n";
    echo "Copy it again from @BotFather (/mybots -> your bot -> API Token).\n";
    exit(1);
}

$username = (string)($me["result"]["username"] ?? "your bot");
echo "Bot: @" . $username . "\n\n";

$updates = telegram_call($token, "getUpdates");
if (($updates["ok"] ?? false) !== true) {
    echo "Could not read the messages: " . (string)($updates["description"] ?? "unknown error") . "\n";
    exit(1);
}

$results = $updates["result"] ?? [];
if (!is_array($results) || !$results) {
    echo "No message received yet.\n";
    echo "Open Telegram, send \"/start\" to @" . $username . ", then run this command again.\n";
    exit(0);
}

echo "Chats that wrote to the bot:\n\n";
$seen = [];
foreach ($results as $update) {
    $message = $update["message"] ?? $update["edited_message"] ?? null;
    if (!is_array($message) || !isset($message["chat"]["id"])) {
        continue;
    }
    $chat = $message["chat"];
    $id = (string)$chat["id"];
    if (isset($seen[$id])) {
        continue;
    }
    $seen[$id] = true;

    $label = $chat["title"] ?? trim(($chat["first_name"] ?? "") . " " . ($chat["last_name"] ?? ""));
    $text = (string)($message["text"] ?? "");
    printf("  id %-16s %-10s %s%s\n", $id, (string)($chat["type"] ?? "?"), $label, $text !== "" ? "  (\"" . $text . "\")" : "");
}

echo "\nCopy the id you want into config/sms.local.php:\n";
echo "    \"driver\" => \"telegram\",\n";
echo "    \"telegram_chat_id\" => \"<the id above>\",\n";
echo "\nThen test the whole path with:  php sms_test.php +21612345678\n";
