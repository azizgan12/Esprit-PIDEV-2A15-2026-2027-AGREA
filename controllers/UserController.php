
<?php

require_once __DIR__ . "/../config/database.php";
require_once __DIR__ . "/../config/notifications.php";
require_once __DIR__ . "/../models/User.php";


class UserController
{
    private $pdo;

   public function __construct()
{
    $database = new Database();
    $this->pdo = $database->connect();
}

    // Accepts an empty value or a real Y-m-d date that is not in the future
    private function validIdentity(array $data): bool
    {
        $phone = trim($data["phone_number"] ?? "");
        $cin = trim($data["cin"] ?? "");
        return ($phone === "" || preg_match("/^\+?[0-9]{8,15}$/D", $phone))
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
            $purpose === "email_verification"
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
    }

    private function beginLogin(array $user): void
    {
        session_regenerate_id(true);
        unset($_SESSION["pending_verification_user_id"]);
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

    public function register()
    {
        $this->redirectIfLoggedIn();
        $error = "";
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

            if (
                $name === "" ||
                $mail === "" ||
                $password === "" ||
                $confirm_password === ""
            ) {
                $error = "Please fill in all required fields.";

            } elseif (!captcha_verify("register")) {
                $error = "Incorrect or expired human verification. Try the new challenge.";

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

                    $user = new User(
                        $name,
                        $birth_date ?: null,
                        $country,
                        $phone_number,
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
                    $_SESSION["pending_verification_user_id"] = $userId;
                    try {
                        $this->sendVerificationEmail([
                            "user_id" => $userId,
                            "name" => $name,
                            "mail" => $mail,
                            "phone_number" => $phone_number,
                        ]);
                    } catch (AgreaNotificationException $exception) {
                        error_log("AGREA registration notification failed: " . $exception->getMessage());
                        $_SESSION["verification_error"] = $exception->getMessage();
                    }

                    header("Location: index.php?action=verifyAccount");
                    exit;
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

        if ($mail === "" || $password === "") {
            $error = "Please enter your email and password.";

        } elseif (!captcha_verify("login")) {
            $error = "Incorrect or expired human verification. Try again.";

        } else {

            $stmt = $this->pdo->prepare(
                "SELECT * FROM users WHERE mail = ?"
            );

            $stmt->execute([$mail]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user["password"])) {

                if ((int)$user["email_verified"] !== 1) {
                    $_SESSION["pending_verification_user_id"] = (int)$user["user_id"];
                    header("Location: index.php?action=verifyAccount");
                    exit;
                }

                $this->beginLogin($user);

               header("Location: index.php?action=home");
                exit;

            } else {
                $error = "Incorrect email or password.";
            }
        }
    }

    require __DIR__ . "/../views/frontoffice/login.php";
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

    $stmt = $this->pdo->prepare("
        SELECT user_id, name, birth_date, country,
               phone_number, address, cin, mail, profile_picture,
               role, created_at
        FROM users
        WHERE user_id = ?
    ");
    $stmt->execute([$_SESSION["user_id"]]);
    $user = $stmt->fetch();

    if (!$user) {
        session_unset();
        session_destroy();
        header("Location: index.php?action=login");
        exit;
    }

    require __DIR__ . "/../views/frontoffice/profile.php";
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
                    $phoneVerified = (int)$user["phone_verified"];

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
    // Clear session data
    $_SESSION = [];

    // Destroy the session
    session_destroy();

    // Return to login page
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

    $users = $stmt->fetchAll();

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
