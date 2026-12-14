#!/usr/bin/env python3
from __future__ import annotations

import json
import re
import sys
import time
from pathlib import Path

ROOT = Path(__file__).resolve().parents[1]
OUT = ROOT / "includes" / "i18n" / "bundles"
LANGS = ["pt", "en", "es", "fr", "de", "it", "nl", "pl", "ru", "uk", "zh", "ja", "ko", "ar", "hi", "tr", "pt-br"]
GOOGLE = {"zh": "zh-CN", "pt-br": "pt-BR"}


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


def collect_flat() -> tuple[dict[str, str], dict[str, str]]:
    flat_en: dict[str, str] = {}
    flat_pt: dict[str, str] = {}
    for p in ROOT.rglob("*.php"):
        rel = str(p.relative_to(ROOT)).replace("\\", "/")
        if "includes/i18n" in rel:
            continue
        text = p.read_text(encoding="utf-8", errors="ignore")
        if "pageTranslations" not in text or "json_encode" in text:
            continue
        m = re.search(r"window\.pageTranslations\s*=\s*(\{.*?\n\});", text, re.S)
        if not m:
            continue
        page_id = rel.replace(".php", "").replace("/", "__")
        block = m.group(1)
        for lang, dest in (("en", flat_en), ("pt", flat_pt)):
            section = extract_block(block, lang)
            for key, val in section.items():
                dest[f"{page_id}.{key}"] = val
    for base_name in ("loja", "galeria"):
        base_path = ROOT / "includes" / "i18n" / f"{base_name}-base.json"
        if not base_path.is_file():
            continue
        page_base = json.loads(base_path.read_text(encoding="utf-8"))
        page = page_base.get(base_name) or {}
        for key, val in (page.get("en") or {}).items():
            flat_en[f"{base_name}.{key}"] = val
        for key, val in (page.get("pt") or {}).items():
            flat_pt[f"{base_name}.{key}"] = val
    return flat_en, flat_pt


def translate_unique(unique: list[str], target: str) -> dict[str, str]:
    from deep_translator import GoogleTranslator

    tgt = GOOGLE.get(target, target)
    tr = GoogleTranslator(source="en", target=tgt)
    mapping: dict[str, str] = {}
    chunk = 20
    for i in range(0, len(unique), chunk):
        part = unique[i : i + chunk]
        for attempt in range(3):
            try:
                out = tr.translate_batch(part)
                for src, dst in zip(part, out):
                    mapping[src] = dst or src
                break
            except Exception as exc:
                print(f"retry {target} {i}: {exc}", flush=True)
                time.sleep(2 + attempt)
        else:
            for src in part:
                mapping[src] = src
        time.sleep(0.6)
        print(f"  {target}: {min(i + chunk, len(unique))}/{len(unique)}", flush=True)
    return mapping


def main() -> None:
    flat_en, flat_pt = collect_flat()
    unique = sorted(set(flat_en.values()), key=len)
    print(f"keys={len(flat_en)} unique={len(unique)}", flush=True)

    bundles: dict[str, dict[str, str]] = {"en": flat_en, "pt": {}, "pt-br": {}}
    for compound, en_val in flat_en.items():
        bundles["pt"][compound] = flat_pt.get(compound, en_val)
    bundles["pt-br"] = dict(bundles["pt"])

    targets = [l for l in LANGS if l not in ("en", "pt", "pt-br")]
    value_maps: dict[str, dict[str, str]] = {"en": {v: v for v in unique}}

    for lang in targets:
        print(f"translate {lang}", flush=True)
        value_maps[lang] = translate_unique(unique, lang)

    for lang in LANGS:
        if lang in ("en", "pt", "pt-br"):
            continue
        bundles[lang] = {}
        for compound, en_val in flat_en.items():
            bundles[lang][compound] = value_maps[lang].get(en_val, en_val)

    OUT.mkdir(parents=True, exist_ok=True)
    for lang, table in bundles.items():
        (OUT / f"{lang}.json").write_text(json.dumps(table, ensure_ascii=False, indent=2), encoding="utf-8")
        print(f"wrote {lang}.json ({len(table)})", flush=True)


if __name__ == "__main__":
    main()