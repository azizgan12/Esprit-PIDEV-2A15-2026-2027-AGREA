<?php

$isHttps = isset($_SERVER["HTTPS"])
    && $_SERVER["HTTPS"] !== ""
    && strtolower((string)$_SERVER["HTTPS"]) !== "off";

header("X-Content-Type-Options: nosniff");
header("X-Frame-Options: DENY");
header("Referrer-Policy: strict-origin-when-cross-origin");
header("Permissions-Policy: camera=(), microphone=(), geolocation=(self)");
header(
    "Content-Security-Policy: default-src 'self'; base-uri 'self'; object-src 'none'; "
    . "frame-ancestors 'none'; form-action 'self'; "
    . "script-src 'self' 'unsafe-inline' https://challenges.cloudflare.com; "
    . "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; "
    . "font-src 'self' https://fonts.gstatic.com data:; "
    . "img-src 'self' data: blob: https:; "
    . "connect-src 'self' https://challenges.cloudflare.com https://nominatim.openstreetmap.org https://api.open-meteo.com; "
    . "frame-src https://challenges.cloudflare.com"
);

if (session_status() === PHP_SESSION_NONE) {
    ini_set("session.use_strict_mode", "1");
    ini_set("session.use_only_cookies", "1");
    session_set_cookie_params([
        "secure" => $isHttps,
        "httponly" => true,
        "samesite" => "Lax",
    ]);
    session_start();
}

require_once __DIR__ . "/i18n.php";

// Server-side idle timeout; keep a fresh anonymous session after expiry.
if (isset($_SESSION['user_id'])) {
    header("Cache-Control: private, no-store, no-cache, must-revalidate, max-age=0");
    header("Pragma: no-cache");
    header("Expires: Thu, 01 Jan 1970 00:00:00 GMT");

    if (time() - ($_SESSION['last_activity'] ?? time()) >= 1800) {
        $_SESSION = [];
        session_regenerate_id(true);
        header('Location: index.php?action=login&expired=1');
        exit;
    }
    $_SESSION['last_activity'] = time();
}
/**
 * CSRF protection: every POST request must carry the session token.
 * Views add it with <?= csrf_field() ?>, index.php verifies it centrally.
 */
function csrf_token(): string
{
    if (empty($_SESSION["csrf_token"])) {
        $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
    }
    return $_SESSION["csrf_token"];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="'
        . htmlspecialchars(csrf_token(), ENT_QUOTES, "UTF-8") . '">';
}

function csrf_verify(): bool
{
    $sent = $_POST["csrf_token"] ?? "";
    return is_string($sent)
        && !empty($_SESSION["csrf_token"])
        && hash_equals($_SESSION["csrf_token"], $sent);
}
