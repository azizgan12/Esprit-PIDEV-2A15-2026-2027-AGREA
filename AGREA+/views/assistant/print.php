<?php
/**
 * Printable AGREA Assistant conversation (Export PDF -> browser print / Save as PDF).
 * Opened from the chat as index.php?action=assistantPrint&c=N.
 */
$format = static function (string $text): string {
    $safe = htmlspecialchars($text, ENT_QUOTES, "UTF-8");
    $safe = preg_replace('/\*\*(.+?)\*\*/s', '<strong>$1</strong>', $safe);
    $safe = preg_replace('/\*(.+?)\*/s', '<em>$1</em>', $safe);
    $safe = preg_replace('/\_(.+?)\_/s', '<em>$1</em>', $safe);
    return nl2br($safe);
};
$dateOf = static function (string $value): string {
    $ts = strtotime($value);
    return $ts ? date("d M Y H:i", $ts) : $value;
};
$title = trim((string)($conversation["title"] ?? "")) !== "" ? (string)$conversation["title"] : "Untitled conversation";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Assistant conversation - <?= htmlspecialchars($title, ENT_QUOTES, "UTF-8") ?> - AGREA</title>
    <style>
        @page { size: A4; margin: 15mm 14mm; }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            padding: 28px 24px 48px;
            background: #f6f8f5;
            color: #1f2a22;
            font-family: "Plus Jakarta Sans", "Segoe UI", system-ui, -apple-system, sans-serif;
            font-size: 12.5px;
            line-height: 1.55;
        }
        .page { max-width: 820px; margin: 0 auto; background: #fff; border: 1px solid #e4eae2; border-radius: 14px; padding: 30px 32px; }
        .bar { display: flex; align-items: center; justify-content: space-between; gap: 16px; margin-bottom: 20px; }
        .brand { display: flex; align-items: center; gap: 10px; font-weight: 800; letter-spacing: .04em; color: #1f4531; }
        .brand img { width: 34px; height: 34px; border-radius: 10px; }
        .brand small { display: block; font-size: 9.5px; letter-spacing: .18em; color: #7c8b80; font-weight: 700; }
        h1 { margin: 0 0 4px; font-size: 22px; letter-spacing: -.02em; color: #1f4531; }
        .meta { color: #6e7f73; font-size: 11.5px; }
        .card { border: 1px solid #e4eae2; border-radius: 12px; padding: 16px 18px; margin-top: 14px; }
        .msg { margin-bottom: 14px; break-inside: avoid; }
        .msg:last-child { margin-bottom: 0; }
        .msg .who { font-size: 9.5px; letter-spacing: .1em; text-transform: uppercase; font-weight: 800; color: #7c8b80; }
        .msg.user .who { color: #2c5c3b; }
        .msg .body { margin-top: 2px; }
        .msg img { max-width: 220px; max-height: 200px; border-radius: 10px; border: 1px solid #e4eae2; display: block; margin: 6px 0; }
        .toolbar { max-width: 820px; margin: 0 auto 16px; display: flex; gap: 10px; justify-content: flex-end; }
        .btn { border: 0; border-radius: 999px; padding: 10px 16px; font: inherit; font-size: 12.5px; font-weight: 800; cursor: pointer; text-decoration: none; display: inline-block; transition: background .18s ease, transform .18s ease; }
        .btn.dark { background: #2f7a45; color: #fff; }
        .btn.dark:hover { background: #276639; transform: translateY(-1px); }
        .btn.light { background: #fff; color: #1d1d1f; border: 1px solid #e5e5ea; }
        .btn.light:hover { background: #f5f5f7; }
        .btn:focus-visible { outline: 2px solid rgba(47, 122, 69, .7); outline-offset: 3px; }
        .foot { margin-top: 18px; padding-top: 10px; border-top: 1px solid #edf1ec; font-size: 10.5px; color: #7c8b80; }
        @media print {
            body { background: #fff; padding: 0; }
            .page { border: 0; border-radius: 0; padding: 0; max-width: none; }
            .toolbar { display: none; }
        }
    </style>
</head>
<body>
<div class="toolbar">
    <a class="btn light" href="index.php?action=chatbot&amp;c=<?= (int)$conversation["conversation_id"] ?>">← Back to the assistant</a>
    <button class="btn dark" type="button" onclick="window.print()">Print / Save as PDF</button>
</div>
<div class="page">
    <div class="bar">
        <div class="brand">
            <img src="assets/images/logo/AGREA.png" alt="AGREA">
            <span>AGREA<small>ASSISTANT CONVERSATION</small></span>
        </div>
        <div class="meta">
            Conversation #<?= (int)$conversation["conversation_id"] ?><br>
            Exported <?= date("d M Y H:i") ?>
        </div>
    </div>

    <h1><?= htmlspecialchars($title, ENT_QUOTES, "UTF-8") ?></h1>
    <p class="meta">
        <?= count($messages) ?> message<?= count($messages) === 1 ? "" : "s" ?>
        &middot; started <?= htmlspecialchars($dateOf((string)$conversation["created_at"]), ENT_QUOTES, "UTF-8") ?>
    </p>

    <div class="card">
        <?php foreach ($messages as $message): ?>
            <?php $fromUser = $message["role"] === "user"; ?>
            <div class="msg <?= $fromUser ? "user" : "ai" ?>">
                <div class="who">
                    <?= $fromUser ? "You" : "AGREA" ?>
                    &middot; <?= htmlspecialchars($dateOf((string)$message["created_at"]), ENT_QUOTES, "UTF-8") ?>
                </div>
                <div class="body">
                    <?php if (!empty($message["image_path"])): ?>
                        <img src="<?= htmlspecialchars($message["image_path"], ENT_QUOTES, "UTF-8") ?>" alt="Photo sent with the question">
                    <?php endif; ?>
                    <?= $format((string)$message["content"]) ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <p class="foot">
        AGREA Assistant &middot; this conversation is a decision aid, not a laboratory diagnosis.
        For a spreading or high-severity problem, confirm with a local agricultural adviser before applying a product.
    </p>
</div>
</body>
</html>
