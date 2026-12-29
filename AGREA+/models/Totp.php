<?php

/**
 * Time-based one-time codes (RFC 6238), compatible with Google Authenticator,
 * Microsoft Authenticator, Authy and similar apps.
 */
class Totp
{
    private const ALPHABET = "ABCDEFGHIJKLMNOPQRSTUVWXYZ234567";
    private const PERIOD = 30;

    public static function newSecret(): string
    {
        $secret = "";
        for ($i = 0; $i < 32; $i++) {
            $secret .= self::ALPHABET[random_int(0, 31)];
        }
        return $secret;
    }

    public static function codeAt(string $secret, int $step): string
    {
        $bits = "";
        foreach (str_split($secret) as $char) {
            $bits .= str_pad(decbin((int)strpos(self::ALPHABET, $char)), 5, "0", STR_PAD_LEFT);
        }
        $key = "";
        foreach (str_split(substr($bits, 0, intdiv(strlen($bits), 8) * 8), 8) as $byte) {
            $key .= chr(bindec($byte));
        }
        $hash = hash_hmac("sha1", pack("J", $step), $key, true);
        $offset = ord($hash[19]) & 0x0f;
        $number = unpack("N", substr($hash, $offset, 4))[1] & 0x7fffffff;
        return str_pad((string)($number % 1000000), 6, "0", STR_PAD_LEFT);
    }

    // Returns the time step the code belongs to (one step of clock drift allowed).
    public static function matchingStep(string $secret, string $code): ?int
    {
        if (!preg_match("/^[0-9]{6}$/D", $code)) {
            return null;
        }
        $now = intdiv(time(), self::PERIOD);
        foreach ([$now - 1, $now, $now + 1] as $step) {
            if (hash_equals(self::codeAt($secret, $step), $code)) {
                return $step;
            }
        }
        return null;
    }

    public static function uri(string $secret, string $account): string
    {
        return "otpauth://totp/AGREA:" . rawurlencode($account)
            . "?secret=" . $secret . "&issuer=AGREA";
    }
}
