<?php
$e = static function ($value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
};
$equipmentId = (int)$item["equipment_id"];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $e($item["name"]) ?> - Messages - AGREA</title>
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
    <p class="rd-back"><a href="index.php?action=equipment">← Equipment catalogue</a></p>

    <div class="dashboard-heading eq-heading">
        <div>
            <span class="home-eyebrow">EQUIPMENT MESSAGES</span>
            <h2><?= $e($item["name"]) ?></h2>
            <p>
                <?php if ($other): ?>
                    Conversation with <strong><?= $e($other["name"]) ?></strong> (<?= $e(ucfirst((string)$other["role"])) ?>)
                <?php endif; ?>
                · <a href="index.php?action=equipmentItem&amp;id=<?= $equipmentId ?>">View equipment</a>
            </p>
        </div>
        <div class="farm-actions">
            <a class="pd-btn-ghost" href="index.php?action=equipmentInbox">Inbox<?= $threadsCount > 0 ? " (" . (int)$threadsCount . ")" : "" ?></a>
        </div>
    </div>

    <?php if (!$other): ?>
        <div class="empty-state">
            <h3>Choose a conversation</h3>
            <p>You have not started a conversation about this item yet.</p>
            <?php if ((int)$item["user_id"] !== (int)$_SESSION["user_id"]): ?>
                <a class="primary-action" href="index.php?action=equipmentMessage&amp;id=<?= $equipmentId ?>&amp;with=<?= (int)$item["user_id"] ?>">Message the owner</a>
            <?php else: ?>
                <p>Messages from interested members will appear here.</p>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <section class="eq-chat">
            <div class="eq-chat-thread" id="eq-chat-thread">
                <?php if (!$messages): ?>
                    <p class="form-hint">No message yet — say hello.</p>
                <?php endif; ?>
                <?php foreach ($messages as $message): ?>
                    <?php $mine = (int)$message["sender_id"] === (int)$_SESSION["user_id"]; ?>
                    <div class="eq-chat-msg<?= $mine ? " is-mine" : "" ?>">
                        <div class="eq-chat-bubble"><?= nl2br($e($message["content"])) ?></div>
                        <small><?= $e($message["created_at"]) ?></small>
                    </div>
                <?php endforeach; ?>
            </div>
            <form class="eq-chat-form" method="post" action="index.php?action=equipmentMessageSend" novalidate>
                <?= csrf_field() ?>
                <input type="hidden" name="equipment_id" value="<?= $equipmentId ?>">
                <input type="hidden" name="with" value="<?= (int)$with ?>">
                <input type="text" name="content" maxlength="2000" placeholder="Write a message…" aria-label="Write a message" required>
                <button class="primary-action" type="submit">Send</button>
            </form>
        </section>
    <?php endif; ?>
</main>
<script src="assets/js/app.js?v=<?= filemtime(__DIR__ . "/../../assets/js/app.js") ?>" defer></script>
</body>
</html>
