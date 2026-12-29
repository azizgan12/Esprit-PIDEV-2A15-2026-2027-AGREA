<?php
// Copy this file to config/captcha.local.php and fill in your own keys.
// The local file is ignored by Git - never commit real keys.
//
// Cloudflare dashboard -> Turnstile -> Add site -> you get a site key and a
// secret key. The site key is public (it is rendered in the HTML); the secret
// key must stay on the server.
return [
    "enabled" => true,
    "site_key" => "0x4AAAAAAA_your_site_key",
    "secret_key" => "0x4AAAAAAA_your_secret_key",
];
