<?php
// Copy this file to config/ai.local.php and fill in your own values.
// The local file is ignored by Git - never commit the real key.
//
// Free Gemini key: https://aistudio.google.com/apikey
return [
    // "gemini" for real analysis, "demo" for the offline knowledge base
    "driver" => "gemini",
    "gemini_key" => "AIza...your-key...",
    "gemini_model" => "gemini-2.0-flash",
];
