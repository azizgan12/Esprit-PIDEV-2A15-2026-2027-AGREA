<?php

// One-time setup script. Run it from the terminal: php create_admin.php
if (PHP_SAPI !== "cli") {
    http_response_code(403);
    exit("Run this setup script from the command line.");
}

require_once __DIR__ . "/config/database.php";

$database = new Database();
$pdo = $database->connect();

$name = "AGREA Admin";
$mail = "admin@agrea.com";
$password = rtrim(strtr(base64_encode(random_bytes(32)), "+/", "-_"), "=");
$role = "admin";

// Check whether the account already exists
$check = $pdo->prepare(
    "SELECT user_id FROM users WHERE mail = ?"
);
$check->execute([$mail]);

if ($check->fetch()) {
    echo "Admin account already exists.";
} else {

    $hashedPassword = password_hash(
        $password,
        PASSWORD_DEFAULT
    );

    $stmt = $pdo->prepare("
        INSERT INTO users (name, mail, password, role)
        VALUES (?, ?, ?, ?)
    ");

    $stmt->execute([
        $name,
        $mail,
        $hashedPassword,
        $role
    ]);

    echo "Admin account created successfully.\n";
    echo "Login: " . $mail . "\n";
    echo "Initial password (save it now): " . $password . "\n";
}
