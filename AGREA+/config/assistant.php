<?php
/**
 * AGREA — general assistant ("chatbot") with a few free APIs:
 *   - the local plant library (diseases, treatment, prevention)
 *   - Open-Meteo for the weather (no API key needed)
 *   - the configured AI driver (Gemini when a key is present, demo rules otherwise)
 */

require_once __DIR__ . "/ai.php";
require_once __DIR__ . "/plant_library.php";

/** Find a library entry mentioned in the question. */
function agrea_assistant_find_disease(string $lower): ?array
{
    $best = null;
    $bestLen = 0;
    foreach (agrea_plant_library() as $entry) {
        $name = mb_strtolower($entry["disease"]);
        if (mb_stripos($lower, $name) !== false && mb_strlen($name) > $bestLen) {
            $best = $entry;
            $bestLen = mb_strlen($name);
        }
    }
    return $best;
}

/** Free weather from Open-Meteo (Gafsa by default). Returns null when offline. */
function agrea_assistant_weather(string $message): ?string
{
    $latitude = 34.425;
    $longitude = 8.784;
    $place = "Gafsa";

    // A few common places so "weather in Tunis" works without a geocoder.
    $places = [
        "tunis" => [36.8065, 10.1815],
        "gafsa" => [34.425, 8.784],
        "sfax" => [34.7406, 10.7603],
        "sousse" => [35.8256, 10.6084],
        "bizerte" => [37.2744, 9.8739],
        "nabeul" => [36.4513, 10.7357],
        "kairouan" => [35.6781, 10.0963],
        "gabes" => [33.8815, 10.0982],
        "medenine" => [33.3549, 10.5055],
        "tozeur" => [33.9197, 8.1335],
    ];
    $lower = mb_strtolower($message);
    foreach ($places as $name => $coords) {
        if (mb_stripos($lower, $name) !== false) {
            $latitude = $coords[0];
            $longitude = $coords[1];
            $place = ucfirst($name);
            break;
        }
    }

    $url = "https://api.open-meteo.com/v1/forecast?latitude=" . $latitude . "&longitude=" . $longitude
        . "&current=temperature_2m,relative_humidity_2m,precipitation,wind_speed_10m,weather_code"
        . "&daily=precipitation_probability_max,temperature_2m_max,temperature_2m_min"
        . "&timezone=Africa%2FTunis&forecast_days=2";

    $context = stream_context_create(["http" => ["timeout" => 5, "ignore_errors" => true]]);
    $raw = @file_get_contents($url, false, $context);
    if ($raw === false) {
        return null;
    }
    $data = json_decode($raw, true);
    if (!is_array($data) || !isset($data["current"])) {
        return null;
    }

    $codes = [
        0 => "clear sky", 1 => "mostly clear", 2 => "partly cloudy", 3 => "overcast",
        45 => "fog", 48 => "fog", 51 => "light drizzle", 53 => "drizzle", 55 => "drizzle",
        61 => "light rain", 63 => "rain", 65 => "heavy rain", 71 => "light snow", 80 => "rain showers",
        81 => "rain showers", 82 => "heavy showers", 95 => "a thunderstorm", 96 => "a thunderstorm", 99 => "a thunderstorm",
    ];

    $current = $data["current"];
    $code = (int)($current["weather_code"] ?? 0);
    $text = "Weather in " . $place . " right now: " . ($codes[$code] ?? "changing")
        . ", " . round((float)$current["temperature_2m"]) . " °C, humidity " . round((float)$current["relative_humidity_2m"]) . "%"
        . ", wind " . round((float)$current["wind_speed_10m"]) . " km/h.";
    if (isset($data["daily"]["temperature_2m_max"][0])) {
        $text .= " Today " . round((float)$data["daily"]["temperature_2m_min"][0]) . "–"
            . round((float)$data["daily"]["temperature_2m_max"][0]) . " °C";
        $text .= ", chance of rain " . round((float)($data["daily"]["precipitation_probability_max"][0] ?? 0)) . "%.";
    }
    $text .= " Source: Open-Meteo.";
    return $text;
}

/** App help answers, matched on keywords. */
function agrea_assistant_help(string $lower): ?string
{
    $topics = [
        "equipment|materiel|mat[ée]riel|tractor|tracteur|machine" =>
            "Equipment: open Equipment, then use the search box, the category chips, the condition filter and the min/max price to narrow the catalogue. The results refresh live. On an item page, “Notify me when available” sends you a notification as soon as the owner puts it back.",
        "shop|produit|product|order|commande|invoice|facture|fattoura" =>
            "Farm shop: browse Shop, add products to the cart and check out. Your orders are under My orders, and every order has an “Invoice PDF” link that opens a printable invoice (Download PDF).",
        "plant|plante|doctor|diagnos|maladie|disease|leaf|feuille" =>
            "Plant Doctor: send a photo from the Plant Doctor page, the assistant names the likely problem and the treatment, saves three follow-up reminders, and can export the report as PDF. The Disease library lists 20 common problems with a search box.",
        "pharmacy|medicament|traitement|treat|pesticide|fungicide|engrais|fertiliz" =>
            "For a treatment, open the Plant Doctor diagnosis or the Disease library entry: both give the treatment, the prevention steps and the pre-harvest interval to respect. Never exceed the dose on the label.",
        "farm|ferme|tree|arbre|arbre|carte|map|location|gps" =>
            "Farms: open My Farms to add a farm with its location, then add trees. The location picker uses a map, and Tree statistics shows the counts per tree type.",
        "community|post|comment|partage|share|like" =>
            "Community: write a post from the feed, attach a photo, video or GIF, pick a category and publish. Members can like and comment; your own posts can be edited or deleted.",
        "notification|bell|cloche|alert|alerte|notify" =>
            "Notifications: the bell in the top bar lists everything new (order status, items back in stock, reminders). Use “Mark all read” to clear the badge, and “Notify me when available” on equipment or out-of-stock products.",
        "password|mot de passe|login|connexion|face id|passkey|fingerprint|empreinte" =>
            "Account: sign in with your email or phone number and password; the second step can be SMS, email or an authenticator app. Security settings holds the second-step choice and the passkey / Face ID sign-in.",
        "weather|m[ée]t[ée]o|pluie|rain|temp|chaud|froid" =>
            "Ask me for the weather (for example “weather in Gafsa”) and I will read the live forecast from Open-Meteo. ",
        "bonjour|hello|salut|salam|bonsoir" =>
            "Hello! I am the AGREA assistant. Ask me about a plant problem, the weather, equipment, the shop, notifications, or how to use a page of the app.",
    ];
    foreach ($topics as $pattern => $answer) {
        if (preg_match('/(' . $pattern . ')/u', $lower) === 1) {
            return $answer;
        }
    }
    return null;
}

/**
 * Build the assistant reply. Uses the local APIs first, then the AI driver.
 */
function agrea_assistant_reply(string $message, array $history = []): string
{
    $message = trim($message);
    if ($message === "") {
        return "Ask me something about your farm, the app, the weather or a plant problem.";
    }
    $lower = mb_strtolower($message);

    $entry = agrea_assistant_find_disease($lower);
    if ($entry !== null) {
        return $entry["disease"] . " — " . $entry["summary"] . "\n\nTreatment: " . $entry["treatment"] . "\n\nPrevention: " . $entry["prevention"];
    }

    if (preg_match('/weather|m[ée]t[ée]o|forecast|rain|pluie|temp[ée]rature|wind|vent|humid/i', $lower) === 1) {
        $weather = agrea_assistant_weather($message);
        if ($weather !== null) {
            return $weather;
        }
        return "I could not reach the weather service (Open-Meteo) right now. Check the internet connection and try again in a moment.";
    }

    $help = agrea_assistant_help($lower);
    if ($help !== null) {
        return $help;
    }

    // Free question: use the configured AI driver (Gemini when a key is set, demo rules otherwise).
    $conversation = [];
    foreach ($history as $turn) {
        if (isset($turn["role"], $turn["content"])) {
            $conversation[] = ["role" => (string)$turn["role"], "content" => (string)$turn["content"]];
        }
    }
    $conversation[] = ["role" => "user", "content" => $message];

    try {
        return agrea_ai_chat($conversation, null, "text/plain", "", "");
    } catch (Throwable $error) {
        error_log("AGREA assistant: " . $error->getMessage());
        return "I could not reach the AI service right now. Try again, or ask about the plant library, the weather, equipment or the shop.";
    }
}
