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
        "gemini_model" => "gemini-3.8-flash",
        // used when the main model stays overloaded ("" turns this off)
        "gemini_fallback_model" => "gemini-3.5-flash-lite",
        "timeout" => 60,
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

/**
 * Sends one generateContent request. A busy service (500 or 503) is retried
 * after a short wait, then the fallback model is tried.
 *
 * @return string the raw JSON response of a successful call
 * @throws AgreaAiException
 */
function agrea_ai_gemini_send(array $config, array $payload): string
{
    $models = array_values(array_unique(array_filter([$config["gemini_model"], $config["gemini_fallback_model"]])));
    // Two retries on the main model, one on the fallback.
    $waits = [[0, 1, 3], [0, 2]];
    $body = json_encode($payload);
    $deadline = time() + (int)$config["timeout"];
    if (function_exists("set_time_limit")) {
        set_time_limit((int)$config["timeout"] + 30);
    }
    $status = 0;
    $timedOut = false;

    foreach ($models as $index => $model) {
        foreach ($waits[min($index, 1)] as $wait) {
            if (time() + $wait >= $deadline) {
                break 2;
            }
            sleep($wait);

            $handle = curl_init("https://generativelanguage.googleapis.com/v1beta/models/"
                . rawurlencode($model) . ":generateContent");
            curl_setopt_array($handle, [
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => $body,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_HTTPHEADER => ["Content-Type: application/json", "x-goog-api-key: " . $config["gemini_key"]],
                CURLOPT_CONNECTTIMEOUT => 10,
                // one slow model must leave time for the fallback
                CURLOPT_TIMEOUT => max(1, min(30, $deadline - time())),
            ]);
            $response = curl_exec($handle);
            $status = (int)curl_getinfo($handle, CURLINFO_HTTP_CODE);
            $curlError = curl_error($handle);
            $timedOut = curl_errno($handle) === CURLE_OPERATION_TIMEDOUT
                && curl_getinfo($handle, CURLINFO_CONNECT_TIME) > 0;
            curl_close($handle);

            if ($timedOut) {
                error_log("AGREA Gemini " . $model . " timed out");
                continue 2;
            }
            if ($response === false) {
                throw new AgreaAiException("The AI service could not be reached (" . $curlError . "). Check the server's internet connection.");
            }
            if ($status === 200) {
                return (string)$response;
            }
            error_log("AGREA Gemini " . $model . " HTTP " . $status . ": " . substr((string)$response, 0, 400));
            if ($status !== 500 && $status !== 503) {
                break 2;
            }
        }
    }

    if ($timedOut) {
        throw new AgreaAiException("Google's AI took too long to answer. It may be busy, or your connection slow. Try again in a few minutes.");
    }
    throw new AgreaAiException(agrea_ai_http_message($status));
}

/**
 * The photo as it is sent to the AI: at most 1024 px on its long side, same
 * format. Without the GD extension the original file is sent unchanged.
 */
function agrea_ai_image_bytes(string $path, string $mimeType): string
{
    $original = (string)file_get_contents($path);
    $writers = ["image/jpeg" => "imagejpeg", "image/png" => "imagepng", "image/webp" => "imagewebp"];
    $writer = $writers[$mimeType] ?? "";
    if ($writer === "" || !function_exists($writer) || !function_exists("imagescale")) {
        return $original;
    }

    $size = @getimagesize($path);
    // very large pictures could exhaust PHP's memory while decoding
    if (!$size || max($size[0], $size[1]) <= 1024 || $size[0] * $size[1] > 16000000) {
        return $original;
    }
    $image = @imagecreatefromstring($original);
    if (!$image) {
        return $original;
    }
    $ratio = 1024 / max($size[0], $size[1]);
    $small = imagescale($image, max(1, (int)round($size[0] * $ratio)), max(1, (int)round($size[1] * $ratio)));
    if (!$small) {
        return $original;
    }
    ob_start();
    $writer($small);
    $bytes = (string)ob_get_clean();

    return $bytes !== "" ? $bytes : $original;
}

function agrea_ai_http_message(int $status): string
{
    if ($status === 500 || $status === 503) {
        return "Google's AI is overloaded right now (HTTP " . $status . "). Your key is not the problem. Wait a few minutes and try again.";
    }
    if ($status === 429) {
        return "The Gemini request limit is reached (HTTP 429). Wait a minute, or check your quota in Google AI Studio.";
    }
    if ($status === 404) {
        return "The configured Gemini model was not found (HTTP 404). Check gemini_model in config/ai.local.php.";
    }
    if (in_array($status, [400, 401, 403], true)) {
        return "Gemini rejected the request (HTTP " . $status . "). Check the API key in config/ai.local.php.";
    }
    return "The AI service did not answer (HTTP " . $status . "). Please try again.";
}

function agrea_ai_analyze_gemini(array $config, string $imagePath, string $mimeType, string $crop, string $notes): array
{
    $payload = [
        "contents" => [[
            "parts" => [
                ["text" => agrea_ai_prompt($crop, $notes)],
                ["inline_data" => [
                    "mime_type" => $mimeType,
                    "data" => base64_encode(agrea_ai_image_bytes($imagePath, $mimeType)),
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

    $response = agrea_ai_gemini_send($config, $payload);

    $decoded = json_decode($response, true);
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

    // Match the crop and the notes against the library first (a word in the
    // disease name is worth more than the crop) so the demo answer stays
    // plausible; ties are resolved by the image seed.
    $terms = array_values(array_filter(
        preg_split('/[^a-z0-9]+/', $lower($crop . " " . $notes)) ?: [],
        static function (string $term): bool {
            return strlen($term) >= 4;
        }
    ));
    $best = -1;
    $group = [];
    if ($terms) {
        foreach ($knowledge as $entry) {
            $disease = $lower((string)($entry["disease"] ?? ""));
            $cropHay = $lower((string)($entry["crop"] ?? "") . " " . (string)($entry["type"] ?? ""));
            $score = 0;
            foreach ($terms as $term) {
                if (strpos($disease, $term) !== false) {
                    $score += 3;
                }
                if (strpos($cropHay, $term) !== false) {
                    $score += 1;
                }
            }
            if ($score > $best) {
                $best = $score;
                $group = [$entry];
            } elseif ($score === $best && $score > 0) {
                $group[] = $entry;
            }
        }
    }
    $pool = $group ?: $knowledge;
    $choice = $pool[$seed % count($pool)];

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
                "data" => base64_encode(agrea_ai_image_bytes($imagePath, $mimeType)),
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
        "generationConfig" => ["temperature" => 0.4, "maxOutputTokens" => 4096],
    ];

    $response = agrea_ai_gemini_send($config, $payload);

    $decoded = json_decode($response, true);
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

/**
 * Recognises a tree from one photo of its leaf. There is no offline fallback:
 * a made-up species would be worse than no answer, so a Gemini key is required.
 *
 * @return array{is_leaf:bool,name:string,scientific_name:string,confidence:int,features:string,alternatives:array}
 * @throws AgreaAiException
 */
function agrea_ai_identify_leaf(string $imagePath, string $mimeType): array
{
    $config = agrea_ai_config();
    if ($config["driver"] !== "gemini") {
        throw new AgreaAiException("Leaf recognition needs a Gemini API key. Add it in config/ai.local.php.");
    }

    $prompt = "Identify the tree species from the leaf in this photo. The farm is in Tunisia.\n"
        . "Rules:\n"
        . "- is_leaf is false if the photo shows no leaf or foliage that can be identified; leave the other text empty then.\n"
        . "- name is the short common English name a farmer would use, such as Olive, Orange, Fig or Almond.\n"
        . "- scientific_name is the Latin name. Use only the genus if the species cannot be told apart.\n"
        . "- confidence is an integer 0-100 for this single photo. Be honest: similar leaves mean low confidence.\n"
        . "- features is one or two sentences on what in the leaf led to this answer.\n"
        . "- alternatives lists up to 2 other possible trees, each with name and confidence.";

    $text = ["type" => "string"];
    $number = ["type" => "integer"];
    $payload = [
        "contents" => [[
            "parts" => [
                ["text" => $prompt],
                ["inline_data" => ["mime_type" => $mimeType, "data" => base64_encode(agrea_ai_image_bytes($imagePath, $mimeType))]],
            ],
        ]],
        "generationConfig" => [
            "responseMimeType" => "application/json",
            "responseSchema" => [
                "type" => "object",
                "properties" => [
                    "is_leaf" => ["type" => "boolean"],
                    "name" => $text,
                    "scientific_name" => $text,
                    "confidence" => $number,
                    "features" => $text,
                    "alternatives" => ["type" => "array", "items" => [
                        "type" => "object",
                        "properties" => ["name" => $text, "confidence" => $number],
                        "required" => ["name", "confidence"],
                    ]],
                ],
                "required" => ["is_leaf", "name", "scientific_name", "confidence", "features", "alternatives"],
            ],
        ],
    ];

    $response = agrea_ai_gemini_send($config, $payload);

    $decoded = json_decode($response, true);
    $answer = "";
    foreach ($decoded["candidates"][0]["content"]["parts"] ?? [] as $part) {
        if (empty($part["thought"])) {
            $answer .= $part["text"] ?? "";
        }
    }

    return agrea_ai_parse_leaf($answer);
}

/** Turns the model's JSON into the fixed shape the view expects. */
function agrea_ai_parse_leaf(string $answer): array
{
    $data = json_decode(trim($answer), true);
    if (!is_array($data) || !isset($data["is_leaf"])) {
        error_log("AGREA AI unparsable leaf answer: " . substr($answer, 0, 400));
        throw new AgreaAiException("The AI answered in a format AGREA could not read. Please try again.");
    }

    $percent = static fn($value) => max(0, min(100, (int)$value));
    $alternatives = [];
    foreach (is_array($data["alternatives"] ?? null) ? $data["alternatives"] : [] as $item) {
        $name = agrea_ai_clean($item["name"] ?? "", 100);
        if ($name !== "" && count($alternatives) < 2) {
            $alternatives[] = ["name" => $name, "confidence" => $percent($item["confidence"] ?? 0)];
        }
    }
    $name = agrea_ai_clean($data["name"] ?? "", 100);

    return [
        "is_leaf" => (bool)$data["is_leaf"] && $name !== "",
        "name" => $name,
        "scientific_name" => agrea_ai_clean($data["scientific_name"] ?? "", 150),
        "confidence" => $percent($data["confidence"] ?? 0),
        "features" => agrea_ai_clean($data["features"] ?? "", 600),
        "alternatives" => $alternatives,
    ];
}
