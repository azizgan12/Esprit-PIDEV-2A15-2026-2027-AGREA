<?php
// Idempotent upgrade for existing XAMPP databases; no user data is dropped.
function agrea_upgrade(PDO $pdo): void {
    static $done = false;
    if ($done) return;
    $pdo->exec('CREATE TABLE IF NOT EXISTS agrea_setup (name VARCHAR(80) PRIMARY KEY) ENGINE=InnoDB');
    agrea_upgrade_authentication($pdo);
    agrea_upgrade_admin_features($pdo);
    agrea_upgrade_modules($pdo);
    agrea_upgrade_plant_chat($pdo);
    agrea_upgrade_billing($pdo);
    require_once __DIR__ . '/commerce.php';
    agrea_upgrade_commerce($pdo);
    agrea_upgrade_activity_tracking($pdo);
    agrea_upgrade_plant_reminders($pdo);
    if ($pdo->query("SELECT COUNT(*) FROM agrea_setup WHERE name='community_v3'")->fetchColumn()) { $done=true; return; }
    $lock = $pdo->query("SELECT GET_LOCK('agrea_community_v3', 10)")->fetchColumn();
    if (!$lock) throw new RuntimeException('Database setup busy; refresh shortly.');
    try {
        if ($pdo->query("SELECT COUNT(*) FROM agrea_setup WHERE name='community_v3'")->fetchColumn()) { $done=true; return; }
        $pdo->exec("ALTER TABLE users MODIFY COLUMN role VARCHAR(20) NOT NULL DEFAULT 'farmer'");
        foreach (['2026_11_23_create_trees_table.sql','2026_11_24_create_community_tables.sql'] as $file) {
            $sql = file_get_contents(__DIR__.'/../database/migrations/'.$file);
            $sql = preg_replace('/^--.*$/m','',$sql);
            foreach (explode(';',$sql) as $statement) if (trim($statement)!=='') $pdo->exec($statement);
        }
        $columns = ['users'=>['address'=>'VARCHAR(255) NULL','cin'=>'CHAR(8) NULL'], 'posts'=>['video_mime'=>'VARCHAR(32) NULL','video_data'=>'MEDIUMBLOB NULL','pinned'=>'TINYINT(1) NOT NULL DEFAULT 0']];
        $check=$pdo->prepare('SELECT COUNT(*) FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name=? AND column_name=?');
        foreach ($columns as $table=>$fields) foreach ($fields as $column=>$definition) {
            $check->execute([$table,$column]); if (!$check->fetchColumn()) $pdo->exec("ALTER TABLE `$table` ADD COLUMN `$column` $definition");
        }
        require_once __DIR__.'/demo.php';
        $pdo->beginTransaction();
        try { agrea_seed($pdo); $pdo->exec("INSERT INTO agrea_setup VALUES ('community_v3')"); $pdo->commit(); }
        catch (Throwable $e) { $pdo->rollBack(); throw $e; }
        $done=true;
    } finally { $pdo->query("SELECT RELEASE_LOCK('agrea_community_v3')"); }
}

function agrea_upgrade_admin_features(PDO $pdo): void {
    $lock = $pdo->query("SELECT GET_LOCK('agrea_admin_features_v1', 10)")->fetchColumn();
    if (!$lock) throw new RuntimeException('Admin feature setup busy; refresh shortly.');
    try {
        if ($pdo->query("SELECT COUNT(*) FROM agrea_setup WHERE name='admin_features_v1'")->fetchColumn()) return;

        $sql = file_get_contents(__DIR__ . '/../database/migrations/2026_12_07_admin_features.sql');
        if ($sql === false) throw new RuntimeException('Could not read the admin features migration.');
        $sql = preg_replace('/^--.*$/m', '', $sql);
        foreach (explode(';', $sql) as $statement) {
            if (trim($statement) !== '') $pdo->exec($statement);
        }

        $pdo->exec("INSERT INTO agrea_setup VALUES ('admin_features_v1')");
    } finally {
        $pdo->query("SELECT RELEASE_LOCK('agrea_admin_features_v1')");
    }
}

function agrea_upgrade_authentication(PDO $pdo): void {
    $lock = $pdo->query("SELECT GET_LOCK('agrea_auth_v1', 10)")->fetchColumn();
    if (!$lock) throw new RuntimeException('Authentication setup busy; refresh shortly.');
    try {
        $check = $pdo->prepare('SELECT COUNT(*) FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name=? AND column_name=?');
        foreach ([
            'email_verified' => 'TINYINT(1) NOT NULL DEFAULT 1',
            'phone_verified' => 'TINYINT(1) NOT NULL DEFAULT 1',
            'two_factor_enabled' => 'TINYINT(1) NOT NULL DEFAULT 0',
        ] as $column => $definition) {
            $check->execute(['users', $column]);
            if (!$check->fetchColumn()) $pdo->exec("ALTER TABLE users ADD COLUMN `$column` $definition");
        }
        $pdo->exec("CREATE TABLE IF NOT EXISTS auth_tokens (
            token_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            user_id INT NOT NULL,
            purpose VARCHAR(32) NOT NULL,
            token_hash VARCHAR(255) NOT NULL,
            expires_at DATETIME NOT NULL,
            attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (token_id),
            UNIQUE KEY uq_auth_tokens_hash (token_hash),
            KEY idx_auth_tokens_user_purpose (user_id, purpose),
            CONSTRAINT fk_auth_tokens_user FOREIGN KEY (user_id) REFERENCES users (user_id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $pdo->exec("CREATE TABLE IF NOT EXISTS login_attempts (
            attempt_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            email_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
            attempted_email VARCHAR(254) NOT NULL,
            ip_address VARCHAR(45) NOT NULL,
            attempted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (attempt_id),
            KEY idx_login_attempt_window (email_hash, ip_address, attempted_at),
            KEY idx_login_attempt_cleanup (attempted_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $hashLength = $pdo->query("
            SELECT character_maximum_length
            FROM information_schema.columns
            WHERE table_schema = DATABASE()
              AND table_name = 'auth_tokens'
              AND column_name = 'token_hash'
        ")->fetchColumn();
        if ($hashLength && (int)$hashLength < 255) {
            $pdo->exec("ALTER TABLE auth_tokens MODIFY token_hash VARCHAR(255) NOT NULL");
        }
    } finally {
        $pdo->query("SELECT RELEASE_LOCK('agrea_auth_v1')");
    }
}

// Plant Doctor and Equipment. Idempotent: guarded by a marker row, and the
// migration itself uses CREATE TABLE IF NOT EXISTS.
function agrea_upgrade_modules(PDO $pdo): void {
    $lock = $pdo->query("SELECT GET_LOCK('agrea_modules_v1', 10)")->fetchColumn();
    if (!$lock) throw new RuntimeException('Database setup busy; refresh shortly.');
    try {
        if ($pdo->query("SELECT COUNT(*) FROM agrea_setup WHERE name='modules_v1'")->fetchColumn()) return;

        $sql = file_get_contents(__DIR__.'/../database/migrations/2026_12_01_plant_scans_and_equipment.sql');
        $sql = preg_replace('/^--.*$/m', '', (string)$sql);
        foreach (explode(';', (string)$sql) as $statement) {
            if (trim($statement) !== '') $pdo->exec($statement);
        }

        $pdo->exec("INSERT INTO agrea_setup VALUES ('modules_v1')");
    } finally { $pdo->query("SELECT RELEASE_LOCK('agrea_modules_v1')"); }
}

// Plant Doctor chat log. Separate marker so an existing install only runs it once.
function agrea_upgrade_plant_chat(PDO $pdo): void {
    $lock = $pdo->query("SELECT GET_LOCK('agrea_plant_chat_v1', 10)")->fetchColumn();
    if (!$lock) throw new RuntimeException('Database setup busy; refresh shortly.');
    try {
        if ($pdo->query("SELECT COUNT(*) FROM agrea_setup WHERE name='plant_chat_v1'")->fetchColumn()) return;

        $sql = file_get_contents(__DIR__.'/../database/migrations/2026_12_02_plant_messages.sql');
        $sql = preg_replace('/^--.*$/m', '', (string)$sql);
        foreach (explode(';', (string)$sql) as $statement) {
            if (trim($statement) !== '') $pdo->exec($statement);
        }

        $pdo->exec("INSERT INTO agrea_setup VALUES ('plant_chat_v1')");
    } finally { $pdo->query("SELECT RELEASE_LOCK('agrea_plant_chat_v1')"); }
}

// Plant Doctor subscriptions: payments table plus the entitlement columns.
function agrea_upgrade_billing(PDO $pdo): void {
    $lock = $pdo->query("SELECT GET_LOCK('agrea_billing_v1', 10)")->fetchColumn();
    if (!$lock) throw new RuntimeException('Database setup busy; refresh shortly.');
    try {
        if ($pdo->query("SELECT COUNT(*) FROM agrea_setup WHERE name='billing_v1'")->fetchColumn()) return;

        $sql = file_get_contents(__DIR__.'/../database/migrations/2026_12_03_payments.sql');
        $sql = preg_replace('/^--.*$/m', '', (string)$sql);
        foreach (explode(';', (string)$sql) as $statement) {
            if (trim($statement) !== '') $pdo->exec($statement);
        }

        $check = $pdo->prepare('SELECT COUNT(*) FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name=? AND column_name=?');
        foreach ([
            'plant_subscription_until' => 'DATETIME NULL DEFAULT NULL',
            'plant_trial_scans' => 'INT NOT NULL DEFAULT 0',
        ] as $column => $definition) {
            $check->execute(['users', $column]);
            if (!$check->fetchColumn()) $pdo->exec("ALTER TABLE `users` ADD COLUMN `$column` $definition");
        }

        $pdo->exec("INSERT INTO agrea_setup VALUES ('billing_v1')");
    } finally { $pdo->query("SELECT RELEASE_LOCK('agrea_billing_v1')"); }
}

function agrea_upgrade_activity_tracking(PDO $pdo): void
{
    $lock = $pdo->query("SELECT GET_LOCK('agrea_activity_tracking_v1', 10)")->fetchColumn();
    if (!$lock) {
        throw new RuntimeException("Activity tracking setup busy; refresh shortly.");
    }

    try {
        if ($pdo->query("SELECT COUNT(*) FROM agrea_setup WHERE name='activity_tracking_v1'")->fetchColumn()) {
            return;
        }

        $file = __DIR__ . "/../database/migrations/2026_12_07_activity_tracking.sql";
        $sql = file_get_contents($file);
        if ($sql === false) {
            throw new RuntimeException("Could not read the activity tracking migration.");
        }
        $sql = preg_replace('/^--.*$/m', '', $sql);
        foreach (explode(";", $sql) as $statement) {
            if (trim($statement) !== "") {
                $pdo->exec($statement);
            }
        }
        $pdo->exec("INSERT INTO agrea_setup (name) VALUES ('activity_tracking_v1')");
    } finally {
        $pdo->query("SELECT RELEASE_LOCK('agrea_activity_tracking_v1')");
    }
}


function agrea_upgrade_plant_reminders(PDO $pdo): void {
    $lock = $pdo->query("SELECT GET_LOCK('agrea_plant_reminders_v1', 10)")->fetchColumn();
    if (!$lock) throw new RuntimeException('Database setup busy; refresh shortly.');
    try {
        if ($pdo->query("SELECT COUNT(*) FROM agrea_setup WHERE name='plant_reminders_v1'")->fetchColumn()) return;
        $sql = file_get_contents(__DIR__.'/../database/migrations/2026_12_24_plant_reminders.sql');
        $sql = preg_replace('/^--.*$/m', '', (string)$sql);
        foreach (explode(';', (string)$sql) as $statement) {
            if (trim($statement) !== '') $pdo->exec($statement);
        }
        $pdo->exec("INSERT INTO agrea_setup (name) VALUES ('plant_reminders_v1')");
    } finally {
        $pdo->query("SELECT RELEASE_LOCK('agrea_plant_reminders_v1')");
    }
}
