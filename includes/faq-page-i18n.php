<?php

/** Traducoes FAQ (le do bundle; sobrescreve JSON antigo em cache no JS). */
$path = __DIR__ . "/i18n/bundles/pages/faq.json";
if (!is_readable($path)) {
    return [];
}

$data = json_decode((string) file_get_contents($path), true);

return is_array($data) ? $data : [];