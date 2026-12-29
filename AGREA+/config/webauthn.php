<?php
/**
 * AGREA — minimal WebAuthn (passkeys) helpers.
 *
 * Supports ES256 (P-256, what Face ID / Windows Hello / Android use) and
 * RS256 public keys. Attestation is accepted as "none" (not verified), which is
 * fine for this project: the credential is still bound to the origin and the
 * login signature is verified against the stored public key.
 */

function agrea_b64url_encode(string $data): string
{
    return rtrim(strtr(base64_encode($data), "+/", "-_"), "=");
}

function agrea_b64url_decode(string $data): string
{
    $data = strtr($data, "-_", "+/");
    $pad = strlen($data) % 4;
    if ($pad) {
        $data .= str_repeat("=", 4 - $pad);
    }
    return (string)base64_decode($data);
}

function agrea_der_len(int $len): string
{
    if ($len < 0x80) {
        return chr($len);
    }
    $bytes = "";
    while ($len > 0) {
        $bytes = chr($len & 0xFF) . $bytes;
        $len >>= 8;
    }
    return chr(0x80 | strlen($bytes)) . $bytes;
}

/** Minimal CBOR decoder (enough for attestation objects and COSE keys). */
function agrea_cbor_decode(string $data, int &$position = 0)
{
    if ($position >= strlen($data)) {
        throw new RuntimeException("CBOR: unexpected end of data.");
    }
    $start = ord($data[$position++]);
    $major = $start >> 5;
    $additional = $start & 0x1F;

    if ($additional < 24) {
        $length = $additional;
    } elseif ($additional === 24) {
        $length = ord($data[$position++]);
    } elseif ($additional === 25) {
        $length = unpack("n", substr($data, $position, 2))[1];
        $position += 2;
    } elseif ($additional === 26) {
        $length = unpack("N", substr($data, $position, 4))[1];
        $position += 4;
    } elseif ($additional === 27) {
        $length = unpack("J", substr($data, $position, 8))[1];
        $position += 8;
    } else {
        throw new RuntimeException("CBOR: unsupported additional information.");
    }

    switch ($major) {
        case 0:
            return $length;
        case 1:
            return -1 - $length;
        case 2:
            $value = substr($data, $position, $length);
            $position += $length;
            return $value;
        case 3:
            $value = substr($data, $position, $length);
            $position += $length;
            return $value;
        case 4:
            $array = [];
            for ($i = 0; $i < $length; $i++) {
                $array[] = agrea_cbor_decode($data, $position);
            }
            return $array;
        case 5:
            $map = [];
            for ($i = 0; $i < $length; $i++) {
                $key = agrea_cbor_decode($data, $position);
                $value = agrea_cbor_decode($data, $position);
                $map[$key] = $value;
            }
            return $map;
        case 6:
            return agrea_cbor_decode($data, $position);
        case 7:
            if ($additional === 20) {
                return false;
            }
            if ($additional === 21) {
                return true;
            }
            if ($additional === 22) {
                return null;
            }
            return $length;
    }
    throw new RuntimeException("CBOR: unsupported major type.");
}

/** Convert a COSE public key to a PEM "PUBLIC KEY" string. */
function agrea_webauthn_cose_to_pem(array $cose): string
{
    $kty = $cose[1] ?? null;

    if ($kty === 2) {
        $x = $cose[-2] ?? null;
        $y = $cose[-3] ?? null;
        if (!is_string($x) || !is_string($y) || strlen($x) !== 32 || strlen($y) !== 32) {
            throw new RuntimeException("Unsupported EC2 key.");
        }
        $spki = "\x30\x59"
            . "\x30\x13\x06\x07\x2a\x86\x48\xce\x3d\x02\x01\x06\x08\x2a\x86\x48\xce\x3d\x03\x01\x07"
            . "\x03\x42\x00" . "\x04" . $x . $y;
        return "-----BEGIN PUBLIC KEY-----\n" . chunk_split(base64_encode($spki), 64, "\n") . "-----END PUBLIC KEY-----\n";
    }

    if ($kty === 3) {
        $n = $cose[-1] ?? null;
        $e = $cose[-2] ?? null;
        if (!is_string($n) || !is_string($e)) {
            throw new RuntimeException("Unsupported RSA key.");
        }
        $integer = static function (string $bin): string {
            if ($bin !== "" && (ord($bin[0]) & 0x80)) {
                $bin = "\x00" . $bin;
            }
            return "\x02" . agrea_der_len(strlen($bin)) . $bin;
        };
        $rsa = $integer($n) . $integer($e);
        $rsaSeq = "\x30" . agrea_der_len(strlen($rsa)) . $rsa;
        $bitString = "\x03" . agrea_der_len(strlen($rsaSeq) + 1) . "\x00" . $rsaSeq;
        $algId = "\x30\x0d\x06\x09\x2a\x86\x48\x86\xf7\x0d\x01\x01\x01\x05\x00";
        $spki = "\x30" . agrea_der_len(strlen($algId) + strlen($bitString)) . $algId . $bitString;
        return "-----BEGIN PUBLIC KEY-----\n" . chunk_split(base64_encode($spki), 64, "\n") . "-----END PUBLIC KEY-----\n";
    }

    throw new RuntimeException("Unsupported key type.");
}

/** Parse authenticatorData: rpIdHash, flags, counter, [attested credential]. */
function agrea_webauthn_parse_authdata(string $authData): array
{
    if (strlen($authData) < 37) {
        throw new RuntimeException("Authenticator data is too short.");
    }
    $result = [
        "rpIdHash" => substr($authData, 0, 32),
        "flags" => ord($authData[32]),
        "signCount" => unpack("N", substr($authData, 33, 4))[1],
        "credentialId" => null,
        "coseKey" => null,
    ];

    if (($result["flags"] & 0x40) === 0) {
        return $result;
    }

    $offset = 37;
    $offset += 16; // aaguid
    $idLength = unpack("n", substr($authData, $offset, 2))[1];
    $offset += 2;
    $result["credentialId"] = substr($authData, $offset, $idLength);
    $offset += $idLength;
    $cosePos = $offset;
    $result["coseKey"] = agrea_cbor_decode($authData, $cosePos);

    return $result;
}

/** Parse the attestationObject (CBOR map: fmt, authData, attStmt). */
function agrea_webauthn_parse_attestation(string $attestationObject): array
{
    $position = 0;
    $map = agrea_cbor_decode($attestationObject, $position);
    if (!is_array($map) || !isset($map["authData"])) {
        throw new RuntimeException("Attestation object is not valid.");
    }
    return [
        "fmt" => (string)($map["fmt"] ?? ""),
        "authData" => (string)$map["authData"],
    ];
}

/** Relying party id + origin for the current request. */
function agrea_webauthn_rp(): array
{
    $host = $_SERVER["HTTP_HOST"] ?? "localhost";
    $rpId = preg_replace("/:\d+$/", "", $host);
    $https = !empty($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] !== "off";
    return [
        "id" => $rpId,
        "origin" => ($https ? "https" : "http") . "://" . $host,
        "name" => "AGREA",
    ];
}

/** Create the passkeys table if needed. */
function agrea_passkeys_ensure(PDO $pdo): void
{
    static $ready = false;
    if ($ready) {
        return;
    }
    try {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS passkeys (
                passkey_id INT NOT NULL AUTO_INCREMENT,
                user_id INT NOT NULL,
                credential_id VARCHAR(500) NOT NULL,
                public_key TEXT NOT NULL,
                sign_count INT UNSIGNED NOT NULL DEFAULT 0,
                name VARCHAR(120) NOT NULL DEFAULT 'Passkey',
                created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                last_used_at DATETIME NULL DEFAULT NULL,
                PRIMARY KEY (passkey_id),
                UNIQUE KEY uniq_passkey_credential (credential_id(191)),
                KEY idx_passkeys_user (user_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
    } catch (Throwable $error) {
        error_log("AGREA passkeys setup: " . $error->getMessage());
    }
    $ready = true;
}
