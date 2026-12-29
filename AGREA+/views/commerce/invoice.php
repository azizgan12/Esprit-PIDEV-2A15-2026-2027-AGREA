<?php
/**
 * Order invoice — printable (Export PDF via the browser print dialog).
 * Opened from My orders / Seller orders as index.php?action=orderInvoice&id=N.
 */
$e = static function ($value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
};
$items = $orderItems[$order["order_id"]] ?? [];
$subtotal = 0.0;
foreach ($items as $item) {
    $subtotal += (float)$item["line_total"];
}
$statusLabels = [
    "pending" => "Pending",
    "confirmed" => "Confirmed",
    "preparing" => "Preparing",
    "shipped" => "Shipped",
    "delivered" => "Delivered",
    "cancelled" => "Cancelled",
];
$status = $statusLabels[$order["status"]] ?? ucfirst((string)$order["status"]);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Invoice #<?= (int)$order["order_id"] ?> - AGREA</title>
    <style>
        @page { size: A4; margin: 15mm 14mm; }
        * { box-sizing: border-box; }
        body { margin: 0; padding: 28px 24px 48px; background: #F6F8F5; color: #1F2A22; font-family: "Plus Jakarta Sans", "Segoe UI", system-ui, -apple-system, sans-serif; font-size: 12.5px; line-height: 1.55; }
        .toolbar { max-width: 820px; margin: 0 auto 16px; display: flex; gap: 10px; justify-content: flex-end; }
        .btn { border: 0; border-radius: 999px; padding: 10px 16px; font: inherit; font-size: 12.5px; font-weight: 800; cursor: pointer; text-decoration: none; display: inline-block; transition: background .18s ease, transform .18s ease; }
        .btn.dark { background: #2f7a45; color: #fff; }
        .btn.dark:hover { background: #276639; transform: translateY(-1px); }
        .btn.light { background: #fff; color: #1d1d1f; border: 1px solid #e5e5ea; }
        .btn.light:hover { background: #f5f5f7; }
        .btn:focus-visible { outline: 2px solid rgba(47, 122, 69, .7); outline-offset: 3px; }
        .page { max-width: 820px; margin: 0 auto; background: #fff; border: 1px solid #E4EAE2; border-radius: 14px; padding: 30px 32px; }
        .bar { display: flex; align-items: flex-start; justify-content: space-between; gap: 16px; margin-bottom: 22px; }
        .brand { display: flex; align-items: center; gap: 10px; font-weight: 800; letter-spacing: .04em; color: #1F4531; }
        .brand img { width: 34px; height: 34px; border-radius: 10px; }
        .brand small { display: block; font-size: 9.5px; letter-spacing: .18em; color: #7C8B80; font-weight: 700; }
        h1 { margin: 0 0 2px; font-size: 26px; letter-spacing: -.02em; color: #1F4531; }
        .meta { color: #6E7F73; font-size: 11.5px; }
        .parties { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; margin: 16px 0; }
        .party { border: 1px solid #E4EAE2; border-radius: 12px; padding: 12px 14px; }
        .kicker { margin: 0 0 4px; font-size: 9.5px; letter-spacing: .16em; text-transform: uppercase; color: #7C8B80; font-weight: 800; }
        .party strong { color: #1F4531; }
        table.items { width: 100%; border-collapse: collapse; margin-top: 8px; }
        table.items th { text-align: left; font-size: 10px; letter-spacing: .1em; text-transform: uppercase; color: #6E7F73; padding: 8px 10px; border-bottom: 1.5px solid #DCE5DC; }
        table.items td { padding: 9px 10px; border-bottom: 1px solid #EEF2ED; vertical-align: top; }
        table.items td.num, table.items th.num { text-align: right; font-variant-numeric: tabular-nums; }
        .totals { margin-left: auto; margin-top: 12px; width: 260px; }
        .totals div { display: flex; justify-content: space-between; padding: 5px 0; }
        .totals .grand { border-top: 1.5px solid #DCE5DC; margin-top: 5px; padding-top: 8px; font-weight: 800; font-size: 14px; color: #1F4531; }
        .note { margin-top: 18px; padding-top: 10px; border-top: 1px solid #EDF1EC; font-size: 10.5px; color: #7C8B80; }
        .chip { display: inline-block; padding: 3px 10px; border-radius: 999px; font-size: 10px; font-weight: 800; background: #EEF4EC; color: #2C5C3B; }
        @media print { body { background: #fff; padding: 0; } .toolbar { display: none !important; } .page { border: 0; border-radius: 0; padding: 0; max-width: none; } }
        @media (max-width: 620px) { .parties { grid-template-columns: 1fr; } }
    </style>
</head>
<body>
    <div class="toolbar">
        <a class="btn light" href="index.php?action=myOrders">Back to my orders</a>
        <button class="btn dark" type="button" onclick="window.print()">Download PDF</button>
    </div>
    <div class="page">
        <div class="bar">
            <div class="brand">
                <img src="assets/images/logo/AGREA.png" alt="AGREA">
                <span>AGREA<small>FARM MARKETPLACE</small></span>
            </div>
            <div style="text-align:right">
                <h1>Invoice</h1>
                <div class="meta">#<?= (int)$order["order_id"] ?></div>
                <div class="meta">Issued <?= $e(date("d M Y", strtotime($order["created_at"]))) ?></div>
                <span class="chip"><?= $e($status) ?></span>
            </div>
        </div>

        <div class="parties">
            <div class="party">
                <p class="kicker">Billed to</p>
                <strong><?= $e($order["customer_name"]) ?></strong><br>
                <span class="meta"><?= $e($order["customer_mail"] ?? "") ?></span><br>
                <span class="meta"><?= $e($order["customer_phone"] ?? "") ?></span>
            </div>
            <div class="party">
                <p class="kicker">Seller</p>
                <strong><?= $e($order["seller_name"]) ?></strong><br>
                <span class="meta"><?= $e($order["seller_mail"] ?? "") ?></span>
            </div>
        </div>

        <div class="party" style="margin-bottom:14px">
            <p class="kicker">Delivery address</p>
            <?= nl2br($e($order["delivery_address"])) ?>
        </div>

        <table class="items">
            <thead>
                <tr>
                    <th>Item</th>
                    <th class="num">Qty</th>
                    <th>Unit</th>
                    <th class="num">Unit price</th>
                    <th class="num">Line total</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($items as $item): ?>
                    <tr>
                        <td><?= $e($item["product_name"]) ?></td>
                        <td class="num"><?= (int)$item["quantity"] ?></td>
                        <td><?= $e($item["unit"]) ?></td>
                        <td class="num"><?= $e(number_format((float)$item["unit_price"], 2)) ?> DT</td>
                        <td class="num"><?= $e(number_format((float)$item["line_total"], 2)) ?> DT</td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <div class="totals">
            <div><span>Subtotal</span><span><?= $e(number_format($subtotal, 2)) ?> DT</span></div>
            <div><span>Payment</span><span><?= $e(strtoupper($order["payment_method"])) ?> / <?= $e($order["payment_status"]) ?></span></div>
            <div class="grand"><span>Total</span><span><?= $e(number_format((float)$order["total"], 2)) ?> DT</span></div>
        </div>

        <p class="note">
            This invoice was generated by AGREA on <?= $e(date("d M Y H:i")) ?>.
            Keep it for your records; for any delivery or payment question, contact the seller through the marketplace chat.
        </p>
    </div>
</body>
</html>
