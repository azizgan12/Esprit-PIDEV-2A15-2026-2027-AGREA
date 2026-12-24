<?php

function agrea_platform_settings(PDO $pdo): array
{
    $settings = [
        "site_name" => "AGREA",
        "support_email" => "",
        "registration_open" => "1",
        "announcement" => "",
    ];

    $rows = $pdo->query("SELECT setting_key, setting_value FROM platform_settings")
        ->fetchAll(PDO::FETCH_KEY_PAIR);
    foreach ($settings as $key => $default) {
        if (isset($rows[$key])) {
            $settings[$key] = (string)$rows[$key];
        }
    }

    return $settings;
}

function agrea_save_platform_settings(PDO $pdo, array $settings): void
{
    $stmt = $pdo->prepare("
        INSERT INTO platform_settings (setting_key, setting_value)
        VALUES (?, ?)
        ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)
    ");
    $ownsTransaction = !$pdo->inTransaction();
    if ($ownsTransaction) {
        $pdo->beginTransaction();
    }

    try {
        foreach ($settings as $key => $value) {
            $stmt->execute([$key, $value]);
        }
        if ($ownsTransaction) {
            $pdo->commit();
        }
    } catch (Throwable $exception) {
        if ($ownsTransaction && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $exception;
    }
}
