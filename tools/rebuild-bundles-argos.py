#!/usr/bin/env python3
"""Gera bundles/*.json com Argos Translate (offline, sem rate limit)."""

from __future__ import annotations

import importlib.util
import json
from pathlib import Path

import argostranslate.package as argos_pkg
import argostranslate.translate as argos_tr

ROOT = Path(__file__).resolve().parents[1]
BUNDLES = ROOT / "includes" / "i18n" / "bundles"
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


def load_tool_module(filename: str, mod_name: str):
    path = ROOT / "tools" / filename
    spec = importlib.util.spec_from_file_location(mod_name, path)
    if spec is None or spec.loader is None:
        raise RuntimeError(f"cannot load {path}")
    mod = importlib.util.module_from_spec(spec)
    spec.loader.exec_module(mod)
    return mod


def ensure_en_target(target: str) -> None:
    installed = {p.to_code for p in argos_pkg.get_installed_packages()}
    if target in installed:
        return
    argos_pkg.update_package_index()
    matches = [
        p
        for p in argos_pkg.get_available_packages()
        if p.from_code == "en" and p.to_code == target
    ]
    if not matches:
        raise RuntimeError(f"no Argos package en -> {target}")
    path = matches[0].download()
    argos_pkg.install_from_path(path)
    print(f"  installed en->{target}", flush=True)


def main() -> None:
    mod = load_tool_module("write-core-bundles.py", "write_core_bundles")
    flat_en, flat_pt = mod.collect_flat()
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
        ensure_en_target(lang)
        vm: dict[str, str] = {}
        for j, text in enumerate(unique):
            if j and j % 80 == 0:
                print(f"  {j}/{len(unique)}", flush=True)
            if not text.strip():
                vm[text] = text
                continue
            try:
                out = argos_tr.translate(text, "en", lang)
            except Exception as exc:
                print(f"  fail {j}: {exc}", flush=True)
                out = text
            vm[text] = out or text
        value_map[lang] = vm
        table = {compound: vm.get(en_val, en_val) for compound, en_val in flat_en.items()}
        bundles[lang] = table
        (BUNDLES / f"{lang}.json").write_text(
            json.dumps(table, ensure_ascii=False, indent=2), encoding="utf-8"
        )
        sample = table.get("loja.promoTitle", "")
        print(f"  wrote {lang}.json promoTitle={sample[:60]!r}", flush=True)

    for lang in ("en", "pt", "pt-br"):
        (BUNDLES / f"{lang}.json").write_text(
            json.dumps(bundles[lang], ensure_ascii=False, indent=2), encoding="utf-8"
        )

    load_tool_module("split-page-bundles.py", "split_page_bundles")
    print("done", flush=True)


if __name__ == "__main__":
    main()