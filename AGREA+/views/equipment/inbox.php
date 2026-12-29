<?php
$e = static function ($value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
};
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Messages - Equipment - AGREA</title>
    <link rel="icon" href="assets/images/logo/AGREA.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css?v=<?= filemtime(__DIR__ . "/../../assets/css/style.css") ?>">
    <link rel="stylesheet" href="assets/css/apple.css?v=<?= filemtime(__DIR__ . "/../../assets/css/apple.css") ?>">
</head>
<body class="agr-botanical">
<?php require __DIR__ . "/../shared/sidebar.php"; ?>
<main class="admin-container">
    <div class="dashboard-heading eq-heading">
        <div>
            <span class="home-eyebrow">EQUIPMENT</span>
            <h2>Messages</h2>
            <p>Conversations about equipment — ask the owner a question or answer an interested member.</p>
        </div>
        <div class="farm-actions">
            <a class="primary-action" href="index.php?action=equipment">Browse equipment</a>
        </div>
    </div>

    <?php if (!$threads): ?>
        <div class="empty-state">
            <h3>No conversations yet</h3>
            <p>Open an equipment page and press “Message the owner” to start a conversation.</p>
            <a class="primary-action" href="index.php?action=equipment">Open the catalogue</a>
        </div>
    <?php else: ?>
        <ul class="eq-inbox">
            <?php foreach ($threads as $thread): ?>
                <li class="<?= $thread["unread"] > 0 ? "is-unread" : "" ?>">
                    <a href="index.php?action=equipmentMessage&amp;id=<?= (int)$thread["equipment_id"] ?>&amp;with=<?= (int)$thread["other_id"] ?>">
                        <span class="eq-inbox-avatar" aria-hidden="true"><?= $e(strtoupper(mb_substr($thread["other_name"], 0, 1))) ?></span>
                        <span class="eq-inbox-body">
                            <strong><?= $e($thread["other_name"]) ?> · <?= $e($thread["equipment_name"]) ?></strong>
                            <span><?= $e(mb_strimwidth($thread["last_message"], 0, 100, "…")) ?></span>
                            <small><?= $e($thread["last_at"]) ?></small>
                        </span>
                        <?php if ($thread["unread"] > 0): ?>
                            <span class="eq-inbox-count"><?= (int)$thread["unread"] ?></span>
                        <?php endif; ?>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</main>
<script src="assets/js/app.js?v=<?= filemtime(__DIR__ . "/../../assets/js/app.js") ?>" defer></script>
</body>
</html>
