<?php

function agrea_locale(): string
{
    $locale = $_SESSION["agrea_locale"] ?? "en";
    return in_array($locale, ["en", "fr", "ar"], true) ? $locale : "en";
}

function agrea_locale_direction(): string
{
    return agrea_locale() === "ar" ? "rtl" : "ltr";
}

function agrea_localize_document(string $html): string
{
    $attributes = 'lang="' . agrea_locale() . '" dir="' . agrea_locale_direction() . '"';
    return preg_replace('/<html lang="[^"]*">/', '<html ' . $attributes . '>', $html, 1);
}
