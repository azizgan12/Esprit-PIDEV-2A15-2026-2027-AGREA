<?php
$amount = agrea_money((float)$payment["amount"]);
$planLabel = $plan["label"] ?? ucfirst((string)$payment["plan"]);
$isPending = $payment["status"] === "pending";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Payment - AGREA</title>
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
    <p><a href="index.php?action=plantPaywall">← Plans</a></p>

    <div class="pd-checkout">
        <div class="pd-checkout-head">
            <span class="home-eyebrow">SECURE CHECKOUT</span>
            <h2>Confirm your payment</h2>
            <p>Your Plant Doctor subscription starts as soon as the payment is confirmed.</p>
        </div>

        <?php if ($error !== ""): ?>
            <div class="error" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, "UTF-8") ?></div>
        <?php endif; ?>

        <dl class="pd-checkout-lines">
            <div><dt>Plan</dt><dd><?= htmlspecialchars((string)$planLabel, ENT_QUOTES, "UTF-8") ?></dd></div>
            <div><dt>Amount</dt><dd class="pd-checkout-amount"><?= htmlspecialchars($amount, ENT_QUOTES, "UTF-8") ?></dd></div>
            <div><dt>Reference</dt><dd><code><?= htmlspecialchars((string)$payment["reference"], ENT_QUOTES, "UTF-8") ?></code></dd></div>
            <div><dt>Status</dt><dd><?= htmlspecialchars(ucfirst((string)$payment["status"]), ENT_QUOTES, "UTF-8") ?></dd></div>
        </dl>

        <?php if (agrea_payment_is_demo()): ?>
            <div class="pd-checkout-demo" role="status">
                <strong>Demonstration mode</strong>
                <span>No card is requested and no money moves. Pressing <em>Pay</em> marks this payment as paid on this local database, which activates the subscription so the whole flow can be tested.</span>
            </div>
        <?php endif; ?>

        <?php if ($isPending): ?>
            <form class="pd-checkout-actions" method="post" action="index.php?action=plantPay&amp;id=<?= (int)$payment["payment_id"] ?>" novalidate>
                <?= csrf_field() ?>
                <button class="primary-action" type="submit" name="decision" value="pay">Pay <?= htmlspecialchars($amount, ENT_QUOTES, "UTF-8") ?></button>
                <button class="secondary-action" type="submit" name="decision" value="cancel">Cancel</button>
            </form>
            <p class="form-hint">Cancelling leaves the plan inactive and keeps this payment in the history as “cancelled”.</p>
        <?php else: ?>
            <p class="form-hint">This payment is <?= htmlspecialchars((string)$payment["status"], ENT_QUOTES, "UTF-8") ?>. Start again from the plans page if you need a new one.</p>
        <?php endif; ?>
    </div>
</main>
<script src="assets/js/validate.js?v=<?= filemtime(__DIR__ . "/../../assets/js/validate.js") ?>" defer></script>
<script src="assets/js/app.js?v=<?= filemtime(__DIR__ . "/../../assets/js/app.js") ?>" defer></script>
</body>
</html>
