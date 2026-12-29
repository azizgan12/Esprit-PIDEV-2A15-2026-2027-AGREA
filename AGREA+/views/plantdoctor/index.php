<?php
$format = static function (string $text): string {
    $safe = htmlspecialchars($text, ENT_QUOTES, "UTF-8");
    $safe = preg_replace('/\*\*(.+?)\*\*/s', '<strong>$1</strong>', $safe);
    $safe = preg_replace('/\*(.+?)\*/s', '<em>$1</em>', $safe);
    $safe = preg_replace('/\_(.+?)\_/s', '<em>$1</em>', $safe);
    return nl2br($safe);
};
$severityLabels = ["low" => "Low", "medium" => "Medium", "high" => "High"];
$isEmpty = !$active;
$threadUrl = $active ? "index.php?action=plantChatSend&amp;id=" . (int)$active["scan_id"] : "index.php?action=plantChatSend";
$trialLeft = (int)$entitlement["trial_left"];
$trialLimit = (int)$entitlement["trial_limit"];
$initial = function_exists("mb_strtoupper")
    ? mb_strtoupper(mb_substr((string)($_SESSION["name"] ?? "U"), 0, 1))
    : strtoupper(substr((string)($_SESSION["name"] ?? "U"), 0, 1));
$suggestions = ["Is it contagious?", "Can I still harvest?", "What product should I use?"];
$activeSeverity = (string)($active["severity"] ?? "");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Plant Doctor - AGREA</title>
    <link rel="icon" href="assets/images/logo/AGREA.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css?v=<?= filemtime(__DIR__ . "/../../assets/css/style.css") ?>">
    <link rel="stylesheet" href="assets/css/apple.css?v=<?= filemtime(__DIR__ . "/../../assets/css/apple.css") ?>">
</head>
<body class="agr-botanical">
<?php require __DIR__ . "/../shared/sidebar.php"; ?>
<main class="admin-container pd-app">

    <header class="pd-app-head">
        <div>
            <p class="pd-app-eyebrow">Plant Doctor</p>
            <h1 class="pd-app-title">Ask a question, send a photo.</h1>
            <p class="pd-app-sub">AGREA reads the photo, names the most likely problem and stays in the conversation for your follow-up questions.</p>
        </div>
        <div class="pd-app-actions">
            <a class="pd-btn-ghost" href="index.php?action=plantLibrary">Disease library</a>
            <?php if ($active): ?>
                <a class="pd-btn-ghost" href="index.php?action=plantScanPrint&amp;id=<?= (int)$active["scan_id"] ?>" target="_blank" rel="noopener">Export PDF</a>
            <?php endif; ?>
            <?php if ($entitlement["subscribed"]): ?>
                <span class="pd-pill is-ok">Pro · until <?= htmlspecialchars(date("d M Y", strtotime((string)$entitlement["until"])), ENT_QUOTES, "UTF-8") ?></span>
            <?php elseif ($trialLeft > 0): ?>
                <span class="pd-pill is-warn"><?= $trialLeft ?> free analys<?= $trialLeft === 1 ? "is" : "es" ?> left</span>
                <a class="pd-btn-dark" href="index.php?action=plantPaywall">Go Pro</a>
            <?php else: ?>
                <span class="pd-pill is-over">Trial finished</span>
                <a class="pd-btn-dark" href="index.php?action=plantPaywall">Go Pro</a>
            <?php endif; ?>
        </div>
    </header>

    <?php if (!empty($dueReminders)): ?>
        <div class="pd-remind-bar" id="pd-remind-bar">
            <div class="pd-remind-copy">
                <strong>Treatment reminder<?= count($dueReminders) > 1 ? "s" : "" ?> due</strong>
                <ul class="pd-remind-list">
                    <?php foreach ($dueReminders as $reminder): ?>
                        <li>
                            <span>
                                <?= htmlspecialchars($reminder["title"], ENT_QUOTES, "UTF-8") ?>
                                <em><?= htmlspecialchars((string)$reminder["crop"], ENT_QUOTES, "UTF-8") ?> &middot; <?= htmlspecialchars((string)$reminder["disease"], ENT_QUOTES, "UTF-8") ?></em>
                                <?= htmlspecialchars($reminder["body"], ENT_QUOTES, "UTF-8") ?>
                            </span>
                            <form method="post" action="index.php?action=plantReminderDone&amp;id=<?= (int)$reminder["reminder_id"] ?>" novalidate>
                                <?= csrf_field() ?>
                                <button class="pd-remind-done" type="submit">Done</button>
                            </form>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
            <button type="button" class="pd-btn-dark" id="pd-notify-btn" data-due="<?= count($dueReminders) ?>">Enable phone notifications</button>
        </div>
    <?php endif; ?>

    <div class="pd-shell">

        <aside class="pd-rail" aria-label="Conversations">
            <div class="pd-rail-top">
                <h2 class="pd-rail-title">Conversations <span><?= (int)$stats["total"] ?></span></h2>
                <a class="pd-rail-new" href="index.php?action=plantDoctor&amp;new=1">+ New</a>
            </div>

            <input class="pd-rail-search" id="pd-rail-search" type="search" placeholder="Search crop or problem…" autocomplete="off" aria-label="Search conversations">

            <?php if (!$scans): ?>
                <p class="pd-rail-empty">No conversation yet. Send your first photo to open one.</p>
            <?php else: ?>
                <ul class="pd-rail-list" id="pd-rail-list" data-paginate data-paginate-start="active">
                    <?php foreach ($scans as $scan): ?>
                        <?php
                        $isActive = $active && (int)$active["scan_id"] === (int)$scan["scan_id"];
                        $label = $scan["crop"] !== "" ? $scan["crop"] : "Unnamed crop";
                        $sub = $scan["status"] === "done"
                            ? (string)$scan["disease"]
                            : ($scan["status"] === "error" ? "Analysis failed" : "Waiting");
                        ?>
                        <li class="pd-rail-item<?= $isActive ? " is-active" : "" ?>"
                            data-search="<?= htmlspecialchars(strtolower($label . " " . $sub), ENT_QUOTES, "UTF-8") ?>">
                            <a href="index.php?action=plantDoctor&amp;id=<?= (int)$scan["scan_id"] ?>">
                                <img src="<?= htmlspecialchars($scan["image_path"], ENT_QUOTES, "UTF-8") ?>" alt="" loading="lazy">
                                <span class="pd-rail-copy">
                                    <strong><?= htmlspecialchars($label, ENT_QUOTES, "UTF-8") ?></strong>
                                    <small><?= htmlspecialchars($sub, ENT_QUOTES, "UTF-8") ?></small>
                                    <small class="pd-rail-date"><?= htmlspecialchars(date("d M · H:i", strtotime($scan["created_at"])), ENT_QUOTES, "UTF-8") ?></small>
                                </span>
                            </a>
                            <div class="pd-rail-tools">
                                <a href="index.php?action=plantScanSave&amp;id=<?= (int)$scan["scan_id"] ?>" title="Edit" aria-label="Edit this conversation">✎</a>
                                <form method="post" action="index.php?action=plantScanDelete&amp;id=<?= (int)$scan["scan_id"] ?>"
                                      onsubmit="return confirm('Delete this conversation and its photo?')" novalidate>
                                    <?= csrf_field() ?>
                                    <button class="pd-rail-delete" type="submit" title="Delete" aria-label="Delete this conversation">✕</button>
                                </form>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>

            <div class="pd-rail-foot">
                <?php if ($entitlement["subscribed"]): ?>
                    <strong>Pro plan active</strong>
                    <span>Unlimited analyses, follow-ups included.</span>
                    <a href="index.php?action=plantPaywall">Manage plan</a>
                <?php elseif ($trialLeft > 0): ?>
                    <strong><?= $trialLeft ?> of <?= $trialLimit ?> free analyses</strong>
                    <span>Follow-up questions are included while you have access.</span>
                    <a href="index.php?action=plantPaywall">See plans</a>
                <?php else: ?>
                    <strong>Trial finished</strong>
                    <span>Your history stays readable. Upgrade to analyse again.</span>
                    <a href="index.php?action=plantPaywall">Choose a plan</a>
                <?php endif; ?>
            </div>
        </aside>

        <section class="pd-panel" aria-label="Conversation">
            <?php if ($flash): ?>
                <div class="<?= $flash["type"] === "error" ? "error" : "success" ?>" role="alert">
                    <?= htmlspecialchars($flash["text"], ENT_QUOTES, "UTF-8") ?>
                </div>
            <?php endif; ?>

            <?php if ($isEmpty): ?>
                <div class="pd-panel-empty">
                    <span class="pd-panel-empty-art" aria-hidden="true">🌿</span>
                    <h2>Start with a photo</h2>
                    <p>One leaf or one plant, in daylight. Add what you noticed — old or new leaves, dry or wet soil — and the answer gets sharper.</p>
                    <ul class="pd-panel-tips">
                        <li>Close enough to see the spots</li>
                        <li>No filter, no flash</li>
                        <li>Say which part of the plant</li>
                    </ul>
                </div>
            <?php else: ?>
                <header class="pd-panel-head">
                    <img class="pd-panel-thumb" src="<?= htmlspecialchars($active["image_path"], ENT_QUOTES, "UTF-8") ?>" alt="">
                    <div class="pd-panel-title">
                        <strong><?= htmlspecialchars($active["crop"] !== "" ? $active["crop"] : "Unnamed crop", ENT_QUOTES, "UTF-8") ?></strong>
                        <span>
                            <?php if ($active["status"] === "done" && $active["provider"]): ?>
                                <?= $active["provider"] === "demo" ? "AGREA analysis" : "Analysed by " . htmlspecialchars(ucfirst((string)$active["provider"]), ENT_QUOTES, "UTF-8") ?>
                            <?php else: ?>
                                <?= htmlspecialchars(ucfirst((string)$active["status"]), ENT_QUOTES, "UTF-8") ?>
                            <?php endif; ?>
                            · <?= htmlspecialchars(date("d M Y · H:i", strtotime($active["created_at"])), ENT_QUOTES, "UTF-8") ?>
                        </span>
                    </div>
                    <div class="pd-panel-tools">
                        <?php if ($active["status"] === "done" && isset($severityLabels[$activeSeverity])): ?>
                            <span class="pd-chip pd-chip-<?= htmlspecialchars($activeSeverity, ENT_QUOTES, "UTF-8") ?>"><?= htmlspecialchars($severityLabels[$activeSeverity], ENT_QUOTES, "UTF-8") ?></span>
                        <?php endif; ?>
                        <a class="pd-panel-link" href="index.php?action=plantScan&amp;id=<?= (int)$active["scan_id"] ?>">Report</a>
                    </div>
                </header>

                <div class="pd-thread-scroll" id="pd-thread-scroll">
                    <?php if (!$messages): ?>
                        <div class="pd-msg pd-msg-user">
                            <span class="pd-avatar pd-avatar-user"><?= htmlspecialchars($initial, ENT_QUOTES, "UTF-8") ?></span>
                            <div class="pd-msg-body">
                                <div class="pd-msg-meta">You</div>
                                <div class="pd-msg-text" data-no-translate>
                                    <?php if (trim((string)$active["notes"]) !== ""): ?>
                                        <?= nl2br(htmlspecialchars((string)$active["notes"], ENT_QUOTES, "UTF-8")) ?>
                                    <?php else: ?>
                                        Please analyse this photo.
                                    <?php endif; ?>
                                    <img class="pd-msg-photo" src="<?= htmlspecialchars($active["image_path"], ENT_QUOTES, "UTF-8") ?>" alt="Attached photo">
                                </div>
                            </div>
                        </div>
                        <div class="pd-msg pd-msg-ai">
                            <span class="pd-avatar pd-avatar-ai" aria-hidden="true">🌿</span>
                            <div class="pd-msg-body">
                                <div class="pd-msg-meta">AGREA</div>
                                <div class="pd-msg-text" data-no-translate>
                                    <?= $active["status"] === "done"
                                        ? $format((string)$active["summary"] . (trim((string)$active["treatment"]) !== "" ? "\n\nWhat to do now:\n• " . str_replace(";", "\n• ", (string)$active["treatment"]) : ""))
                                        : htmlspecialchars((string)($active["error_message"] ?: "This photo has no analysis yet."), ENT_QUOTES, "UTF-8") ?>
                                </div>
                            </div>
                        </div>
                    <?php else: ?>
                        <?php $first = true; ?>
                        <?php foreach ($messages as $message): ?>
                            <?php
                            $fromUser = ($message["role"] ?? "") === "user";
                            $stamp = !empty($message["created_at"]) ? date("H:i", strtotime($message["created_at"])) : "";
                            ?>
                            <div class="pd-msg <?= $fromUser ? "pd-msg-user" : "pd-msg-ai" ?>">
                                <span class="pd-avatar <?= $fromUser ? "pd-avatar-user" : "pd-avatar-ai" ?>" aria-hidden="true">
                                    <?= $fromUser ? htmlspecialchars($initial, ENT_QUOTES, "UTF-8") : "🌿" ?>
                                </span>
                                <div class="pd-msg-body">
                                    <div class="pd-msg-meta"><?= $fromUser ? "You" : "AGREA" ?><?= $stamp !== "" ? " · " . htmlspecialchars($stamp, ENT_QUOTES, "UTF-8") : "" ?></div>
                                    <div class="pd-msg-text" data-no-translate>
                                        <?= $format((string)$message["content"]) ?>
                                        <?php if ($fromUser && $first): ?>
                                            <img class="pd-msg-photo" src="<?= htmlspecialchars($active["image_path"], ENT_QUOTES, "UTF-8") ?>" alt="Attached photo">
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                            <?php $first = false; ?>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>

                <?php if ($entitlement["can_analyze"]): ?>
                    <div class="pd-suggest">
                        <?php foreach ($suggestions as $suggestion): ?>
                            <button type="button" data-suggest="<?= htmlspecialchars($suggestion, ENT_QUOTES, "UTF-8") ?>"><?= htmlspecialchars($suggestion, ENT_QUOTES, "UTF-8") ?></button>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            <?php endif; ?>

<?php if ($active): ?>
                <div class="pd-sched">
                    <div class="pd-sched-head">
                        <strong>Treatment schedule</strong>
                        <a href="index.php?action=plantScanPrint&amp;id=<?= (int)$active["scan_id"] ?>" target="_blank" rel="noopener">Export PDF</a>
                    </div>
                    <?php if (!empty($reminders)): ?>
                        <ul class="pd-sched-list">
                            <?php foreach ($reminders as $reminder): ?>
                                <li class="<?= $reminder["sent_at"] ? "is-done" : "" ?>">
                                    <time datetime="<?= htmlspecialchars($reminder["due_at"], ENT_QUOTES, "UTF-8") ?>"><?= htmlspecialchars(date("d M Y", strtotime($reminder["due_at"])), ENT_QUOTES, "UTF-8") ?></time>
                                    <span><strong><?= htmlspecialchars($reminder["title"], ENT_QUOTES, "UTF-8") ?></strong> — <?= htmlspecialchars($reminder["body"], ENT_QUOTES, "UTF-8") ?></span>
                                    <form class="pd-sched-done" method="post" action="index.php?action=plantReminderDone&amp;id=<?= (int)$reminder["reminder_id"] ?>&amp;scan=<?= (int)$active["scan_id"] ?>" novalidate>
                                        <?= csrf_field() ?>
                                        <button class="pd-rdone<?= $reminder["sent_at"] ? " is-done" : "" ?>" type="submit"><?= $reminder["sent_at"] ? "Undo" : "Done" ?></button>
                                    </form>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php else: ?>
                        <p class="pd-sched-empty form-hint">No reminder yet — pick a date below to add your own.</p>
                    <?php endif; ?>

            <?php if ($active && !empty($shopSuggestions)): ?>
                <section class="pd-shop" aria-labelledby="pd-shop-title">
                    <div class="pd-shop-head">
                        <div>
                            <p class="pd-shop-kicker">Farm shop</p>
                            <h2 id="pd-shop-title">Products related to this plant</h2>
                        </div>
                        <a href="index.php?action=shop">Open the shop</a>
                    </div>
                    <div class="pd-shop-grid">
                        <?php foreach ($shopSuggestions as $product): ?>
                            <article class="pd-shop-card">
                                <?php if (!empty($product["image_path"]) && is_file(__DIR__ . "/../../" . $product["image_path"])): ?>
                                    <img src="<?= htmlspecialchars($product["image_path"], ENT_QUOTES, "UTF-8") ?>" alt="<?= htmlspecialchars($product["name"], ENT_QUOTES, "UTF-8") ?>" loading="lazy">
                                <?php endif; ?>
                                <span class="pd-shop-cat"><?= htmlspecialchars($product["category"], ENT_QUOTES, "UTF-8") ?></span>
                                <strong><?= htmlspecialchars($product["name"], ENT_QUOTES, "UTF-8") ?></strong>
                                <span class="pd-shop-price"><?= htmlspecialchars(number_format((float)$product["price"], 2, ".", " "), ENT_QUOTES, "UTF-8") ?> TND / <?= htmlspecialchars($product["unit"], ENT_QUOTES, "UTF-8") ?></span>
                                <form method="post" action="index.php?action=cartAdd" novalidate>
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="product_id" value="<?= (int)$product["product_id"] ?>">
                                    <input type="hidden" name="quantity" value="1">
                                    <button class="pd-shop-add" type="submit">Add to cart</button>
                                </form>
                            </article>
                        <?php endforeach; ?>
                    </div>
                </section>
            <?php endif; ?>

                    <form class="pd-rem-add" method="post" action="index.php?action=plantReminderAdd" novalidate>
                        <?= csrf_field() ?>
                        <input type="hidden" name="scan_id" value="<?= (int)$active["scan_id"] ?>">
                        <label for="pd-rem-date">Add a reminder</label>
                        <input id="pd-rem-date" type="date" name="due_date" required min="<?= date("Y-m-d") ?>" max="<?= date("Y-m-d", strtotime("+2 years")) ?>" value="<?= date("Y-m-d", strtotime("+7 days")) ?>">
                        <input type="text" name="title" maxlength="120" placeholder="Title (optional)">
                        <input type="text" name="body" maxlength="240" placeholder="Note (optional)">
                        <button type="submit">Add reminder</button>
                    </form>
                </div>
            <?php endif; ?>

            <?php if ($entitlement["can_analyze"]): ?>
                <form class="pd-compose" method="post" enctype="multipart/form-data" action="<?= $threadUrl ?>" novalidate>
                    <?= csrf_field() ?>
                    <label class="pd-compose-attach" title="Attach a photo">
                        <input type="file" name="photo" id="pd-chat-photo" accept="image/jpeg,image/png,image/webp" data-rules="<?= $active ? "" : "required|" ?>filemb:4">
                        <span aria-hidden="true">📎</span>
                    </label>
                    <input class="pd-compose-input" id="pd-chat-message" name="message" type="text" autocomplete="off"
                           placeholder="<?= $active ? "Ask a follow-up about this plant…" : "Describe the plant, then attach a photo…" ?>" data-rules="maxlen:1000">
                    <button class="pd-compose-send" type="submit">Send</button>
                </form>
                <p class="pd-compose-hint" id="pd-attach-name">
                    <?= $active ? "Photo optional — text only asks the doctor a question." : "A photo is required to open a diagnosis." ?>
                    <?php if (!$entitlement["subscribed"]): ?>
                        · <?= $trialLeft ?> free analys<?= $trialLeft === 1 ? "is" : "es" ?> left
                    <?php endif; ?>
                </p>
            <?php else: ?>
                <div class="pd-locked">
                    <div>
                        <strong>Upgrade to keep going</strong>
                        <span>Your history stays readable. A plan unlocks new photos and follow-up questions.</span>
                    </div>
                    <a class="pd-btn-dark" href="index.php?action=plantPaywall">See the plans</a>
                </div>
            <?php endif; ?>
        </section>
    </div>
</main>
<script src="assets/js/validate.js?v=<?= filemtime(__DIR__ . "/../../assets/js/validate.js") ?>" defer></script>
<script src="assets/js/pager.js?v=<?= filemtime(__DIR__ . "/../../assets/js/pager.js") ?>" defer></script>
<script src="assets/js/app.js?v=<?= filemtime(__DIR__ . "/../../assets/js/app.js") ?>" defer></script>
</body>
</html>
