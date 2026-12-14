<?php

declare(strict_types=1);

header("Content-Type: application/json; charset=utf-8");

$lang = strtolower(trim((string) ($_GET["lang"] ?? $_POST["lang"] ?? "")));
$text = trim((string) ($_GET["q"] ?? $_POST["q"] ?? ""));

$allowed = array_column(require __DIR__ . "/includes/site-languages.php", "code");
if (!in_array($lang, $allowed, true) || $text === "") {
    http_response_code(400);
    echo json_encode(["error" => "invalid_request"]);
    exit;
}

if ($lang === "pt" || $lang === "pt-br" || $lang === "en") {
    echo json_encode(["text" => $text, "cached" => true]);
    exit;
}

$cacheDir = __DIR__ . "/includes/i18n/cache";
if (!is_dir($cacheDir)) {
    mkdir($cacheDir, 0755, true);
}

$source = strtolower(trim((string) ($_GET["source"] ?? $_POST["source"] ?? "en")));
if (!in_array($source, ["en", "pt"], true)) {
    $source = "en";
}

$target = match ($lang) {
    "zh" => "zh-CN",
    "pt-br" => "pt",
    default => $lang,
};

$hash = hash("sha256", "{$source}|{$target}|{$text}");
$cacheFile = $cacheDir . "/" . $hash . ".txt";

if (is_readable($cacheFile)) {
    echo json_encode(["text" => file_get_contents($cacheFile), "cached" => true]);
    exit;
}

$pair = rawurlencode($source) . "|" . rawurlencode($target);
$url = "https://api.mymemory.translated.net/get?q=" . rawurlencode($text) . "&langpair=" . $pair;

$ctx = stream_context_create([
    "http" => ["timeout" => 12, "header" => "User-Agent: LoneWolf-i18n/1.0\r\n"],
]);
$raw = @file_get_contents($url, false, $ctx);
$translated = $text;

if ($raw !== false) {
    $json = json_decode($raw, true);
    $candidate = $json["responseData"]["translatedText"] ?? "";
    if (is_string($candidate) && $candidate !== "") {
        $translated = $candidate;
    }
}

file_put_contents($cacheFile, $translated);
echo json_encode(["text" => $translated, "cached" => false]);