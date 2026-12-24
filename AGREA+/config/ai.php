<?php
require_once __DIR__ . "/plant_library.php";
/**
 * AGREA - Plant Doctor AI.
 *
 * Drivers
 *   gemini  Google Gemini vision model. Needs a free API key from
 *           https://aistudio.google.com/apikey (Google AI Studio).
 *   demo    Offline fallback: the same knowledge base the classroom demo uses,
 *           picked deterministically from the image bytes. It is NOT a real
 *           diagnosis and the interface labels it as such.
 *
 * Configuration: config/ai.local.php (ignored by Git) or AGREA_AI_DRIVER.
 */

class AgreaAiException extends RuntimeException
{
}

function agrea_ai_config(): array
{
    static $config = null;
    if (is_array($config)) {
        return $config;
    }

    $config = [
        "driver" => "demo",
        "gemini_key" => "",
        "gemini_model" => "gemini-2.0-flash",
        "timeout" => 45,
        "max_bytes" => 5 * 1024 * 1024,
    ];

    $localFile = __DIR__ . "/ai.local.php";
    if (is_file($localFile)) {
        $local = require $localFile;
        if (!is_array($local)) {
            throw new RuntimeException("config/ai.local.php must return an array.");
        }
        $config = array_merge($config, array_intersect_key($local, $config));
    }

    $driver = getenv("AGREA_AI_DRIVER");
    if ($driver !== false && trim($driver) !== "") {
        $config["driver"] = $driver;
    }
    $key = getenv("GEMINI_API_KEY");
    if ($key !== false && trim($key) !== "") {
        $config["gemini_key"] = trim($key);
    }

    $config["driver"] = strtolower(trim((string)$config["driver"]));

    // A Gemini driver without a key would fail every request: fall back to the
    // offline demo instead of breaking the page for the visitor.
    if ($config["driver"] === "gemini" && $config["gemini_key"] === "") {
        $config["driver"] = "demo";
    }

    return $config;
}

function agrea_ai_driver(): string
{
    $config = agrea_ai_config();
    return $config["driver"];
}

function agrea_ai_is_demo(): bool
{
    return agrea_ai_driver() === "demo";
}

/**
 * Analyses one plant photo.
 *
 * @return array{provider:string,disease:string,confidence:int,severity:string,summary:string,treatment:string,prevention:string}
 * @throws AgreaAiException
 */
function agrea_ai_analyze(string $imagePath, string $mimeType, string $crop, string $notes): array
{
    $config = agrea_ai_config();

    if (!is_file($imagePath)) {
        throw new AgreaAiException("The uploaded photo is no longer available. Please upload it again.");
    }
    if ((int)filesize($imagePath) > (int)$config["max_bytes"]) {
        throw new AgreaAiException("The photo is larger than the 5 MB the analyser accepts.");
    }

    if ($config["driver"] === "gemini") {
        return agrea_ai_analyze_gemini($config, $imagePath, $mimeType, $crop, $notes);
    }

    return agrea_ai_analyze_demo($imagePath, $crop, $notes);
}

function agrea_ai_prompt(string $crop, string $notes): string
{
    $crop = $crop !== "" ? $crop : "an unknown crop";
    $notes = $notes !== "" ? $notes : "no extra notes";

    return "You are an agronomist helping a small farm in Tunisia. Look at the photo of {$crop} "
        . "and answer in English, in plain language a farmer can act on.\n"
        . "Farmer notes: {$notes}\n\n"
        . "Rules:\n"
        . "- Name the most likely disease, pest or nutrient problem. If the plant looks healthy, say so.\n"
        . "- confidence is an integer 0-100 describing how sure you are from this single photo.\n"
        . "- severity is low, medium or high.\n"
        . "- summary is one or two sentences describing what you see.\n"
        . "- treatment lists concrete steps separated by semicolons.\n"
        . "- prevention lists long-term practices separated by semicolons.\n"
        . "- Never invent a pesticide dose; say to follow the product label and local rules.";
}

function agrea_ai_analyze_gemini(array $config, string $imagePath, string $mimeType, string $crop, string $notes): array
{
    $payload = [
        "contents" => [[
            "parts" => [
                ["text" => agrea_ai_prompt($crop, $notes)],
                ["inline_data" => [
                    "mime_type" => $mimeType,
                    "data" => base64_encode((string)file_get_contents($imagePath)),
                ]],
            ],
        ]],
        "generationConfig" => [
            "temperature" => 0.2,
            "responseMimeType" => "application/json",
            "responseSchema" => [
                "type" => "object",
                "properties" => [
                    "disease" => ["type" => "string"],
                    "confidence" => ["type" => "integer"],
                    "severity" => ["type" => "string", "enum" => ["low", "medium", "high"]],
                    "summary" => ["type" => "string"],
                    "treatment" => ["type" => "string"],
                    "prevention" => ["type" => "string"],
                ],
                "required" => ["disease", "confidence", "severity", "summary", "treatment", "prevention"],
            ],
        ],
    ];

    $url = "https://generativelanguage.googleapis.com/v1beta/models/"
        . rawurlencode($config["gemini_model"]) . ":generateContent?key=" . rawurlencode($config["gemini_key"]);

    $handle = curl_init($url);
    curl_setopt_array($handle, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode($payload),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => ["Content-Type: application/json"],
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT => (int)$config["timeout"],
    ]);

    $response = curl_exec($handle);
    $status = (int)curl_getinfo($handle, CURLINFO_HTTP_CODE);
    $curlError = curl_error($handle);
    curl_close($handle);

    if ($response === false) {
        throw new AgreaAiException("The AI service could not be reached (" . $curlError . "). Check the server's internet connection.");
    }
    if ($status !== 200) {
        error_log("AGREA Gemini HTTP " . $status . ": " . substr((string)$response, 0, 400));
        throw new AgreaAiException("The AI service refused the request (HTTP " . $status . "). Check the Gemini key and quota.");
    }

    $decoded = json_decode((string)$response, true);
    $text = $decoded["candidates"][0]["content"]["parts"][0]["text"] ?? "";

    if (!is_string($text) || trim($text) === "") {
        error_log("AGREA Gemini empty answer: " . substr((string)$response, 0, 400));
        throw new AgreaAiException("The AI service returned an empty answer. Try again in a moment.");
    }

    $result = agrea_ai_parse($text);
    $result["provider"] = "gemini";

    return $result;
}

/**
 * Accepts the JSON object the prompt asks for. Models sometimes wrap JSON in a
 * fenced code block, so the fence and any surrounding prose are stripped first.
 */
function agrea_ai_parse(string $text): array
{
    $clean = trim($text);
    $clean = preg_replace('/^```(?:json)?\s*/i', '', $clean);
    $clean = preg_replace('/\s*```$/', '', (string)$clean);

    $decoded = json_decode((string)$clean, true);
    if (!is_array($decoded)) {
        $start = strpos((string)$clean, "{");
        $end = strrpos((string)$clean, "}");
        if ($start !== false && $end !== false && $end > $start) {
            $decoded = json_decode(substr((string)$clean, $start, $end - $start + 1), true);
        }
    }

    if (!is_array($decoded)) {
        error_log("AGREA AI unparsable answer: " . substr($text, 0, 400));
        throw new AgreaAiException("The AI answered in a format AGREA could not read. Please try again.");
    }

    $severity = strtolower((string)($decoded["severity"] ?? "low"));
    if (!in_array($severity, ["low", "medium", "high"], true)) {
        $severity = "low";
    }

    return [
        "provider" => "gemini",
        "disease" => agrea_ai_clean($decoded["disease"] ?? "Unknown", 150),
        "confidence" => max(0, min(100, (int)($decoded["confidence"] ?? 0))),
        "severity" => $severity,
        "summary" => agrea_ai_clean($decoded["summary"] ?? "", 2000),
        "treatment" => agrea_ai_clean($decoded["treatment"] ?? "", 2000),
        "prevention" => agrea_ai_clean($decoded["prevention"] ?? "", 2000),
    ];
}

function agrea_ai_clean($value, int $max): string
{
    $text = is_scalar($value) ? (string)$value : "";
    $text = trim(preg_replace('/\s+/', ' ', $text));
    if (function_exists("mb_substr")) {
        return mb_substr($text, 0, $max);
    }
    return substr($text, 0, $max);
}

/**
 * Offline demo analysis. Deterministic on the photo AND the notes: the same
 * photo with the same notes always yields the same answer, while rewriting the
 * notes produces another guess from the knowledge base.
 */
function agrea_ai_analyze_demo(string $imagePath, string $crop, string $notes): array
{
    $knowledge = agrea_plant_library();

    $lower = static function (string $value): string {
        return function_exists("mb_strtolower") ? mb_strtolower($value) : strtolower($value);
    };

    $seedSource = (string)@file_get_contents($imagePath) . "|" . $lower($crop) . "|" . $lower($notes);
    $seed = (int)hexdec(substr(sha1($seedSource), 0, 8));
    $choice = $knowledge[$seed % count($knowledge)];

    return [
        "provider" => "demo",
        "disease" => $choice["disease"],
        "confidence" => 55 + ($seed % 35),
        "severity" => $choice["severity"],
        "summary" => $choice["summary"],
        "treatment" => $choice["treatment"],
        "prevention" => $choice["prevention"],
    ];
}

/**
 * One chat turn of the Plant Doctor conversation.
 *
 * @param array  $history   list of ["role" => "user"|"assistant", "content" => string]
 * @param string|null $imagePath the original photo, sent with the first user turn
 * @return string the assistant reply as plain text
 * @throws AgreaAiException
 */
function agrea_ai_chat(array $history, ?string $imagePath, string $mimeType, string $crop, string $disease): string
{
    $config = agrea_ai_config();

    if (!$history) {
        throw new AgreaAiException("There is nothing to answer yet.");
    }

    if ($config["driver"] === "gemini") {
        return agrea_ai_chat_gemini($config, $history, $imagePath, $mimeType, $crop, $disease);
    }

    return agrea_ai_chat_demo($history, $crop, $disease);
}

function agrea_ai_chat_system(string $crop, string $disease): string
{
    $crop = $crop !== "" ? $crop : "an unknown crop";
    $disease = $disease !== "" ? $disease : "an unidentified problem";

    return "You are AGREA's plant doctor, advising a small farm in Tunisia about {$crop}. "
        . "The first diagnosis on record is: {$disease}. "
        . "Answer follow-up questions in English, in plain farmer language. "
        . "Be brief: at most six sentences, or three to five short bullets. "
        . "If the photo does not let you be sure, say what to check in the field. "
        . "Never invent a pesticide dose: always point at the product label and local rules.";
}

function agrea_ai_chat_gemini(array $config, array $history, ?string $imagePath, string $mimeType, string $crop, string $disease): string
{
    $contents = [];
    $imageAttached = false;

    foreach ($history as $turn) {
        $role = ($turn["role"] ?? "") === "assistant" ? "model" : "user";
        $text = trim((string)($turn["content"] ?? ""));
        if ($text === "") {
            continue;
        }

        // Gemini expects the conversation to start with the user.
        if (!$contents && $role === "model") {
            continue;
        }

        $parts = [["text" => $text]];

        if (!$imageAttached && $role === "user" && $imagePath !== null
            && is_file($imagePath) && filesize($imagePath) <= (int)$config["max_bytes"]) {
            $parts[] = ["inline_data" => [
                "mime_type" => $mimeType,
                "data" => base64_encode((string)file_get_contents($imagePath)),
            ]];
            $imageAttached = true;
        }

        $contents[] = ["role" => $role, "parts" => $parts];
    }

    if (!$contents) {
        throw new AgreaAiException("There is nothing to answer yet.");
    }

    $payload = [
        "systemInstruction" => ["parts" => [["text" => agrea_ai_chat_system($crop, $disease)]]],
        "contents" => $contents,
        "generationConfig" => ["temperature" => 0.4, "maxOutputTokens" => 700],
    ];

    $url = "https://generativelanguage.googleapis.com/v1beta/models/"
        . rawurlencode($config["gemini_model"]) . ":generateContent?key=" . rawurlencode($config["gemini_key"]);

    $handle = curl_init($url);
    curl_setopt_array($handle, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode($payload),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => ["Content-Type: application/json"],
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT => (int)$config["timeout"],
    ]);

    $response = curl_exec($handle);
    $status = (int)curl_getinfo($handle, CURLINFO_HTTP_CODE);
    $curlError = curl_error($handle);
    curl_close($handle);

    if ($response === false) {
        throw new AgreaAiException("The AI service could not be reached (" . $curlError . "). Check the server's internet connection.");
    }
    if ($status !== 200) {
        error_log("AGREA Gemini chat HTTP " . $status . ": " . substr((string)$response, 0, 400));
        throw new AgreaAiException("The AI service refused the message (HTTP " . $status . "). Check the Gemini key and quota.");
    }

    $decoded = json_decode((string)$response, true);
    $text = $decoded["candidates"][0]["content"]["parts"][0]["text"] ?? "";
    $text = trim(preg_replace('/\s+\n/', "\n", (string)$text));

    if ($text === "") {
        error_log("AGREA Gemini chat empty answer: " . substr((string)$response, 0, 400));
        throw new AgreaAiException("The AI service returned an empty answer. Try again in a moment.");
    }

    return $text;
}

/**
 * Offline chat fallback: keyword routing over the same knowledge base, so the
 * conversation still behaves sensibly without a key. Clearly a demonstration.
 */
function agrea_ai_chat_demo(array $history, string $crop, string $disease): string
{
    $last = "";
    for ($i = count($history) - 1; $i >= 0; $i--) {
        if (($history[$i]["role"] ?? "") === "user") {
            $last = (string)($history[$i]["content"] ?? "");
            break;
        }
    }
    $question = function_exists("mb_strtolower") ? mb_strtolower($last) : strtolower($last);
    $cropLabel = $crop !== "" ? $crop : "this plant";

    $answers = [
        ["water|irrigat|watering|dry|humid", "Water at the base in the morning and let the top two centimetres of soil dry between waterings. Wet leaves overnight are what makes most of these spots spread, so keep the foliage dry and check the drainage of the pot or the row."],
        ["treat|spray|fungicide|product|chemical|copper", "Start with the cheap steps: remove and bin the worst leaves, then improve airflow. If you use a product, pick one labelled for this crop and this problem, and follow its dose and pre-harvest interval exactly — never mix more than the label says."],
        ["spread|contagious|other plant|neighbour|row", "Assume it can travel: work the healthy rows first, clean your hands and tools with soap or alcohol between plants, and keep the affected row separate until the new growth stays clean for two weeks."],
        ["safe|eat|harvest|fruit|consum", "Fruit from a plant with a leaf disease is usually fine once washed, but do not eat anything with mould or soft rot. If you sprayed a product, respect the pre-harvest interval printed on its label."],
        ["why|reason|cause|caused", "Leaf problems on " . $cropLabel . " almost always come from three things: long leaf wetness, poor airflow, and a soil that stays too wet or too poor. Fixing those three cuts most of the recurrences."],
        ["fertil|nutrient|nitrogen|yellow", "Pale older leaves with green veins usually mean a nutrient shortage rather than a disease. A balanced fertiliser at the label rate plus compost is enough; do not overdo nitrogen, it makes the leaves softer and easier to infect."],
    ];

    foreach ($answers as [$pattern, $answer]) {
        if (preg_match('/' . $pattern . '/', $question) === 1) {
            return $answer;
        }
    }

    return "On " . $cropLabel . " the working diagnosis is " . ($disease !== "" ? $disease : "still open") . ". "
        . "To narrow it down, tell me: is the problem on the old leaves or the new ones, is the soil dry or wet two centimetres down, "
        . "and are there insects under the leaves? With those three answers I can be much more specific. "
        . "(Demo mode: add a Gemini key in config/ai.local.php for real photo analysis.)";
}
