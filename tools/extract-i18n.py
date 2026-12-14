import json
import re
from pathlib import Path

root = Path(__file__).resolve().parents[1]
pages = {}

for p in root.rglob("*.php"):
    text = p.read_text(encoding="utf-8", errors="ignore")
    if "pageTranslations" not in text:
        continue
    m = re.search(r"window\.pageTranslations\s*=\s*(\{.*?\n\});", text, re.S)
    if not m:
        continue
    block = m.group(1)
    pt_block = re.search(r"pt:\s*\{([^}]*)\}", block, re.S)
    en_block = re.search(r"en:\s*\{([^}]*)\}", block, re.S)
    if not pt_block:
        continue

    def parse_pairs(section: str) -> dict[str, str]:
        out = {}
        for km in re.finditer(r"(\w+):\s*\"((?:\\.|[^\"])*)\"", section):
            out[km.group(1)] = bytes(km.group(2), "utf-8").decode("unicode_escape")
        return out

    rel = str(p.relative_to(root)).replace("\\", "/")
    pages[rel] = {"pt": parse_pairs(pt_block.group(1))}
    if en_block:
        pages[rel]["en"] = parse_pairs(en_block.group(1))

all_keys = set()
for data in pages.values():
    all_keys.update(data.get("pt", {}).keys())

print(json.dumps({"page_count": len(pages), "key_count": len(all_keys), "pages": list(pages.keys())}, indent=2))