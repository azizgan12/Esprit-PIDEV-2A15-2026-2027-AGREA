<?php
/**
 * AGREA Assistant — multi-conversation chat with voice, feedback and actions.
 */
$format = static function (string $text): string {
    $safe = htmlspecialchars($text, ENT_QUOTES, "UTF-8");
    $safe = preg_replace('/\*\*(.+?)\*\*/s', '<strong>$1</strong>', $safe);
    $safe = preg_replace('/\*(.+?)\*/s', '<em>$1</em>', $safe);
    $lines = preg_split('/\R/', $safe);
    $html = "";
    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === "") {
            $html .= "<br>";
        } elseif (preg_match('/^•\s*(.+)$/u', $line, $m)) {
            $html .= "<span class=\"bot-li\">• " . $m[1] . "</span><br>";
        } else {
            $html .= $line . "<br>";
        }
    }
    return $html;
};
$e = static function ($value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
};
$activeId = $active ? (int)$active["conversation_id"] : 0;
$suggestions = ["Weather in Gafsa", "How do I filter the equipment?", "Tell me about powdery mildew", "How do I get my invoice?", "How do the notifications work?"];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Assistant - AGREA</title>
    <link rel="icon" href="assets/images/logo/AGREA.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css?v=<?= filemtime(__DIR__ . "/../../assets/css/style.css") ?>">
    <link rel="stylesheet" href="assets/css/apple.css?v=<?= filemtime(__DIR__ . "/../../assets/css/apple.css") ?>">
</head>
<body class="agr-botanical">
<?php require __DIR__ . "/../shared/sidebar.php"; ?>
<main class="admin-container bot-app">

    <header class="pd-app-head">
        <div>
            <p class="pd-app-eyebrow">Assistant</p>
            <h1 class="pd-app-title">Ask me anything.</h1>
            <p class="pd-app-sub">A small assistant that reads the live weather, the plant library and the pages of the app. Press the microphone to talk, and let it read the answers out loud.</p>
        </div>
        <div class="pd-app-actions">
            <button class="pd-btn-ghost" type="button" id="bot-voice-toggle" aria-pressed="false">Voice replies: off</button>
            <a class="pd-btn-ghost" href="index.php?action=chatbot&amp;new=1">+ New chat</a>
        </div>
    </header>

    <div class="bot-layout">
        <aside class="bot-side" aria-label="Conversations">
            <div class="bot-side-head">
                <strong>Conversations</strong>
                <span><?= count($conversations) ?></span>
            </div>
            <?php if (!$conversations): ?>
                <p class="form-hint">No conversation yet.</p>
            <?php else: ?>
                <ul class="bot-conv-list">
                    <?php foreach ($conversations as $conversation): ?>
                        <li class="<?= $activeId === (int)$conversation["conversation_id"] ? "is-active" : "" ?>">
                            <a class="bot-conv-open" href="index.php?action=chatbot&amp;c=<?= (int)$conversation["conversation_id"] ?>">
                                <strong><?= $e(mb_strimwidth((string)$conversation["title"], 0, 46, "…")) ?></strong>
                                <small><?= (int)$conversation["message_count"] ?> message<?= (int)$conversation["message_count"] === 1 ? "" : "s" ?></small>
                            </a>
                            <a class="bot-conv-del" href="index.php?action=chatbotReset&amp;c=<?= (int)$conversation["conversation_id"] ?>" onclick="return confirm('Delete this conversation?')" aria-label="Delete conversation">✕</a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </aside>

        <section class="bot-shell" data-conversation="<?= $activeId ?>">
            <div class="bot-thread" id="bot-thread" aria-live="polite">
                <?php if (!$messages): ?>
                    <div class="bot-msg is-bot">
                        <span class="bot-avatar" aria-hidden="true">A</span>
                        <div class="bot-bubble">
                            Hello! I am the AGREA assistant.<br>
                            Try: “Weather in Gafsa”, “How do I filter equipment?”, “Tell me about powdery mildew”, or “How do I get my invoice?”.
                            <span class="bot-mode">AI driver: <?= $e($aiDriver) ?></span>
                        </div>
                    </div>
                <?php else: ?>
                    <?php foreach ($messages as $row):
                        $isUser = ($row["role"] ?? "") === "user";
                        $actions = [];
                        if (!empty($row["actions"])) {
                            $decoded = json_decode((string)$row["actions"], true);
                            if (is_array($decoded)) {
                                $actions = $decoded;
                            }
                        }
                    ?>
                        <div class="bot-msg <?= $isUser ? "is-user" : "is-bot" ?>" data-message-id="<?= (int)$row["message_id"] ?>">
                            <span class="bot-avatar" aria-hidden="true"><?= $isUser ? "U" : "A" ?></span>
                            <div class="bot-bubble">
                                <?= $format((string)$row["content"]) ?>
                                <?php if (!$isUser && $actions): ?>
                                    <div class="bot-actions">
                                        <?php foreach ($actions as $action): ?>
                                            <a class="bot-action" href="<?= $e($action["href"] ?? "") ?>"><?= $e($action["label"] ?? "") ?></a>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                                <?php if (!$isUser): ?>
                                    <div class="bot-feedback">
                                        <button type="button" class="bot-fb<?= (int)($row["feedback"] ?? 0) === 1 ? " is-on" : "" ?>" data-assistant-feedback data-message="<?= (int)$row["message_id"] ?>" data-value="1" aria-label="Good answer">👍</button>
                                        <button type="button" class="bot-fb<?= (int)($row["feedback"] ?? 0) === -1 ? " is-on" : "" ?>" data-assistant-feedback data-message="<?= (int)$row["message_id"] ?>" data-value="-1" aria-label="Bad answer">👎</button>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <div class="bot-suggest" aria-label="Suggestions">
                <?php foreach ($suggestions as $suggestion): ?>
                    <button type="button" data-bot-suggest="<?= $e($suggestion) ?>"><?= $e($suggestion) ?></button>
                <?php endforeach; ?>
            </div>

            <form class="bot-compose" id="bot-form" method="post" action="index.php?action=chatbotSend" novalidate>
                <?= csrf_field() ?>
                <input type="hidden" name="conversation_id" value="<?= $activeId ?>" id="bot-conversation">
                <button class="bot-mic" type="button" id="bot-mic" aria-label="Talk to the assistant" title="Talk to the assistant">🎤</button>
                <input class="bot-input" id="bot-input" name="message" type="text" autocomplete="off" maxlength="1000"
                       placeholder="Type your question, or press the microphone…">
                <button class="bot-send" type="submit">Send</button>
            </form>
            <p class="bot-hint" id="bot-hint">Voice input works in Chrome, Edge and Safari (microphone permission required). The assistant answers in English, French or Arabic.</p>
        </section>
    </div>
</main>
<script src="assets/js/app.js?v=<?= filemtime(__DIR__ . "/../../assets/js/app.js") ?>" defer></script>
<script src="assets/js/assistant.js?v=<?= filemtime(__DIR__ . "/../../assets/js/assistant.js") ?>" defer></script>
</body>
</html>
