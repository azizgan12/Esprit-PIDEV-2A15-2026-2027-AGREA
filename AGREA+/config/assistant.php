<?php
/**
 * AGREA — general assistant ("chatbot"):
 *   - plant library lookup (diseases, treatment, prevention)
 *   - live weather from Open-Meteo (no API key)
 *   - app help, with English / French / Arabic answers
 *   - the configured AI driver for free questions
 * Returns ["text" => reply, "actions" => [["label" => ..., "href" => ...], ...]]
 */

require_once __DIR__ . "/ai.php";
require_once __DIR__ . "/plant_library.php";

/** Guess the language of a message (en / fr / ar). */
function agrea_assistant_detect_language(string $message): string
{
    if (preg_match('/[\x{0600}-\x{06FF}]/u', $message)) {
        return "ar";
    }
    $lower = mb_strtolower($message);
    if (preg_match('/\b(le|la|les|un|une|des|du|est|sont|pour|avec|comment|combien|quelle|quel|quels|bonjour|salut|merci|m[ée]t[ée]o|pluie|plante|maladie|feuille|fers?|je|tu|il|elle|nous|vous|mon|ma|mes|mais|dans|sur|par)\b/u', $lower)) {
        return "fr";
    }
    return "en";
}

/** The library entry mentioned in the question, if any. */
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

/** Live weather from Open-Meteo (Gafsa by default). */
function agrea_assistant_weather(string $message, string $lang = "en"): ?string
{
    $latitude = 34.425;
    $longitude = 8.784;
    $place = ["en" => "Gafsa", "fr" => "Gafsa", "ar" => "قفصة"][$lang] ?? "Gafsa";
    $placeName = "Gafsa";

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
            $placeName = ucfirst($name);
            $place = $placeName;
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

    $texts = [
        "en" => ["0" => "clear sky", "1" => "mostly clear", "2" => "partly cloudy", "3" => "overcast", "45" => "fog", "48" => "fog", "51" => "light drizzle", "53" => "drizzle", "55" => "drizzle", "61" => "light rain", "63" => "rain", "65" => "heavy rain", "80" => "rain showers", "81" => "rain showers", "82" => "heavy showers", "95" => "a thunderstorm", "96" => "a thunderstorm", "99" => "a thunderstorm"],
        "fr" => ["0" => "ciel dégagé", "1" => "plutôt dégagé", "2" => "partiellement nuageux", "3" => "couvert", "45" => "brouillard", "48" => "brouillard", "51" => "bruine légère", "53" => "bruine", "55" => "bruine", "61" => "pluie faible", "63" => "pluie", "65" => "forte pluie", "80" => "averses", "81" => "averses", "82" => "fortes averses", "95" => "un orage", "96" => "un orage", "99" => "un orage"],
        "ar" => ["0" => "سماء صافية", "1" => "صافية غالباً", "2" => "غائم جزئياً", "3" => "غائم", "45" => "ضباب", "48" => "ضباب", "51" => "رذاذ خفيف", "53" => "رذاذ", "55" => "رذاذ", "61" => "مطر خفيف", "63" => "مطر", "65" => "مطر غزير", "80" => "زخات", "81" => "زخات", "82" => "زخات غزيرة", "95" => "عاصفة رعدية", "96" => "عاصفة رعدية", "99" => "عاصفة رعدية"],
    ];
    $current = $data["current"];
    $code = (string)(int)($current["weather_code"] ?? 0);
    $desc = $texts[$lang][$code] ?? $texts["en"][$code] ?? "changing";
    $temp = round((float)$current["temperature_2m"]);
    $humidity = round((float)$current["relative_humidity_2m"]);
    $wind = round((float)$current["wind_speed_10m"]);
    $min = isset($data["daily"]["temperature_2m_min"][0]) ? round((float)$data["daily"]["temperature_2m_min"][0]) : null;
    $max = isset($data["daily"]["temperature_2m_max"][0]) ? round((float)$data["daily"]["temperature_2m_max"][0]) : null;
    $rain = round((float)($data["daily"]["precipitation_probability_max"][0] ?? 0));

    if ($lang === "fr") {
        $text = "Météo à " . $place . " maintenant : " . $desc . ", " . $temp . " °C, humidité " . $humidity . " %, vent " . $wind . " km/h.";
        if ($min !== null) {
            $text .= " Aujourd'hui " . $min . "–" . $max . " °C, risque de pluie " . $rain . " %.";
        }
        return $text . " Source : Open-Meteo.";
    }
    if ($lang === "ar") {
        $text = "الطقس في " . $place . " الآن: " . $desc . "، " . $temp . " °م، الرطوبة " . $humidity . " %، الريح " . $wind . " كم/س.";
        if ($min !== null) {
            $text .= " اليوم " . $min . "–" . $max . " °م، احتمال المطر " . $rain . " %.";
        }
        return $text . " المصدر: Open-Meteo.";
    }

    $text = "Weather in " . $place . " right now: " . $desc . ", " . $temp . " °C, humidity " . $humidity . " %, wind " . $wind . " km/h.";
    if ($min !== null) {
        $text .= " Today " . $min . "–" . $max . " °C, chance of rain " . $rain . " %.";
    }
    return $text . " Source: Open-Meteo.";
}

/** App help answers, localised (en / fr / ar). */
function agrea_assistant_help(string $lower, string $lang = "en"): ?string
{
    $topics = [
        "equipment|materiel|mat[ée]riel|tractor|tracteur|machine|equipement|[ée]quipement|معدات|جرار" => [
            "en" => "Equipment: open Equipment, then use the search box, the category chips, the condition filter and the min/max price — the results refresh live. On an item page, “Message the owner” opens a private conversation, “Notify me when available” alerts you on its return, and the map with “Near me” sorts the catalogue by distance.",
            "fr" => "Équipement : ouvrez Équipement, puis la recherche, les catégories, l'état et le prix min/max — les résultats se mettent à jour en direct. Sur une fiche, « Message the owner » ouvre une conversation privée, « Notify me when available » vous alerte à son retour, et la carte + « Near me » trie par distance.",
            "ar" => "المعدات: افتح صفحة المعدات ثم البحث والفئات والحالة والسعر الأدنى/الأقصى — النتائج تتحدث مباشرة. في صفحة المعدة يفتح زر «Message the owner» محادثة خاصة، و«Notify me» ينبهك عند رجوعها، والخريطة مع «Near me» ترتب حسب المسافة.",
        ],
        "shop|produit|product|order|commande|invoice|facture|fattoura|boutique|متجر|طلب|فاتورة" => [
            "en" => "Farm shop: browse Shop, add products to the cart and check out. Your orders are under My orders, and every order has an “Invoice PDF” link that opens a printable invoice.",
            "fr" => "Boutique : parcourez la boutique, ajoutez au panier et validez. Vos commandes sont dans « Mes commandes », et chaque commande a un lien « Facture PDF ».",
            "ar" => "المتجر: تصفح المتجر وأضف إلى السلة وأكمل الطلب. الطلبات في «طلباتي»، ولكل طلب زر «فاتورة PDF».",
        ],
        "plant|plante|doctor|diagnos|maladie|disease|leaf|feuille|نبات|مرض|ورقة" => [
            "en" => "Plant Doctor: send a photo from the Plant Doctor page; the assistant names the likely problem and its treatment, saves three follow-up reminders, and the report exports as PDF. The Disease library lists 20 common problems with a search box.",
            "fr" => "Plant Doctor : envoyez une photo depuis la page Plant Doctor ; l'assistant nomme le problème probable et son traitement, enregistre trois rappels, et le rapport s'exporte en PDF. La bibliothèque des maladies contient 20 fiches avec recherche.",
            "ar" => "الطبيب النباتي: أرسل صورة من صفحة Plant Doctor؛ يحدد المساعد المشكلة المحتملة وعلاجها، ويسجل ثلاثة تذكيرات، والتقرير يُصدَّر PDF. مكتبة الأمراض فيها 20 بطاقة مع بحث.",
        ],
        "pharmacy|medicament|m[ée]dicament|traitement|treat|pesticide|fungicide|engrais|fertiliz|علاج|مبيد" => [
            "en" => "For a treatment, open the Plant Doctor diagnosis or the Disease library entry: both give the treatment, prevention and pre-harvest interval. Never exceed the dose on the label.",
            "fr" => "Pour un traitement, ouvrez le diagnostic du Plant Doctor ou la fiche de la bibliothèque : vous y trouverez le traitement, la prévention et le délai avant récolte. Ne dépassez jamais la dose de l'étiquette.",
            "ar" => "للعلاج، افتح تشخيص Plant Doctor أو بطاقة المكتبة: ستجد العلاج والوقاية ومدة الانتظار قبل الحصاد. لا تتجاوز الجرعة المكتوبة على الملصق.",
        ],
        "farm|ferme|tree|arbre|carte|map|location|gps|مزرعة|شجرة|خريطة" => [
            "en" => "Farms: open My Farms to add a farm with its location, then add trees. The map picker places the farm, and Tree statistics shows counts per tree type.",
            "fr" => "Fermes : ouvrez « Mes fermes » pour ajouter une ferme avec sa localisation, puis ses arbres. Le sélecteur de carte place la ferme, et les statistiques d'arbres montrent les comptes par type.",
            "ar" => "المزارع: افتح «مزارعي» لإضافة مزرعة مع موقعها ثم الأشجار. منتقي الخريطة يحدد الموقع، وإحصائيات الأشجار تعرض الأعداد حسب النوع.",
        ],
        "community|post|comment|partage|share|like|communaut|مجتمع|منشور|تعليق" => [
            "en" => "Community: publish a post from the feed, attach a photo, GIF or video and pick a community. Members vote, comment, award, save and reply in threads; sort by Hot, New, Top or Discussed, and search posts, comments or people.",
            "fr" => "Communauté : publiez depuis le fil, joignez photo, GIF ou vidéo et choisissez une communauté. Les membres votent, commentent, récompensent, enregistrent et répondent en thread ; tri Hot, New, Top ou Discussed, et recherche dans les posts, commentaires ou membres.",
            "ar" => "المجتمع: انشر من التغذية وأرفق صورة أو GIF أو فيديو واختر مجتمعاً. للأعضاء التصويت والتعليق والمنح والحفظ والردود المتسلسلة؛ ترتيب Hot وNew وTop وDiscussed، وبحث في المنشورات والتعليقات والأعضاء.",
        ],
        "notification|bell|cloche|alert|alerte|notify|إشعار|جرس" => [
            "en" => "Notifications: the bell in the top bar lists what is new (messages, order status, items back in stock, comment replies). “Mark all read” clears the badge.",
            "fr" => "Notifications : la cloche en haut liste les nouveautés (messages, statut de commande, retour en stock, réponses aux commentaires). « Tout marquer comme lu » efface le badge.",
            "ar" => "الإشعارات: الجرس في الأعلى يعرض الجديد (رسائل، حالة الطلب، رجوع المخزون، ردود التعليقات). «تعليم الكل كمقروء» يمسح العدد.",
        ],
        "password|mot de passe|login|connexion|face id|passkey|fingerprint|empreinte|passerelle|دخول|كلمة" => [
            "en" => "Account: sign in with your email or phone number and password; the second step can be SMS, email or an authenticator app. Security settings holds the second-step choice and Face ID / passkeys.",
            "fr" => "Compte : connectez-vous avec votre e-mail ou numéro de téléphone et votre mot de passe ; la 2e étape peut être SMS, e-mail ou application d'authentification. Les paramètres de sécurité gèrent la 2e étape et Face ID / passkeys.",
            "ar" => "الحساب: سجّل الدخول بالبريد أو رقم الهاتف وكلمة المرور؛ الخطوة الثانية SMS أو بريد أو تطبيق مصادقة. إعدادات الأمان تحتوي اختيار الخطوة الثانية وFace ID / passkeys.",
        ],
        "bonjour|hello|salut|salam|bonsoir|مرحبا|السلام" => [
            "en" => "Hello! I am the AGREA assistant. Ask me about a plant problem, the weather, equipment, the shop, notifications, or how to use a page of the app.",
            "fr" => "Bonjour ! Je suis l'assistant AGREA. Posez-moi une question sur une plante, la météo, l'équipement, la boutique, les notifications ou un écran de l'application.",
            "ar" => "مرحباً! أنا مساعد AGREA. اسألني عن نبات، الطقس، المعدات، المتجر، الإشعارات أو أي صفحة في التطبيق.",
        ],
    ];
    foreach ($topics as $pattern => $answers) {
        if (preg_match('/(' . $pattern . ')/iu', $lower) === 1) {
            return $answers[$lang] ?? $answers["en"];
        }
    }
    return null;
}

/** Suggested action buttons for a reply. */
function agrea_assistant_actions(string $lower, string $lang = "en"): array
{
    $labels = [
        "en" => ["equipment" => "Browse equipment", "plant" => "Plant Doctor", "library" => "Disease library", "shop" => "Farm shop", "orders" => "My orders", "community" => "Open community", "newchat" => "New chat"],
        "fr" => ["equipment" => "Voir les équipements", "plant" => "Plant Doctor", "library" => "Bibliothèque des maladies", "shop" => "Boutique", "orders" => "Mes commandes", "community" => "Ouvrir la communauté", "newchat" => "Nouvelle question"],
        "ar" => ["equipment" => "تصفح المعدات", "plant" => "الطبيب النباتي", "library" => "مكتبة الأمراض", "shop" => "المتجر", "orders" => "طلباتي", "community" => "افتح المجتمع", "newchat" => "سؤال جديد"],
    ];
    $L = $labels[$lang] ?? $labels["en"];
    $actions = [];
    if ($lower !== "" && preg_match('/equip|materiel|mat[ée]riel|tractor|tracteur|[ée]quipement|معدات|جرار/iu', $lower)) {
        $actions[] = ["label" => $L["equipment"], "href" => "index.php?action=equipment"];
    }
    if ($lower !== "" && preg_match('/plant|plante|doctor|maladie|disease|leaf|feuille|نبات|مرض/iu', $lower)) {
        $actions[] = ["label" => $L["plant"], "href" => "index.php?action=plantDoctor"];
        $actions[] = ["label" => $L["library"], "href" => "index.php?action=plantLibrary"];
    }
    if ($lower !== "" && preg_match('/shop|produit|product|order|commande|invoice|facture|fattoura|boutique|متجر|طلب|فاتورة/iu', $lower)) {
        $actions[] = ["label" => $L["shop"], "href" => "index.php?action=shop"];
        $actions[] = ["label" => $L["orders"], "href" => "index.php?action=myOrders"];
    }
    if ($lower !== "" && preg_match('/community|communit|post|comment|partage|communaut|مجتمع|منشور/iu', $lower)) {
        $actions[] = ["label" => $L["community"], "href" => "index.php?action=community"];
    }
    $seen = [];
    $out = [];
    foreach ($actions as $action) {
        if (!isset($seen[$action["href"]])) {
            $seen[$action["href"]] = true;
            $out[] = $action;
        }
    }
    return array_slice($out, 0, 3);
}

function agrea_assistant_greeting(string $lang = "en"): string
{
    $greetings = [
        "en" => "Hello! I am the AGREA assistant.",
        "fr" => "Bonjour ! Je suis l'assistant AGREA.",
        "ar" => "مرحباً! أنا مساعد AGREA.",
    ];
    return $greetings[$lang] ?? $greetings["en"];
}

/**
 * Build the assistant reply.
 * @return array{text:string, actions:array, lang:string}
 */
function agrea_assistant_reply(string $message, array $history = [], ?string $lang = null): array
{
    $message = trim($message);
    $detected = agrea_assistant_detect_language($message);
    $lang = in_array($lang, ["en", "fr", "ar"], true) ? $lang : $detected;

    if ($message === "") {
        return ["text" => agrea_assistant_greeting($lang), "actions" => [], "lang" => $lang];
    }
    $lower = mb_strtolower($message);

    $entry = agrea_assistant_find_disease($lower);
    if ($entry !== null) {
        if ($lang === "fr") {
            $text = $entry["disease"] . " (fiche en anglais) — " . $entry["summary"]
                . "\n\nTraitement : " . $entry["treatment"] . "\n\nPrévention : " . $entry["prevention"];
        } elseif ($lang === "ar") {
            $text = $entry["disease"] . " (البطاقة بالإنجليزية) — " . $entry["summary"]
                . "\n\nالعلاج: " . $entry["treatment"] . "\n\nالوقاية: " . $entry["prevention"];
        } else {
            $text = $entry["disease"] . " — " . $entry["summary"]
                . "\n\nTreatment: " . $entry["treatment"] . "\n\nPrevention: " . $entry["prevention"];
        }
        return ["text" => $text, "actions" => agrea_assistant_actions($lower, $lang), "lang" => $lang];
    }

    if (preg_match('/weather|m[ée]t[ée]o|forecast|rain|pluie|temp[ée]rature|wind|vent|humid|طقس|مطر|ريح|حرارة/i', $lower) === 1) {
        $weather = agrea_assistant_weather($message, $lang);
        if ($weather !== null) {
            return ["text" => $weather, "actions" => [], "lang" => $lang];
        }
        $missing = [
            "en" => "I could not reach the weather service (Open-Meteo) right now. Check the internet connection and try again.",
            "fr" => "Je n'arrive pas à joindre le service météo (Open-Meteo) pour le moment. Vérifiez la connexion et réessayez.",
            "ar" => "لم أتمكن من الاتصال بخدمة الطقس (Open-Meteo) الآن. تحقق من الإنترنت وحاول مرة أخرى.",
        ];
        return ["text" => $missing[$lang], "actions" => [], "lang" => $lang];
    }

    $help = agrea_assistant_help($lower, $lang);
    if ($help !== null) {
        return ["text" => $help, "actions" => agrea_assistant_actions($lower, $lang), "lang" => $lang];
    }

    // Free question: use the configured AI driver.
    $conversation = [];
    foreach ($history as $turn) {
        if (isset($turn["role"], $turn["content"])) {
            $conversation[] = ["role" => (string)$turn["role"], "content" => (string)$turn["content"]];
        }
    }
    $prompt = $message;
    if ($lang !== "en") {
        $prompt .= "\n\n(Please answer in " . ($lang === "fr" ? "French" : "Arabic") . ".)";
    }
    $conversation[] = ["role" => "user", "content" => $prompt];

    try {
        if (agrea_ai_driver() === "gemini") {
            $text = agrea_ai_chat($conversation, null, "text/plain", "", "");
        } else {
            $text = agrea_ai_chat_demo($conversation, "", "");
        }
    } catch (Throwable $error) {
        error_log("AGREA assistant: " . $error->getMessage());
        $texts = [
            "en" => "I could not reach the AI service right now. Try again, or ask about the plant library, the weather, equipment or the shop.",
            "fr" => "Je n'arrive pas à joindre le service IA pour le moment. Réessayez, ou demandez la bibliothèque des plantes, la météo, l'équipement ou la boutique.",
            "ar" => "لا أستطيع الوصول إلى خدمة الذكاء الاصطناعي الآن. حاول مرة أخرى، أو اسأل عن مكتبة النباتات أو الطقس أو المعدات أو المتجر.",
        ];
        $text = $texts[$lang];
    }
    return ["text" => $text, "actions" => agrea_assistant_actions($lower, $lang), "lang" => $lang];
}
