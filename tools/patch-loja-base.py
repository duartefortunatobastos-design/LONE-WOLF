import json
import re
from pathlib import Path

root = Path(__file__).resolve().parents[1]
brun = (root / "includes/brun-loja-data.php").read_text(encoding="utf-8")
loja = json.loads((root / "includes/i18n/loja-base.json").read_text(encoding="utf-8"))

pattern = re.compile(
    r'"categoria_pt"\s*=>\s*"([^"]*)".*?'
    r'"categoria_en"\s*=>\s*"([^"]*)".*?'
    r'"desc_pt"\s*=>\s*"([^"]*)".*?'
    r'"desc_en"\s*=>\s*"([^"]*)"',
    re.S,
)
prods = pattern.findall(brun)
for i, (cat_pt, cat_en, desc_pt, desc_en) in enumerate(prods):
    loja["loja"]["pt"][f"prod{i}Cat"] = cat_pt
    loja["loja"]["en"][f"prod{i}Cat"] = cat_en
    loja["loja"]["pt"][f"prod{i}Desc"] = desc_pt
    loja["loja"]["en"][f"prod{i}Desc"] = desc_en

m_pt = re.search(r'"badge_pt"\s*=>\s*"([^"]*)"', brun)
m_en = re.search(r'"badge_en"\s*=>\s*"([^"]*)"', brun)
if m_pt:
    loja["loja"]["pt"]["featBadge"] = m_pt.group(1)
if m_en:
    loja["loja"]["en"]["featBadge"] = m_en.group(1)

m_pt = re.search(r'"categoria_pt"\s*=>\s*"([^"]*)"', brun)
m_en = re.search(r'"categoria_en"\s*=>\s*"([^"]*)"', brun)
m_desc_pt = re.search(r'"desc_pt"\s*=>\s*"([^"]*)"', brun)
m_desc_en = re.search(r'"desc_en"\s*=>\s*"([^"]*)"', brun)
if m_pt:
    loja["loja"]["pt"]["featCat"] = m_pt.group(1)
if m_en:
    loja["loja"]["en"]["featCat"] = m_en.group(1)
if m_desc_pt:
    loja["loja"]["pt"]["featDesc"] = m_desc_pt.group(1)
if m_desc_en:
    loja["loja"]["en"]["featDesc"] = m_desc_en.group(1)

(root / "includes/i18n/loja-base.json").write_text(
    json.dumps(loja, ensure_ascii=False, indent=2), encoding="utf-8"
)
print("produtos", len(prods), "keys pt", len(loja["loja"]["pt"]))