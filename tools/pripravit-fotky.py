#!/usr/bin/env python3
"""Připraví fotky do galerie.

Vstup:  foto-zdroj/<album>/*.jpg|jpeg|png|webp   (originály, nejsou v gitu)
Výstup: galerie/foto/<album>/<nazev>-640.webp     (náhled do mřížky)
        galerie/foto/<album>/<nazev>-1600.webp    (velká fotka do prohlížeče)
        galerie/fotky.js                          (seznam fotek pro galerie/index.html)

Název složky alba = klíč z ALBA níže (svatby, rauty, ...). Pořadí fotek = abecední
pořadí souborů (pro řazení lze použít předponu "01-", na webu se nezobrazí).
Popisek fotky (alt) se bere z názvu souboru: "01-raut-hotel-u-reky.jpg" → "Raut hotel u reky". Volitelně lze ve složce alba mít soubor popisky.txt
ve tvaru `soubor.jpg = Popisek fotky` (jeden na řádek).

Spuštění:  python3 tools/pripravit-fotky.py
Vyžaduje:  Pillow  (pip install Pillow)
"""
import json
import re
import pathlib
import shutil
import sys

from PIL import Image, ImageOps

ROOT = pathlib.Path(__file__).resolve().parent.parent
SRC = ROOT / "foto-zdroj"
OUT = ROOT / "galerie" / "foto"
DATA = ROOT / "galerie" / "fotky.js"

# klíč složky → název alba na webu (pořadí = pořadí filtrů v galerii)
ALBA = {
    "svatby": "Svatby",
    "rauty": "Rauty",
    "grill-party": "Grill párty",
    "firemni-akce": "Firemní akce",
    "eventy": "Eventy",
    "oslavy": "Narozeniny a oslavy",
    "stankovy-prodej": "Stánkový prodej",
    "cool-pub": "Cool Pub",
    "z-akci": "Z akcí",
}
SIZES = {"640": 640, "1600": 1600}
QUALITY = 80
EXT = {".jpg", ".jpeg", ".png", ".webp"}


def label(stem: str) -> str:
    # "03-raut-hotel" → "Raut hotel" (číselná předpona slouží jen k řazení)
    s = re.sub(r"^\d+[-_ ]*", "", stem).replace("-", " ").replace("_", " ").strip()
    return s[:1].upper() + s[1:]


def read_captions(folder: pathlib.Path) -> dict:
    f = folder / "popisky.txt"
    caps = {}
    if f.exists():
        for line in f.read_text(encoding="utf-8").splitlines():
            if "=" in line:
                k, v = line.split("=", 1)
                caps[k.strip()] = v.strip()
    return caps


def main() -> int:
    if not SRC.exists():
        print(f"Chybí složka {SRC.relative_to(ROOT)}/ – vytvořte ji a dejte do ní podsložky alb.")
        return 1
    unknown = [p.name for p in SRC.iterdir() if p.is_dir() and p.name not in ALBA]
    if unknown:
        print("Neznámé složky (přidejte je do ALBA ve skriptu):", ", ".join(unknown))
        return 1

    if OUT.exists():
        shutil.rmtree(OUT)
    photos = []
    for key, name in ALBA.items():
        folder = SRC / key
        if not folder.is_dir():
            continue
        caps = read_captions(folder)
        files = sorted(p for p in folder.iterdir() if p.suffix.lower() in EXT)
        (OUT / key).mkdir(parents=True, exist_ok=True)
        for src in files:
            img = ImageOps.exif_transpose(Image.open(src)).convert("RGB")
            entry = {"album": key, "alt": caps.get(src.name, label(src.stem))}
            for suffix, width in SIZES.items():
                im = img.copy()
                if im.width > width:
                    im = im.resize((width, round(im.height * width / im.width)), Image.LANCZOS)
                dest = OUT / key / f"{src.stem}-{suffix}.webp"
                im.save(dest, "WEBP", quality=QUALITY, method=6)
                entry["s" if suffix == "640" else "l"] = dest.relative_to(ROOT / "galerie").as_posix()
                if suffix == "640":
                    entry["w"], entry["h"] = im.width, im.height
            photos.append(entry)
        print(f"{name}: {len(files)} fotek")

    albums = [{"key": k, "name": v} for k, v in ALBA.items() if any(p["album"] == k for p in photos)]
    DATA.write_text(
        "// Vygenerováno skriptem tools/pripravit-fotky.py – ručně neupravovat.\n"
        "window.GALERIE = " + json.dumps({"alba": albums, "fotky": photos}, ensure_ascii=False, indent=1) + ";\n",
        encoding="utf-8",
    )
    print(f"Hotovo: {len(photos)} fotek → {DATA.relative_to(ROOT)}")
    return 0


if __name__ == "__main__":
    sys.exit(main())
