<?php

require_once __DIR__ . "/../site-languages.php";

function lw_i18n_page_id(): string
{
    $script = basename($_SERVER["SCRIPT_NAME"] ?? "index.php");
    if ($script === "") {
        return "index";
    }

    return str_replace(".php", "", $script);
}

function lw_i18n_lang_codes(): array
{
    static $codes = null;
    if ($codes !== null) {
        return $codes;
    }
    $langs = require __DIR__ . "/../site-languages.php";
    $codes = array_column($langs, "code");

    return $codes;
}

function lw_i18n_bundle_path(string $lang): string
{
    return __DIR__ . "/bundles/" . $lang . ".json";
}

/** @return array<string, string> */
function lw_i18n_load_bundle(string $lang): array
{
    static $cache = [];
    if (isset($cache[$lang])) {
        return $cache[$lang];
    }

    $path = lw_i18n_bundle_path($lang);
    if (!is_readable($path)) {
        $cache[$lang] = [];

        return [];
    }

    $data = json_decode(file_get_contents($path), true);
    $cache[$lang] = is_array($data) ? $data : [];

    return $cache[$lang];
}

/**
 * @param array<string, array<string, string>> $local ex.: ["pt" => [...], "en" => [...]]
 * @return array<string, array<string, string>>
 */
/** @return array<string, array<string, string>>|null */
function lw_i18n_load_page_bundle(string $pageId): ?array
{
    static $cache = [];
    if (array_key_exists($pageId, $cache)) {
        return $cache[$pageId];
    }

    $path = __DIR__ . "/bundles/pages/" . $pageId . ".json";
    if (!is_readable($path)) {
        $cache[$pageId] = null;

        return null;
    }

    $data = json_decode(file_get_contents($path), true);
    $cache[$pageId] = is_array($data) ? $data : null;

    return $cache[$pageId];
}

function lw_i18n_build_full_page_translations(string $pageId, array $local): array
{
    $prefix = $pageId . ".";
    $codes = lw_i18n_lang_codes();
    $out = [];
    $pageBundle = lw_i18n_load_page_bundle($pageId);

    foreach ($codes as $code) {
        $slice = [];
        if (is_array($pageBundle) && !empty($pageBundle[$code])) {
            $slice = $pageBundle[$code];
        } else {
            $bundle = lw_i18n_load_bundle($code);
            foreach ($bundle as $compoundKey => $value) {
                if (str_starts_with($compoundKey, $prefix)) {
                    $slice[substr($compoundKey, strlen($prefix))] = $value;
                }
            }
        }
        if (!empty($local[$code])) {
            $slice = array_merge($slice, $local[$code]);
        }
        if (!empty($slice)) {
            $out[$code] = $slice;
        }
    }

    foreach (["pt", "en"] as $base) {
        if (empty($local[$base])) {
            continue;
        }
        if (!isset($out[$base])) {
            $out[$base] = $local[$base];
        } else {
            $out[$base] = array_merge($local[$base], $out[$base]);
        }
    }

    foreach ($codes as $code) {
        if (isset($out[$code])) {
            continue;
        }
        if ($code === "pt-br" && isset($out["pt"])) {
            $out[$code] = $out["pt"];
            continue;
        }
        if (str_starts_with($code, "pt") && isset($out["pt"])) {
            $out[$code] = $out["pt"];
            continue;
        }
        if (isset($out["en"])) {
            $out[$code] = $out["en"];
        } elseif (isset($out["pt"])) {
            $out[$code] = $out["pt"];
        }
    }

    return $out;
}

/**
 * Mescla traduções completas no browser (após pageTranslations local).
 *
 * @param array<string, array<string, string>> $full
 */
function lw_i18n_emit_merge_script(array $full): void
{
    if ($full === []) {
        return;
    }

    $json = json_encode($full, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT);
    if ($json === false) {
        return;
    }

    echo '<script>(function(){var full=' . $json . ';window.pageTranslations=window.pageTranslations||{};';
    echo 'Object.keys(full).forEach(function(lang){var base=full[lang]||{};var cur=window.pageTranslations[lang]||{};window.pageTranslations[lang]=Object.assign({},base,cur);});';
    echo '})();</script>' . "\n";
}