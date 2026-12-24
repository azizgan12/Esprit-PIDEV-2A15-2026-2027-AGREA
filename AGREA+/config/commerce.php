<?php

// Exposed for config/upgrade.php to call when the parent integrates commerce.
function agrea_upgrade_commerce(PDO $pdo): void
{
    $pdo->exec("CREATE TABLE IF NOT EXISTS agrea_setup (name VARCHAR(80) PRIMARY KEY) ENGINE=InnoDB");
    $lock = $pdo->query("SELECT GET_LOCK('agrea_commerce_v1', 10)")->fetchColumn();
    if (!$lock) {
        throw new RuntimeException("Commerce setup busy; refresh shortly.");
    }

    try {
        if ($pdo->query("SELECT COUNT(*) FROM agrea_setup WHERE name='commerce_v1'")->fetchColumn()) {
            return;
        }

        $file = __DIR__ . "/../database/migrations/2026_12_07_commerce.sql";
        $sql = file_get_contents($file);
        if ($sql === false) {
            throw new RuntimeException("Could not read the commerce migration.");
        }
        $sql = preg_replace('/^--.*$/m', '', $sql);
        foreach (explode(";", $sql) as $statement) {
            if (trim($statement) !== "") {
                $pdo->exec($statement);
            }
        }
        $pdo->exec("INSERT INTO agrea_setup (name) VALUES ('commerce_v1')");
    } finally {
        $pdo->query("SELECT RELEASE_LOCK('agrea_commerce_v1')");
    }
}
