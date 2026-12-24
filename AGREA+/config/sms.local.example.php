<?php
// Copy this file to config/sms.local.php and fill in the provider you use.
// The local file is ignored by Git - never commit real credentials.
return [
    // "dev" (log only), "twilio", "vonage" or "telegram"
    "driver" => "dev",

    // Twilio: https://console.twilio.com  (Account SID + Auth Token + a sender)
    "twilio_sid" => "",
    "twilio_token" => "",
    "twilio_from" => "+10000000000",

    // Vonage: https://dashboard.nexmo.com  (API key + secret + sender name)
    "vonage_key" => "",
    "vonage_secret" => "",
    "vonage_from" => "AGREA",

    // Telegram (free, immediate, single recipient): @BotFather gives the token,
    // @userinfobot gives your numeric chat id.
    "telegram_token" => "",
    "telegram_chat_id" => "",
];