#!/usr/bin/env python3
"""Reconstrói bundles/*.json com MyMemory (1 pedido de cada vez + cache)."""

from __future__ import annotations

import hashlib
import json
import time
import urllib.parse
import urllib.request
from pathlib import Path

ROOT = Path(__file__).resolve().parents[1]
BUNDLES = ROOT / "includes" / "i18n" / "bundles"
CACHE = ROOT / "includes" / "i18n" / "cache" / "mymemory"
LANGS = [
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
]
TARGET = {"zh": "zh-CN", "pt-br": "pt-BR"}


def _load_tool_module(filename: str, mod_name: str):
    import importlib.util

    path = ROOT / "tools" / filename
    spec = importlib.util.spec_from_file_location(mod_name, path)
    if spec is None or spec.loader is None:
        raise RuntimeError(f"cannot load {path}")
    mod = importlib.util.module_from_spec(spec)
    spec.loader.exec_module(mod)
    return mod


def collect_flat() -> tuple[dict[str, str], dict[str, str]]:
    mod = _load_tool_module("write-core-bundles.py", "write_core_bundles")
    return mod.collect_flat()


def translate(text: str, lang: str, source: str = "en") -> str:
    if not text.strip():
        return text
    tgt = TARGET.get(lang, lang)
    h = f"{source}|{tgt}|{text}"
    CACHE.mkdir(parents=True, exist_ok=True)
    cache_file = CACHE / (hashlib.sha256(h.encode("utf-8")).hexdigest() + ".txt")
    if cache_file.is_file():
        return cache_file.read_text(encoding="utf-8")

    pair = urllib.parse.quote(f"{source}|{tgt}", safe="")
    url = (
        "https://api.mymemory.translated.net/get?q="
        + urllib.parse.quote(text)
        + "&langpair="
        + pair
    )
    req = urllib.request.Request(url, headers={"User-Agent": "LoneWolfRebuild/2.0"})
    with urllib.request.urlopen(req, timeout=25) as resp:
        data = json.loads(resp.read().decode("utf-8"))
    out = data.get("responseData", {}).get("translatedText") or text
    if out.upper() == text.upper() and lang != "en":
        time.sleep(1.0)
        with urllib.request.urlopen(req, timeout=25) as resp:
            data = json.loads(resp.read().decode("utf-8"))
        out = data.get("responseData", {}).get("translatedText") or text
    cache_file.write_text(out, encoding="utf-8")
    return out


def main() -> None:
    flat_en, flat_pt = collect_flat()
    unique = sorted(set(flat_en.values()), key=len)
    print(f"keys={len(flat_en)} unique={len(unique)}", flush=True)

    bundles: dict[str, dict[str, str]] = {
        "en": flat_en,
        "pt": {k: flat_pt.get(k, v) for k, v in flat_en.items()},
        "pt-br": {},
    }
    bundles["pt-br"] = dict(bundles["pt"])

    value_map: dict[str, dict[str, str]] = {"en": {v: v for v in unique}}

    for i, lang in enumerate(LANGS):
        print(f"=== {lang} ({i + 1}/{len(LANGS)}) ===", flush=True)
        vm: dict[str, str] = {}
        for j, text in enumerate(unique):
            if j and j % 50 == 0:
                print(f"  {j}/{len(unique)}", flush=True)
            try:
                vm[text] = translate(text, lang, "en")
            except Exception as exc:
                print(f"  fail: {exc}", flush=True)
                vm[text] = text
            time.sleep(0.45)
        value_map[lang] = vm
        table = {compound: vm.get(en_val, en_val) for compound, en_val in flat_en.items()}
        bundles[lang] = table
        (BUNDLES / f"{lang}.json").write_text(
            json.dumps(table, ensure_ascii=False, indent=2), encoding="utf-8"
        )
        print(f"  wrote {lang}.json", flush=True)

    for lang in ("en", "pt", "pt-br"):
        (BUNDLES / f"{lang}.json").write_text(
            json.dumps(bundles[lang], ensure_ascii=False, indent=2), encoding="utf-8"
        )

    _load_tool_module("split-page-bundles.py", "split_page_bundles")


if __name__ == "__main__":
    main()