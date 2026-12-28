#!/usr/bin/env python
# -*- coding: utf-8 -*-
"""
planse.py - planșă de control (contact sheet) pentru verificarea rapidă a imaginilor.

Utilizare:
  python -I planse.py <iesire.jpg> <imagini sau foldere sau tipare *.jpg ...>
                      [--cols 4] [--cell 360] [--title "text"]

Fiecare imagine este micșorată (cu proporțiile păstrate) într-o celulă, iar sub ea
se scrie numele fișierului. Fișierele sunt luate în ordine alfabetică.
"""
import argparse
import glob
import os
import sys

from PIL import Image, ImageDraw, ImageFont, ImageOps

EXT = (".jpg", ".jpeg", ".png", ".webp")
FONT = r"C:\Windows\Fonts\segoeui.ttf"


def collect(items):
    files = []
    for it in items:
        if os.path.isdir(it):
            files += [os.path.join(it, f) for f in os.listdir(it) if f.lower().endswith(EXT)]
        elif any(ch in it for ch in "*?["):
            files += [f for f in glob.glob(it) if f.lower().endswith(EXT)]
        elif os.path.isfile(it):
            files.append(it)
    seen, out = set(), []
    for f in sorted(files, key=lambda p: os.path.basename(p).lower()):
        k = os.path.abspath(f).lower()
        if k not in seen:
            seen.add(k)
            out.append(f)
    return out


def _font(size):
    try:
        return ImageFont.truetype(FONT, size)
    except OSError:
        return ImageFont.load_default()


def make_sheet(files, out, cols=4, cell=360, title=None):
    if not files:
        raise SystemExit("Nicio imagine de pus pe planșă.")
    exclude = os.path.abspath(out).lower()
    files = [f for f in files if os.path.abspath(f).lower() != exclude]
    pad, label_h = 14, 30
    title_h = 50 if title else 0
    rows = (len(files) + cols - 1) // cols
    # înălțimea celulei după cea mai „înaltă” imagine (fără spații goale inutile)
    ratio = 0.5625
    for f in files:
        try:
            with Image.open(f) as im:
                ratio = max(ratio, im.height / im.width)
        except Exception:
            pass
    cell_h = int(cell * min(ratio, 1.5))
    W = cols * (cell + pad) + pad
    H = title_h + rows * (cell_h + label_h + pad) + pad
    sheet = Image.new("RGB", (W, H), (24, 26, 32))
    d = ImageDraw.Draw(sheet)
    f = _font(16)
    if title:
        d.text((pad, 12), title, font=_font(24), fill=(235, 235, 240))
    for i, path in enumerate(files):
        r, c = divmod(i, cols)
        x = pad + c * (cell + pad)
        y = title_h + pad + r * (cell_h + label_h + pad)
        d.rectangle([x, y, x + cell - 1, y + cell_h - 1], fill=(36, 38, 46))
        try:
            im = Image.open(path)
            im = ImageOps.exif_transpose(im).convert("RGB")
            w0, h0 = im.size
            im.thumbnail((cell, cell_h), Image.LANCZOS)
            sheet.paste(im, (x + (cell - im.width) // 2, y + (cell_h - im.height) // 2))
            info = "%dx%d, %d KB" % (w0, h0, round(os.path.getsize(path) / 1000))
        except Exception as e:  # imagine stricată: o marcăm vizibil
            d.line([x, y, x + cell, y + cell_h], fill=(200, 60, 60), width=3)
            info = "EROARE: %s" % e.__class__.__name__
        name = os.path.basename(path)
        while d.textlength(name, font=f) > cell - 4 and len(name) > 8:
            name = name[:len(name) // 2 - 2] + "…" + name[len(name) // 2 + 2:]
        d.text((x + 2, y + cell_h + 3), name, font=f, fill=(230, 230, 235))
        d.text((x + cell - 2, y + cell_h + 3), info, font=_font(12), fill=(150, 155, 170), anchor="ra")
    os.makedirs(os.path.dirname(os.path.abspath(out)), exist_ok=True)
    sheet.save(out, "JPEG", quality=88, optimize=True, progressive=True)
    return len(files), sheet.size


def main(argv=None):
    try:  # consola Windows: afișăm diacriticele fără erori
        sys.stdout.reconfigure(encoding="utf-8", errors="replace")
    except Exception:
        pass
    ap = argparse.ArgumentParser(prog="planse.py", description="Planșă de control din imagini")
    ap.add_argument("iesire")
    ap.add_argument("intrari", nargs="+", help="fișiere, foldere sau tipare (ex. probe\\*.jpg)")
    ap.add_argument("--cols", type=int, default=4)
    ap.add_argument("--cell", type=int, default=360, help="lățimea unei celule în pixeli")
    ap.add_argument("--title", default=None)
    a = ap.parse_args(argv)
    n, size = make_sheet(collect(a.intrari), a.iesire, a.cols, a.cell, a.title)
    print("OK %s: %d imagini, %dx%d" % (a.iesire, n, size[0], size[1]))


if __name__ == "__main__":
    main()
