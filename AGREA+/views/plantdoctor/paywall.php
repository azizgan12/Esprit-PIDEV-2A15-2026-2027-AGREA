<?php
$subscribed = (bool)$entitlement["subscribed"];
$trialLeft = (int)$entitlement["trial_left"];
$trialLimit = (int)$entitlement["trial_limit"];
$untilLabel = $entitlement["until"] ? date("d M Y", strtotime((string)$entitlement["until"])) : "";
$benefits = [
    ["🔬", "Photo diagnosis", "Disease, pest or nutrient problem named from a single photo, with a confidence level."],
    ["💬", "Unlimited follow-ups", "Ask again in the same conversation; the model keeps the photo and the previous answers."],
    ["🗂️", "History that stays", "Every scan, photo and answer is kept, editable and deletable at any time."],
    ["🧾", "Report ready", "A clean summary page you can show to an agronomist or keep for the season."],
];
$faq = [
    ["What counts as an analysis?", "One new photo. Follow-up questions in an existing conversation are included while your plan is active and are not counted."],
    ["Is the payment renewed automatically?", "No. Every plan is a one-off payment; nothing is charged again until you choose a plan yourself."],
    ["What happens when the plan ends?", "New photos and follow-ups need an active plan again, but your conversations, photos and reports stay readable and editable."],
    ["Where are my photos stored?", "On this server, inside your account, and deleted with the conversation when you remove it. They are only sent to the AI service to produce the diagnosis."],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Plant Doctor Pro - AGREA</title>
    <link rel="icon" href="assets/images/logo/AGREA.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css?v=<?= filemtime(__DIR__ . "/../../assets/css/style.css") ?>">
    <link rel="stylesheet" href="assets/css/apple.css?v=<?= filemtime(__DIR__ . "/../../assets/css/apple.css") ?>">
</head>
<body class="agr-botanical">
<?php require __DIR__ . "/../shared/sidebar.php"; ?>
<main class="admin-container pay-page">

    <section class="pay-hero">
        <p class="pay-eyebrow">Plant Doctor Pro</p>
        <h1>Diagnose every plant on the farm,<br>not just the first three.</h1>
        <p class="pay-sub">One photo, one clear answer, and a doctor that remembers the conversation. Cancel by simply not renewing.</p>
        <ul class="pay-badges">
            <li><?= (int)$trialLimit ?> free analyses to start</li>
            <li>No automatic renewal</li>
            <li>History never deleted</li>
        </ul>
    </section>

    <?php if ($flash): ?>
        <div class="<?= $flash["type"] === "error" ? "error" : "success" ?>" role="alert">
            <?= htmlspecialchars($flash["text"], ENT_QUOTES, "UTF-8") ?>
        </div>
    <?php endif; ?>

    <div class="pay-grid">
        <div class="pay-plans">
            <?php foreach ($plans as $key => $plan): ?>
                <?php $featured = !empty($plan["highlight"]); ?>
                <article class="pay-card<?= $featured ? " is-featured" : "" ?>">
                    <?php if ($featured): ?><span class="pay-tag">Most chosen</span><?php endif; ?>
                    <header class="pay-card-head">
                        <h2><?= htmlspecialchars($plan["label"], ENT_QUOTES, "UTF-8") ?></h2>
                        <p><?= htmlspecialchars($plan["per"], ENT_QUOTES, "UTF-8") ?></p>
                    </header>
                    <p class="pay-price">
                        <strong><?= htmlspecialchars(number_format((float)$plan["price"], 2, ".", " "), ENT_QUOTES, "UTF-8") ?></strong>
                        <span><?= htmlspecialchars(AGREA_CURRENCY, ENT_QUOTES, "UTF-8") ?></span>
                    </p>
                    <p class="pay-price-note">One payment · <?= (int)$plan["days"] ?> days of access</p>
                    <ul class="pay-features">
                        <?php foreach ($plan["features"] as $feature): ?>
                            <li><?= htmlspecialchars($feature, ENT_QUOTES, "UTF-8") ?></li>
                        <?php endforeach; ?>
                    </ul>
                    <form method="post" action="index.php?action=plantCheckout" novalidate>
                        <?= csrf_field() ?>
                        <input type="hidden" name="plan" value="<?= htmlspecialchars($key, ENT_QUOTES, "UTF-8") ?>">
                        <button class="pay-cta<?= $featured ? " is-featured" : "" ?>" type="submit">
                            <?= $subscribed ? "Extend this plan" : "Get " . htmlspecialchars($plan["label"], ENT_QUOTES, "UTF-8") ?>
                        </button>
                    </form>
                </article>
            <?php endforeach; ?>
        </div>

        <aside class="pay-side">
            <div class="pay-status <?= $subscribed ? "is-active" : ($trialLeft > 0 ? "is-trial" : "is-over") ?>">
                <?php if ($subscribed): ?>
                    <strong>Pro plan active</strong>
                    <span>Unlimited analyses until <?= htmlspecialchars($untilLabel, ENT_QUOTES, "UTF-8") ?>.</span>
                <?php elseif ($trialLeft > 0): ?>
                    <strong><?= $trialLeft ?> of <?= $trialLimit ?> free analyses left</strong>
                    <span>Every new photo uses one. Follow-ups are included.</span>
                <?php else: ?>
                    <strong>Trial finished</strong>
                    <span>Your history is still there. Pick a plan to analyse again.</span>
                <?php endif; ?>
            </div>

            <div class="pay-steps">
                <h3>What happens next</h3>
                <ol>
                    <li><span>1</span><div><strong>Choose a plan</strong><em>Monthly or three months.</em></div></li>
                    <li><span>2</span><div><strong>Confirm the payment</strong><em>Amount and reference are shown before you pay.</em></div></li>
                    <li><span>3</span><div><strong>Start immediately</strong><em>The composer unlocks the moment the payment is confirmed.</em></div></li>
                </ol>
            </div>

            <?php if (agrea_payment_is_demo()): ?>
                <div class="pay-demo">
                    <strong>Demonstration mode</strong>
                    <span>No card is requested and no money moves. The checkout page marks the payment as paid on this local database so the whole flow can be tested.</span>
                </div>
            <?php endif; ?>
        </aside>
    </div>

    <section class="pay-included">
        <header class="pay-section-head">
            <h2>Included in every plan</h2>
            <p>The same product, on a different rhythm.</p>
        </header>
        <div class="pay-tiles">
            <?php foreach ($benefits as $benefit): ?>
                <article class="pay-tile">
                    <span class="pay-tile-icon" aria-hidden="true"><?= $benefit[0] ?></span>
                    <h3><?= htmlspecialchars($benefit[1], ENT_QUOTES, "UTF-8") ?></h3>
                    <p><?= htmlspecialchars($benefit[2], ENT_QUOTES, "UTF-8") ?></p>
                </article>
            <?php endforeach; ?>
        </div>
    </section>

    <section class="pay-faq">
        <header class="pay-section-head">
            <h2>Questions</h2>
            <p>The short answers.</p>
        </header>
        <?php foreach ($faq as $item): ?>
            <details>
                <summary><?= htmlspecialchars($item[0], ENT_QUOTES, "UTF-8") ?></summary>
                <p><?= htmlspecialchars($item[1], ENT_QUOTES, "UTF-8") ?></p>
            </details>
        <?php endforeach; ?>
    </section>

    <p class="pay-back"><a href="index.php?action=plantDoctor">← Back to the plant doctor</a></p>
</main>
<script src="assets/js/validate.js?v=<?= filemtime(__DIR__ . "/../../assets/js/validate.js") ?>" defer></script>
<script src="assets/js/app.js?v=<?= filemtime(__DIR__ . "/../../assets/js/app.js") ?>" defer></script>
</body>
</html>
