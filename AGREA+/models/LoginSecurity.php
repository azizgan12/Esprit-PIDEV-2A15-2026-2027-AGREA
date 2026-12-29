<?php

require_once __DIR__ . "/Totp.php";

/**
 * Sign-in security choice of each account: which second step follows the password.
 */
class LoginSecurity
{
    public const METHODS = [
        "none"  => "Password only",
        "sms"   => "SMS code",
        "email" => "Email code",
        "app"   => "Authenticator app",
    ];

    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * The method really applied at sign-in. A choice that can no longer work
     * (phone removed, no secret) falls back to email so the account is never
     * silently left with less protection. Administrators always need a step.
     */
    public function effectiveMethod(array $user): string
    {
        $hasPhone = trim((string)($user["phone_number"] ?? "")) !== "";
        $isAdmin = ($user["role"] ?? "") === "admin";
        $method = (string)($user["login_method"] ?? "");

        if (!isset(self::METHODS[$method])) {
            // Never chosen: keep the behaviour accounts had before this setting.
            if ($hasPhone) {
                return "sms";
            }
            return $isAdmin || (int)($user["two_factor_enabled"] ?? 0) === 1 ? "email" : "none";
        }
        if ($method === "sms" && !$hasPhone) {
            return "email";
        }
        if ($method === "app" && empty($user["totp_secret"])) {
            return "email";
        }
        if ($method === "none" && $isAdmin) {
            return $hasPhone ? "sms" : "email";
        }
        return $method;
    }

    public function findUser(int $userId): ?array
    {
        $stmt = $this->pdo->prepare("SELECT * FROM users WHERE user_id = ?");
        $stmt->execute([$userId]);
        return $stmt->fetch() ?: null;
    }

    public function saveMethod(int $userId, string $method, ?string $newSecret = null, ?int $step = null): void
    {
        $this->pdo->beginTransaction();
        try {
            if ($method !== "app") {
                // Choosing the app again later means pairing it again (new phone).
                $this->pdo->prepare("UPDATE users SET totp_secret = NULL, totp_last_step = NULL WHERE user_id = ?")
                    ->execute([$userId]);
            } elseif ($newSecret !== null) {
                $this->pdo->prepare("UPDATE users SET totp_secret = ?, totp_last_step = ? WHERE user_id = ?")
                    ->execute([$newSecret, $step, $userId]);
            }
            $this->pdo->prepare("UPDATE users SET login_method = ?, two_factor_enabled = ? WHERE user_id = ?")
                ->execute([$method, $method === "none" ? 0 : 1, $userId]);
            $this->pdo->prepare("DELETE FROM auth_tokens WHERE user_id = ? AND purpose IN ('email_login', 'phone_login')")
                ->execute([$userId]);
            $this->pdo->commit();
        } catch (Throwable $exception) {
            $this->pdo->rollBack();
            throw $exception;
        }
    }

    // Accepts each authenticator code only once.
    public function consumeAppCode(array $user, string $code): bool
    {
        $step = Totp::matchingStep((string)$user["totp_secret"], $code);
        if ($step === null) {
            return false;
        }
        $stmt = $this->pdo->prepare("
            UPDATE users SET totp_last_step = ?
            WHERE user_id = ? AND (totp_last_step IS NULL OR totp_last_step < ?)
        ");
        $stmt->execute([$step, $user["user_id"], $step]);
        return $stmt->rowCount() === 1;
    }
}
