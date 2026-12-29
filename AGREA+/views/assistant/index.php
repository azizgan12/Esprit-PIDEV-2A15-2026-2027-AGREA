<?php
/**
 * AGREA Assistant — chat page with voice input (Web Speech) and voice replies.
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
            <a class="pd-btn-ghost" href="index.php?action=chatbotReset">Clear chat</a>
        </div>
    </header>

    <section class="bot-shell">
        <div class="bot-thread" id="bot-thread" aria-live="polite">
            <?php if (!$history): ?>
                <div class="bot-msg is-bot">
                    <span class="bot-avatar" aria-hidden="true">A</span>
                    <div class="bot-bubble">
                        Hello! I am the AGREA assistant.<br>
                        Try: “Weather in Gafsa”, “How do I filter equipment?”, “Tell me about powdery mildew”, or “How do I get my invoice?”.
                        <span class="bot-mode">AI driver: <?= htmlspecialchars((string)$aiDriver, ENT_QUOTES, "UTF-8") ?></span>
                    </div>
                </div>
            <?php else: ?>
                <?php foreach ($history as $turn): ?>
                    <?php $isUser = ($turn["role"] ?? "") === "user"; ?>
                    <div class="bot-msg <?= $isUser ? "is-user" : "is-bot" ?>">
                        <span class="bot-avatar" aria-hidden="true"><?= $isUser ? "U" : "A" ?></span>
                        <div class="bot-bubble"><?= $format((string)($turn["content"] ?? "")) ?></div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <div class="bot-suggest" aria-label="Suggestions">
            <button type="button" data-bot-suggest="Weather in Gafsa">Weather in Gafsa</button>
            <button type="button" data-bot-suggest="How do I filter the equipment catalogue?">Equipment filters</button>
            <button type="button" data-bot-suggest="Tell me about powdery mildew">Powdery mildew</button>
            <button type="button" data-bot-suggest="How do I export my order invoice?">Invoice PDF</button>
            <button type="button" data-bot-suggest="How do I turn on the notifications?">Notifications</button>
        </div>

        <form class="bot-compose" id="bot-form" method="post" action="index.php?action=chatbotSend" novalidate>
            <?= csrf_field() ?>
            <button class="bot-mic" type="button" id="bot-mic" aria-label="Talk to the assistant" title="Talk to the assistant">🎤</button>
            <input class="bot-input" id="bot-input" name="message" type="text" autocomplete="off" maxlength="1000"
                   placeholder="Type your question, or press the microphone…">
            <button class="bot-send" type="submit">Send</button>
        </form>
        <p class="bot-hint" id="bot-hint">Voice input works in Chrome, Edge and Safari (microphone permission required).</p>
    </section>
</main>
<script src="assets/js/assistant.js?v=<?= filemtime(__DIR__ . "/../../assets/js/assistant.js") ?>" defer></script>
</body>
</html>
