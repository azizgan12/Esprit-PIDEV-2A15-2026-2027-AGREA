<?php

require_once __DIR__ . "/../config/database.php";
require_once __DIR__ . "/../config/notifications.php";
require_once __DIR__ . "/../config/platform.php";
require_once __DIR__ . "/../config/sms.php";
require_once __DIR__ . "/../models/User.php";
require_once __DIR__ . "/../models/LoginSecurity.php";


class UserController
{
    private $pdo;

   public function __construct()
{
    $database = new Database();
    $this->pdo = $database->connect();
}

    // Optional identity fields: phone (any common format), CIN (8 digits), address.
    private function validIdentity(array $data): bool
    {
        $phone = trim($data["phone_number"] ?? "");
        $cin = trim($data["cin"] ?? "");
        // Spaces, dots and dashes are accepted in the phone field; the number is
        // normalised to E.164 before it is stored or used to send a code.
        return ($phone === "" || agrea_normalize_phone($phone) !== null)
            && ($cin === "" || preg_match("/^[0-9]{8}$/D", $cin))
            && strlen(trim($data["address"] ?? "")) <= 255;
    }

    private function isValidBirthDate($value)
    {
        if ($value === null || $value === "") {
            return true;
        }
        $date = DateTime::createFromFormat("Y-m-d", $value);
        return $date
            && $date->format("Y-m-d") === $value
            && $date <= new DateTime("today")
            && (int)$date->format("Y") >= 1900;
    }

    // Removes an uploaded profile picture, only inside assets/images/profiles
    private function deleteProfilePicture($path)
    {
        if (!$path || strpos($path, "assets/images/profiles/") !== 0) {
            return;
        }
        $file = __DIR__ . "/../assets/images/profiles/" . basename($path);
        if (is_file($file)) {
            @unlink($file);
        }
    }

    private function redirectIfLoggedIn()
    {
        if (isset($_SESSION["user_id"])) {
            header("Location: index.php?action=home");
            exit;
        }
    }

    private function loginClientIp(): string
    {
        $ip = $_SERVER["REMOTE_ADDR"] ?? "";
        return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : "unknown";
    }

    private function recentFailedLoginCount(string $email, string $ip): int
    {
        $stmt = $this->pdo->prepare("
            SELECT COUNT(*)
            FROM login_attempts
            WHERE email_hash = ?
              AND ip_address = ?
              AND attempted_at >= DATE_SUB(NOW(), INTERVAL 15 MINUTE)
        ");
        $stmt->execute([hash("sha256", strtolower($email)), $ip]);
        return (int)$stmt->fetchColumn();
    }

    private function recordFailedLogin(string $email, string $ip): int
    {
        $this->pdo->exec("DELETE FROM login_attempts WHERE attempted_at < DATE_SUB(NOW(), INTERVAL 30 DAY)");
        $attemptedEmail = str_replace(["\r", "\n"], "", substr($email, 0, 254));
        $stmt = $this->pdo->prepare("
            INSERT INTO login_attempts (email_hash, attempted_email, ip_address)
            VALUES (?, ?, ?)
        ");
        $stmt->execute([hash("sha256", strtolower($email)), $attemptedEmail, $ip]);

        return $this->recentFailedLoginCount($email, $ip);
    }

    private function clearFailedLogins(string $email, string $ip): void
    {
        $stmt = $this->pdo->prepare("
            DELETE FROM login_attempts
            WHERE email_hash = ? AND ip_address = ?
        ");
        $stmt->execute([hash("sha256", strtolower($email)), $ip]);
    }

    private function notifyFailedLogin(string $email, string $ip, ?array $user): void
    {
        $recipients = [];
        if ($user && filter_var($user["mail"] ?? "", FILTER_VALIDATE_EMAIL)) {
            $recipients[$user["mail"]] = true;
        }

        $adminRecipients = [];
        $admins = $this->pdo->query("SELECT mail FROM users WHERE role = 'admin'");
        foreach ($admins->fetchAll(PDO::FETCH_COLUMN) as $adminMail) {
            if (filter_var($adminMail, FILTER_VALIDATE_EMAIL)) {
                $adminRecipients[$adminMail] = true;
            }
        }
        if (!$adminRecipients) {
            error_log("AGREA failed-login alert has no valid administrator email recipient.");
        }
        $recipients += $adminRecipients;

        $safeEmail = str_replace(["\r", "\n"], "", substr($email, 0, 254));
        $body = "AGREA security alert\n\n"
            . "There were 5 failed login attempts for: " . $safeEmail . "\n"
            . "Source IP: " . $ip . "\n"
            . "Time: " . date(DATE_ATOM) . "\n\n"
            . "The login was temporarily limited for this email and source IP. "
            . "If this was not you, reset your password and contact the administrator.";

        foreach (array_keys($recipients) as $recipient) {
            try {
                agrea_send_email($recipient, "AGREA: repeated failed login attempts", $body);
            } catch (AgreaNotificationException $exception) {
                error_log("AGREA failed-login alert could not be sent: " . $exception->getMessage());
            }
        }
    }

    private function isStrongPassword(string $password): bool
    {
        return strlen($password) >= 8
            && preg_match("/[A-Z]/", $password)
            && preg_match("/[a-z]/", $password)
            && preg_match("/[0-9]/", $password)
            && preg_match("/[^A-Za-z0-9\\s]/", $password);
    }

    private function issueAuthToken(int $userId, string $purpose, string $plainToken, int $lifetime): void
    {
        $this->pdo->prepare("DELETE FROM auth_tokens WHERE user_id = ? AND purpose = ?")
            ->execute([$userId, $purpose]);
        $insert = $this->pdo->prepare("
            INSERT INTO auth_tokens (user_id, purpose, token_hash, expires_at)
            VALUES (?, ?, ?, ?)
        ");
        $insert->execute([
            $userId,
            $purpose,
            // Six-digit one-time codes get a slow password hash; long random link
            // tokens keep SHA-256, which is enough for a 256-bit random value.
            preg_match("/^[0-9]{6}$/D", $plainToken) === 1
                ? password_hash($plainToken, PASSWORD_DEFAULT)
                : hash("sha256", $plainToken),
            date("Y-m-d H:i:s", time() + $lifetime),
        ]);
    }

    private function sendVerificationEmail(array $user): void
    {
        $code = (string)random_int(100000, 999999);
        $this->issueAuthToken((int)$user["user_id"], "email_verification", $code, 600);
        agrea_send_email(
            $user["mail"],
            "Your AGREA verification code",
            "Hello " . $user["name"] . ",\n\n"
                . "Your email verification code is " . $code . ". It expires in 10 minutes.\n\n"
                . "If you did not create an AGREA account, ignore this message."
        );

        // With the "log" mail driver the message only lands in storage/logs,
        // so keep the code in the session to show it on the verification page.
        if (agrea_mail_driver() === "log") {
            $_SESSION["dev_email_code"] = $code;
        }
    }

    /**
     * Server-side check of the Cloudflare Turnstile challenge. Sets $error when
     * the visitor failed it, or when the verification service is unreachable.
     */
    private function humanVerified(string $scope, string &$error): bool
    {
        try {
            if (captcha_verify($scope)) {
                return true;
            }
            $error = "Human verification failed. Please complete the check again.";
        } catch (AgreaCaptchaException $exception) {
            error_log("AGREA human verification unavailable: " . $exception->getMessage());
            $error = $exception->getMessage();
        }

        return false;
    }

    private function phonePurposeFor(string $mode): string
    {
        return $mode === "login" ? "phone_login" : "phone_verification";
    }

    // Generates a six-digit code, stores only its hash, and sends it by SMS.
    private function sendPhoneCode(array $user, string $mode): void
    {
        $phone = (string)($user["phone_number"] ?? "");
        $code = (string)random_int(100000, 999999);

        $this->issueAuthToken((int)$user["user_id"], $this->phonePurposeFor($mode), $code, 300);
        agrea_sms_send(
            $phone,
            "Your AGREA verification code is " . $code . ". It expires in 5 minutes. Never share it."
        );

        if (agrea_sms_is_dev()) {
            $_SESSION["dev_sms_code"] = $code;
        }
    }

    // Moves the visitor to the phone step and sends the one-time code.
    private function beginPhoneStep(array $user, string $mode): void
    {
        unset(
            $_SESSION["pending_email_login_user_id"],
            $_SESSION["pending_email_login_error"],
            $_SESSION["dev_email_login_code"]
        );
        $_SESSION["pending_phone_user_id"] = (int)$user["user_id"];
        $_SESSION["pending_phone_mode"] = $mode === "login" ? "login" : "register";
        unset($_SESSION["dev_sms_code"], $_SESSION["pending_phone_error"]);

        try {
            $this->sendPhoneCode($user, $mode);
        } catch (AgreaSmsException $exception) {
            error_log("AGREA phone code failed: " . $exception->getMessage());
            $_SESSION["pending_phone_error"] = $exception->getMessage();
        }

        header("Location: index.php?action=verifyPhone");
        exit;
    }

    private function phoneStepUser(): ?array
    {
        $userId = filter_var($_SESSION["pending_phone_user_id"] ?? null, FILTER_VALIDATE_INT);
        if (!$userId) {
            return null;
        }

        $stmt = $this->pdo->prepare("
            SELECT user_id, name, mail, phone_number, role, email_verified, phone_verified
            FROM users WHERE user_id = ?
        ");
        $stmt->execute([$userId]);
        $user = $stmt->fetch();

        return $user ?: null;
    }

    private function beginLogin(array $user): void
    {
        session_regenerate_id(true);
        unset(
            $_SESSION["pending_verification_user_id"],
            $_SESSION["pending_phone_user_id"],
            $_SESSION["pending_phone_mode"],
            $_SESSION["pending_email_login_user_id"],
            $_SESSION["pending_email_login_error"],
            $_SESSION["dev_email_login_code"]
        );
        $_SESSION["user_id"] = $user["user_id"];
        $_SESSION["name"] = $user["name"];
        $_SESSION["mail"] = $user["mail"];
        $_SESSION["role"] = $user["role"];
        $_SESSION["last_activity"] = time();
    }

    private function verificationUser(): ?array
    {
        $userId = filter_var(
            $_SESSION["pending_verification_user_id"] ?? null,
            FILTER_VALIDATE_INT
        );
        if (!$userId) {
            return null;
        }

        $stmt = $this->pdo->prepare("
            SELECT user_id, name, mail, phone_number, role, email_verified, phone_verified
            FROM users WHERE user_id = ?
        ");
        $stmt->execute([$userId]);
        $user = $stmt->fetch();

        return $user ?: null;
    }

    private function emailLoginStepUser(): ?array
    {
        $userId = filter_var($_SESSION["pending_email_login_user_id"] ?? null, FILTER_VALIDATE_INT);
        if (!$userId) {
            return null;
        }

        $security = new LoginSecurity($this->pdo);
        $user = $security->findUser($userId);

        return $user && (int)$user["email_verified"] === 1 && $security->effectiveMethod($user) === "email"
            ? $user
            : null;
    }

    private function sendEmailLoginCode(array $user): void
    {
        $code = (string)random_int(100000, 999999);
        $userId = (int)$user["user_id"];
        $this->issueAuthToken($userId, "email_login", $code, 300);

        try {
            agrea_send_email(
                (string)$user["mail"],
                "Your AGREA sign-in code",
                "Your AGREA sign-in code is " . $code
                    . ". It expires in 5 minutes and allows 5 attempts. Never share it."
            );
        } catch (AgreaNotificationException $exception) {
            $this->pdo->prepare("DELETE FROM auth_tokens WHERE user_id = ? AND purpose = 'email_login'")
                ->execute([$userId]);
            unset($_SESSION["dev_email_login_code"]);
            throw $exception;
        }

        if (agrea_mail_driver() === "log") {
            $_SESSION["dev_email_login_code"] = $code;
        } else {
            unset($_SESSION["dev_email_login_code"]);
        }
    }

    private function beginEmailLoginStep(array $user): void
    {
        unset(
            $_SESSION["pending_phone_user_id"],
            $_SESSION["pending_phone_mode"],
            $_SESSION["dev_sms_code"]
        );
        if ((int)($_SESSION["pending_email_login_user_id"] ?? 0) !== (int)$user["user_id"]) {
            unset($_SESSION["dev_email_login_code"]);
        }
        $_SESSION["pending_email_login_user_id"] = (int)$user["user_id"];
        unset($_SESSION["pending_email_login_error"]);

        $check = $this->pdo->prepare("
            SELECT created_at FROM auth_tokens
            WHERE user_id = ? AND purpose = 'email_login'
            ORDER BY token_id DESC LIMIT 1
        ");
        $check->execute([(int)$user["user_id"]]);
        $lastSent = $check->fetchColumn();

        if ($lastSent && strtotime($lastSent) > time() - 60) {
            $_SESSION["pending_email_login_error"] =
                "A recent code may still be valid. Enter it or wait before requesting another.";
        } else {
            try {
                $this->sendEmailLoginCode($user);
            } catch (AgreaNotificationException $exception) {
                error_log("AGREA email sign-in code failed: " . $exception->getMessage());
                $_SESSION["pending_email_login_error"] =
                    "We could not send the sign-in code. Please try again later.";
            }
        }

        header("Location: index.php?action=verifyEmailLogin");
        exit;
    }

    public function register()
    {
        $this->redirectIfLoggedIn();
        $error = "";
        $platformSettings = agrea_platform_settings($this->pdo);
        $registrationOpen = $platformSettings["registration_open"] === "1";
        if (!$registrationOpen) {
            $error = "New account registration is currently paused. Please try again later.";
            require __DIR__ . "/../views/frontoffice/register.php";
            return;
        }

        $roles = ["farmer", "client", "employee", "supplier", "expert"];
        $role = $_POST["role"] ?? "farmer";

        if ($_SERVER["REQUEST_METHOD"] === "POST") {

            $name = trim($_POST["name"] ?? "");
            $birth_date = $_POST["birth_date"] ?? null;
            $country = trim($_POST["country"] ?? "");
            $phone_number = trim($_POST["phone_number"] ?? "");
        $address = trim($_POST["address"] ?? "");
        $cin = trim($_POST["cin"] ?? "");
            $mail = trim($_POST["mail"] ?? "");
            $password = $_POST["password"] ?? "";
            $confirm_password = $_POST["confirm_password"] ?? "";

            $captchaError = "";
            $captchaPassed = $this->humanVerified("register", $captchaError);

            if (
                $name === "" ||
                $mail === "" ||
                $password === "" ||
                $confirm_password === ""
            ) {
                $error = "Please fill in all required fields.";

            } elseif (!$captchaPassed) {
                $error = $captchaError;

            } elseif ($phone_number === "") {
                $error = "A phone number is required: we text you a one-time code to confirm it.";

            } elseif (!($normalizedPhone = agrea_normalize_phone($phone_number))) {
                $error = "Enter a valid phone number, for example +216 12 345 678.";

            } elseif (!in_array($role, $roles, true)) {
                $error = "Please choose a valid account type.";

            } elseif (!$this->validIdentity($_POST)) {
            $error = "Phone: 8–15 digits (optional +); CIN: 8 digits; address: max 255 characters.";
        } elseif (!filter_var($mail, FILTER_VALIDATE_EMAIL)) {
                $error = "Invalid email address.";

            } elseif (!$this->isValidBirthDate($birth_date)) {
                $error = "Enter a valid birth date (not in the future).";

            } elseif (!$this->isStrongPassword($password)) {
                $error = "Password must be at least 8 characters and include uppercase and lowercase letters, a number, and a special character.";

            } elseif ($password !== $confirm_password) {
                $error = "Passwords do not match.";

            } else {

                $check = $this->pdo->prepare(
                    "SELECT user_id FROM users WHERE mail = ?"
                );

                $check->execute([$mail]);

                if ($check->fetch()) {
                    $error = "This email is already registered.";

                }

                if ($error === "") {
                    $phoneCheck = $this->pdo->prepare(
                        "SELECT user_id FROM users WHERE phone_number = ? LIMIT 1"
                    );
                    $phoneCheck->execute([$normalizedPhone]);
                    if ($phoneCheck->fetch()) {
                        $error = "This phone number is already registered.";
                    }
                }

                if ($error === "") {

                    $user = new User(
                        $name,
                        $birth_date ?: null,
                        $country,
                        $normalizedPhone,
                        $mail,
                        password_hash($password, PASSWORD_DEFAULT),
                        null,
                        $role
                    );

                    $sql = "INSERT INTO users
                    (name, birth_date, country, phone_number, mail, password, role, address, cin, email_verified, phone_verified)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 0, 0)";

                    $stmt = $this->pdo->prepare($sql);

                    $stmt->execute([
                        $user->getName(),
                        $user->getBirthDate(),
                        $user->getCountry(),
                        $user->getPhoneNumber(),
                        $user->getMail(),
                        $user->getPassword(),
                        $user->getRole(), $address, $cin ?: null
                    ]);

                    $userId = (int)$this->pdo->lastInsertId();

                    // Phone first: the SMS code can be delivered without SMTP, and
                    // the email code is only sent once the phone is confirmed.
                    $this->beginPhoneStep([
                        "user_id" => $userId,
                        "name" => $name,
                        "mail" => $mail,
                        "phone_number" => $normalizedPhone,
                        "role" => $role,
                        "email_verified" => 0,
                        "phone_verified" => 0,
                    ], "register");
                }
            }
        }

        require __DIR__ . "/../views/frontoffice/register.php";
    }

    public function verifyAccount()
    {
        if (isset($_SESSION["user_id"])) {
            header("Location: index.php?action=home");
            exit;
        }

        $user = $this->verificationUser();
        if (!$user) {
            header("Location: index.php?action=login");
            exit;
        }

        if ((int)$user["email_verified"] === 1) {
            $this->beginLogin($user);
            header("Location: index.php?action=home");
            exit;
        }

        $error = $_SESSION["verification_error"] ?? "";
        unset($_SESSION["verification_error"]);
        $success = "";
        $devCode = (string)($_SESSION["dev_email_code"] ?? "");
        require __DIR__ . "/../views/frontoffice/verify_account.php";
    }

    public function verifyEmail()
    {
        if ($_SERVER["REQUEST_METHOD"] === "POST") {
            $user = $this->verificationUser();
            if (!$user) {
                header("Location: index.php?action=login");
                exit;
            }

            $error = "";
            $code = trim($_POST["code"] ?? "");
            $stmt = $this->pdo->prepare("
                SELECT token_id, token_hash, attempts
                FROM auth_tokens
                WHERE user_id = ? AND purpose = 'email_verification' AND expires_at > NOW()
                ORDER BY token_id DESC LIMIT 1
            ");
            $stmt->execute([$user["user_id"]]);
            $record = $stmt->fetch();

            if (!$record || (int)$record["attempts"] >= 5) {
                $error = "That code has expired or reached its attempt limit. Request a new email code.";
            } elseif (!preg_match("/^[0-9]{6}$/D", $code)
                || !password_verify($code, $record["token_hash"])) {
                $this->pdo->prepare("UPDATE auth_tokens SET attempts = attempts + 1 WHERE token_id = ?")
                    ->execute([$record["token_id"]]);
                $error = "The email verification code is incorrect.";
            } else {
                $this->pdo->prepare("UPDATE users SET email_verified = 1 WHERE user_id = ?")
                    ->execute([$user["user_id"]]);
                $this->pdo->prepare("DELETE FROM auth_tokens WHERE token_id = ?")
                    ->execute([$record["token_id"]]);
                $user["email_verified"] = 1;
                $this->beginLogin($user);
                header("Location: index.php?action=home");
                exit;
            }

            $success = "";
            $devCode = (string)($_SESSION["dev_email_code"] ?? "");
            require __DIR__ . "/../views/frontoffice/verify_account.php";
            return;
        }

        $token = $_GET["token"] ?? "";
        if (!is_string($token) || !preg_match("/^[a-f0-9]{64}$/D", $token)) {
            http_response_code(400);
            $error = "This verification link is invalid or has expired.";
            require __DIR__ . "/../views/frontoffice/auth_message.php";
            return;
        }

        $stmt = $this->pdo->prepare("
            SELECT t.user_id, u.email_verified
            FROM auth_tokens t
            JOIN users u ON u.user_id = t.user_id
            WHERE t.purpose = 'email_verification'
              AND t.token_hash = ?
              AND t.expires_at > NOW()
            LIMIT 1
        ");
        $stmt->execute([hash("sha256", $token)]);
        $record = $stmt->fetch();

        if (!$record) {
            http_response_code(400);
            $error = "This verification link is invalid or has expired. Request a new one from the verification page.";
            require __DIR__ . "/../views/frontoffice/auth_message.php";
            return;
        }

        $this->pdo->prepare("UPDATE users SET email_verified = 1 WHERE user_id = ?")
            ->execute([$record["user_id"]]);
        $this->pdo->prepare("DELETE FROM auth_tokens WHERE token_hash = ?")
            ->execute([hash("sha256", $token)]);
        if (!isset($_SESSION["user_id"])) {
            $_SESSION["pending_verification_user_id"] = (int)$record["user_id"];
        }
        if (isset($_SESSION["user_id"])) {
            header("Location: index.php?action=home");
            exit;
        }
        header("Location: index.php?action=verifyAccount");
        exit;
    }

    /**
     * Second step of registration and phone-based login using a six-digit SMS code.
     */
    public function verifyPhone()
    {
        if (isset($_SESSION["user_id"])) {
            header("Location: index.php?action=home");
            exit;
        }

        $user = $this->phoneStepUser();
        if (!$user || trim((string)$user["phone_number"]) === "") {
            unset($_SESSION["pending_phone_user_id"], $_SESSION["pending_phone_mode"]);
            header("Location: index.php?action=login");
            exit;
        }

        $mode = ($_SESSION["pending_phone_mode"] ?? "") === "login" ? "login" : "register";
        $purpose = $this->phonePurposeFor($mode);
        $error = (string)($_SESSION["pending_phone_error"] ?? "");
        unset($_SESSION["pending_phone_error"]);
        $success = "";
        $devCode = (string)($_SESSION["dev_sms_code"] ?? "");

        if ($_SERVER["REQUEST_METHOD"] === "POST") {
            $form = $_POST["form"] ?? "verify";

            if ($form === "resend") {
                $check = $this->pdo->prepare("
                    SELECT created_at FROM auth_tokens
                    WHERE user_id = ? AND purpose = ?
                    ORDER BY token_id DESC LIMIT 1
                ");
                $check->execute([$user["user_id"], $purpose]);
                $lastSent = $check->fetchColumn();

                if ($lastSent && strtotime($lastSent) > time() - 60) {
                    $error = "Please wait one minute before requesting another code.";
                } else {
                    try {
                        $this->sendPhoneCode($user, $mode);
                        $success = "A new code has been sent to your phone.";
                        $devCode = (string)($_SESSION["dev_sms_code"] ?? "");
                    } catch (AgreaSmsException $exception) {
                        error_log("AGREA phone code resend failed: " . $exception->getMessage());
                        $error = $exception->getMessage();
                    }
                }
            } else {
                $rawCode = $_POST["code"] ?? "";
                $code = is_string($rawCode) ? trim($rawCode) : "";
                $stmt = $this->pdo->prepare("
                    SELECT token_id, token_hash, attempts
                    FROM auth_tokens
                    WHERE user_id = ? AND purpose = ? AND expires_at > NOW()
                    ORDER BY token_id DESC LIMIT 1
                ");
                $stmt->execute([$user["user_id"], $purpose]);
                $record = $stmt->fetch();

                if (!$record || (int)$record["attempts"] >= 5) {
                    $error = "That code has expired or reached its attempt limit. Request a new code.";
                } elseif (!preg_match("/^[0-9]{6}$/D", $code)
                    || !password_verify($code, $record["token_hash"])) {
                    $this->pdo->prepare("UPDATE auth_tokens SET attempts = attempts + 1 WHERE token_id = ?")
                        ->execute([$record["token_id"]]);
                    $error = "The SMS code is incorrect.";
                } else {
                    $this->pdo->prepare("UPDATE users SET phone_verified = 1 WHERE user_id = ?")
                        ->execute([$user["user_id"]]);
                    $this->pdo->prepare("DELETE FROM auth_tokens WHERE token_id = ?")
                        ->execute([$record["token_id"]]);
                    unset($_SESSION["dev_sms_code"]);
                    $user["phone_verified"] = 1;

                    // A brand-new account still has to confirm its email address.
                    if ($mode === "register" && (int)$user["email_verified"] !== 1) {
                        $_SESSION["pending_verification_user_id"] = (int)$user["user_id"];
                        unset($_SESSION["pending_phone_user_id"], $_SESSION["pending_phone_mode"]);
                        try {
                            $this->sendVerificationEmail($user);
                        } catch (AgreaNotificationException $exception) {
                            error_log("AGREA verification email failed: " . $exception->getMessage());
                            $_SESSION["verification_error"] = $exception->getMessage();
                        }
                        header("Location: index.php?action=verifyAccount");
                        exit;
                    }

                    unset($_SESSION["pending_phone_user_id"], $_SESSION["pending_phone_mode"]);
                    $this->beginLogin($user);
                    header("Location: index.php?action=home");
                    exit;
                }
            }
        }

        require __DIR__ . "/../views/frontoffice/verify_phone.php";
    }

    public function verifyEmailLogin()
    {
        if (isset($_SESSION["user_id"])) {
            header("Location: index.php?action=home");
            exit;
        }

        $user = $this->emailLoginStepUser();
        if (!$user) {
            unset(
                $_SESSION["pending_email_login_user_id"],
                $_SESSION["pending_email_login_error"],
                $_SESSION["dev_email_login_code"]
            );
            header("Location: index.php?action=login");
            exit;
        }

        $error = (string)($_SESSION["pending_email_login_error"] ?? "");
        unset($_SESSION["pending_email_login_error"]);
        $success = "";
        $devCode = (string)($_SESSION["dev_email_login_code"] ?? "");

        if ($_SERVER["REQUEST_METHOD"] === "POST") {
            $form = $_POST["form"] ?? "verify";
            if ($form === "resend") {
                $check = $this->pdo->prepare("
                    SELECT created_at FROM auth_tokens
                    WHERE user_id = ? AND purpose = 'email_login'
                    ORDER BY token_id DESC LIMIT 1
                ");
                $check->execute([(int)$user["user_id"]]);
                $lastSent = $check->fetchColumn();

                if ($lastSent && strtotime($lastSent) > time() - 60) {
                    $error = "Please wait one minute before requesting another code.";
                } else {
                    try {
                        $this->sendEmailLoginCode($user);
                        $success = "A new sign-in code has been sent to your email.";
                        $devCode = (string)($_SESSION["dev_email_login_code"] ?? "");
                    } catch (AgreaNotificationException $exception) {
                        error_log("AGREA email sign-in code resend failed: " . $exception->getMessage());
                        $error = "We could not send the sign-in code. Please try again later.";
                    }
                }
            } else {
                $rawCode = $_POST["code"] ?? "";
                $code = is_string($rawCode) ? trim($rawCode) : "";
                $stmt = $this->pdo->prepare("
                    SELECT token_id, token_hash, attempts
                    FROM auth_tokens
                    WHERE user_id = ? AND purpose = 'email_login' AND expires_at > NOW()
                    ORDER BY token_id DESC LIMIT 1
                ");
                $stmt->execute([(int)$user["user_id"]]);
                $record = $stmt->fetch();

                if (!$record || (int)$record["attempts"] >= 5) {
                    $error = "That code has expired or reached its attempt limit. Request a new code.";
                } elseif (!preg_match("/^[0-9]{6}$/D", $code)
                    || !password_verify($code, $record["token_hash"])) {
                    $this->pdo->prepare("UPDATE auth_tokens SET attempts = attempts + 1 WHERE token_id = ?")
                        ->execute([$record["token_id"]]);
                    $error = "The sign-in code is incorrect.";
                } else {
                    $this->pdo->prepare("DELETE FROM auth_tokens WHERE token_id = ?")
                        ->execute([$record["token_id"]]);
                    unset($_SESSION["dev_email_login_code"]);
                    $this->beginLogin($user);
                    header("Location: index.php?action=home");
                    exit;
                }
            }
        }

        require __DIR__ . "/../views/frontoffice/verify_email_login.php";
    }

    public function resendVerification()
    {
        $user = $this->verificationUser();
        if (!$user || $_SERVER["REQUEST_METHOD"] !== "POST") {
            header("Location: index.php?action=login");
            exit;
        }

        $channel = $_POST["channel"] ?? "";
        $error = "";
        $success = "";
        if ($channel !== "email") {
            $error = "Phone verification is disabled; use email verification.";
        } elseif ((int)$user["email_verified"] === 1) {
            $success = "This email address is already verified.";
        } else {
            $purpose = "email_verification";
            $check = $this->pdo->prepare("
                SELECT created_at FROM auth_tokens
                WHERE user_id = ? AND purpose = ?
                ORDER BY token_id DESC LIMIT 1
            ");
            $check->execute([$user["user_id"], $purpose]);
            $lastSent = $check->fetchColumn();

            if ($lastSent && strtotime($lastSent) > time() - 60) {
                $error = "Please wait one minute before requesting another code or email.";
            } else {
                try {
                    $this->sendVerificationEmail($user);
                    $success = "A new verification code has been sent.";
                } catch (AgreaNotificationException $exception) {
                    error_log("AGREA verification resend failed: " . $exception->getMessage());
                    $error = $exception->getMessage();
                }
            }
        }

        $devCode = (string)($_SESSION["dev_email_code"] ?? "");
        require __DIR__ . "/../views/frontoffice/verify_account.php";
    }

    public function forgotPassword()
    {
        $this->redirectIfLoggedIn();
        $error = "";
        $success = "";

        if ($_SERVER["REQUEST_METHOD"] === "POST") {
            $mail = trim($_POST["mail"] ?? "");
            if (!filter_var($mail, FILTER_VALIDATE_EMAIL)) {
                $error = "Enter a valid email address.";
            } else {
                $stmt = $this->pdo->prepare("SELECT user_id, name, mail FROM users WHERE mail = ? LIMIT 1");
                $stmt->execute([$mail]);
                $user = $stmt->fetch();
                if ($user) {
                    $token = bin2hex(random_bytes(32));
                    $this->issueAuthToken((int)$user["user_id"], "password_reset", $token, 3600);
                    try {
                        $url = agrea_base_url() . "/index.php?action=resetPassword&token=" . rawurlencode($token);
                        agrea_send_email(
                            $user["mail"],
                            "Reset your AGREA password",
                            "Hello " . $user["name"] . ",\n\nReset your password using this link (valid for one hour):\n"
                                . $url . "\n\nIf you did not request this, ignore this message."
                        );
                    } catch (AgreaNotificationException $exception) {
                        error_log("AGREA password reset email failed: " . $exception->getMessage());
                        $error = "We could not send the reset email. Please check the mail configuration or contact the administrator.";
                    }
                }

                if ($error === "") {
                    $success = "If an account uses that email, a password reset link will be sent shortly.";
                }
            }
        }

        require __DIR__ . "/../views/frontoffice/forgot_password.php";
    }

    public function resetPassword()
    {
        $this->redirectIfLoggedIn();
        $token = $_POST["token"] ?? $_GET["token"] ?? "";
        $error = "";
        $success = "";
        $record = null;

        if (is_string($token) && preg_match("/^[a-f0-9]{64}$/D", $token)) {
            $stmt = $this->pdo->prepare("
                SELECT token_id, user_id FROM auth_tokens
                WHERE purpose = 'password_reset' AND token_hash = ? AND expires_at > NOW()
                LIMIT 1
            ");
            $stmt->execute([hash("sha256", $token)]);
            $record = $stmt->fetch();
        }

        if (!$record) {
            $error = "This password reset link is invalid or has expired. Request a new one.";
        } elseif ($_SERVER["REQUEST_METHOD"] === "POST") {
            $password = $_POST["password"] ?? "";
            $confirmation = $_POST["confirm_password"] ?? "";
            if (!$this->isStrongPassword($password)) {
                $error = "Password must be at least 8 characters and include uppercase and lowercase letters, a number, and a special character.";
            } elseif ($password !== $confirmation) {
                $error = "Passwords do not match.";
            } else {
                $this->pdo->beginTransaction();
                try {
                    $consume = $this->pdo->prepare("
                        DELETE FROM auth_tokens
                        WHERE token_id = ? AND purpose = 'password_reset' AND expires_at > NOW()
                    ");
                    $consume->execute([$record["token_id"]]);
                    if ($consume->rowCount() !== 1) {
                        $this->pdo->rollBack();
                        $error = "This password reset link has already been used. Request a new one.";
                    } else {
                        $this->pdo->prepare("UPDATE users SET password = ? WHERE user_id = ?")
                            ->execute([password_hash($password, PASSWORD_DEFAULT), $record["user_id"]]);
                        $this->pdo->prepare("DELETE FROM auth_tokens WHERE user_id = ? AND purpose = 'password_reset'")
                            ->execute([$record["user_id"]]);
                        $this->pdo->commit();
                    }
                } catch (Throwable $exception) {
                    if ($this->pdo->inTransaction()) {
                        $this->pdo->rollBack();
                    }
                    throw $exception;
                }
                if ($error !== "") {
                    require __DIR__ . "/../views/frontoffice/reset_password.php";
                    return;
                }
                header("Location: index.php?action=login&reset=1");
                exit;
            }
        }

        require __DIR__ . "/../views/frontoffice/reset_password.php";
    }

public function login()
{
    $this->redirectIfLoggedIn();
    $error = "";

    if ($_SERVER["REQUEST_METHOD"] === "POST") {

        $mail = trim($_POST["mail"] ?? "");
        $password = $_POST["password"] ?? "";
        $clientIp = $this->loginClientIp();

        $captchaError = "";
        $captchaPassed = $this->humanVerified("login", $captchaError);

        if ($mail === "" || $password === "") {
            $error = "Please enter your email (or phone number) and password.";

        } elseif (!$captchaPassed) {
            $error = $captchaError;

        } elseif ($this->recentFailedLoginCount($mail, $clientIp) >= 5) {
            $error = "Too many unsuccessful attempts. Please wait 15 minutes before trying again.";

        } else {

            $phoneCandidates = [];
            $digits = preg_replace("/\\D+/", "", $mail);
            if (strlen($digits) >= 8) {
                $phoneCandidates[] = $digits;
                $phoneCandidates[] = "+" . $digits;
                if (strlen($digits) === 8) {
                    $phoneCandidates[] = "+216" . $digits;
                }
                if (strpos($digits, "216") === 0 && strlen($digits) === 11) {
                    $phoneCandidates[] = substr($digits, 3);
                }
            }
            $userSql = "SELECT * FROM users WHERE mail = ?";
            $userParams = [$mail];
            foreach (array_unique($phoneCandidates) as $candidate) {
                $userSql .= " OR phone_number = ?";
                $userParams[] = $candidate;
            }
            $userSql .= " LIMIT 1";

            $stmt = $this->pdo->prepare($userSql);
            $stmt->execute($userParams);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user["password"])) {
                $this->clearFailedLogins($mail, $clientIp);

                if ((int)$user["email_verified"] !== 1) {
                    $_SESSION["pending_verification_user_id"] = (int)$user["user_id"];
                    header("Location: index.php?action=verifyAccount");
                    exit;
                }

                // The second step is the one chosen in the profile settings.
                switch ((new LoginSecurity($this->pdo))->effectiveMethod($user)) {
                    case "sms":
                        $this->beginPhoneStep($user, "login");
                        break;
                    case "email":
                        $this->beginEmailLoginStep($user);
                        break;
                    case "app":
                        $this->beginAppStep($user);
                }

                $this->beginLogin($user);

               header("Location: index.php?action=home");
                exit;

            } else {
                $attempts = $this->recordFailedLogin($mail, $clientIp);
                if ($attempts === 5) {
                    $this->notifyFailedLogin($mail, $clientIp, $user ?: null);
                }
                $error = $attempts >= 5
                    ? "Too many unsuccessful attempts. Please wait 15 minutes before trying again."
                    : "Incorrect email, phone number or password.";
            }
        }
    }

    require __DIR__ . "/../views/frontoffice/login.php";
}

private function beginAppStep(array $user): void
{
    session_regenerate_id(true);
    $_SESSION["pending_app_user_id"] = (int)$user["user_id"];
    $_SESSION["pending_app_since"] = time();
    header("Location: index.php?action=verifyApp");
    exit;
}

// Second sign-in step with an authenticator app code.
public function verifyApp()
{
    $this->redirectIfLoggedIn();

    $security = new LoginSecurity($this->pdo);
    $userId = (int)($_SESSION["pending_app_user_id"] ?? 0);
    $fresh = time() - (int)($_SESSION["pending_app_since"] ?? 0) <= 300;
    $user = $userId && $fresh ? $security->findUser($userId) : null;

    if (!$user || $security->effectiveMethod($user) !== "app") {
        unset($_SESSION["pending_app_user_id"], $_SESSION["pending_app_since"]);
        header("Location: index.php?action=login");
        exit;
    }

    $error = "";
    if ($_SERVER["REQUEST_METHOD"] === "POST") {
        // Wrong codes are counted apart from wrong passwords, so signing in
        // again with the password does not reset them.
        $key = "app-code:" . $userId;
        $ip = $this->loginClientIp();
        $code = is_string($_POST["code"] ?? null) ? trim($_POST["code"]) : "";

        if ($this->recentFailedLoginCount($key, $ip) >= 5) {
            $error = "Too many unsuccessful attempts. Please wait 15 minutes before trying again.";
        } elseif (!$security->consumeAppCode($user, $code)) {
            $this->recordFailedLogin($key, $ip);
            $error = "The authenticator code is incorrect.";
        } else {
            $this->clearFailedLogins($key, $ip);
            unset($_SESSION["pending_app_user_id"], $_SESSION["pending_app_since"]);
            $this->beginLogin($user);
            header("Location: index.php?action=home");
            exit;
        }
    }

    require __DIR__ . "/../views/frontoffice/verify_app.php";
}

// ---------------------------------------------------------------- passkeys

private function passkeySetup(): void
{
    require_once __DIR__ . "/../config/webauthn.php";
    agrea_passkeys_ensure($this->pdo);
}

private function passkeyJson(array $payload, int $status = 200): void
{
    http_response_code($status);
    header("Content-Type: application/json; charset=utf-8");
    echo json_encode($payload);
    exit;
}

private function passkeyPayload(): array
{
    $raw = (string)($_POST["payload"] ?? "");
    $data = json_decode($raw, true);
    return is_array($data) ? $data : [];
}

/** Registration options: a fresh challenge + the user's existing credentials. */
public function passkeyRegisterOptions(): void
{
    if (!isset($_SESSION["user_id"])) {
        $this->passkeyJson(["error" => "Please sign in first."], 401);
    }
    $this->passkeySetup();
    $challenge = random_bytes(32);
    $_SESSION["passkey_challenge"] = agrea_b64url_encode($challenge);

    $stmt = $this->pdo->prepare("SELECT mail, name FROM users WHERE user_id = ?");
    $stmt->execute([(int)$_SESSION["user_id"]]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC) ?: [
        "mail" => $_SESSION["mail"] ?? "user",
        "name" => $_SESSION["name"] ?? "AGREA user",
    ];

    $stmt = $this->pdo->prepare("SELECT credential_id FROM passkeys WHERE user_id = ?");
    $stmt->execute([(int)$_SESSION["user_id"]]);
    $ids = array_map(static function ($row) {
        return ["type" => "public-key", "id" => (string)$row["credential_id"]];
    }, $stmt->fetchAll(PDO::FETCH_ASSOC));

    $rp = agrea_webauthn_rp();
    $this->passkeyJson([
        "challenge" => agrea_b64url_encode($challenge),
        "rp" => ["name" => "AGREA", "id" => $rp["id"]],
        "user" => [
            "id" => agrea_b64url_encode((string)$_SESSION["user_id"]),
            "name" => (string)$user["mail"],
            "displayName" => (string)$user["name"],
        ],
        "pubKeyCredParams" => [
            ["type" => "public-key", "alg" => -7],
            ["type" => "public-key", "alg" => -257],
        ],
        "authenticatorSelection" => [
            "authenticatorAttachment" => "platform",
            "residentKey" => "preferred",
            "userVerification" => "preferred",
        ],
        "timeout" => 60000,
        "attestation" => "none",
        "excludeCredentials" => $ids,
    ]);
}

/** Store the new credential after the browser created it. */
public function passkeyRegister(): void
{
    if (!isset($_SESSION["user_id"])) {
        $this->passkeyJson(["error" => "Please sign in first."], 401);
    }
    $this->passkeySetup();
    $payload = $this->passkeyPayload();
    $expected = (string)($_SESSION["passkey_challenge"] ?? "");
    unset($_SESSION["passkey_challenge"]);

    try {
        if ($expected === "" || !$payload) {
            throw new RuntimeException("The request expired. Close the dialog and try again.");
        }
        $rp = agrea_webauthn_rp();
        $clientDataJSON = agrea_b64url_decode((string)($payload["clientDataJSON"] ?? ""));
        $attestationObject = agrea_b64url_decode((string)($payload["attestationObject"] ?? ""));
        $clientData = json_decode($clientDataJSON, true);
        if (!is_array($clientData) || ($clientData["type"] ?? "") !== "webauthn.create") {
            throw new RuntimeException("Unexpected ceremony type.");
        }
        if (!hash_equals($expected, (string)($clientData["challenge"] ?? ""))) {
            throw new RuntimeException("Challenge mismatch.");
        }
        if ((string)($clientData["origin"] ?? "") !== $rp["origin"]) {
            throw new RuntimeException("Origin mismatch.");
        }
        $attestation = agrea_webauthn_parse_attestation($attestationObject);
        $authData = agrea_webauthn_parse_authdata($attestation["authData"]);
        if (!hash_equals(hash("sha256", $rp["id"], true), $authData["rpIdHash"])) {
            throw new RuntimeException("Relying party mismatch.");
        }
        if (($authData["flags"] & 0x01) === 0) {
            throw new RuntimeException("User presence is required.");
        }
        if (empty($authData["credentialId"]) || empty($authData["coseKey"])) {
            throw new RuntimeException("No credential in the answer.");
        }
        $pem = agrea_webauthn_cose_to_pem($authData["coseKey"]);
        $credentialId = agrea_b64url_encode($authData["credentialId"]);

        $name = mb_substr(trim((string)($payload["name"] ?? "")), 0, 120);
        if ($name === "") {
            $name = "Passkey " . date("d M Y");
        }

        $stmt = $this->pdo->prepare("INSERT INTO passkeys (user_id, credential_id, public_key, sign_count, name) VALUES (?, ?, ?, 0, ?)");
        $stmt->execute([(int)$_SESSION["user_id"], $credentialId, $pem, $name]);

        $this->passkeyJson(["ok" => true, "name" => $name]);
    } catch (Throwable $error) {
        error_log("AGREA passkey register: " . $error->getMessage());
        $this->passkeyJson(["error" => "Could not save the passkey: " . $error->getMessage()], 400);
    }
}

/** Login options: a fresh challenge (discoverable credentials). */
public function passkeyLoginOptions(): void
{
    $this->passkeySetup();
    $challenge = random_bytes(32);
    $_SESSION["passkey_login_challenge"] = agrea_b64url_encode($challenge);
    $this->passkeyJson([
        "challenge" => agrea_b64url_encode($challenge),
        "rpId" => agrea_webauthn_rp()["id"],
        "allowCredentials" => [],
        "timeout" => 60000,
        "userVerification" => "preferred",
    ]);
}

/** Verify the assertion and open the session. */
public function passkeyLogin(): void
{
    $this->passkeySetup();
    $payload = $this->passkeyPayload();
    $expected = (string)($_SESSION["passkey_login_challenge"] ?? "");
    unset($_SESSION["passkey_login_challenge"]);

    try {
        if ($expected === "" || !$payload) {
            throw new RuntimeException("The request expired. Try again.");
        }
        $rp = agrea_webauthn_rp();
        $credentialId = (string)($payload["id"] ?? "");
        $stmt = $this->pdo->prepare("SELECT * FROM passkeys WHERE credential_id = ?");
        $stmt->execute([$credentialId]);
        $passkey = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$passkey) {
            throw new RuntimeException("This device is not registered for any account.");
        }

        $clientDataJSON = agrea_b64url_decode((string)($payload["clientDataJSON"] ?? ""));
        $authenticatorData = agrea_b64url_decode((string)($payload["authenticatorData"] ?? ""));
        $signature = agrea_b64url_decode((string)($payload["signature"] ?? ""));
        $clientData = json_decode($clientDataJSON, true);
        if (!is_array($clientData) || ($clientData["type"] ?? "") !== "webauthn.get") {
            throw new RuntimeException("Unexpected ceremony type.");
        }
        if (!hash_equals($expected, (string)($clientData["challenge"] ?? ""))) {
            throw new RuntimeException("Challenge mismatch.");
        }
        if ((string)($clientData["origin"] ?? "") !== $rp["origin"]) {
            throw new RuntimeException("Origin mismatch.");
        }
        $authData = agrea_webauthn_parse_authdata($authenticatorData);
        if (!hash_equals(hash("sha256", $rp["id"], true), $authData["rpIdHash"])) {
            throw new RuntimeException("Relying party mismatch.");
        }
        if (($authData["flags"] & 0x01) === 0) {
            throw new RuntimeException("User presence is required.");
        }

        $signed = $authenticatorData . hash("sha256", $clientDataJSON, true);
        $verified = openssl_verify($signed, $signature, (string)$passkey["public_key"], OPENSSL_ALGO_SHA256);
        if ($verified !== 1) {
            throw new RuntimeException("The signature does not match this passkey.");
        }

        $counter = (int)$authData["signCount"];
        if ($counter > 0 && (int)$passkey["sign_count"] > 0 && $counter <= (int)$passkey["sign_count"]) {
            throw new RuntimeException("This passkey was already used in a newer request. Try again.");
        }
        $this->pdo->prepare("UPDATE passkeys SET sign_count = ?, last_used_at = NOW() WHERE passkey_id = ?")
            ->execute([$counter, (int)$passkey["passkey_id"]]);

        $user = (new LoginSecurity($this->pdo))->findUser((int)$passkey["user_id"]);
        if (!$user) {
            throw new RuntimeException("The account no longer exists.");
        }
        $this->beginLogin($user);
        $this->passkeyJson(["ok" => true, "redirect" => "index.php?action=home"]);
    } catch (Throwable $error) {
        error_log("AGREA passkey login: " . $error->getMessage());
        $this->passkeyJson(["error" => "Could not sign in with this passkey: " . $error->getMessage()], 400);
    }
}

/** Remove a passkey from the profile page. */
public function passkeyDelete(): void
{
    if (!isset($_SESSION["user_id"])) {
        header("Location: index.php?action=login");
        exit;
    }
    $this->passkeySetup();
    $id = filter_var($_POST["passkey_id"] ?? 0, FILTER_VALIDATE_INT);
    if ($id) {
        $this->pdo->prepare("DELETE FROM passkeys WHERE passkey_id = ? AND user_id = ?")
            ->execute([(int)$id, (int)$_SESSION["user_id"]]);
    }
    header("Location: index.php?action=profile");
    exit;
}


public function home()
{
    if (!isset($_SESSION["user_id"])) {
        header("Location: index.php?action=login");
        exit;
    }

    $stmt = $this->pdo->prepare("
        SELECT user_id, name, mail, role
        FROM users WHERE user_id = ?
    ");
    $stmt->execute([$_SESSION["user_id"]]);
    $user = $stmt->fetch();

    if (!$user) {
        session_unset();
        session_destroy();

        header("Location: index.php?action=login");
        exit;
    }

    $platformSettings = agrea_platform_settings($this->pdo);
    $siteName = $platformSettings["site_name"];
    $announcement = $platformSettings["announcement"];
    $month = (int)date("n");
    $seasonKey = $month <= 2 || $month === 12
        ? "winter"
        : ($month <= 5 ? "spring" : ($month <= 8 ? "summer" : "autumn"));
    $locale = agrea_locale();
    $seasonNotes = [
        "en" => [
            "winter" => ["label" => "Winter", "headline" => "A quieter season is a good time to prepare.", "tasks" => ["Review tree health and note any changes.", "Check irrigation lines and stored equipment.", "Prepare a supply list for the next planting cycle."]],
            "spring" => ["label" => "Spring", "headline" => "New growth deserves a little extra attention.", "tasks" => ["Check soil moisture regularly.", "Inspect young leaves for changes.", "Keep planting and maintenance notes up to date."]],
            "summer" => ["label" => "Summer", "headline" => "Keep an eye on heat, water and field conditions.", "tasks" => ["Plan irrigation for cooler hours.", "Check plants for signs of heat stress.", "Record harvest dates and field observations."]],
            "autumn" => ["label" => "Autumn", "headline" => "A season to review the harvest and plan ahead.", "tasks" => ["Prepare a simple harvest checklist.", "Review storage and equipment before harvest.", "Update tree and production records."]],
        ],
        "fr" => [
            "winter" => ["label" => "Hiver", "headline" => "La période calme est idéale pour préparer la suite.", "tasks" => ["Vérifiez l’état des arbres et notez les changements.", "Contrôlez l’irrigation et le matériel rangé.", "Préparez la liste des besoins pour le prochain cycle."]],
            "spring" => ["label" => "Printemps", "headline" => "Les nouvelles pousses méritent une attention régulière.", "tasks" => ["Surveillez régulièrement l’humidité du sol.", "Observez les jeunes feuilles.", "Mettez à jour vos notes de plantation et d’entretien."]],
            "summer" => ["label" => "Été", "headline" => "Gardez un œil sur la chaleur, l’eau et vos cultures.", "tasks" => ["Planifiez l’irrigation aux heures plus fraîches.", "Repérez les signes de stress thermique.", "Notez les récoltes et observations du terrain."]],
            "autumn" => ["label" => "Automne", "headline" => "Le moment de faire le bilan et de préparer la récolte.", "tasks" => ["Préparez une liste simple pour la récolte.", "Vérifiez le stockage et le matériel.", "Mettez à jour les données des arbres et des récoltes."]],
        ],
        "ar" => [
            "winter" => ["label" => "الشتاء", "headline" => "الفترة الهادئة فرصة جيدة للتحضير.", "tasks" => ["راجع صحة الأشجار وسجّل أي تغييرات.", "تحقّق من قنوات الري والمعدات المخزّنة.", "حضّر قائمة احتياجات الموسم القادم."]],
            "spring" => ["label" => "الربيع", "headline" => "النمو الجديد يحتاج إلى متابعة منتظمة.", "tasks" => ["راقب رطوبة التربة بانتظام.", "تفقد الأوراق الجديدة.", "حدّث ملاحظات الزراعة والصيانة."]],
            "summer" => ["label" => "الصيف", "headline" => "تابع الحرارة والماء وحالة الحقول.", "tasks" => ["خطط للري في الساعات الأبرد.", "راقب علامات الإجهاد الحراري.", "سجّل مواعيد الحصاد وملاحظات الحقل."]],
            "autumn" => ["label" => "الخريف", "headline" => "وقت مراجعة الموسم والاستعداد للحصاد.", "tasks" => ["حضّر قائمة بسيطة للحصاد.", "راجع أماكن التخزين والمعدات.", "حدّث سجلات الأشجار والإنتاج."]],
        ],
    ];
    $dashboardSeason = $seasonNotes[$locale][$seasonKey] ?? $seasonNotes["en"][$seasonKey];
    $farms = [];
    $farmStats = ["count" => 0, "area" => 0.0, "trees" => 0];

    if ($user["role"] === "farmer") {
        $farmStmt = $this->pdo->prepare("SELECT * FROM farms WHERE user_id = ? ORDER BY farm_id DESC");
        $farmStmt->execute([(int)$user["user_id"]]);
        $farms = $farmStmt->fetchAll(PDO::FETCH_ASSOC);
        $farmStats["count"] = count($farms);

        if ($farms) {
            $farmStats["area"] = array_sum(array_map(
                static function (array $farm): float {
                    return (float)($farm["area_size"] ?? 0);
                },
                $farms
            ));

            if ($this->pdo->query("SHOW TABLES LIKE 'trees'")->fetchColumn()) {
                $farmIds = array_map("intval", array_column($farms, "farm_id"));
                $placeholders = implode(",", array_fill(0, count($farmIds), "?"));
                $treeStmt = $this->pdo->prepare(
                    "SELECT farm_id, COALESCE(SUM(quantity), 0) AS tree_count
                     FROM trees
                     WHERE farm_id IN ($placeholders)
                     GROUP BY farm_id"
                );
                $treeStmt->execute($farmIds);
                $treeCounts = array_column($treeStmt->fetchAll(PDO::FETCH_ASSOC), "tree_count", "farm_id");

                foreach ($farms as &$farm) {
                    $farm["tree_count"] = (int)($treeCounts[$farm["farm_id"]] ?? 0);
                    $farmStats["trees"] += $farm["tree_count"];
                }
                unset($farm);
            } else {
                foreach ($farms as &$farm) {
                    $farm["tree_count"] = 0;
                }
                unset($farm);
            }
        }
    }

    $upcomingReminders = [];
    try {
        if ($this->pdo->query("SHOW TABLES LIKE 'plant_reminders'")->fetchColumn()) {
            $remStmt = $this->pdo->prepare("
                SELECT r.reminder_id, r.scan_id, r.due_at, r.title, r.body, s.crop, s.disease
                FROM plant_reminders r
                JOIN plant_scans s ON s.scan_id = r.scan_id
                WHERE r.user_id = ? AND r.sent_at IS NULL
                ORDER BY r.due_at ASC
                LIMIT 4
            ");
            $remStmt->execute([(int)$user["user_id"]]);
            $upcomingReminders = $remStmt->fetchAll(PDO::FETCH_ASSOC);
        }
    } catch (Throwable $error) {
        $upcomingReminders = [];
    }

    if ($user["role"] === "admin") {
        $counts = $this->pdo->query(
            "SELECT COUNT(*) AS total,
                    SUM(role = 'farmer') AS farmers,
                    SUM(role = 'client') AS clients,
                    SUM(role = 'employee') AS employees,
                    SUM(role = 'supplier') AS suppliers,
                    SUM(role = 'expert') AS experts,
                    SUM(role = 'admin') AS admins
             FROM users"
        )->fetch();

        require __DIR__ . "/../views/backoffice/dashboard.php";
        return;
    }

    require __DIR__ . "/../views/frontoffice/home.php";
}

public function profile()
{
    if (!isset($_SESSION["user_id"])) {
        header("Location: index.php?action=login");
        exit;
    }

    $security = new LoginSecurity($this->pdo);
    $user = $security->findUser((int)$_SESSION["user_id"]);

    if (!$user) {
        session_unset();
        session_destroy();
        header("Location: index.php?action=login");
        exit;
    }

    $securityFlash = $_SESSION["profile_security_flash"] ?? null;
    unset($_SESSION["profile_security_flash"]);

    $loginMethod = $security->effectiveMethod($user);
    $appSecret = "";
    if (empty($user["totp_secret"])) {
        // Kept in the session until the user proves the app produces its codes.
        $_SESSION["totp_setup_secret"] ??= Totp::newSecret();
        $appSecret = $_SESSION["totp_setup_secret"];
    }

    require_once __DIR__ . "/../config/webauthn.php";
    agrea_passkeys_ensure($this->pdo);
    $stmt = $this->pdo->prepare("SELECT passkey_id, name, created_at, last_used_at FROM passkeys WHERE user_id = ? ORDER BY passkey_id DESC");
    $stmt->execute([(int)$_SESSION["user_id"]]);
    $passkeys = $stmt->fetchAll(PDO::FETCH_ASSOC);

    require __DIR__ . "/../views/frontoffice/profile.php";
}

public function securitySettings()
{
    if (!isset($_SESSION["user_id"])) {
        header("Location: index.php?action=login");
        exit;
    }

    if ($_SERVER["REQUEST_METHOD"] !== "POST") {
        http_response_code(405);
        echo "This security action requires a POST request.";
        return;
    }

    $security = new LoginSecurity($this->pdo);
    $user = $security->findUser((int)$_SESSION["user_id"]);
    if (!$user) {
        session_unset();
        session_destroy();
        header("Location: index.php?action=login");
        exit;
    }

    $operation = $_POST["operation"] ?? "";
    $rawCurrentPassword = $_POST["current_password"] ?? "";
    $currentPassword = is_string($rawCurrentPassword) ? $rawCurrentPassword : "";
    $message = "";
    $messageType = "error";

    if (!is_string($operation) || !in_array($operation, ["change_password", "update_login_method"], true)) {
        $message = "Choose a valid security action.";
    } elseif (!password_verify($currentPassword, (string)$user["password"])) {
        $message = "Your current password is incorrect.";
    } elseif ($operation === "change_password") {
        $rawNewPassword = $_POST["new_password"] ?? "";
        $rawConfirmPassword = $_POST["confirm_password"] ?? "";
        $newPassword = is_string($rawNewPassword) ? $rawNewPassword : "";
        $confirmPassword = is_string($rawConfirmPassword) ? $rawConfirmPassword : "";

        if (!$this->isStrongPassword($newPassword)) {
            $message = "Use at least 8 characters with uppercase, lowercase, a number, and a symbol.";
        } elseif ($newPassword !== $confirmPassword) {
            $message = "The new password and confirmation do not match.";
        } elseif (password_verify($newPassword, (string)$user["password"])) {
            $message = "Choose a password different from your current password.";
        } else {
            $this->pdo->beginTransaction();
            try {
                $this->pdo->prepare("UPDATE users SET password = ? WHERE user_id = ?")
                    ->execute([password_hash($newPassword, PASSWORD_DEFAULT), $_SESSION["user_id"]]);
                $this->pdo->prepare("DELETE FROM auth_tokens WHERE user_id = ?")
                    ->execute([$_SESSION["user_id"]]);
                $this->pdo->commit();
            } catch (Throwable $exception) {
                if ($this->pdo->inTransaction()) {
                    $this->pdo->rollBack();
                }
                throw $exception;
            }

            session_regenerate_id(true);
            $message = "Your password has been updated.";
            $messageType = "success";
        }
    } else {
        $method = is_string($_POST["login_method"] ?? null) ? $_POST["login_method"] : "";
        $appCode = is_string($_POST["app_code"] ?? null) ? trim($_POST["app_code"]) : "";
        $newSecret = null;
        $step = null;

        if ($method === "app" && empty($user["totp_secret"])) {
            $newSecret = (string)($_SESSION["totp_setup_secret"] ?? "");
            $step = $newSecret === "" ? null : Totp::matchingStep($newSecret, $appCode);
        }

        if (!isset(LoginSecurity::METHODS[$method])) {
            $message = "Choose a valid sign-in method.";
        } elseif ($user["role"] === "admin" && $method !== "none") {
            $message = "Administrator sign-in uses password only.";
        } elseif ($method === "sms" && trim((string)($user["phone_number"] ?? "")) === "") {
            $message = "Add a phone number to your profile before choosing SMS codes.";
        } elseif ($method === "email" && (int)$user["email_verified"] !== 1) {
            $message = "Verify your email address before choosing email codes.";
        } elseif ($method === "email"
            && agrea_mail_driver() !== "log"
            && !filter_var((string)(getenv("AGREA_MAIL_FROM") ?: ""), FILTER_VALIDATE_EMAIL)) {
            $message = "Email delivery must be configured before choosing email codes.";
        } elseif ($method === "app" && empty($user["totp_secret"]) && $step === null) {
            $message = "That authenticator code is incorrect. Check the key and your phone's clock.";
        } else {
            $security->saveMethod((int)$_SESSION["user_id"], $method, $newSecret, $step);
            if ($newSecret !== null) {
                unset($_SESSION["totp_setup_secret"]);
            }
            session_regenerate_id(true);
            $message = "Sign-in security updated: " . LoginSecurity::METHODS[$method] . ".";
            $messageType = "success";
        }
    }

    $_SESSION["profile_security_flash"] = [
        "type" => $messageType,
        "message" => $message,
    ];
    header("Location: index.php?action=profile");
    exit;
}

public function editProfile()
{
    if (!isset($_SESSION["user_id"])) {
        header("Location: index.php?action=login");
        exit;
    }

    $error = "";

    // Get current user information
    $stmt = $this->pdo->prepare(
        "SELECT * FROM users WHERE user_id = ?"
    );

    $stmt->execute([$_SESSION["user_id"]]);
    $user = $stmt->fetch();

    if (!$user) {
        header("Location: index.php?action=logout");
        exit;
    }

    if ($_SERVER["REQUEST_METHOD"] === "POST") {

        $name = trim($_POST["name"] ?? "");
        $birth_date = $_POST["birth_date"] ?? null;
        $country = trim($_POST["country"] ?? "");
        $phone_number = trim($_POST["phone_number"] ?? "");
        $address = trim($_POST["address"] ?? "");
        $cin = trim($_POST["cin"] ?? "");
        $mail = trim($_POST["mail"] ?? "");

        $profile_picture = $user["profile_picture"];

        if ($name === "" || $mail === "") {
            $error = "Name and email are required.";

        } elseif (!$this->validIdentity($_POST)) {
            $error = "Phone: 8–15 digits (optional +); CIN: 8 digits; address: max 255 characters.";
        } elseif (!filter_var($mail, FILTER_VALIDATE_EMAIL)) {
            $error = "Invalid email address.";

        } elseif (!$this->isValidBirthDate($birth_date)) {
            $error = "Enter a valid birth date (not in the future).";

        } else {

            // Check whether another user uses this email
            $check = $this->pdo->prepare(
                "SELECT user_id FROM users
                 WHERE mail = ? AND user_id != ?"
            );

            $check->execute([$mail, $_SESSION["user_id"]]);

            if ($check->fetch()) {
                $error = "This email is already used by another account.";

            } else {
                if ($phone_number !== "" && $phone_number !== $user["phone_number"]) {
                    $checkPhone = $this->pdo->prepare(
                        "SELECT user_id FROM users WHERE phone_number = ? AND user_id != ? LIMIT 1"
                    );
                    $checkPhone->execute([$phone_number, $_SESSION["user_id"]]);
                    if ($checkPhone->fetch()) {
                        $error = "This phone number is already used by another account.";
                    }
                }

                // Handle profile picture upload
                if ($error === "" &&
                    isset($_FILES["profile_picture"]) &&
                    $_FILES["profile_picture"]["error"] !== UPLOAD_ERR_NO_FILE
                ) {

                    if ($_FILES["profile_picture"]["error"] !== UPLOAD_ERR_OK) {
                        $error = "Image upload failed.";

                    } elseif ($_FILES["profile_picture"]["size"] > 2 * 1024 * 1024) {
                        $error = "Image must be smaller than 2 MB.";

                    } else {

                        $finfo = new finfo(FILEINFO_MIME_TYPE);
                        $mime = $finfo->file(
                            $_FILES["profile_picture"]["tmp_name"]
                        );

                        $allowed = [
                            "image/jpeg" => "jpg",
                            "image/png" => "png",
                            "image/webp" => "webp"
                        ];

                        if (!isset($allowed[$mime])) {
                            $error = "Only JPG, PNG and WEBP images are allowed.";

                        } else {

                            $folder = __DIR__ . "/../assets/images/profiles/";

                            if (!is_dir($folder)) {
                                mkdir($folder, 0755, true);
                            }

                            $filename = bin2hex(random_bytes(16))
                                . "." . $allowed[$mime];

                            if (move_uploaded_file(
                                $_FILES["profile_picture"]["tmp_name"],
                                $folder . $filename
                            )) {
                                $profile_picture =
                                    "assets/images/profiles/" . $filename;
                            } else {
                                $error = "Could not save the uploaded image.";
                            }
                        }
                    }
                }

                if ($error === "") {
                    $emailChanged = $mail !== $user["mail"];
                    $emailVerified = $emailChanged ? 0 : (int)$user["email_verified"];
                    $phoneChanged = trim($phone_number) !== trim((string)($user["phone_number"] ?? ""));
                    $phoneVerified = $phoneChanged ? 0 : (int)$user["phone_verified"];

                    $update = $this->pdo->prepare("
                        UPDATE users
                        SET name = ?,
                            birth_date = ?,
                            country = ?,
                            phone_number = ?,
                            address = ?, cin = ?,
                            mail = ?,
                            profile_picture = ?,
                            email_verified = ?,
                            phone_verified = ?
                        WHERE user_id = ?
                    ");

                    $update->execute([
                        $name,
                        $birth_date ?: null,
                        $country,
                        $phone_number, $address, $cin ?: null,
                        $mail,
                        $profile_picture,
                        $emailVerified,
                        $phoneVerified,
                        $_SESSION["user_id"]
                    ]);

                    if ($profile_picture !== $user["profile_picture"]) {
                        $this->deleteProfilePicture($user["profile_picture"]);
                    }

                    if ($emailChanged) {
                        $this->pdo->prepare("DELETE FROM auth_tokens WHERE user_id = ? AND purpose = 'email_verification'")
                            ->execute([$_SESSION["user_id"]]);

                        $_SESSION["pending_verification_user_id"] = (int)$_SESSION["user_id"];
                        unset($_SESSION["user_id"], $_SESSION["name"], $_SESSION["mail"], $_SESSION["role"], $_SESSION["last_activity"]);
                        session_regenerate_id(true);
                        try {
                            $this->sendVerificationEmail([
                                "user_id" => (int)$user["user_id"],
                                "name" => $name,
                                "mail" => $mail,
                            ]);
                        } catch (AgreaNotificationException $exception) {
                            error_log("AGREA profile verification failed: " . $exception->getMessage());
                            $_SESSION["verification_error"] = $exception->getMessage();
                        }
                        header("Location: index.php?action=verifyAccount");
                        exit;
                    }

                    $_SESSION["name"] = $name;
                    $_SESSION["mail"] = $mail;

                    header("Location: index.php?action=profile");
                    exit;
                }
            }
        }

        // Refresh displayed values if validation fails
        $user["name"] = $name;
        $user["birth_date"] = $birth_date;
        $user["country"] = $country;
        $user["phone_number"] = $phone_number;
        $user["mail"] = $mail;
        $user["profile_picture"] = $profile_picture;
    }

    require __DIR__ . "/../views/frontoffice/edit_profile.php";
}

public function logout()
{
    header("Cache-Control: private, no-store, no-cache, must-revalidate, max-age=0");
    header("Pragma: no-cache");
    header("Expires: Thu, 01 Jan 1970 00:00:00 GMT");

    $_SESSION = [];

    if (ini_get("session.use_cookies")) {
        $cookie = session_get_cookie_params();
        setcookie(session_name(), "", [
            "expires" => time() - 42000,
            "path" => $cookie["path"],
            "domain" => $cookie["domain"],
            "secure" => $cookie["secure"],
            "httponly" => $cookie["httponly"],
            "samesite" => $cookie["samesite"] ?? "Lax",
        ]);
    }

    session_destroy();

    header("Location: index.php?action=login");
    exit;
}

private function checkAdmin()
{
    if (
        !isset($_SESSION["user_id"]) ||
        !isset($_SESSION["role"]) ||
        $_SESSION["role"] !== "admin"
    ) {
        header("Location: index.php?action=login");
        exit;
    }
}

public function users()
{
    $this->checkAdmin();

    $stmt = $this->pdo->query("
        SELECT user_id, name, mail, country, role, created_at
        FROM users
        ORDER BY user_id DESC
    ");

    $allUsers = $stmt->fetchAll();
    $pager = new Paginator(count($allUsers));
    $users = $pager->slice($allUsers);

    require __DIR__ . "/../views/backoffice/users.php";
}

public function editUser()
{
    $this->checkAdmin();

    $userId = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);
    if (!$userId || $userId < 1) {
        header("Location: index.php?action=users");
        exit;
    }

    $stmt = $this->pdo->prepare("SELECT * FROM users WHERE user_id = ?");
    $stmt->execute([$userId]);
    $user = $stmt->fetch();

    if (!$user) {
        header("Location: index.php?action=users");
        exit;
    }

    $error = "";
    $roles = ["farmer", "client", "employee", "supplier", "expert", "admin"];

    if ($_SERVER["REQUEST_METHOD"] === "POST") {
        $name = trim($_POST["name"] ?? "");
        $birthDate = trim($_POST["birth_date"] ?? "");
        $country = trim($_POST["country"] ?? "");
        $phoneNumber = trim($_POST["phone_number"] ?? "");
        $address = trim($_POST["address"] ?? "");
        $cin = trim($_POST["cin"] ?? "");
        $mail = trim($_POST["mail"] ?? "");
        $role = $_POST["role"] ?? "";
        $profilePicture = $user["profile_picture"];

        if ($name === "" || $mail === "") {
            $error = "Name and email are required.";
        } elseif (!$this->validIdentity($_POST)) {
            $error = "Phone: 8–15 digits (optional +); CIN: 8 digits; address: max 255 characters.";
        } elseif (!filter_var($mail, FILTER_VALIDATE_EMAIL)) {
            $error = "Enter a valid email address.";
        } elseif (!in_array($role, $roles, true)) {
            $error = "Choose a valid role.";
        } elseif (!$this->isValidBirthDate($birthDate)) {
            $error = "Enter a valid birth date (not in the future).";
        } elseif ((int)$_SESSION["user_id"] === (int)$userId && $role !== "admin") {
            $error = "You cannot remove your own administrator role.";
        } else {
            $check = $this->pdo->prepare(
                "SELECT user_id FROM users WHERE mail = ? AND user_id != ?"
            );
            $check->execute([$mail, $userId]);
            if ($check->fetch()) {
                $error = "This email is already used by another account.";
            }
        }

        if ($error === "" && isset($_FILES["profile_picture"]) &&
            $_FILES["profile_picture"]["error"] !== UPLOAD_ERR_NO_FILE) {
            $file = $_FILES["profile_picture"];
            if ($file["error"] !== UPLOAD_ERR_OK) {
                $error = "Image upload failed.";
            } elseif ($file["size"] > 2 * 1024 * 1024) {
                $error = "Image must be smaller than 2 MB.";
            } else {
                $finfo = new finfo(FILEINFO_MIME_TYPE);
                $mime = $finfo->file($file["tmp_name"]);
                $allowed = ["image/jpeg" => "jpg", "image/png" => "png", "image/webp" => "webp"];
                if (!isset($allowed[$mime])) {
                    $error = "Only JPG, PNG and WEBP images are allowed.";
                } else {
                    $folder = __DIR__ . "/../assets/images/profiles/";
                    if (!is_dir($folder) && !mkdir($folder, 0755, true) && !is_dir($folder)) {
                        $error = "Could not create the profile image folder.";
                    } else {
                        $filename = bin2hex(random_bytes(16)) . "." . $allowed[$mime];
                        if (move_uploaded_file($file["tmp_name"], $folder . $filename)) {
                            $profilePicture = "assets/images/profiles/" . $filename;
                        } else {
                            $error = "Could not save the uploaded image.";
                        }
                    }
                }
            }
        }

        if ($error === "") {
            $emailChanged = $mail !== $user["mail"];
            $emailVerified = $emailChanged ? 0 : (int)$user["email_verified"];
            $phoneVerified = (int)$user["phone_verified"];
            $update = $this->pdo->prepare("
                UPDATE users
                SET name = ?, birth_date = ?, country = ?, phone_number = ?,
                    address = ?, cin = ?, mail = ?, profile_picture = ?, role = ?,
                    email_verified = ?, phone_verified = ?
                WHERE user_id = ?
            ");
            $update->execute([
                $name, $birthDate ?: null, $country, $phoneNumber, $address, $cin ?: null,
                $mail, $profilePicture, $role, $emailVerified, $phoneVerified, $userId
            ]);

            if ($emailChanged) {
                $this->pdo->prepare("DELETE FROM auth_tokens WHERE user_id = ? AND purpose = 'email_verification'")
                    ->execute([$userId]);
            }
            if ($profilePicture !== $user["profile_picture"]) {
                $this->deleteProfilePicture($user["profile_picture"]);
            }

            if ((int)$_SESSION["user_id"] === (int)$userId) {
                $_SESSION["name"] = $name;
                $_SESSION["mail"] = $mail;
                $_SESSION["role"] = $role;
                if ($emailChanged) {
                    $_SESSION["pending_verification_user_id"] = (int)$userId;
                    unset($_SESSION["user_id"], $_SESSION["name"], $_SESSION["mail"], $_SESSION["role"], $_SESSION["last_activity"]);
                    session_regenerate_id(true);
                    try {
                        $this->sendVerificationEmail([
                            "user_id" => (int)$userId,
                            "name" => $name,
                            "mail" => $mail,
                        ]);
                    } catch (AgreaNotificationException $exception) {
                        error_log("AGREA admin profile verification failed: " . $exception->getMessage());
                        $_SESSION["verification_error"] = $exception->getMessage();
                    }
                    header("Location: index.php?action=verifyAccount");
                    exit;
                }
            }
            header("Location: index.php?action=users");
            exit;
        }

        $user = array_merge($user, [
            "name" => $name, "birth_date" => $birthDate, "country" => $country,
            "phone_number" => $phoneNumber, "mail" => $mail, "role" => $role,
            "profile_picture" => $profilePicture
        ]);
    }

    require __DIR__ . "/../views/backoffice/edit_user.php";
}

public function deleteUser()
{
    $this->checkAdmin();

    $userId = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

    // Deleting is only allowed through a POST form, never for the current account
    if (
        $_SERVER["REQUEST_METHOD"] !== "POST" ||
        !$userId ||
        (int)$userId === (int)$_SESSION["user_id"]
    ) {
        header("Location: index.php?action=users");
        exit;
    }

    $stmt = $this->pdo->prepare("SELECT profile_picture FROM users WHERE user_id = ?");
    $stmt->execute([$userId]);
    $target = $stmt->fetch();

    if (!$target) {
        header("Location: index.php?action=users");
        exit;
    }

    $this->pdo->beginTransaction();
    try {
        $hasTrees = (bool)$this->pdo->query("SHOW TABLES LIKE 'trees'")->fetchColumn();

        if ($hasTrees) {
            $this->pdo->prepare(
                "DELETE FROM trees WHERE farm_id IN (SELECT farm_id FROM farms WHERE user_id = ?)"
            )->execute([$userId]);
        }

        $this->pdo->prepare("DELETE FROM farms WHERE user_id = ?")->execute([$userId]);
        $this->pdo->prepare("DELETE FROM users WHERE user_id = ?")->execute([$userId]);
        $this->pdo->commit();
    } catch (Throwable $e) {
        $this->pdo->rollBack();
        throw $e;
    }

    $this->deleteProfilePicture($target["profile_picture"]);

    header("Location: index.php?action=users");
    exit;
}

public function community()
{
    if (!isset($_SESSION["user_id"])) {
        header("Location: index.php?action=login");
        exit;
    }
    require __DIR__ . "/../views/community/index.php";
}

}
