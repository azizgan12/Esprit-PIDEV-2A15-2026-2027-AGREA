<?php
/**
 * AGREA — public landing page (Apple-like minimal) shown to visitors before login.
 * Auto language: EN / FR / AR from the site's locale (agrea_locale()).
 */
$lang = function_exists("agrea_locale") ? agrea_locale() : "en";
if (!in_array($lang, ["en", "fr", "ar"], true)) {
    $lang = "en";
}
$dir = $lang === "ar" ? "rtl" : "ltr";

$copy = [
    "en" => [
        "title" => "AGREA — Grow smarter. Farm greener.",
        "nav_how" => "How it works",
        "nav_faq" => "FAQ",
        "nav_login" => "Sign in",
        "nav_start" => "Get started",
        "hero1" => "Grow smarter.",
        "hero2" => "Farm greener.",
        "sub" => "Diagnose a plant from a photo, manage your equipment, sell your harvest and learn from other farmers — all in one calm place.",
        "cta1" => "Create an account",
        "cta2" => "Sign in",
        "note" => "Free to start · English, Français, العربية",
        "diag_label" => "AI diagnosis",
        "diag_title" => "Leaf spot (fungal)",
        "diag_text" => "Severity: medium · Confidence 96 %",
        "img_alt" => "A tomato plant diagnosed with leaf spot",
        "how_kicker" => "How it works",
        "how_title" => "Three steps, from a leaf to a harvest.",
        "s1t" => "Create your account",
        "s1d" => "Sign up in a minute, verify your phone and add your farm on the map.",
        "s2t" => "Scan a leaf",
        "s2d" => "Send a photo: the doctor names the problem, gives the treatment and reminds you when to check again.",
        "s3t" => "Sell & share",
        "s3d" => "List your equipment, sell your harvest, ask the community and upvote the best advice.",
        "faq_kicker" => "FAQ",
        "faq_title" => "Questions, answered.",
        "q1" => "What is AGREA?",
        "a1" => "An agricultural platform for Tunisian farmers: a plant doctor, a farm map, an equipment catalogue, a marketplace, a community and an assistant.",
        "q2" => "Is it free?",
        "a2" => "Yes. Creating an account is free, and Plant Doctor includes a few free analyses before the optional pro plan.",
        "q3" => "How does the plant doctor work?",
        "a3" => "Send a photo of a leaf or fruit. The assistant names the likely problem, gives the treatment and prevention steps, schedules reminders and exports a PDF report.",
        "q4" => "Can I sell my products?",
        "a4" => "Yes — open the Farm Shop, publish your products, manage your orders and give your customers an invoice PDF.",
        "q5" => "Does it work on a phone?",
        "a5" => "Yes, the interface adapts to phones and the assistant understands voice in English, French and Arabic.",
        "q6" => "Who can see my data?",
        "a6" => "Your farms, diagnoses and messages are private. Only what you publish in the community is visible to members.",
        "footer_tag" => "Grow together.",
        "footer_copy" => "© 2026 AGREA · Made for Tunisian farmers.",
    ],
    "fr" => [
        "title" => "AGREA — Cultivez mieux. Votre ferme, en mieux.",
        "nav_how" => "Comment ça marche",
        "nav_faq" => "FAQ",
        "nav_login" => "Se connecter",
        "nav_start" => "Commencer",
        "hero1" => "Cultivez mieux.",
        "hero2" => "Votre ferme, en mieux.",
        "sub" => "Diagnostiquez une plante depuis une photo, gérez votre matériel, vendez votre récolte et apprenez des autres agriculteurs — au même endroit.",
        "cta1" => "Créer un compte",
        "cta2" => "Se connecter",
        "note" => "Gratuit pour commencer · English, Français, العربية",
        "diag_label" => "Diagnostic IA",
        "diag_title" => "Tache foliaire (fongique)",
        "diag_text" => "Gravité : moyenne · Confiance 96 %",
        "img_alt" => "Une tomate diagnostiquée avec une tache foliaire",
        "how_kicker" => "Comment ça marche",
        "how_title" => "Trois étapes, de la feuille à la récolte.",
        "s1t" => "Créez votre compte",
        "s1d" => "Inscrivez-vous en une minute, vérifiez votre téléphone et placez votre ferme sur la carte.",
        "s2t" => "Scannez une feuille",
        "s2d" => "Envoyez une photo : le docteur nomme le problème, donne le traitement et vous rappelle quand vérifier.",
        "s3t" => "Vendez et partagez",
        "s3d" => "Publiez votre matériel, vendez votre récolte, demandez à la communauté et votez les meilleurs conseils.",
        "faq_kicker" => "FAQ",
        "faq_title" => "Vos questions, nos réponses.",
        "q1" => "Qu'est-ce qu'AGREA ?",
        "a1" => "Une plateforme agricole pour les agriculteurs tunisiens : un docteur des plantes, une carte des fermes, un catalogue de matériel, une boutique, une communauté et un assistant.",
        "q2" => "Est-ce gratuit ?",
        "a2" => "Oui. La création de compte est gratuite et Plant Doctor offre quelques analyses gratuites avant l'offre pro facultative.",
        "q3" => "Comment fonctionne le docteur des plantes ?",
        "a3" => "Envoyez une photo de feuille ou de fruit. L'assistant nomme le problème probable, donne le traitement et la prévention, planifie des rappels et exporte un rapport PDF.",
        "q4" => "Puis-je vendre mes produits ?",
        "a4" => "Oui — ouvrez la boutique, publiez vos produits, gérez vos commandes et fournissez une facture PDF à vos clients.",
        "q5" => "Ça marche sur un téléphone ?",
        "a5" => "Oui, l'interface s'adapte aux téléphones et l'assistant comprend la voix en anglais, français et arabe.",
        "q6" => "Qui voit mes données ?",
        "a6" => "Vos fermes, diagnostics et messages sont privés. Seuls les posts publiés dans la communauté sont visibles par les membres.",
        "footer_tag" => "Cultiver ensemble.",
        "footer_copy" => "© 2026 AGREA · Fait pour les agriculteurs tunisiens.",
    ],
    "ar" => [
        "title" => "AGREA — ازرع أذكى. أرضك، أسهل.",
        "nav_how" => "كيف يعمل",
        "nav_faq" => "الأسئلة الشائعة",
        "nav_login" => "تسجيل الدخول",
        "nav_start" => "ابدأ الآن",
        "hero1" => "ازرع أذكى.",
        "hero2" => "أرضك، أسهل.",
        "sub" => "شخّص نبتتك بصورة، أدِر معداتك، بِع محصولك وتعلّم من المزارعين الآخرين — في مكان واحد.",
        "cta1" => "إنشاء حساب",
        "cta2" => "تسجيل الدخول",
        "note" => "مجاني للبدء · English, Français, العربية",
        "diag_label" => "تشخيص ذكي",
        "diag_title" => "بقعة ورقية (فطرية)",
        "diag_text" => "الخطورة: متوسطة · الثقة 96%",
        "img_alt" => "طماطم مشخصة ببقعة ورقية",
        "how_kicker" => "كيف يعمل",
        "how_title" => "ثلاث خطوات، من الورقة إلى الحصاد.",
        "s1t" => "أنشئ حسابك",
        "s1d" => "سجّل في دقيقة، أكّد هاتفك وأضف مزرعتك على الخريطة.",
        "s2t" => "صوّر ورقة",
        "s2d" => "أرسل صورة: يحدد الطبيب المشكلة ويعطي العلاج ويذكّرك بموعد المراجعة.",
        "s3t" => "بِع وشارِك",
        "s3d" => "اعرض معداتك، بِع محصولك، اسأل المجتمع وصوّت لأفضل نصيحة.",
        "faq_kicker" => "الأسئلة الشائعة",
        "faq_title" => "أسئلتكم، وأجوبتنا.",
        "q1" => "ما هو AGREA؟",
        "a1" => "منصة زراعية للمزارعين التونسيين: طبيب نبات، خريطة مزارع، كتالوج معدات، متجر، مجتمع ومساعد.",
        "q2" => "هل هو مجاني؟",
        "a2" => "نعم. إنشاء الحساب مجاني، وطبيب النبات يمنح بعض التحاليل المجانية قبل الخطة المدفوعة الاختيارية.",
        "q3" => "كيف يعمل طبيب النبات؟",
        "a3" => "أرسل صورة لورقة أو فاكهة. يحدد المساعد المشكلة المحتملة، ويعطي العلاج وطرق الوقاية، ويجدول تذكيرات، ويصدّر تقرير PDF.",
        "q4" => "هل يمكنني بيع منتجاتي؟",
        "a4" => "نعم — افتح المتجر، انشر منتجاتك، أدر طلباتك وقدّم فاتورة PDF لعملائك.",
        "q5" => "هل يعمل على الهاتف؟",
        "a5" => "نعم، الواجهة تتكيف مع الهاتف والمساعد يفهم الصوت بالإنكليزية والفرنسية والعربية.",
        "q6" => "من يرى بياناتي؟",
        "a6" => "مزارعك وتشخيصاتك ورسائلك خاصة. فقط ما تنشره في المجتمع يظهر للأعضاء.",
        "footer_tag" => "لنزرع معاً.",
        "footer_copy" => "© 2026 AGREA · صُنع للمزارعين التونسيين.",
    ],
];
$T = $copy[$lang];
$e = static function ($value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
};
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $e($T["title"]) ?></title>
    <meta name="description" content="<?= $e($T["sub"]) ?>">
    <meta name="theme-color" content="#ffffff">
    <link rel="icon" href="assets/images/logo/AGREA.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/landing.css?v=<?= filemtime(__DIR__ . "/../../assets/css/landing.css") ?>">
    <script>try{if(localStorage.getItem("agrea-theme")==="dark"){document.documentElement.setAttribute("data-theme","dark");}}catch(e){}</script>
</head>
<body class="lp">
<header class="lp-nav" id="lp-nav">
    <a class="lp-brand" href="index.php?action=landing">
        <img src="assets/images/logo/AGREA.png" alt="" width="30" height="30">
        <span>AGREA</span>
    </a>
    <nav class="lp-nav-links">
        <a href="#how"><?= $e($T["nav_how"]) ?></a>
        <a href="#faq"><?= $e($T["nav_faq"]) ?></a>
        <form class="lp-lang" method="post" action="index.php?action=setLanguage">
            <?= csrf_field() ?>
            <input type="hidden" name="return_to" value="index.php?action=landing">
            <select name="language" aria-label="Language" onchange="this.form.submit()">
                <option value="en"<?= $lang === "en" ? " selected" : "" ?>>EN</option>
                <option value="fr"<?= $lang === "fr" ? " selected" : "" ?>>FR</option>
                <option value="ar"<?= $lang === "ar" ? " selected" : "" ?>>AR</option>
            </select>
        </form>
        <a class="lp-nav-login" href="index.php?action=login"><?= $e($T["nav_login"]) ?></a>
        <a class="lp-nav-cta" href="index.php?action=register"><?= $e($T["nav_start"]) ?></a>
    </nav>
</header>

<main class="lp-main">
    <section class="lp-hero">
        <h1 class="lp-title lp-reveal">
            <?= $e($T["hero1"]) ?><br>
            <span><?= $e($T["hero2"]) ?></span>
        </h1>
        <p class="lp-sub lp-reveal"><?= $e($T["sub"]) ?></p>
        <div class="lp-cta lp-reveal">
            <a class="lp-btn lp-btn-dark" href="index.php?action=register"><?= $e($T["cta1"]) ?></a>
            <a class="lp-btn lp-btn-light" href="index.php?action=login"><?= $e($T["cta2"]) ?></a>
        </div>
        <p class="lp-note lp-reveal"><?= $e($T["note"]) ?></p>

        <figure class="lp-showcase lp-reveal">
            <div class="lp-showcase-frame">
                <img src="assets/images/landing/hero-tomato.jpg" alt="<?= $e($T["img_alt"]) ?>" width="1024" height="576" loading="eager">
                <div class="lp-chip lp-chip-one">
                    <span class="lp-dot"></span>
                    <span><?= $e($T["diag_title"]) ?></span>
                </div>
                <div class="lp-chip lp-chip-two">
                    <span class="lp-chip-emoji" aria-hidden="true">🍅</span>
                    <span>Plant Doctor</span>
                </div>
                <div class="lp-panel">
                    <span class="lp-panel-label"><?= $e($T["diag_label"]) ?></span>
                    <strong><?= $e($T["diag_title"]) ?></strong>
                    <span class="lp-panel-text"><?= $e($T["diag_text"]) ?></span>
                    <span class="lp-panel-bars" aria-hidden="true"><i></i><i></i><i></i></span>
                </div>
            </div>
        </figure>
    </section>

    <section class="lp-how" id="how">
        <p class="lp-kicker lp-reveal"><?= $e($T["how_kicker"]) ?></p>
        <h2 class="lp-h2 lp-reveal"><?= $e($T["how_title"]) ?></h2>
        <div class="lp-steps">
            <article class="lp-step lp-reveal">
                <span class="lp-num" aria-hidden="true">01</span>
                <h3><?= $e($T["s1t"]) ?></h3>
                <p><?= $e($T["s1d"]) ?></p>
            </article>
            <article class="lp-step lp-reveal">
                <span class="lp-num" aria-hidden="true">02</span>
                <h3><?= $e($T["s2t"]) ?></h3>
                <p><?= $e($T["s2d"]) ?></p>
            </article>
            <article class="lp-step lp-reveal">
                <span class="lp-num" aria-hidden="true">03</span>
                <h3><?= $e($T["s3t"]) ?></h3>
                <p><?= $e($T["s3d"]) ?></p>
            </article>
        </div>
    </section>

    <section class="lp-faq" id="faq">
        <p class="lp-kicker lp-reveal"><?= $e($T["faq_kicker"]) ?></p>
        <h2 class="lp-h2 lp-reveal"><?= $e($T["faq_title"]) ?></h2>
        <div class="lp-faq-list">
            <?php for ($i = 1; $i <= 6; $i++): ?>
                <details class="lp-q lp-reveal">
                    <summary><?= $e($T["q" . $i]) ?></summary>
                    <p><?= $e($T["a" . $i]) ?></p>
                </details>
            <?php endfor; ?>
        </div>
    </section>
</main>

<footer class="lp-footer">
    <div class="lp-footer-in">
        <div class="lp-foot-brand">
            <img src="assets/images/logo/AGREA.png" alt="" width="28" height="28">
            <div>
                <strong>AGREA</strong>
                <span><?= $e($T["footer_tag"]) ?></span>
            </div>
        </div>
        <div class="lp-foot-links">
            <a href="index.php?action=login"><?= $e($T["nav_login"]) ?></a>
            <a href="index.php?action=register"><?= $e($T["nav_start"]) ?></a>
            <a href="#how"><?= $e($T["nav_how"]) ?></a>
            <a href="#faq"><?= $e($T["nav_faq"]) ?></a>
        </div>
        <p class="lp-copy"><?= $e($T["footer_copy"]) ?></p>
    </div>
</footer>

<script src="assets/js/landing.js?v=<?= filemtime(__DIR__ . "/../../assets/js/landing.js") ?>" defer></script>
</body>
</html>
