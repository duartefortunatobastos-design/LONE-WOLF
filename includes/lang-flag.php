<?php

/**
 * Bandeiras como SVG local (emojis 🇵🇹 não renderizam bem no Windows).
 */
function lw_lang_flag_iso(array $lang): string
{
    $iso = strtolower((string) ($lang["iso"] ?? "pt"));

    return preg_match("/^[a-z]{2}$/", $iso) ? $iso : "pt";
}

function lw_lang_flag_src(string $iso): string
{
    $iso = strtolower(preg_replace("/[^a-z]/", "", $iso));

    return "assets/flags/" . ($iso !== "" ? $iso : "pt") . ".svg";
}

function lw_lang_flag_img(
    array $lang,
    string $class = "lw-lang-flag-img",
    int $width = 20,
    array $attrs = []
): string {
    $iso = lw_lang_flag_iso($lang);
    $src = lw_lang_flag_src($iso);
    $height = (int) max(12, round($width * 0.75));

    $attrHtml = '';
    foreach ($attrs as $key => $value) {
        if ($value === null || $value === "") {
            continue;
        }
        $attrHtml .= ' ' . htmlspecialchars((string) $key, ENT_QUOTES, "UTF-8") . '="'
            . htmlspecialchars((string) $value, ENT_QUOTES, "UTF-8") . '"';
    }

    return '<img class="' . htmlspecialchars($class, ENT_QUOTES, "UTF-8") . '" src="'
        . htmlspecialchars($src, ENT_QUOTES, "UTF-8") . '" alt="" width="' . $width . '" height="'
        . $height . '" loading="lazy" decoding="async"' . $attrHtml . '>';
}