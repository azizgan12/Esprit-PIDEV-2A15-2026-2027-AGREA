<?php
/**
 * AGREA - human verification.
 *
 * Cloudflare Turnstile (https://developers.cloudflare.com/turnstile/) replaces the
 * former arithmetic challenge. The widget runs in the browser, Cloudflare solves the
 * proof of work, and this file checks the token server-side, so a bot cannot read
 * the answer out of the HTML the way it could read "what is 7 + 4".
 *
 * Configuration, in order of precedence:
 *   1. config/captcha.local.php  (ignored by Git - never commit the real keys)
 *   2. TURNSTILE_SITE_KEY / TURNSTILE_SECRET_KEY environment variables
 *   3. Cloudflare's published test keys (widget renders, every challenge passes)
 *
 * Set "enabled" => false in config/captcha.local.php to render the same pages
 * without internet access; the check is then skipped and a warning is logged.
 */

class AgreaCaptchaException extends RuntimeException
{
}

const AGREA_TURNSTILE_ENDPOINT = "https://challenges.cloudflare.com/turnstile/v0/siteverify";
const AGREA_TURNSTILE_TEST_SITE_KEY = "1x00000000000000000000AA";
const AGREA_TURNSTILE_TEST_SECRET_KEY = "1x0000000000000000000000000000000AA";

function agrea_captcha_config(): array
{
    static $config = null;
    if (is_array($config)) {
        return $config;
    }

    $config = [
        "enabled" => true,
        "site_key" => "",
        "secret_key" => "",
        "timeout" => 8,
    ];

    $localFile = __DIR__ . "/captcha.local.php";
    if (is_file($localFile)) {
        $local = require $localFile;
        if (!is_array($local)) {
            throw new RuntimeException("config/captcha.local.php must return an array.");
        }
        $config = array_merge($config, array_intersect_key($local, $config));
    }

    foreach (["site_key" => "TURNSTILE_SITE_KEY", "secret_key" => "TURNSTILE_SECRET_KEY"] as $key => $envName) {
        $value = getenv($envName);
        if ($value !== false && trim($value) !== "") {
            $config[$key] = trim($value);
        }
    }

    if ($config["site_key"] === "") {
        $config["site_key"] = AGREA_TURNSTILE_TEST_SITE_KEY;
    }
    if ($config["secret_key"] === "") {
        $config["secret_key"] = AGREA_TURNSTILE_TEST_SECRET_KEY;
    }

    return $config;
}

function captcha_enabled(): bool
{
    $config = agrea_captcha_config();
    return (bool)$config["enabled"];
}

/**
 * Renders the Turnstile widget. Turnstile posts its token as cf-turnstile-response.
 * The $scope argument is kept for compatibility with the previous captcha_field()
 * signature (login/register); Turnstile validates every challenge the same way.
 */
function captcha_field(string $scope = "login"): string
{
    $config = agrea_captcha_config();

    if (!$config["enabled"]) {
        return '<div class="captcha-box captcha-disabled"><strong>Human verification</strong>'
            . '<small>Disabled locally in <code>config/captcha.local.php</code>.</small></div>';
    }

    static $scriptPrinted = false;

    $html = '<div class="captcha-box" data-captcha-scope="'
        . htmlspecialchars($scope, ENT_QUOTES, "UTF-8") . '">'
        . '<strong>Human verification</strong>'
        . '<small>Protected by Cloudflare Turnstile.</small>'
        . '<div class="cf-turnstile" data-sitekey="'
        . htmlspecialchars($config["site_key"], ENT_QUOTES, "UTF-8") . '"'
        . ' data-theme="light" data-language="en"></div>'
        . '</div>';

    if (!$scriptPrinted) {
        $scriptPrinted = true;
        $html .= '<script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>';
    }

    return $html;
}

/**
 * Validates the token posted by the widget. A token is single-use and expires
 * after 300 seconds.
 *
 * @return bool false when the challenge fails.
 * @throws AgreaCaptchaException when the verification service cannot be reached,
 *         so the caller can show an honest "service unavailable" message instead
 *         of blaming the visitor.
 */
function captcha_verify(string $scope = "login"): bool
{
    $config = agrea_captcha_config();

    if (!$config["enabled"]) {
        error_log("AGREA: human verification skipped (disabled in config/captcha.local.php).");
        return true;
    }

    $token = $_POST["cf-turnstile-response"] ?? "";
    if (!is_string($token) || strlen($token) < 10 || strlen($token) > 4096) {
        return false;
    }

    $payload = [
        "secret" => $config["secret_key"],
        "response" => $token,
        "idempotency_key" => bin2hex(random_bytes(16)),
    ];

    $remoteIp = $_SERVER["REMOTE_ADDR"] ?? "";
    if (filter_var($remoteIp, FILTER_VALIDATE_IP)) {
        $payload["remoteip"] = $remoteIp;
    }

    $transportError = "";
    if (function_exists("curl_init")) {
        $handle = curl_init(AGREA_TURNSTILE_ENDPOINT);
        curl_setopt_array($handle, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => http_build_query($payload),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => (int)$config["timeout"],
            CURLOPT_HTTPHEADER => ["Content-Type: application/x-www-form-urlencoded"],
        ]);

        $response = curl_exec($handle);
        $status = (int)curl_getinfo($handle, CURLINFO_HTTP_CODE);
        $transportError = curl_error($handle);
        curl_close($handle);
    } else {
        $context = stream_context_create([
            "http" => [
                "method" => "POST",
                "header" => "Content-Type: application/x-www-form-urlencoded",
                "content" => http_build_query($payload),
                "timeout" => (int)$config["timeout"],
                "ignore_errors" => true,
            ],
            "ssl" => [
                "verify_peer" => true,
                "verify_peer_name" => true,
            ],
        ]);
        $response = @file_get_contents(AGREA_TURNSTILE_ENDPOINT, false, $context);
        $status = 0;
        foreach ($http_response_header ?? [] as $header) {
            if (preg_match('/^HTTP\/\S+\s+(\d{3})\b/i', $header, $matches)) {
                $status = (int)$matches[1];
            }
        }
        if ($response === false) {
            $lastError = error_get_last();
            $transportError = is_array($lastError) ? $lastError["message"] : "HTTP request failed";
        }
    }

    if ($response === false || $status !== 200) {
        error_log("AGREA Turnstile transport error: " . ($transportError !== "" ? $transportError : "HTTP " . $status));
        throw new AgreaCaptchaException(
            "The human verification service could not be reached. Check your internet connection and try again."
        );
    }

    $result = json_decode((string)$response, true);
    if (!is_array($result)) {
        error_log("AGREA Turnstile returned an unexpected body: " . substr((string)$response, 0, 300));
        throw new AgreaCaptchaException(
            "The human verification service returned an unexpected answer. Please try again."
        );
    }

    if (empty($result["success"])) {
        error_log("AGREA Turnstile rejected the challenge: " . json_encode($result["error-codes"] ?? []));
        return false;
    }

    return true;
}
