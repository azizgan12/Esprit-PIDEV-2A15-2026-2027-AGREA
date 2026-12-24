<?php
/**
 * AGREA - Plant Doctor billing.
 *
 * The Plant Doctor is a paid feature:
 *   - a new account may run a few free analyses (the trial below),
 *   - after that a monthly or quarterly subscription is required,
 *   - analyses are unlimited while the subscription is active.
 *
 * Payment is handled by a driver so the flow can be demonstrated offline and
 * swapped for a real gateway later:
 *   demo    the checkout page simulates the payment, no card is charged.
 *   stripe  placeholder for Stripe Checkout (add the SDK and the keys).
 */

const AGREA_TRIAL_ANALYSES = 3;
const AGREA_CURRENCY = "TND";

function agrea_plans(): array
{
    return [
        "monthly" => [
            "label" => "Monthly",
            "price" => 19.00,
            "days" => 30,
            "per" => "per month",
            "features" => [
                "Unlimited photo analyses",
                "Follow-up chat with the plant doctor",
                "Full history and reports",
                "Cancel anytime",
            ],
        ],
        "quarterly" => [
            "label" => "3 months",
            "price" => 49.00,
            "days" => 90,
            "per" => "every 3 months",
            "features" => [
                "Everything in Monthly",
                "Two months for the price of ~2.5",
                "Priority answers",
            ],
            "highlight" => true,
        ],
    ];
}

function agrea_plan(string $key): ?array
{
    $plans = agrea_plans();
    return $plans[$key] ?? null;
}

function agrea_trial_limit(): int
{
    return AGREA_TRIAL_ANALYSES;
}

/** "demo" until a real gateway is configured. */
function agrea_payment_driver(): string
{
    $driver = getenv("AGREA_PAYMENT_DRIVER");
    if ($driver !== false && trim($driver) !== "") {
        return strtolower(trim($driver));
    }
    return "demo";
}

function agrea_payment_is_demo(): bool
{
    return agrea_payment_driver() === "demo";
}

function agrea_money(float $amount): string
{
    return number_format($amount, 2, ".", " ") . " " . AGREA_CURRENCY;
}
