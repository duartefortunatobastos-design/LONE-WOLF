<?php

/**
 * Gera atributos data-{lang} para tradução no header / UI.
 *
 * @param array<string, string> $labels
 */
function lw_i18n_attrs(array $labels): string
{
    $html = "";
    foreach ($labels as $code => $text) {
        $html .= ' data-' . htmlspecialchars(str_replace("_", "-", $code), ENT_QUOTES, "UTF-8")
            . '="' . htmlspecialchars($text, ENT_QUOTES, "UTF-8") . '"';
    }

    return $html;
}