<?php
$severity = (string)($scan["severity"] ?? "");
$severityLabels = ["low" => "Low severity", "medium" => "Medium severity", "high" => "High severity"];
$splitSteps = static function (?string $text): array {
    $parts = array_map("trim", explode(";", (string)$text));
    return array_values(array_filter($parts, static fn($part) => $part !== ""));
};
$treatment = $splitSteps($scan["treatment"] ?? "");
$prevention = $splitSteps($scan["prevention"] ?? "");
$isDone = $scan["status"] === "done";
$chipClass = $isDone
    ? "pd-chip-" . (in_array($severity, ["low", "medium", "high"], true) ? $severity : "low")
    : "pd-chip-" . $scan["status"];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars((string)($scan["crop"] !== "" ? $scan["crop"] : "Scan"), ENT_QUOTES, "UTF-8") ?> - Plant Doctor - AGREA</title>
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
    <p><a href="index.php?action=plantDoctor">← All scans</a></p>

    <?php if (!empty($flash)): ?>
        <div class="<?= $flash["type"] === "error" ? "error" : "success" ?>" role="status">
            <?= htmlspecialchars($flash["text"], ENT_QUOTES, "UTF-8") ?>
        </div>
    <?php endif; ?>

    <div class="pd-detail">
        <figure class="pd-detail-media">
            <img src="<?= htmlspecialchars($scan["image_path"], ENT_QUOTES, "UTF-8") ?>" alt="Photo analysed by Plant Doctor">
            <figcaption>
                <strong><?= htmlspecialchars($scan["crop"] !== "" ? $scan["crop"] : "Unnamed crop", ENT_QUOTES, "UTF-8") ?></strong>
                <span><?= htmlspecialchars(date("d M Y · H:i", strtotime($scan["created_at"])), ENT_QUOTES, "UTF-8") ?></span>
                <?php if (trim((string)$scan["notes"]) !== ""): ?>
                    <p><?= htmlspecialchars((string)$scan["notes"], ENT_QUOTES, "UTF-8") ?></p>
                <?php endif; ?>
            </figcaption>
        </figure>

        <section class="pd-diagnosis">
            <header class="pd-diagnosis-head">
                <span class="home-eyebrow">AI DIAGNOSIS</span>
                <h2><?= $isDone ? htmlspecialchars((string)$scan["disease"], ENT_QUOTES, "UTF-8") : "Analysis status" ?></h2>
                <div class="pd-meta-row">
                    <span class="pd-chip <?= $chipClass ?>">
                        <?= $isDone ? htmlspecialchars($severityLabels[$severity] ?? "Low severity", ENT_QUOTES, "UTF-8") : ucfirst((string)$scan["status"]) ?>
                    </span>
                    <?php if ($isDone && $scan["provider"]): ?>
                        <span class="pd-provider">
                            <?= $scan["provider"] === "demo" ? "Demo analysis · no AI key" : "Analysed by " . htmlspecialchars(ucfirst((string)$scan["provider"]), ENT_QUOTES, "UTF-8") ?>
                        </span>
                    <?php endif; ?>
                </div>
                <?php if ($isDone && !empty($scan["analyzed_at"])): ?>
                    <p class="pd-analysed">Last analysis <?= htmlspecialchars(date("d M Y · H:i", strtotime($scan["analyzed_at"])), ENT_QUOTES, "UTF-8") ?></p>
                <?php endif; ?>
            </header>

            <?php if ($isDone): ?>
                <div class="pd-confidence">
                    <div class="pd-confidence-head">
                        <span>Confidence</span>
                        <strong><?= (int)$scan["confidence"] ?>%</strong>
                    </div>
                    <div class="pd-confidence-track"><span style="width: <?= (int)$scan["confidence"] ?>%"></span></div>
                </div>

                <p class="pd-summary"><?= htmlspecialchars((string)$scan["summary"], ENT_QUOTES, "UTF-8") ?></p>

                <?php if ($treatment): ?>
                    <div class="pd-block">
                        <h3>What to do now</h3>
                        <ul>
                            <?php foreach ($treatment as $step): ?>
                                <li><?= htmlspecialchars($step, ENT_QUOTES, "UTF-8") ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <?php if ($prevention): ?>
                    <div class="pd-block pd-block-mint">
                        <h3>Keep it from coming back</h3>
                        <ul>
                            <?php foreach ($prevention as $step): ?>
                                <li><?= htmlspecialchars($step, ENT_QUOTES, "UTF-8") ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <p class="form-hint">
                    A single photo cannot replace a field visit. Confirm with a local agronomist before treating a whole plot,
                    and always follow the product label and local regulations.
                </p>
            <?php elseif ($scan["status"] === "error"): ?>
                <div class="error" role="alert">
                    <?= htmlspecialchars((string)($scan["error_message"] ?: "The analysis did not finish. Try again."), ENT_QUOTES, "UTF-8") ?>
                </div>
            <?php else: ?>
                <div class="pd-note" role="status">
                    <strong>Waiting for the analyser</strong>
                    <span>Run the analysis again to get a diagnosis for this photo.</span>
                </div>
            <?php endif; ?>

            <?php if ($aiDriver === "demo" && $isDone): ?>
                <p class="pd-demo-hint">
                    <strong>Demo mode</strong> — the built-in knowledge base picks its answer from the photo
                    <em>and your notes</em>. With the same photo and the same notes, <em>Analyse again</em> keeps the
                    same diagnosis; rewrite the notes to get another guess, or add a Gemini key in
                    <code>config/ai.local.php</code> for a real analysis.
                </p>
            <?php endif; ?>

            <div class="pd-actions">
                <form class="inline-form" method="post" action="index.php?action=plantScanAnalyze&amp;id=<?= (int)$scan["scan_id"] ?>" novalidate>
                    <?= csrf_field() ?>
                    <button class="primary-action" type="submit" data-analysing="Analysing…">Analyse again</button>
                </form>
                <a href="index.php?action=plantScanSave&amp;id=<?= (int)$scan["scan_id"] ?>">Edit photo and notes</a>
                <form class="inline-form" method="post" action="index.php?action=plantScanDelete&amp;id=<?= (int)$scan["scan_id"] ?>"
                      onsubmit="return confirm('Delete this scan and its photo?')" novalidate>
                    <?= csrf_field() ?>
                    <button class="text-danger" type="submit">Delete</button>
                </form>
            </div>

            <?php if (!empty($reminders)): ?>
                <div class="pd-sched pd-sched-detail">
                    <div class="pd-sched-head">
                        <strong>Treatment schedule</strong>
                        <a href="index.php?action=plantScanPrint&amp;id=<?= (int)$scan["scan_id"] ?>" target="_blank" rel="noopener">Export PDF</a>
                    </div>
                    <ul class="pd-sched-list">
                        <?php foreach ($reminders as $reminder): ?>
                            <li class="<?= $reminder["sent_at"] ? "is-done" : "" ?>">
                                <time datetime="<?= htmlspecialchars($reminder["due_at"], ENT_QUOTES, "UTF-8") ?>"><?= htmlspecialchars(date("d M Y", strtotime($reminder["due_at"])), ENT_QUOTES, "UTF-8") ?></time>
                                <span><strong><?= htmlspecialchars($reminder["title"], ENT_QUOTES, "UTF-8") ?></strong> — <?= htmlspecialchars($reminder["body"], ENT_QUOTES, "UTF-8") ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>
        </section>
    </div>
</main>
<script src="assets/js/validate.js?v=<?= filemtime(__DIR__ . "/../../assets/js/validate.js") ?>" defer></script>
<script src="assets/js/app.js?v=<?= filemtime(__DIR__ . "/../../assets/js/app.js") ?>" defer></script>
</body>
</html>
