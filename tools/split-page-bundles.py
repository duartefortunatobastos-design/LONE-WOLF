import json
from pathlib import Path

ROOT = Path(__file__).resolve().parents[1]
BUNDLES = ROOT / "includes" / "i18n" / "bundles"
OUT = BUNDLES / "pages"

langs = [p.stem for p in BUNDLES.glob("*.json") if p.parent == BUNDLES]
tables = {lang: json.loads((BUNDLES / f"{lang}.json").read_text(encoding="utf-8")) for lang in langs}

pages: set[str] = set()
for table in tables.values():
    for key in table:
        pages.add(key.split(".", 1)[0])

OUT.mkdir(parents=True, exist_ok=True)
for page in pages:
    payload = {}
    for lang, table in tables.items():
        slice_ = {}
        prefix = page + "."
        for key, val in table.items():
            if key.startswith(prefix):
                slice_[key[len(prefix):]] = val
        if slice_:
            payload[lang] = slice_
    (OUT / f"{page}.json").write_text(json.dumps(payload, ensure_ascii=False), encoding="utf-8")
    print(page, sum(len(v) for v in payload.values()))