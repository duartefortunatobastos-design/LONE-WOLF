import json
from pathlib import Path

root = Path(__file__).resolve().parents[1]
updates = {
    "es": "10% de descuento con el código Lone Wolf",
    "fr": "10% de réduction avec le code Lone Wolf",
    "de": "10% Rabatt mit Lone-Wolf-Code",
    "it": "10% di sconto con il codice Lone Wolf",
    "nl": "10% korting met Lone Wolf's code",
    "pl": "10% zniżki z kodem Lone Wolf",
    "ru": "Скидка 10% с кодом Lone Wolf",
    "uk": "10% знижки з кодом Lone Wolf",
    "zh": "使用 Lone Wolf 代码可享 10% 折扣",
    "ja": "Lone Wolfのコードで10%オフ",
    "ko": "Lone Wolf 코드로 10% 할인",
    "ar": "10% خصم برمز Lone Wolf",
    "hi": "Lone Wolf के कोड के साथ 10% की छूट",
    "tr": "Lone Wolf kodu ile %10 indirim",
    "pt": "10% de desconto com o código do Lone Wolf",
    "pt-br": "10% de desconto com o código do Lone Wolf",
    "en": "10% off with Lone Wolf's code",
}
bundles = root / "includes" / "i18n" / "bundles"
for lang, title in updates.items():
    path = bundles / f"{lang}.json"
    data = json.loads(path.read_text(encoding="utf-8"))
    data["loja.promoTitle"] = title
    path.write_text(json.dumps(data, ensure_ascii=False, indent=2), encoding="utf-8")

page_path = bundles / "pages" / "loja.json"
page = json.loads(page_path.read_text(encoding="utf-8"))
for lang, title in updates.items():
    if lang in page:
        page[lang]["promoTitle"] = title
page_path.write_text(json.dumps(page, ensure_ascii=False), encoding="utf-8")
print("ok")