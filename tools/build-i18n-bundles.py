#!/usr/bin/env python3
"""Gera includes/i18n/bundles/*.json a partir dos textos EN (deduplicados)."""

from __future__ import annotations

import json
import re
import time
import urllib.parse
import urllib.request
from pathlib import Path

ROOT = Path(__file__).resolve().parents[1]
OUT = ROOT / "includes" / "i18n" / "bundles"
LANGS = [
    "pt",
    "en",
    "es",
    "fr",
    "de",
    "it",
    "nl",
    "pl",
    "ru",
    "uk",
    "zh",
    "ja",
    "ko",
    "ar",
    "hi",
    "tr",
    "pt-br",
]
TARGET_MAP = {"zh": "zh-CN", "pt-br": "pt-BR"}


def parse_js_object(section: str) -> dict[str, str]:
    out: dict[str, str] = {}
    for km in re.finditer(r"(\w+):\s*\"((?:\\.|[^\"])*)\"", section):
        raw = km.group(2)
        try:
            val = bytes(raw, "utf-8").decode("unicode_escape")
        except Exception:
            val = raw.replace('\\"', '"')
        out[km.group(1)] = val
    return out


def extract_block(block: str, lang: str) -> dict[str, str]:
    lm = re.search(rf"{re.escape(lang)}:\s*\{{", block)
    if not lm:
        return {}
    start = lm.end()
    depth = 1
    i = start
    while i < len(block) and depth:
        if block[i] == "{":
            depth += 1
        elif block[i] == "}":
            depth -= 1
        i += 1
    return parse_js_object(block[start : i - 1])


def extract_pages() -> dict[str, dict[str, dict[str, str]]]:
    pages: dict[str, dict[str, dict[str, str]]] = {}
    for p in ROOT.rglob("*.php"):
        rel = str(p.relative_to(ROOT)).replace("\\", "/")
        if "includes/i18n" in rel or "tools/" in rel:
            continue
        text = p.read_text(encoding="utf-8", errors="ignore")
        if "pageTranslations" not in text:
            continue
        if "json_encode" in text and "window.pageTranslations" in text:
            continue
        m = re.search(r"window\.pageTranslations\s*=\s*(\{.*?\n\});", text, re.S)
        if not m:
            continue
        block = m.group(1)
        page_id = rel.replace(".php", "").replace("/", "__")
        data = {lang: extract_block(block, lang) for lang in ("pt", "en")}
        if data.get("pt") or data.get("en"):
            pages[page_id] = {k: v for k, v in data.items() if v}
    return pages


def mymemory_translate(text: str, target: str, source: str = "en") -> str:
    if not text or target in ("en",) or (target == "pt-br" and source == "pt"):
        return text
    tgt = TARGET_MAP.get(target, target)
    pair = f"{source}|{tgt}"
    url = (
        "https://api.mymemory.translated.net/get?q="
        + urllib.parse.quote(text)
        + "&langpair="
        + urllib.parse.quote(pair)
    )
    req = urllib.request.Request(url, headers={"User-Agent": "LoneWolfBuild/1.0"})
    with urllib.request.urlopen(req, timeout=20) as resp:
        data = json.loads(resp.read().decode("utf-8"))
    out = data.get("responseData", {}).get("translatedText", "")
    return out if isinstance(out, str) and out else text


def main() -> None:
    pages = extract_pages()
    flat_en: dict[str, str] = {}
    flat_pt: dict[str, str] = {}

    for page_id, langs in pages.items():
        en = langs.get("en") or {}
        pt = langs.get("pt") or {}
        for key, val in en.items():
            flat_en[f"{page_id}.{key}"] = val
        for key, val in pt.items():
            flat_pt[f"{page_id}.{key}"] = val
            if f"{page_id}.{key}" not in flat_en:
                flat_en[f"{page_id}.{key}"] = val

    # loja.php (json_encode)
    loja_php = (ROOT / "loja.php").read_text(encoding="utf-8", errors="ignore")
    for key in re.findall(r'"(\w+)"\s*=>\s*\$brunDestaque', loja_php):
        pass
    loja_keys = re.findall(r'data-i18n="(\w+)"', loja_php)
    # pt/en já estão no cliente; incluir manualmente strings principais via ficheiro exportado
    loja_manual = ROOT / "includes" / "i18n" / "loja-base.json"
    if loja_manual.is_file():
        extra = json.loads(loja_manual.read_text(encoding="utf-8"))
        for lid, langs in extra.items():
            for lang, table in langs.items():
                for key, val in table.items():
                    compound = f"loja.{key}"
                    if lang == "en":
                        flat_en[compound] = val
                    if lang == "pt":
                        flat_pt[compound] = val

    unique_en = sorted(set(flat_en.values()), key=len)
    text_to_translated: dict[str, dict[str, str]] = {t: {"en": t} for t in unique_en}
    for t, pt_val in ((flat_en[k], flat_pt.get(k)) for k in flat_en):
        if pt_val:
            text_to_translated.setdefault(pt_val, {})["pt"] = pt_val

    targets = [l for l in LANGS if l not in ("en", "pt")]
    print(f"Unique strings: {len(unique_en)} | targets: {len(targets)}")

    for lang in targets:
        print(f"  -> {lang}")
        for i, text in enumerate(unique_en):
            if lang in text_to_translated[text]:
                continue
            try:
                text_to_translated[text][lang] = mymemory_translate(text, lang, "en")
            except Exception:
                text_to_translated[text][lang] = text
            if (i + 1) % 25 == 0:
                print(f"     {i + 1}/{len(unique_en)}")
                time.sleep(0.8)
            else:
                time.sleep(0.15)

    master: dict[str, dict[str, str]] = {code: {} for code in LANGS}
    for compound, en_val in flat_en.items():
        master["en"][compound] = en_val
        translations = text_to_translated.get(en_val, {})
        for lang in LANGS:
            if lang == "en":
                continue
            if lang == "pt":
                master["pt"][compound] = flat_pt.get(compound, en_val)
                continue
            if lang == "pt-br":
                master["pt-br"][compound] = master["pt"].get(compound, translations.get("pt", en_val))
                continue
            master[lang][compound] = translations.get(lang, en_val)

    OUT.mkdir(parents=True, exist_ok=True)
    for lang, table in master.items():
        path = OUT / f"{lang}.json"
        path.write_text(json.dumps(table, ensure_ascii=False, indent=2), encoding="utf-8")
        print("wrote", path.name, len(table))

    (ROOT / "includes" / "i18n" / "pages-index.json").write_text(
        json.dumps({"pages": list(pages.keys())}, indent=2),
        encoding="utf-8",
    )


if __name__ == "__main__":
    main()