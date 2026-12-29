<?php
/**
 * Printable Plant Doctor report (Export PDF -> browser print / Save as PDF).
 * Opened from the chat and the scan page as index.php?action=plantScanPrint&id=N.
 */
$format = static function (string $text): string {
    $safe = htmlspecialchars($text, ENT_QUOTES, "UTF-8");
    $safe = preg_replace('/\*\*(.+?)\*\*/s', '<strong>$1</strong>', $safe);
    $safe = preg_replace('/\*(.+?)\*/s', '<em>$1</em>', $safe);
    $safe = preg_replace('/\_(.+?)\_/s', '<em>$1</em>', $safe);
    return nl2br($safe);
};
$severityLabels = ["low" => "Low", "medium" => "Medium", "high" => "High"];
$severity = (string)($scan["severity"] ?? "");
$confidence = (int)round((float)($scan["confidence"] ?? 0));
if ($confidence > 0 && $confidence <= 1) {
    $confidence = $confidence * 100;
}
$dated = static function (string $value): string {
    $ts = strtotime($value);
    return $ts ? date("d M Y", $ts) : $value;
};
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Plant Doctor report - <?= htmlspecialchars($scan["disease"] ?: "Diagnosis", ENT_QUOTES, "UTF-8") ?> - AGREA</title>
    <style>
        @page { size: A4; margin: 15mm 14mm; }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            padding: 28px 24px 48px;
            background: #F6F8F5;
            color: #1F2A22;
            font-family: "Plus Jakarta Sans", "Segoe UI", system-ui, -apple-system, sans-serif;
            font-size: 12.5px;
            line-height: 1.55;
        }
        .page { max-width: 820px; margin: 0 auto; background: #fff; border: 1px solid #E4EAE2; border-radius: 14px; padding: 30px 32px; }
        .bar { display: flex; align-items: center; justify-content: space-between; gap: 16px; margin-bottom: 22px; }
        .brand { display: flex; align-items: center; gap: 10px; font-weight: 800; letter-spacing: .04em; color: #1F4531; }
        .brand img { width: 34px; height: 34px; border-radius: 10px; }
        .brand small { display: block; font-size: 9.5px; letter-spacing: .18em; color: #7C8B80; font-weight: 700; }
        h1 { margin: 0 0 4px; font-size: 24px; letter-spacing: -.02em; color: #1F4531; }
        .meta { color: #6E7F73; font-size: 11.5px; }
        .card { border: 1px solid #E4EAE2; border-radius: 12px; padding: 16px 18px; margin-top: 14px; break-inside: avoid; }
        .grid { display: grid; grid-template-columns: 150px 1fr; gap: 14px; align-items: start; }
        .photo { width: 100%; border-radius: 10px; border: 1px solid #E4EAE2; display: block; }
        .kicker { margin: 0 0 4px; font-size: 9.5px; letter-spacing: .16em; text-transform: uppercase; color: #7C8B80; font-weight: 800; }
        .disease { margin: 0 0 6px; font-size: 20px; color: #1F4531; }
        .chips { display: flex; flex-wrap: wrap; gap: 8px; margin: 8px 0 0; }
        .chip { display: inline-block; padding: 3px 10px; border-radius: 999px; font-size: 10px; font-weight: 800; background: #EEF4EC; color: #2C5C3B; }
        .chip.high { background: #FBE7E3; color: #9B2C1B; }
        .chip.medium { background: #FCF3DC; color: #8A6512; }
        .chip.low { background: #E8F4E8; color: #2C5C3B; }
        h2 { margin: 0 0 8px; font-size: 13px; letter-spacing: .1em; text-transform: uppercase; color: #2C5C3B; }
        p { margin: 0 0 8px; }
        ol, ul { margin: 4px 0 0; padding-left: 20px; }
        li { margin-bottom: 6px; }
        .step { margin-bottom: 8px; }
        .step b { color: #1F4531; }
        .reminder { display: flex; gap: 12px; align-items: baseline; margin-bottom: 6px; }
        .reminder time { flex: none; width: 86px; font-size: 10.5px; font-weight: 800; color: #6E7F73; }
        .reminder.done { opacity: .55; }
        .msg { margin-bottom: 10px; break-inside: avoid; }
        .msg .who { font-size: 9.5px; letter-spacing: .1em; text-transform: uppercase; font-weight: 800; color: #7C8B80; }
        .msg.user .who { color: #2C5C3B; }
        .msg .body { margin-top: 2px; }
        .toolbar { max-width: 820px; margin: 0 auto 16px; display: flex; gap: 10px; justify-content: flex-end; }
        .btn { border: 0; border-radius: 999px; padding: 10px 16px; font: inherit; font-size: 12.5px; font-weight: 800; cursor: pointer; text-decoration: none; display: inline-block; transition: background .18s ease, transform .18s ease; }
        .btn.dark { background: #2f7a45; color: #fff; }
        .btn.dark:hover { background: #276639; transform: translateY(-1px); }
        .btn.light { background: #fff; color: #1d1d1f; border: 1px solid #e5e5ea; }
        .btn.light:hover { background: #f5f5f7; }
        .btn:focus-visible { outline: 2px solid rgba(47, 122, 69, .7); outline-offset: 3px; }
        .foot { margin-top: 18px; padding-top: 10px; border-top: 1px solid #EDF1EC; font-size: 10.5px; color: #7C8B80; }
        @media print {
            body { background: #fff; padding: 0; }
            .toolbar { display: none !important; }
            .page { border: 0; border-radius: 0; padding: 0; max-width: none; }
        }
        @media (max-width: 620px) {
            .grid { grid-template-columns: 1fr; }
            .photo { max-width: 220px; }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <a class="btn light" href="index.php?action=plantDoctor&amp;id=<?= (int)$scan["scan_id"] ?>">Back to the chat</a>
        <button class="btn dark" type="button" onclick="window.print()">Download PDF</button>
    </div>

    <div class="page">
        <div class="bar">
            <div class="brand">
                <img src="assets/images/logo/AGREA.png" alt="AGREA">
                <span>AGREA<small>PLANT DOCTOR REPORT</small></span>
            </div>
            <div class="meta">
                Report #<?= (int)$scan["scan_id"] ?><br>
                Generated <?= date("d M Y H:i") ?>
            </div>
        </div>

        <h1><?= htmlspecialchars($scan["disease"] ?: "Analysis in progress", ENT_QUOTES, "UTF-8") ?></h1>
        <p class="meta">
            <?= htmlspecialchars($scan["crop"] ?: "Crop not specified", ENT_QUOTES, "UTF-8") ?>
            &middot; photo sent <?= htmlspecialchars($dated((string)$scan["created_at"]), ENT_QUOTES, "UTF-8") ?>
            <?php if ($scan["status"] === "done"): ?>
                &middot; analysed <?= htmlspecialchars($dated((string)($scan["analyzed_at"] ?? $scan["created_at"])), ENT_QUOTES, "UTF-8") ?>
                <?php if ($scan["provider"]): ?>
                    &middot; engine: <?= htmlspecialchars($scan["provider"], ENT_QUOTES, "UTF-8") ?>
                <?php endif; ?>
            <?php endif; ?>
        </p>

        <div class="card grid">
            <?php if (!empty($scan["image_path"]) && is_file(__DIR__ . "/../../" . $scan["image_path"])): ?>
                <img class="photo" src="<?= htmlspecialchars($scan["image_path"], ENT_QUOTES, "UTF-8") ?>" alt="Photo of the plant">
            <?php endif; ?>
            <div>
                <p class="kicker">Diagnosis</p>
                <h2 style="text-transform:none;letter-spacing:0;font-size:19px;margin-bottom:6px;color:#1F4531"><?= htmlspecialchars($scan["disease"] ?: "-", ENT_QUOTES, "UTF-8") ?></h2>
                <div class="chips">
                    <?php if (isset($severityLabels[$severity])): ?>
                        <span class="chip <?= htmlspecialchars($severity, ENT_QUOTES, "UTF-8") ?>">Severity: <?= htmlspecialchars($severityLabels[$severity], ENT_QUOTES, "UTF-8") ?></span>
                    <?php endif; ?>
                    <?php if ($confidence > 0): ?>
                        <span class="chip">Confidence: <?= $confidence ?>%</span>
                    <?php endif; ?>
                    <span class="chip">Crop: <?= htmlspecialchars($scan["crop"] ?: "-", ENT_QUOTES, "UTF-8") ?></span>
                </div>
                <?php if (!empty($scan["summary"])): ?>
                    <p style="margin-top:10px"><?= htmlspecialchars($scan["summary"], ENT_QUOTES, "UTF-8") ?></p>
                <?php endif; ?>
            </div>
        </div>

        <?php if (!empty($scan["treatment"])): ?>
            <div class="card">
                <h2>What to do now</h2>
                <p><?= htmlspecialchars($scan["treatment"], ENT_QUOTES, "UTF-8") ?></p>
            </div>
        <?php endif; ?>

        <?php if (!empty($scan["prevention"])): ?>
            <div class="card">
                <h2>Prevention</h2>
                <p><?= htmlspecialchars($scan["prevention"], ENT_QUOTES, "UTF-8") ?></p>
            </div>
        <?php endif; ?>

        <?php if (!empty($reminders)): ?>
            <div class="card">
                <h2>Treatment schedule</h2>
                <?php foreach ($reminders as $reminder): ?>
                    <div class="reminder<?= $reminder["sent_at"] ? " done" : "" ?>">
                        <time><?= htmlspecialchars($dated((string)$reminder["due_at"]), ENT_QUOTES, "UTF-8") ?></time>
                        <span><b><?= htmlspecialchars($reminder["title"], ENT_QUOTES, "UTF-8") ?></b> — <?= htmlspecialchars($reminder["body"], ENT_QUOTES, "UTF-8") ?><?= $reminder["sent_at"] ? " (done)" : "" ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($messages)): ?>
            <div class="card">
                <h2>Conversation</h2>
                <?php foreach ($messages as $message): ?>
                    <?php $fromUser = $message["role"] === "user"; ?>
                    <div class="msg <?= $fromUser ? "user" : "ai" ?>">
                        <div class="who"><?= $fromUser ? "You" : "AGREA" ?></div>
                        <div class="body"><?= $format((string)$message["content"]) ?></div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <p class="foot">
            AGREA Plant Doctor &middot; 7HOME PHONE &middot; this report is a decision aid, not a laboratory diagnosis.
            For a spreading or high-severity problem, confirm with a local agricultural adviser before applying a product.
        </p>
    </div>
</body>
</html>
