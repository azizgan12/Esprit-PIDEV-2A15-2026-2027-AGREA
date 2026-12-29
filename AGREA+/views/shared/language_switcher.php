<?php
$agreaLanguageInSidebar = $agreaLanguageInSidebar ?? false;
$agreaLanguageReturnTo = $_SERVER["REQUEST_URI"] ?? "index.php?action=home";
?>
<form class="agrea-language-switcher<?= $agreaLanguageInSidebar ? " in-sidebar" : " floating" ?>"
      method="post" action="index.php?action=setLanguage" novalidate>
    <?= csrf_field() ?>
    <input type="hidden" name="return_to" value="<?= htmlspecialchars($agreaLanguageReturnTo, ENT_QUOTES, "UTF-8") ?>">
    <label for="agrea-language"><?= htmlspecialchars(agrea_locale() === "ar" ? "اللغة" : (agrea_locale() === "fr" ? "Langue" : "Language"), ENT_QUOTES, "UTF-8") ?></label>
    <select id="agrea-language" name="language" aria-label="Language" onchange="this.form.submit()">
        <option value="en" <?= agrea_locale() === "en" ? "selected" : "" ?>>English</option>
        <option value="fr" <?= agrea_locale() === "fr" ? "selected" : "" ?>>Français</option>
        <option value="ar" <?= agrea_locale() === "ar" ? "selected" : "" ?>>العربية</option>
    </select>
    <button type="submit"><?= htmlspecialchars(agrea_locale() === "ar" ? "تطبيق" : (agrea_locale() === "fr" ? "Appliquer" : "Apply"), ENT_QUOTES, "UTF-8") ?></button>
</form>
<script>
window.AGREA_LOCALE = <?= json_encode(agrea_locale(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
</script>
<script src="assets/js/i18n.js?v=<?= filemtime(__DIR__ . "/../../assets/js/i18n.js") ?>" defer></script>
