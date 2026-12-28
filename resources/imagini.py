#!/usr/bin/env python
# -*- coding: utf-8 -*-
"""
imagini.py - trusa de imagini pentru magazinul „Stream” (proiect DAW).

Subcomenzi (rulare cu Python 3.12 și bibliotecile din requirements.txt):

  catalog [<slug> ...] [--json jocuri.json] [--out img]
      desenează imaginile jocurilor din catalog (toate sau numai ale celor numite):
      coperta cu titlu, bannerul și capturile, cu parametrii din CATALOG_IMAGES.
      Implicit citește jocuri.json și scrie în folderul img, ambele de lângă program.
      Titlurile sunt scrise cu fontul Bahnschrift, livrat cu Windows.

  finalize <intrare> <iesire> --kind cover|banner|shot
      decupează centrat la raportul corect, redimensionează (cover 600x800,
      banner/shot 1280x720) și salvează JPEG progresiv, optimizat, calitate ~86
      (coboară calitatea până la cel mult 230 KB cover / 330 KB banner și shot).

  title <cover.jpg> "<titlu>" [--accent #rrggbb] [--out alt.jpg]
      scrie titlul pe copertă ca pe o cutie de joc (treimea de jos, degrade
      întunecat, literă groasă cu contur fin, împărțit pe rânduri).
      Fără --out, fișierul este suprascris (rulați o singură dată pe copertă!).

  procedural <iesire> --style <stil> --kind cover|banner|shot
             --palette #a,#b,#c,#d --seed N [--variant 1..3]
      generează o ilustrație originală, fără surse externe. Același seed (și
      aceeași variantă) dă exact aceeași imagine cu aceleași versiuni ale
      bibliotecilor și pe un procesor cu aceleași instrucțiuni; altfel pot apărea
      diferențe mici, de rotunjire. Dacă <iesire> se termină în .png, se scrie
      o ciornă fără pierderi (de trecut apoi prin „finalize”).
      Stilurile tematice (delta, adancuri, insule-plutitoare, teren-cartier,
      serpentine, raliu-desert) au compoziții separate pentru cover, banner și
      capturile cu --variant 1, 2, 3.
      Paleta: #a = umbră/închis, #b = ton principal, #c = accent/lumină caldă,
      #d = luminos/secundar.

  fonts
      verifică ce fonturi din C:\\Windows\\Fonts au diacriticele românești.

Totul se desenează la rezoluție dublă și se micșorează la final (margini netede).
"""
import argparse
import io
import json
import math
import os
import sys
import zlib
from types import SimpleNamespace

import numpy as np
from PIL import Image, ImageDraw, ImageFilter, ImageFont, ImageOps

# ---------------------------------------------------------------------------
# Dimensiuni, limite de mărime, salvare JPEG
# ---------------------------------------------------------------------------
SIZES = {"cover": (600, 800), "banner": (1280, 720), "shot": (1280, 720)}
LIMITS = {"cover": 230 * 1000, "banner": 330 * 1000, "shot": 330 * 1000}
QUALITY_START = 86
QUALITY_MIN = 40

STYLES = [
    "munti", "spatiu", "oras-neon", "padure", "ocean", "desert",
    "temnita-pixel", "circuit-curse", "ferma", "abstract-puzzle", "stadion", "castel",
]

DEFAULT_PALETTES = {
    "munti": "#1b2a41,#3f6e8c,#f2a65a,#e8eef2",
    "spatiu": "#0b0a1f,#3b2a7a,#ff7a59,#7fd6ff",
    "oras-neon": "#0d0221,#2a1b5c,#ff2a6d,#05d9e8",
    "padure": "#10221a,#2f5d3a,#f2c94c,#b8e0c2",
    "ocean": "#0b2545,#13658a,#f4a259,#e9f1f7",
    "desert": "#3d1f12,#b5652a,#f6c453,#fde8c3",
    "temnita-pixel": "#120e17,#4a3f5c,#ff9f1c,#9ad1d4",
    "circuit-curse": "#14141f,#3a506b,#ff3c38,#f5f5f5",
    "ferma": "#23402b,#6aa84f,#c0392b,#f7e6a1",
    "abstract-puzzle": "#1a1446,#5b4bb7,#ff6fb5,#7ef9d4",
    "stadion": "#070b1a,#1f7a3a,#ffd23f,#e8f1ff",
    "castel": "#120f24,#3c3a6b,#ffb347,#d9d4f0",
}


def save_jpeg(img, path, kind):
    """Salvează JPEG progresiv + optimizat; coboară calitatea până încape în limită.
    Întoarce (calitate, octeți)."""
    img = img.convert("RGB")
    limit = LIMITS[kind]
    q = QUALITY_START
    while True:
        buf = io.BytesIO()
        img.save(buf, "JPEG", quality=q, optimize=True, progressive=True,
                 subsampling="4:2:0")
        size = buf.tell()
        if size <= limit or q <= QUALITY_MIN:
            break
        q -= 2
    d = os.path.dirname(os.path.abspath(path))
    os.makedirs(d, exist_ok=True)
    with open(path, "wb") as f:
        f.write(buf.getvalue())
    return q, size


def load_rgb(path):
    img = Image.open(path)
    img = ImageOps.exif_transpose(img)
    if img.mode in ("RGBA", "LA", "P"):
        img = img.convert("RGBA")
        bg = Image.new("RGBA", img.size, (0, 0, 0, 255))
        img = Image.alpha_composite(bg, img)
    return img.convert("RGB")


def finalize(src, dst, kind):
    img = load_rgb(src)
    img = ImageOps.fit(img, SIZES[kind], Image.LANCZOS, centering=(0.5, 0.5))
    return save_jpeg(img, dst, kind)


# ---------------------------------------------------------------------------
# Fonturi cu diacritice românești
# ---------------------------------------------------------------------------
FONT_DIR = r"C:\Windows\Fonts"
FONT_CANDIDATES = ["bahnschrift.ttf", "segoeuib.ttf", "impact.ttf", "arialbd.ttf"]
RO_CHARS = "ăâîșțĂÂÎȘȚ"


def font_missing_chars(path, chars=RO_CHARS):
    """Randează fiecare caracter și îl compară cu glifa „lipsă” (.notdef)."""
    f = ImageFont.truetype(path, 48)
    def raster(ch):
        m = f.getmask(ch)
        return m.size, bytes(m)
    notdef = raster("\U000F0000")  # caracter din zona privată: sigur lipsește
    return [ch for ch in chars if raster(ch) == notdef or raster(ch)[0][0] == 0]


def pick_font(size, prefer=None):
    names = ([prefer] if prefer else []) + FONT_CANDIDATES
    for n in names:
        p = n if os.path.isabs(n) else os.path.join(FONT_DIR, n)
        if os.path.exists(p) and not font_missing_chars(p):
            f = ImageFont.truetype(p, size)
            if n.lower().startswith("bahnschrift"):
                try:
                    f.set_variation_by_name("Bold SemiCondensed")
                except Exception:
                    pass
            return f, p
    raise SystemExit("Nu am găsit niciun font cu diacritice românești în " + FONT_DIR)


# ---------------------------------------------------------------------------
# Titlul pe copertă
# ---------------------------------------------------------------------------
def _wrap(draw, text, font, maxw, stroke):
    words = text.split()
    lines, cur = [], ""
    for w in words:
        t = (cur + " " + w).strip()
        if draw.textlength(t, font=font) + 2 * stroke <= maxw or not cur:
            cur = t
        else:
            lines.append(cur)
            cur = w
    if cur:
        lines.append(cur)
    return lines


def hexrgb(h):
    h = h.strip().lstrip("#")
    if len(h) == 3:
        h = "".join(ch * 2 for ch in h)
    if len(h) != 6:
        raise ValueError("culoare invalidă: #" + h)
    return tuple(int(h[i:i + 2], 16) for i in (0, 2, 4))


def title_cover(path, title, accent=None, out=None, font_name=None):
    img = load_rgb(path)
    W, H = img.size
    text = " ".join(title.split()).upper()
    acc = hexrgb(accent) if accent else (255, 196, 64)

    # 1) degrade întunecat pe ultimele ~45 % din înălțime
    a = np.asarray(img, np.float32) / 255.0
    y = np.arange(H, dtype=np.float32)[:, None] / H
    t = np.clip((y - 0.55) / 0.33, 0, 1)
    t = t * t * (3 - 2 * t) * 0.88
    dark = np.array([0.03, 0.03, 0.05], np.float32)
    a = a * (1 - t[..., None]) + dark * t[..., None]
    img = Image.fromarray(np.clip(a * 255 + 0.5, 0, 255).astype(np.uint8))

    # 2) potrivim mărimea literei: cel mult 3 rânduri, în ~26 % din înălțime
    draw = ImageDraw.Draw(img)
    maxw = W * 0.86
    size = int(W * 0.17)
    while True:
        font, fpath = pick_font(size, font_name)
        stroke = max(2, size // 24)
        lines = _wrap(draw, text, font, maxw, stroke)
        asc, desc = font.getmetrics()
        lh = int((asc + desc) * 1.06)
        widest = max(draw.textlength(l, font=font) for l in lines) + 2 * stroke
        if (len(lines) <= 3 and widest <= maxw and lh * len(lines) <= H * 0.26) or size <= 18:
            break
        size -= 2

    block_h = lh * len(lines)
    bottom = H * 0.935
    top = bottom - block_h
    cx = W / 2

    # 3) bară de accent deasupra titlului
    bw = W * 0.16
    by = top - max(10, size * 0.28)
    draw.rectangle([cx - bw / 2, by, cx + bw / 2, by + max(3, size // 16)], fill=acc)

    # 4) umbră + strălucire de accent, apoi textul cu contur fin
    shadow = Image.new("L", img.size, 0)
    sd = ImageDraw.Draw(shadow)
    glow = Image.new("L", img.size, 0)
    gd = ImageDraw.Draw(glow)
    for i, line in enumerate(lines):
        ly = top + i * lh
        sd.text((cx + size * 0.05, ly + size * 0.07), line, font=font, anchor="ma",
                fill=230, stroke_width=stroke + 1, stroke_fill=230)
        gd.text((cx, ly), line, font=font, anchor="ma", fill=255,
                stroke_width=stroke + 2, stroke_fill=255)
    shadow = shadow.filter(ImageFilter.GaussianBlur(size * 0.08))
    glow = glow.filter(ImageFilter.GaussianBlur(size * 0.35))
    img.paste(Image.new("RGB", img.size, (0, 0, 0)), (0, 0), shadow)
    img.paste(Image.new("RGB", img.size, acc), (0, 0), glow.point(lambda v: int(v * 0.35)))

    draw = ImageDraw.Draw(img)
    darkacc = tuple(int(c * 0.25) for c in acc)
    for i, line in enumerate(lines):
        ly = top + i * lh
        draw.text((cx, ly), line, font=font, anchor="ma", fill=(250, 247, 240),
                  stroke_width=stroke, stroke_fill=darkacc)
    q, sz = save_jpeg(img, out or path, "cover")
    return q, sz, os.path.basename(fpath), size, lines


# ---------------------------------------------------------------------------
# Unelte de desen procedural (numpy + Pillow)
# ---------------------------------------------------------------------------
F32 = np.float32
WHITE = np.array([1, 1, 1], F32)
BLACK = np.array([0, 0, 0], F32)


def col(h):
    return np.array(hexrgb(h), F32) / 255.0


def mix(a, b, t):
    return a * (1 - t) + b * t


def smooth(e0, e1, x):
    t = np.clip((x - e0) / (e1 - e0), 0, 1)
    return t * t * (3 - 2 * t)


def noise2d(rng, W, H, cell, ax=1.0):
    """Zgomot de valoare: grilă aleatoare mărită bicubic (ax = întindere orizontală)."""
    cw, ch = max(cell * ax, 1.0), max(cell, 1.0)
    gw, gh = int(W / cw) + 4, int(H / ch) + 4
    g = rng.random((gh, gw), dtype=F32)
    im = Image.fromarray(g).resize((int(gw * cw), int(gh * ch)), Image.BICUBIC)
    a = np.asarray(im, F32)
    ox, oy = int(cw), int(ch)
    return a[oy:oy + H, ox:ox + W]


def fbm2d(rng, W, H, cell, octaves=5, ax=1.0, gain=0.5):
    out = np.zeros((H, W), F32)
    amp, tot = 1.0, 0.0
    for _ in range(octaves):
        if cell < 1.5:
            break
        out += noise2d(rng, W, H, cell, ax) * amp
        tot += amp
        amp *= gain
        cell /= 2
    return out / tot


def fbm1d(rng, n, cell, octaves=5, gain=0.5, ridged=False):
    x = np.arange(n, dtype=F32)
    out = np.zeros(n, F32)
    amp, tot = 1.0, 0.0
    for o in range(octaves):
        if cell < 1:
            break
        k = int(n / cell) + 3
        pts = rng.random(k).astype(F32)
        t = x / cell + rng.random()
        i = np.floor(t).astype(np.int64)
        f = t - i
        f = f * f * (3 - 2 * f)
        v = pts[i] * (1 - f) + pts[i + 1] * f
        if ridged and o < 3:
            v = 1 - np.abs(v * 2 - 1)
        out += v * amp
        tot += amp
        amp *= gain
        cell /= 2
    return out / tot


class Canvas:
    """Pânză RGB în virgulă mobilă (0..1), cu operații de pictură."""

    def __init__(self, W, H, rng):
        self.W, self.H, self.rng = W, H, rng
        self.m = min(W, H)
        self.a = np.zeros((H, W, 3), F32)
        self.Y = np.arange(H, dtype=F32)[:, None]
        self.X = np.arange(W, dtype=F32)[None, :]

    # --- fundaluri -----------------------------------------------------
    def vgrad(self, stops):
        ys = np.arange(self.H, dtype=F32) / (self.H - 1)
        pos = [p for p, _ in stops]
        cols = np.array([c for _, c in stops], F32)
        for ch in range(3):
            self.a[:, :, ch] = np.interp(ys, pos, cols[:, ch])[:, None]

    # --- amestec ------------------------------------------------------
    def paint(self, mask, color, alpha=1.0):
        m = np.clip(mask * alpha, 0, 1)[..., None]
        self.a += (np.asarray(color, F32) - self.a) * m

    def add(self, mask, color, k=1.0):
        self.a += mask[..., None] * (np.asarray(color, F32) * k)

    def mul(self, factor):
        self.a *= factor[..., None] if np.ndim(factor) == 2 else factor

    def glow(self, cx, cy, r, color, k=1.0, falloff=2.0, sy=1.0):
        x0, x1 = max(int(cx - 3 * r), 0), min(int(cx + 3 * r) + 1, self.W)
        y0, y1 = max(int(cy - 3 * r * sy), 0), min(int(cy + 3 * r * sy) + 1, self.H)
        if x0 >= x1 or y0 >= y1:
            return
        d2 = ((self.X[:, x0:x1] - cx) ** 2 + ((self.Y[y0:y1] - cy) / sy) ** 2) / (r * r)
        g = np.exp(-d2 * falloff) * k
        self.a[y0:y1, x0:x1] += g[..., None] * np.asarray(color, F32)

    def disk(self, cx, cy, r, color, alpha=1.0):
        x0, x1 = max(int(cx - r - 2), 0), min(int(cx + r + 3), self.W)
        y0, y1 = max(int(cy - r - 2), 0), min(int(cy + r + 3), self.H)
        if x0 >= x1 or y0 >= y1:
            return
        d = np.sqrt((self.X[:, x0:x1] - cx) ** 2 + (self.Y[y0:y1] - cy) ** 2)
        m = np.clip(r - d + 0.5, 0, 1)[..., None] * alpha
        sub = self.a[y0:y1, x0:x1]
        sub += (np.asarray(color, F32) - sub) * m

    # --- straturi desenate cu Pillow ----------------------------------
    def layer(self, mode="L"):
        im = Image.new(mode, (self.W, self.H), 0)
        return im, ImageDraw.Draw(im)

    @staticmethod
    def tomask(im, blur=0):
        if blur:
            im = im.filter(ImageFilter.GaussianBlur(blur))
        return np.asarray(im, F32) / 255.0

    def paint_rgba(self, im, blur=0, alpha=1.0):
        if blur:
            im = im.filter(ImageFilter.GaussianBlur(blur))
        arr = np.asarray(im, F32) / 255.0
        self.paint(arr[..., 3], arr[..., :3], alpha)

    def add_rgb(self, im, blur=0, k=1.0):
        if blur:
            im = im.filter(ImageFilter.GaussianBlur(blur))
        self.a += np.asarray(im.convert("RGB"), F32) / 255.0 * k

    # --- efecte de final -------------------------------------------------
    def bloom(self, thr=0.7, radius=None, k=0.6):
        radius = radius or self.m * 0.02
        b = np.clip((self.a - thr) * 2.0, 0, 1)
        im = Image.fromarray((b * 255).astype(np.uint8)).filter(ImageFilter.GaussianBlur(radius))
        self.a += np.asarray(im, F32) / 255.0 * k

    def vignette(self, k=0.45):
        dx = (self.X / self.W - 0.5) * 2
        dy = (self.Y / self.H - 0.5) * 2
        d = np.sqrt(dx * dx * 0.8 + dy * dy * 0.8)
        self.a *= (1 - k * smooth(0.45, 1.35, d))[..., None]

    def grain(self, k=0.018):
        self.a += self.rng.normal(0, k, (self.H, self.W, 1)).astype(F32)

    def to_image(self, contrast=0.18):
        a = np.clip(self.a, 0, 1)
        a = a + (a * a * (3 - 2 * a) - a) * contrast
        return Image.fromarray((np.clip(a, 0, 1) * 255 + 0.5).astype(np.uint8))


# ---------------------------------------------------------------------------
# Lumină în funcție de momentul zilei, derivată din paletă
# ---------------------------------------------------------------------------
TODS = ["zi", "apus", "noapte"]


def lighting(P, tod):
    c0, c1, c2, c3 = P
    if tod == "zi":
        return SimpleNamespace(
            top=mix(c1, c3, 0.30), bot=mix(c3, WHITE, 0.2), sun=mix(c3, WHITE, 0.8),
            fog=mix(mix(c3, WHITE, 0.3), c1, 0.25), amb=1.0, rim=mix(c3, WHITE, 0.6),
            land=mix(c0, c1, 0.45))
    if tod == "apus":
        return SimpleNamespace(
            top=mix(c0, c1, 0.55), bot=mix(c2, c3, 0.35), sun=mix(c2, WHITE, 0.55),
            fog=mix(c2, c1, 0.5), amb=0.8, rim=mix(c2, c3, 0.3),
            land=mix(c0, c1, 0.3))
    return SimpleNamespace(
        top=c0 * 0.45, bot=mix(c0, c1, 0.55) * 0.9, sun=mix(c3, WHITE, 0.8),
        fog=mix(c0, c1, 0.65) * 0.95, amb=0.6, rim=mix(c1, c3, 0.6),
        land=c0 * 0.8 + c1 * 0.12)


class Scene:
    def __init__(self, style, kind, P, seed, variant, base_tod):
        W, H = SIZES[kind]
        W, H = W * 2, H * 2  # desen la rezoluție dublă
        rng = np.random.default_rng([int(seed) & 0xFFFFFFFF, int(variant),
                                     zlib.crc32(style.encode()), 7])
        self.c = Canvas(W, H, rng)
        self.rng = rng
        self.W, self.H, self.m = W, H, min(W, H)
        self.kind, self.variant, self.style = kind, variant, style
        self.portrait = H > W
        self.P = P
        self.c0, self.c1, self.c2, self.c3 = P
        self.tod = TODS[(TODS.index(base_tod) + variant - 1) % 3]
        self.L = lighting(P, self.tod)
        hz = 0.56 if self.portrait else 0.58
        if variant == 2:
            hz -= 0.06
        elif variant == 3:
            hz += 0.08
        self.hz = H * hz
        self.flip = variant == 3
        self._tex = None

    def tex(self):
        """Textură de zgomot comună, refolosită prin deplasări aleatoare."""
        if self._tex is None:
            self._tex = fbm2d(self.rng, self.W, self.H, self.m * 0.09, 6)
        dy, dx = int(self.rng.integers(self.H)), int(self.rng.integers(self.W))
        return np.roll(np.roll(self._tex, dy, 0), dx, 1)

    def r(self, a=0.0, b=1.0):
        return float(self.rng.uniform(a, b))


# ---------------------------------------------------------------------------
# Elemente de decor reutilizabile
# ---------------------------------------------------------------------------
def stars(S, y1, n=None, col=None):
    c = S.c
    n = n or int(S.W * y1 / 1400)
    im, d = c.layer()
    big = []
    for _ in range(n):
        x, y = S.r(0, S.W), S.r(0, y1) ** 1.0
        b = S.r() ** 3
        rr = 0.8 + b * 2.2
        d.ellipse([x - rr, y - rr, x + rr, y + rr], fill=int(90 + 165 * b))
        if b > 0.75:
            big.append((x, y))
    m = c.tomask(im, 0.6)
    fade = smooth(y1 * 1.05, y1 * 0.55, c.Y)
    c.add(m * fade, col if col is not None else mix(S.c3, WHITE, 0.7), 1.0)
    for x, y in big[:12]:
        c.glow(x, y, S.m * 0.006, mix(S.c3, WHITE, 0.5), 0.5)


def sun(S, x, y, r, color=None, k=1.0):
    c = S.c
    color = S.L.sun if color is None else color
    if S.tod == "zi":
        k *= 0.55
    c.glow(x, y, r * 9, color, 0.35 * k, 1.5)
    c.glow(x, y, r * 3, color, 0.5 * k)
    c.disk(x, y, r, mix(color, WHITE, 0.6))


def clouds(S, y0, y1, color, alpha=0.8, cover=0.52, ax=4.0, cell=None, shade=None):
    c = S.c
    y0, y1 = int(max(0, y0)), int(min(S.H, y1))
    if y1 - y0 < 4:
        return
    h = y1 - y0
    cell = cell or S.m * 0.07
    n = fbm2d(S.rng, S.W, h, cell, 5, ax)
    yy = np.linspace(0, 1, h, dtype=F32)[:, None]
    win = smooth(0, 0.3, yy) * smooth(1, 0.6, yy)
    m = smooth(cover, cover + 0.18, n) * win
    lit = smooth(cover, cover + 0.45, n)
    sh = shade if shade is not None else color * 0.7
    colimg = mix(sh, color, lit[..., None])
    sub = c.a[y0:y1]
    sub += (colimg - sub) * (m * alpha)[..., None]


def ridge_y(S, base, amp, cell, ridged=True, octaves=6, power=1.0):
    n = fbm1d(S.rng, S.W, cell, octaves, ridged=ridged)
    n = (n - n.min()) / (n.max() - n.min() + 1e-6)
    return base - amp * n ** power


def ridge_mask(S, y):
    return np.clip(S.c.Y - y[None, :] + 0.5, 0, 1)


def paint_ridge(S, y, color, tex_k=0.12, rim=None, rimw=None, extra_mask=None, slope_k=0.0):
    c = S.c
    m = ridge_mask(S, y)
    if extra_mask is not None:
        m = np.maximum(m, extra_mask)
    shade = 1 + (S.tex() - 0.5) * tex_k * 2
    colimg = np.asarray(color, F32)[None, None, :] * shade[..., None]
    if slope_k:
        k = max(3, int(S.W / 120))
        sl = np.convolve(np.gradient(y), np.ones(k, F32) / k, mode="same") * (-1 if S.flip else 1)
        f = np.clip(0.5 - sl * slope_k, 0, 1)[None, :]
        fall = np.exp(-np.clip(c.Y - y[None, :], 0, None) / (S.H * 0.05))
        colimg = colimg * (1 + (f - 0.5) * 0.6 * fall)[..., None]
    if rim is not None:
        rimw = rimw or S.m * 0.006
        band = np.clip(1 - (c.Y - y[None, :]) / rimw, 0, 1) * m
        colimg = colimg + np.asarray(rim, F32) * band[..., None] * 0.7
    c.paint(m, colimg)
    return m


def fog_band(S, y, h, color, alpha=0.5, wisp=0.5):
    c = S.c
    g = np.exp(-((c.Y - y) / h) ** 2)
    w = 1 - wisp + wisp * S.tex()
    c.paint(g * w, color, alpha)


def god_rays(S, x, y, color, k=0.25, n_cell=40):
    c = S.c
    ang = np.arctan2(c.Y - y, c.X - x)
    a1 = fbm1d(S.rng, 2048, n_cell, 3)
    idx = ((ang + math.pi) / (2 * math.pi) * 2047).astype(np.int64)
    rays = smooth(0.45, 0.8, a1[idx])
    dist = np.sqrt((c.X - x) ** 2 + (c.Y - y) ** 2) / S.m
    c.add(rays * np.exp(-dist * 1.6), color, k)


def particles(S, n, box, rmin, rmax, color, alpha=1.0, blur=0, glow=0.0, add=True):
    c = S.c
    im, d = c.layer()
    x0, y0, x1, y1 = box
    for _ in range(n):
        x, y = S.r(x0, x1), S.r(y0, y1)
        rr = S.r(rmin, rmax)
        d.ellipse([x - rr, y - rr, x + rr, y + rr], fill=int(255 * S.r(0.35, 1)))
    m = c.tomask(im, blur)
    if add:
        c.add(m, color, alpha)
    else:
        c.paint(m, color, alpha)
    if glow:
        c.add(c.tomask(im, rmax * 4 + blur * 3), color, glow)


def pine(d, x, yb, h, w, fill=255):
    d.rectangle([x - w * 0.06, yb - h * 0.25, x + w * 0.06, yb], fill=fill)
    tiers = 4
    for i in range(tiers):
        ty = yb - h + h * 0.17 * i
        by = ty + h * 0.38 + h * 0.04 * i
        hw = w * (0.22 + 0.11 * i)
        d.polygon([(x, ty), (x + hw, by), (x + hw * 0.35, by - h * 0.03),
                   (x - hw * 0.35, by - h * 0.03), (x - hw, by)], fill=fill)


def round_tree(d, x, yb, h, w, rng, fill=255):
    d.rectangle([x - w * 0.05, yb - h * 0.45, x + w * 0.05, yb], fill=fill)
    for _ in range(7):
        ox, oy = rng.uniform(-0.3, 0.3) * w, rng.uniform(-0.25, 0.2) * h
        r = w * rng.uniform(0.22, 0.34)
        cx, cy = x + ox, yb - h * 0.65 + oy
        d.ellipse([cx - r, cy - r, cx + r, cy + r], fill=fill)


def birds(S, n, box, color, size):
    c = S.c
    im, d = c.layer()
    x0, y0, x1, y1 = box
    for _ in range(n):
        x, y = S.r(x0, x1), S.r(y0, y1)
        s = size * S.r(0.6, 1.2)
        d.line([(x - s, y - s * 0.4), (x - s * 0.4, y - s * 0.1), (x, y + s * 0.15),
                (x + s * 0.4, y - s * 0.1), (x + s, y - s * 0.4)], fill=255,
               width=max(2, int(s * 0.18)), joint="curve")
    c.paint(c.tomask(im, 0.6), color, 0.9)


# ---------------------------------------------------------------------------
# Stilurile
# ---------------------------------------------------------------------------
def st_munti(S):
    c, L, W, H, m, hz = S.c, S.L, S.W, S.H, S.m, S.hz
    c.vgrad([(0, L.top), (hz / H, L.bot), (1, L.bot)])
    if S.tod == "noapte":
        stars(S, hz)
    sx = W * 0.72
    sy = hz - H * (0.34 if S.tod == "zi" else 0.14 if S.tod == "apus" else 0.3)
    sun(S, sx, sy, m * 0.045)
    clouds(S, H * 0.05, hz * 0.85, mix(L.sun, L.bot, 0.4), 0.55, 0.56, 5, shade=mix(L.top, L.fog, 0.5))
    god_rays(S, sx, sy, L.sun, 0.14)
    near = L.land * L.amb
    n = 5
    for i in range(n):
        depth = 1 - i / (n - 1)
        base = hz + H * (0.02 + 0.085 * i)
        amp = H * (0.30 - 0.045 * i)
        y = ridge_y(S, base, amp, W * (0.45 - 0.06 * i), ridged=i < 3, power=1.4 if i < 2 else 1.0)
        colr = mix(near, L.fog, depth * 0.85)
        extra = None
        if i >= 2:
            im, d = c.layer()
            cnt = int(W / (m * (0.05 - 0.008 * i)))
            for _ in range(cnt):
                x = S.r(0, W)
                xi = int(np.clip(x, 0, W - 1))
                th = m * (0.03 + 0.03 * (i - 1)) * S.r(0.6, 1.3)
                pine(d, x, y[xi] + th * 0.2, th, th * 0.55)
            extra = c.tomask(im)
        mk = paint_ridge(S, y, colr, 0.14 - 0.02 * depth, rim=L.rim * (0.6 if i < 3 else 0.3),
                         extra_mask=extra, slope_k=0.35 if i < 2 else 0.0)
        if i < 2:  # zăpadă pe vârfurile îndepărtate
            snow = (c.Y - y[None, :]) < amp * 0.22 * (0.4 + S.tex())
            c.paint(mk * snow, mix(mix(S.c3, WHITE, 0.6), L.fog, depth * 0.5), 0.85)
        if i < n - 1:
            fog_band(S, base + H * 0.02, H * 0.035, L.fog, 0.55 - 0.08 * i)
    if S.tod == "zi":
        birds(S, 6, (W * 0.2, H * 0.12, W * 0.6, H * 0.3), near * 0.6, m * 0.012)
    particles(S, 140, (0, 0, W, H), 1, m * 0.003, mix(S.c3, WHITE, 0.5), 0.6, blur=1.5)


def st_spatiu(S):
    c, W, H, m = S.c, S.W, S.H, S.m
    c0, c1, c2, c3 = S.P
    c.vgrad([(0, c0 * 0.6), (1, c0 * 0.9)])
    # nebuloasă: zgomot deformat, colorat cu paleta
    n1 = fbm2d(S.rng, W, H, m * 0.35, 6)
    n2 = fbm2d(S.rng, W, H, m * 0.2, 6)
    neb = smooth(0.42, 0.85, n1 * 0.7 + n2 * 0.5 - 0.1)
    colimg = mix(c1, c2, smooth(0.4, 0.75, n2)[..., None])
    c.add(neb * 0.9, BLACK)
    c.a += colimg * neb[..., None] * 0.75
    neb2 = smooth(0.55, 0.9, fbm2d(S.rng, W, H, m * 0.25, 6))
    c.add(neb2, c3, 0.35)
    dust = smooth(0.5, 0.75, fbm2d(S.rng, W, H, m * 0.12, 5))
    c.a *= (1 - dust * 0.55)[..., None]
    stars(S, H, int(W * H / 2500), mix(c3, WHITE, 0.8))
    # planetă cu inel
    pr = m * S.r(0.26, 0.34)
    px = W * (0.28 if not S.flip else 0.72) + S.r(-0.05, 0.05) * W
    py = H * (0.68 if S.portrait else 0.62)
    if S.variant == 2:
        pr *= 1.5
        py = H * 0.95
    ld = np.array([0.75, -0.55, 0.4], F32)
    ld /= np.linalg.norm(ld)
    tilt = S.r(-0.35, -0.15)

    def ring(front):
        im, d = c.layer()
        rx, ry = pr * 2.1, pr * 0.45
        steps = 9
        for k in range(steps):
            f = 1.35 + 0.75 * k / steps
            d.ellipse([px - pr * f, py - pr * f * 0.22, px + pr * f, py + pr * f * 0.22],
                      outline=int(255 * (0.4 + 0.6 * S.r())), width=max(2, int(pr * 0.06)))
        im = im.rotate(math.degrees(tilt), center=(px, py), resample=Image.BICUBIC)
        mk = c.tomask(im, 1)
        half = (c.Y < py + (c.X - px) * math.tan(-tilt)) if not front else (c.Y >= py + (c.X - px) * math.tan(-tilt))
        mk = mk * half
        c.paint(mk, mix(c3, c2, 0.4) * 0.9, 0.75)

    ring(False)
    x0, x1 = int(max(px - pr - 2, 0)), int(min(px + pr + 2, W))
    y0, y1 = int(max(py - pr - 2, 0)), int(min(py + pr + 2, H))
    if x1 > x0 and y1 > y0:
        X = (c.X[:, x0:x1] - px) / pr
        Y = (c.Y[y0:y1] - py) / pr
        rr = X * X + Y * Y
        inside = np.clip((1 - np.sqrt(rr)) * pr + 0.5, 0, 1)
        Z = np.sqrt(np.clip(1 - rr, 0, 1))
        lam = np.clip(X * ld[0] + Y * ld[1] + Z * ld[2], 0, 1)
        bands = np.sin(Y * 9 + fbm2d(S.rng, x1 - x0, y1 - y0, pr * 0.25, 4) * 5)
        surf = mix(c1, c2, (bands[..., None] * 0.5 + 0.5) * 0.7)
        surf = mix(surf, c3, smooth(0.6, 1, fbm2d(S.rng, x1 - x0, y1 - y0, pr * 0.15, 4))[..., None] * 0.4)
        shaded = surf * (0.05 + 1.1 * lam[..., None] ** 0.8)
        atm = smooth(0.75, 1.0, np.sqrt(rr)) * (0.3 + lam)
        shaded += c3 * atm[..., None] * 0.6
        sub = c.a[y0:y1, x0:x1]
        sub += (shaded - sub) * inside[..., None]
    c.glow(px, py, pr * 1.05, c3, 0.25, 1.0)
    ring(True)
    # lună mică
    mx_, my_ = W * (0.78 if not S.flip else 0.22), H * 0.2
    mr = m * 0.05
    c.disk(mx_, my_, mr, mix(c3, c1, 0.5))
    c.disk(mx_ - mr * 0.35, my_ - mr * 0.25, mr * 0.85, mix(c3, WHITE, 0.3) * 0.95)
    for _ in range(5):
        c.disk(mx_ + S.r(-0.5, 0.3) * mr, my_ + S.r(-0.4, 0.5) * mr, mr * S.r(0.08, 0.18), mix(c3, c1, 0.6), 0.6)
    # asteroizi în prim-plan
    im, d = c.layer()
    for _ in range(int(S.r(5, 9))):
        ax_, ay_ = S.r(0, W), S.r(H * 0.55, H * 1.05)
        if S.r() < 0.4:
            ay_ = S.r(0, H * 0.25)
        ar = m * S.r(0.015, 0.07)
        pts = []
        k = int(S.r(7, 11))
        for j in range(k):
            t = j / k * 2 * math.pi
            rr2 = ar * S.r(0.7, 1.15)
            pts.append((ax_ + math.cos(t) * rr2, ay_ + math.sin(t) * rr2 * 0.8))
        d.polygon(pts, fill=255)
        c.glow(ax_ - ar * 0.4, ay_ - ar * 0.4, ar * 0.5, c2, 0.15)
    mk = c.tomask(im, 0.8)
    rim = np.clip(mk - np.roll(np.roll(mk, int(m * 0.006), 0), -int(m * 0.006), 1), 0, 1)
    c.paint(mk, (mix(c1, c0, 0.55) * 0.75)[None, None, :] * (0.6 + S.tex()[..., None] * 0.7))
    c.add(rim, mix(c2, c3, 0.3), 0.8)
    # navă originală cu dâră de motor
    sx_, sy_ = W * S.r(0.55, 0.75), H * S.r(0.3, 0.45)
    ss = m * 0.035
    im, d = c.layer()
    d.polygon([(sx_ + ss * 2.2, sy_), (sx_ - ss, sy_ - ss * 0.55), (sx_ - ss * 0.6, sy_),
               (sx_ - ss, sy_ + ss * 0.55)], fill=255)
    c.paint(c.tomask(im, 0.6), mix(c1, c3, 0.5) * 0.8)
    tim, td = c.layer()
    td.line([(sx_ - ss * 0.7, sy_), (sx_ - ss * 9, sy_ + ss * 2.5)], fill=255, width=int(ss * 0.35))
    c.add(c.tomask(tim, ss * 0.3), c3, 0.7)
    c.glow(sx_ - ss * 0.7, sy_, ss * 0.5, mix(c3, WHITE, 0.5), 1.2)


def st_oras_neon(S):
    c, L, W, H, m = S.c, S.L, S.W, S.H, S.m
    c0, c1, c2, c3 = S.P
    hz = S.hz + H * 0.08
    c.vgrad([(0, c0 * 0.7), (hz / H * 0.8, mix(c1, c2, 0.35)), (hz / H, mix(c2, c3, 0.3) * 0.9), (1, c0)])
    if S.tod == "zi":  # „zi” = amurg violet în orașul neon
        c.a = mix(c.a, mix(c1, c2, 0.5), 0.25)
    clouds(S, 0, hz * 0.7, mix(c1, c2, 0.3) * 0.8, 0.5, 0.5, 6, shade=c0 * 0.8)
    if S.tod == "noapte":
        stars(S, hz * 0.5, 120)
    rng = S.rng
    # trei planuri de clădiri, de la depărtare spre aproape
    for li, (hmin, hmax, wmin, wmax, fogk, win_p) in enumerate([
            (0.10, 0.30, 0.03, 0.07, 0.65, 0.16), (0.12, 0.34, 0.05, 0.1, 0.35, 0.2),
            (0.45, 0.95, 0.08, 0.14, 0.0, 0.24)]):
        base = hz + H * 0.04 * li
        im, d = c.layer()
        wim = Image.new("RGBA", (W, H), (0, 0, 0, 0))
        wd = ImageDraw.Draw(wim)
        x = -W * 0.02
        gap0, gap1 = W * (0.3 if not S.portrait else 0.22), W * (0.7 if not S.portrait else 0.78)
        while x < W:
            if li == 2 and gap0 < x < gap1:  # stradă: clădirile apropiate doar pe margini
                x = gap1
                continue
            bw = W * S.r(wmin, wmax) * (0.7 if S.portrait else 1)
            bh = H * S.r(hmin, hmax)
            top = base - bh
            d.rectangle([x, top, x + bw, H], fill=255)
            if S.r() < 0.35:
                d.rectangle([x + bw * 0.3, top - bh * 0.08, x + bw * 0.7, top], fill=255)
            if S.r() < 0.4:
                d.line([(x + bw * 0.5, top), (x + bw * 0.5, top - bh * 0.18)], fill=255, width=max(2, int(m * 0.002)))
            # ferestre
            cw = max(4, m * (0.004 + 0.003 * li))
            bcolw = int(S.r(0, 3))
            wc = [tuple(int(v * 255) for v in mix(c3, WHITE, 0.3)),
                  tuple(int(v * 255) for v in mix(c2, WHITE, 0.3)),
                  (255, 214, 150)]
            yy = top + cw * 2
            while yy < base + H * 0.2:
                xx = x + cw * 1.2
                rowon = S.r() < 0.6
                while xx < x + bw - cw * 1.5:
                    if rowon and S.r() < win_p:
                        cc = wc[bcolw] if S.r() < 0.85 else wc[2]
                        wd.rectangle([xx, yy, xx + cw, yy + cw * 1.3], fill=cc + (int(255 * S.r(0.35, 0.85)),))
                    xx += cw * 2.0
                yy += cw * 2.6
            x += bw + W * S.r(0.0, 0.01)
        mk = c.tomask(im)
        bcol = mix(c0 * 0.5 + c1 * 0.15, mix(c1, c2, 0.3), fogk)
        shade = 1 + (S.tex() - 0.5) * 0.2
        c.paint(mk, bcol[None, None, :] * shade[..., None])
        c.paint_rgba(wim, alpha=0.75 - fogk * 0.5)
        c.add_rgb(wim.convert("RGB"), blur=m * 0.004, k=0.2)
        fog_band(S, base, H * 0.05, mix(c1, c2, 0.4), 0.35)
    # semne de neon (forme fără text)
    nim = Image.new("RGB", (W, H), (0, 0, 0))
    nd = ImageDraw.Draw(nim)
    for _ in range(int(S.r(5, 9))):
        nc = tuple(int(v * 255) for v in (c2 if S.r() < 0.5 else c3))
        x = (S.r(0.02, 0.22) if S.r() < 0.5 else S.r(0.72, 0.9)) * W
        y = S.r(hz - H * 0.5, hz - H * 0.05)
        s = m * S.r(0.03, 0.06)
        lw = max(3, int(m * 0.004))
        kind = int(S.r(0, 4))
        if kind == 0:
            nd.rounded_rectangle([x, y, x + s * 0.6, y + s * 2.2], radius=s * 0.15, outline=nc, width=lw)
            for j in range(3):
                nd.ellipse([x + s * 0.15, y + s * (0.3 + 0.6 * j), x + s * 0.45, y + s * (0.6 + 0.6 * j)], outline=nc, width=lw)
        elif kind == 1:
            nd.ellipse([x - s, y - s, x + s, y + s], outline=nc, width=lw)
            nd.polygon([(x - s * 0.4, y - s * 0.5), (x + s * 0.6, y), (x - s * 0.4, y + s * 0.5)], outline=nc, width=lw)
        elif kind == 2:
            nd.line([(x, y), (x + s * 2, y), (x + s * 1.6, y - s * 0.4)], fill=nc, width=lw)
            nd.line([(x + s * 2, y), (x + s * 1.6, y + s * 0.4)], fill=nc, width=lw)
        else:
            nd.rectangle([x, y, x + s * 2.4, y + s * 0.8], outline=nc, width=lw)
            for j in range(4):
                nd.line([(x + s * (0.3 + 0.5 * j), y + s * 0.2), (x + s * (0.3 + 0.5 * j), y + s * 0.6)], fill=nc, width=lw)
    c.add_rgb(nim, 0.8, 1.0)
    c.add_rgb(nim, m * 0.012, 1.5)
    c.add_rgb(nim, m * 0.04, 0.8)
    # dâre de lumină (vehicule zburătoare)
    tim = Image.new("RGB", (W, H), (0, 0, 0))
    td = ImageDraw.Draw(tim)
    for _ in range(2):
        y0, ph, x0 = S.r(0.18, 0.45) * H, S.r(0, 6), S.r(0.1, 0.6) * W
        pts = [(x, y0 + math.sin(x / W * 3 + ph) * H * 0.03) for x in np.linspace(x0, x0 + W * 0.35, 30)]
        td.line(pts, fill=tuple(int(v * 255) for v in mix(c3, WHITE, 0.3)), width=max(2, int(m * 0.002)))
        c.glow(pts[-1][0], pts[-1][1], m * 0.006, mix(c3, WHITE, 0.6), 1.0)
    c.add_rgb(tim, 1, 0.6)
    c.add_rgb(tim, m * 0.01, 0.8)
    # strada udă cu reflexii
    sy = int(hz + H * 0.12)
    if sy < H:
        refl = c.a[max(0, 2 * sy - H):sy][::-1].copy()
        h = H - sy
        if refl.shape[0] < h:
            refl = np.concatenate([refl, np.zeros((h - refl.shape[0], W, 3), F32)], 0)
        refl = refl[:h]
        im = Image.fromarray((np.clip(refl, 0, 1) * 255).astype(np.uint8)).filter(ImageFilter.GaussianBlur(m * 0.006))
        refl = np.asarray(im, F32) / 255
        wob = (np.sin(np.arange(h)[:, None] * 0.35 + c.X * 0.0) * m * 0.004).astype(np.int64)
        idx = np.clip(np.arange(W)[None, :] + wob, 0, W - 1)
        refl = np.take_along_axis(refl, idx[..., None].repeat(3, 2), 1)
        street = c0 * 0.35 + c1 * 0.1
        t = (np.arange(h, dtype=F32) / h)[:, None, None]
        c.a[sy:] = mix(street, refl * 0.75, 0.75 - 0.4 * t) * (1 + (S.tex()[sy:, :, None] - 0.5) * 0.3)
    fog_band(S, hz + H * 0.1, H * 0.06, mix(c1, c2, 0.5), 0.3)
    # ploaie
    im, d = c.layer()
    nrain = 700 if S.variant != 2 else 1300
    for _ in range(nrain):
        x, y = S.r(-W * 0.1, W), S.r(0, H)
        ln = m * S.r(0.015, 0.04)
        d.line([(x, y), (x + ln * 0.18, y + ln)], fill=int(255 * S.r(0.3, 0.8)), width=1)
    c.add(c.tomask(im, 0.5), mix(c3, WHITE, 0.6), 0.35)


def st_padure(S):
    c, L, W, H, m = S.c, S.L, S.W, S.H, S.m
    c0, c1, c2, c3 = S.P
    hz = S.hz + H * 0.12
    c.vgrad([(0, mix(L.bot, L.sun, 0.3)), (hz / H, L.fog), (1, L.fog)])
    sx = W * 0.62
    sy = -H * 0.05
    c.glow(sx, H * 0.1, m * 0.5, L.sun, 0.5)
    rng = S.rng
    layers = 6
    for i in range(layers):
        depth = 1 - i / (layers - 1)
        im, d = c.layer()
        gy = hz + H * 0.05 * i
        y = ridge_y(S, gy, H * 0.03, W * 0.4, ridged=False)
        cnt = int(5 + i * 1.5) if not S.portrait else int(3 + i)
        for _ in range(cnt):
            x = S.r(-0.05, 1.05) * W
            tw = m * (0.012 + 0.012 * i) * S.r(0.7, 1.4)
            base = gy + H * 0.05
            top = -H * 0.1
            d.polygon([(x - tw, base), (x - tw * 0.7, top), (x + tw * 0.7, top), (x + tw, base)], fill=255)
            # crengi
            for _ in range(int(S.r(1, 4))):
                by = S.r(0.15, 0.6) * H
                sgn = 1 if S.r() < 0.5 else -1
                d.line([(x, by), (x + sgn * tw * S.r(3, 6), by - tw * S.r(1.5, 4))], fill=255, width=max(2, int(tw * 0.35)))
        # coroane sus
        for _ in range(cnt * 3):
            x, yy = S.r(-0.05, 1.05) * W, S.r(-0.08, 0.12 + 0.02 * i) * H
            rr = m * S.r(0.05, 0.12) * (0.6 + i * 0.15)
            d.ellipse([x - rr * 1.4, yy - rr, x + rr * 1.4, yy + rr], fill=255)
        mk = c.tomask(im, 0.8)
        mk = np.maximum(mk, ridge_mask(S, y))
        tone = mix(L.land * L.amb * 0.7, L.fog, depth * 0.85)
        shade = 1 + (S.tex() - 0.5) * 0.25
        c.paint(mk, tone[None, None, :] * shade[..., None])
        if i == 2:
            god_rays(S, sx, sy, mix(L.sun, c3, 0.3), 0.32, 30)
        if i < layers - 1:
            fog_band(S, gy + H * 0.02, H * 0.08, L.fog, 0.35)
    # ferigi și ciuperci luminoase în prim-plan
    im, d = c.layer()
    for _ in range(40):
        x = S.r(0, W)
        yb = H * S.r(0.9, 1.02)
        for k in range(5):
            ang = -math.pi / 2 + (k - 2) * 0.45 + S.r(-0.1, 0.1)
            ln = m * S.r(0.04, 0.08)
            d.line([(x, yb), (x + math.cos(ang) * ln, yb + math.sin(ang) * ln)], fill=255, width=max(2, int(m * 0.004)))
    c.paint(c.tomask(im, 0.6), L.land * 0.35)
    for _ in range(6):
        x, y = S.r(0.05, 0.95) * W, H * S.r(0.86, 0.95)
        r = m * S.r(0.006, 0.012)
        c.disk(x, y + r * 1.2, r * 0.35, mix(c3, WHITE, 0.3))
        im, d = c.layer()
        d.pieslice([x - r * 1.4, y - r, x + r * 1.4, y + r * 1.2], 180, 360, fill=255)
        c.paint(c.tomask(im, 0.5), c2)
        c.glow(x, y, r * 3, c2, 0.4)
    particles(S, 70, (0, H * 0.3, W, H), m * 0.002, m * 0.005, mix(c2, WHITE, 0.3), 0.9, blur=1, glow=0.5)
    c.vignette(0.35)


def st_ocean(S):
    c, L, W, H, m = S.c, S.L, S.W, S.H, S.m
    c0, c1, c2, c3 = S.P
    hz = S.hz
    c.vgrad([(0, L.top), (hz / H, L.bot), (1, L.bot)])
    if S.tod == "noapte":
        stars(S, hz)
    sx = W * (0.62 if not S.portrait else 0.5)
    sy = hz - H * (0.25 if S.tod == "zi" else 0.06 if S.tod == "apus" else 0.2)
    clouds(S, H * 0.02, hz * 0.8, mix(L.sun, L.bot, 0.3), 0.7, 0.5, 5, shade=mix(L.top, c1, 0.3))
    sun(S, sx, sy, m * 0.05)
    # mare: zgomot anizotrop proiectat în perspectivă
    h = H - int(hz)
    v = np.linspace(0, 1, h, dtype=F32)[:, None]
    wt = fbm2d(S.rng, W, 600, m * 0.04, 4, ax=6)
    rows = np.clip((v[:, 0] ** 1.6) * 599, 0, 599).astype(np.int64)
    waves = wt[rows]
    sea = mix(mix(c1, L.bot, 0.35), c0 * 0.8, (v ** 0.7)[..., None])
    sea = sea * (0.85 + waves[..., None] * 0.3)
    glit = np.exp(-((c.X - sx) / (m * (0.03 + 0.35 * v))) ** 2) * smooth(0.55, 0.75, waves)
    sea = sea + L.sun * glit[..., None] * 0.9
    c.a[int(hz):] = sea
    c.a[int(hz):] += (L.bot * 0.4) * np.exp(-v * 25)[..., None]
    # insulă cu palmieri
    ix = W * (0.15 if not S.flip else 0.85)
    iw = W * 0.28
    y = np.full(W, H * 2, F32)
    xs = np.arange(W, dtype=F32)
    prof = 1 - ((xs - ix) / iw) ** 2
    y = np.where(prof > 0, hz - H * 0.06 * np.sqrt(np.clip(prof, 0, 1)) - H * 0.02 * fbm1d(S.rng, W, W * 0.05, 4), y)
    im, d = c.layer()
    for k in range(3):
        px = ix + (k - 1) * iw * 0.3 + S.r(-0.05, 0.05) * iw
        pyb = y[int(np.clip(px, 0, W - 1))] + 2
        ph = m * S.r(0.12, 0.2)
        lean = S.r(-0.25, 0.25) * ph
        pts = [(px + lean * (t ** 2), pyb - ph * t) for t in np.linspace(0, 1, 12)]
        d.line(pts, fill=255, width=max(3, int(m * 0.006)), joint="curve")
        tx, ty = pts[-1]
        for f in range(7):
            a = -math.pi + f * math.pi / 6 + S.r(-0.15, 0.15)
            fl = ph * S.r(0.35, 0.5)
            fp = [(tx + math.cos(a) * fl * t, ty + math.sin(a) * fl * t + (fl * 0.35) * t * t) for t in np.linspace(0, 1, 8)]
            d.line(fp, fill=255, width=max(3, int(m * 0.007)), joint="curve")
    isl = np.maximum(ridge_mask(S, y), c.tomask(im, 0.7)) * (c.Y < hz + 2)
    c.paint(isl, mix(L.land * 0.6, L.fog, 0.25))
    # navă cu vele (siluetă originală)
    bx, by = W * (0.75 if not S.flip else 0.3), hz + H * 0.005
    bs = m * 0.05
    im, d = c.layer()
    d.polygon([(bx - bs, by - bs * 0.1), (bx + bs, by - bs * 0.1), (bx + bs * 0.75, by + bs * 0.18), (bx - bs * 0.8, by + bs * 0.18)], fill=255)
    d.line([(bx, by - bs * 0.1), (bx, by - bs * 1.6)], fill=255, width=max(2, int(bs * 0.06)))
    d.polygon([(bx + bs * 0.05, by - bs * 1.5), (bx + bs * 0.7, by - bs * 0.3), (bx + bs * 0.05, by - bs * 0.25)], fill=255)
    d.polygon([(bx - bs * 0.05, by - bs * 1.3), (bx - bs * 0.6, by - bs * 0.3), (bx - bs * 0.05, by - bs * 0.3)], fill=255)
    c.paint(c.tomask(im, 0.6), mix(L.land * 0.5, L.fog, 0.35))
    birds(S, 7, (W * 0.25, H * 0.15, W * 0.7, hz * 0.7), mix(L.land, L.top, 0.3) * 0.7, m * 0.012)
    # stânci cu spumă în colț
    im, d = c.layer()
    rx = W * (0.88 if not S.flip else 0.12)
    for k in range(4):
        cx, cy = rx + S.r(-0.1, 0.1) * W, H * S.r(0.92, 1.0)
        rr = m * S.r(0.06, 0.13)
        d.ellipse([cx - rr * 1.3, cy - rr, cx + rr * 1.3, cy + rr * 1.2], fill=255)
    rk = c.tomask(im, 1)
    shade = 0.8 + S.tex() * 0.4
    c.paint(rk, (c0 * 0.6)[None, None, :] * shade[..., None])
    edge = np.clip(c.tomask(im.filter(ImageFilter.MaxFilter(15)), 4) - rk, 0, 1)
    c.add(edge * smooth(0.4, 0.7, S.tex()), mix(c3, WHITE, 0.7), 0.7)
    particles(S, 60, (0, hz, W, H), 1, m * 0.003, mix(L.sun, WHITE, 0.5), 0.6)


def st_desert(S):
    c, L, W, H, m = S.c, S.L, S.W, S.H, S.m
    c0, c1, c2, c3 = S.P
    hz = S.hz
    top = mix(L.top, np.array([0.3, 0.5, 0.8], F32), 0.45) if S.tod == "zi" else mix(L.top, c2, 0.15)
    c.vgrad([(0, top), (hz / H * 0.7, mix(top, L.bot, 0.6)), (hz / H, mix(L.bot, c2, 0.25)), (1, L.bot)])
    if S.tod == "noapte":
        stars(S, hz)
    sx = W * (0.3 if not S.portrait else 0.5)
    sy = hz - H * (0.36 if S.tod == "zi" else 0.08 if S.tod == "apus" else 0.28)
    sun(S, sx, sy, m * 0.05, k=0.3)
    clouds(S, H * 0.05, hz * 0.6, mix(L.sun, L.bot, 0.4), 0.35, 0.6, 9)
    # podișuri cu vârf plat (mese) în depărtare
    im, d = c.layer()
    x = S.r(-0.1, 0.1) * W
    while x < W:
        w = W * S.r(0.08, 0.2)
        h_ = H * S.r(0.05, 0.13)
        if S.r() < 0.6:
            d.polygon([(x - w * 0.15, hz + H * 0.04), (x + w * 0.12, hz - h_), (x + w * 0.88, hz - h_), (x + w * 1.15, hz + H * 0.04)], fill=255)
            d.polygon([(x + w * 0.15, hz - h_), (x + w * 0.2, hz - h_ * 1.06), (x + w * 0.7, hz - h_ * 1.05), (x + w * 0.8, hz - h_)], fill=255)
        x += w + W * S.r(0.02, 0.2)
    c.paint(c.tomask(im, 0.8), mix(mix(c1, c0, 0.4), L.fog, 0.55))
    c.paint(np.broadcast_to(smooth(hz - 2, hz + 4, c.Y), (H, W)), mix(mix(c2, c1, 0.5), L.fog, 0.6))
    fog_band(S, hz, H * 0.03, L.fog, 0.4)
    # dune cu creastă (latura luminată / latura umbrită)
    n = 5
    for i in range(n):
        depth = 1 - i / (n - 1)
        base = hz + H * (0.03 + 0.09 * i)
        xs = np.arange(W, dtype=F32)
        y = base - H * 0.05 * (1 + i * 0.25) * (
            np.sin(xs / W * S.r(2, 4) + S.r(0, 6)) * 0.6 + fbm1d(S.rng, W, W * 0.3, 3) * 0.8)
        kk = max(41, int(W / 25))
        sl = np.convolve(np.gradient(y), np.ones(kk, F32) / kk, mode="same")
        lit = mix(c2, c3, 0.4) * L.amb
        shd = mix(c1, c0, 0.45) * L.amb
        side = smooth(-0.12, 0.12, -sl if not S.flip else sl)[None, :]
        dist = np.clip(c.Y - y[None, :], 0, None)
        k = side * np.exp(-dist / (H * 0.06)) + (1 - np.exp(-dist / (H * 0.06))) * 0.55
        colimg = mix(shd, lit, k[..., None])
        rip = np.sin((c.Y - y[None, :] * 0.6) * 0.25 + c.X * 0.02) * 0.04 * (1 - depth)
        colimg = colimg * (1 + rip[..., None] + (S.tex()[..., None] - 0.5) * 0.12)
        colimg = mix(colimg, L.fog, depth * 0.6)
        c.paint(ridge_mask(S, y), colimg)
        if i == 2:  # ruine: coloane rupte și un arc
            im, d = c.layer()
            rx = W * (0.68 if not S.flip else 0.3)
            ry = y[int(rx)] + H * 0.02
            cw = m * 0.025
            for j in range(4):
                xx = rx + j * cw * 2.6
                hh = m * S.r(0.06, 0.18)
                d.rectangle([xx, ry - hh, xx + cw, ry], fill=255)
                d.polygon([(xx - cw * 0.1, ry - hh), (xx + cw * 0.5, ry - hh - cw * S.r(0.2, 0.8)), (xx + cw * 1.1, ry - hh)], fill=255)
            ax_ = rx - cw * 5
            d.rectangle([ax_, ry - m * 0.16, ax_ + cw, ry], fill=255)
            d.rectangle([ax_ + cw * 3, ry - m * 0.16, ax_ + cw * 4, ry], fill=255)
            d.pieslice([ax_, ry - m * 0.16 - cw * 2, ax_ + cw * 4, ry - m * 0.16 + cw * 2], 180, 360, fill=255)
            d.pieslice([ax_ + cw, ry - m * 0.16 - cw, ax_ + cw * 3, ry - m * 0.16 + cw], 180, 360, fill=0)
            c.paint(c.tomask(im, 0.7), mix(shd, L.fog, 0.3))
    particles(S, 120, (0, hz - H * 0.1, W, H), 1, m * 0.003, mix(c3, WHITE, 0.4), 0.5, blur=1)
    # vânt cu nisip
    im, d = c.layer()
    for _ in range(40):
        x, y = S.r(-0.2, 1) * W, S.r(hz, H)
        d.line([(x, y), (x + m * S.r(0.1, 0.3), y - m * 0.01)], fill=int(255 * S.r(0.2, 0.5)), width=2)
    c.add(c.tomask(im, 2), c3, 0.25)


BAYER4 = np.array([[0, 8, 2, 10], [12, 4, 14, 6], [3, 11, 1, 9], [15, 7, 13, 5]], F32) / 16.0


def st_temnita_pixel(S):
    """Artă pixel: desenăm la rezoluție mică și mărim cu „cel mai apropiat vecin”."""
    W, H, m = S.W, S.H, S.m
    c0, c1, c2, c3 = S.P
    px = 16 if not S.portrait else 12
    w, h = W // px, H // px
    rng = S.rng
    img = np.zeros((h, w, 3), F32)
    Y, X = np.mgrid[0:h, 0:w]
    stone = [mix(c1, c0, 0.2), mix(c1, c0, 0.4), mix(c1, c3, 0.12), mix(c1, c0, 0.55)]
    # zid de cărămizi
    bh, bw = 4, 8
    row = Y // bh
    off = (row % 2) * (bw // 2)
    bid = (X + off) // bw + row * 97
    tone = (bid * 2654435761 % 4294967296) / 4294967296.0
    tone = (tone + S.r()) % 1.0
    idx = np.clip((tone * 4).astype(int), 0, 3)
    wall = np.array(stone, F32)[idx]
    mortar = ((Y % bh) == 0) | (((X + off) % bw) == 0)
    wall[mortar] = mix(c0, c1, 0.15)
    crack = rng.random((h, w)) < 0.015
    wall[crack] = c0 * 0.8
    img[:] = wall
    floor_y = int(h * (0.8 if S.variant != 3 else 0.74))
    # ușă cu arc
    dx = w // 2 + (int(w * 0.2) if S.variant == 3 else 0)
    dw = max(8, w // 8)
    dtop = floor_y - int(h * 0.38)
    for yy in range(dtop, floor_y):
        for xx in range(dx - dw, dx + dw):
            r = (xx - dx) / dw
            arc = dtop + dw * 0.9 * (1 - math.sqrt(max(0, 1 - r * r)))
            if yy > arc:
                img[yy, xx] = c0 * 0.35
    for xx in range(dx - dw - 1, dx + dw + 1):  # chenar din piatră
        r = (xx - dx) / (dw + 1)
        yy = int(dtop + (dw + 1) * 0.9 * (1 - math.sqrt(max(0, 1 - r * r)))) - 1
        if 0 <= yy < h and 0 <= xx < w:
            img[yy, xx] = mix(c1, c3, 0.35)
    # podea
    img[floor_y:] = mix(c1, c0, 0.5)
    img[floor_y] = mix(c1, c3, 0.3)
    ft = ((X[floor_y:] // 6 + Y[floor_y:] // 3) % 2) == 0
    img[floor_y:][ft] = mix(c1, c0, 0.65)
    # stindarde
    for bx in (int(w * 0.25), int(w * 0.75)):
        if abs(bx - dx) < dw + 4:
            continue
        for yy in range(int(h * 0.12), int(h * 0.42)):
            for xx in range(bx - 3, bx + 4):
                img[yy, xx] = c2 * 0.75 if (yy < h * 0.4 - abs(xx - bx)) else img[yy, xx]
        img[int(h * 0.12), bx - 4:bx + 5] = mix(c3, c2, 0.3)
        img[int(h * 0.22), bx - 1:bx + 2] = mix(c3, WHITE, 0.3)
    # torțe
    torches = [(dx - dw - 6, int(h * 0.42)), (dx + dw + 5, int(h * 0.42))]
    if S.variant == 2:
        torches.append((int(w * 0.1), int(h * 0.35)))
    for tx, ty in torches:
        if 0 < tx < w - 1:
            img[ty:ty + 4, tx] = mix(c1, c0, 0.7) * 0.8
            img[ty - 1, tx - 1:tx + 2] = c2
            img[ty - 2, tx] = mix(c2, WHITE, 0.5)
            img[ty - 3, tx] = mix(c2, c3, 0.3)
    # cufăr
    cx_ = int(w * (0.2 if S.variant != 3 else 0.6))
    img[floor_y - 5:floor_y, cx_:cx_ + 8] = c2 * 0.55
    img[floor_y - 5, cx_:cx_ + 8] = c2 * 0.8
    img[floor_y - 3, cx_:cx_ + 8] = mix(c3, c2, 0.5)
    img[floor_y - 3, cx_ + 3:cx_ + 5] = mix(c3, WHITE, 0.6)
    # erou (siluetă originală, 5x8) și un „slime”
    hx = int(w * (0.38 if S.variant != 2 else 0.6))
    hero = ["..h..", ".hhh.", "..s..", ".bbb.", "bbbbb", ".bbb.", ".l.l.", ".l.l."]
    pal = {"h": mix(c3, WHITE, 0.2), "s": mix(c2, WHITE, 0.6), "b": c3 * 0.75, "l": c1 * 0.6}
    for j, line in enumerate(hero):
        for i, ch in enumerate(line):
            if ch != ".":
                img[floor_y - 8 + j, hx + i] = pal[ch]
    img[floor_y - 6:floor_y - 2, hx + 5] = mix(c3, WHITE, 0.5)  # sabie
    sx_ = int(w * (0.68 if S.variant != 2 else 0.25))
    slime = ["..gg..", ".gggg.", "gwgwgg", "gggggg"]
    for j, line in enumerate(slime):
        for i, ch in enumerate(line):
            if ch == "g":
                img[floor_y - 4 + j, sx_ + i] = mix(c3, c1, 0.3)
            elif ch == "w":
                img[floor_y - 4 + j, sx_ + i] = WHITE
    # monede
    for k in range(5):
        mx_ = int(w * 0.45) + k * 3
        img[floor_y - 12 - (k % 2), mx_] = mix(c2, WHITE, 0.4)
    # lumină: torțele + ușa, cuantizată în trepte cu „dithering” Bayer
    light = np.full((h, w), 0.25, F32)
    for tx, ty in torches:
        d2 = ((X - tx) ** 2 + (Y - ty) ** 2) / (w * 0.18) ** 2
        light += 1.2 * np.exp(-d2)
    d2 = ((X - dx) ** 2 + (Y - floor_y + 6) ** 2) / (w * 0.15) ** 2
    light += 0.4 * np.exp(-d2) * (1 if S.tod != "noapte" else 0.5)
    b = BAYER4[Y % 4, X % 4]
    q = np.floor(np.clip(light, 0, 1.6) * 4 + b) / 4
    tint = mix(WHITE, c2, 0.25)
    img = img * (q[..., None] * tint * 0.95 + 0.05)
    # stele de lumină din torțe
    for tx, ty in torches:
        if 0 < tx < w - 1:
            img[ty - 2, tx] = mix(c2, WHITE, 0.7)
    big = Image.fromarray((np.clip(img, 0, 1) * 255).astype(np.uint8)).resize((w * px, h * px), Image.NEAREST)
    canvas = Image.new("RGB", (W, H), tuple(int(v * 255) for v in c0 * 0.3))
    canvas.paste(big, ((W - w * px) // 2, (H - h * px) // 2))
    S.c.a = np.asarray(canvas, F32) / 255.0
    # strălucire moale peste torțe (ca un ecran CRT)
    for tx, ty in torches:
        S.c.glow((W - w * px) // 2 + tx * px, (H - h * px) // 2 + (ty - 2) * px, px * 3, c2, 0.35)
    S.no_grain = True


def st_circuit_curse(S):
    c, L, W, H, m = S.c, S.L, S.W, S.H, S.m
    c0, c1, c2, c3 = S.P
    hz = S.hz - H * 0.04
    c.vgrad([(0, L.top), (hz / H, L.bot), (1, L.bot)])
    sx = W * (0.5 + (0.12 if not S.flip else -0.12))
    sy = hz - H * (0.2 if S.tod == "zi" else 0.04)
    sun(S, sx, sy, m * 0.05)
    clouds(S, H * 0.02, hz * 0.85, mix(L.sun, L.bot, 0.3), 0.6, 0.55, 6)
    # dealuri și tribune în depărtare
    y = ridge_y(S, hz, H * 0.06, W * 0.3, ridged=False)
    paint_ridge(S, y, mix(L.land, L.fog, 0.6), 0.1)
    im, d = c.layer()
    gx = W * (0.05 if not S.flip else 0.6)
    gw = W * 0.35
    d.polygon([(gx, hz + 2), (gx + gw * 0.05, hz - H * 0.07), (gx + gw, hz - H * 0.05), (gx + gw, hz + 2)], fill=255)
    d.rectangle([gx, hz - H * 0.085, gx + gw, hz - H * 0.075], fill=255)
    for k in range(6):
        tx = gx + gw * k / 5
        d.rectangle([tx - 2, hz - H * 0.14, tx + 2, hz], fill=255)
    stand = c.tomask(im, 0.6)
    c.paint(stand, mix(L.land * 0.6, L.fog, 0.4))
    crowd = (np.random.default_rng(int(S.r(0, 1e9))).random((H, W)) > 0.6).astype(F32)
    cm = stand * (c.Y > hz - H * 0.068) * (c.Y < hz - H * 0.005)
    c.paint(cm * crowd, mix(c2, c3, 0.5), 0.35)
    for k in range(6):
        tx = gx + gw * k / 5
        c.glow(tx, hz - H * 0.14, m * 0.01, mix(c3, WHITE, 0.6), 0.8)
    # pista în perspectivă
    curve = (1 if S.variant != 2 else -1) * (0.35 if not S.flip else -0.35)
    hh = H - int(hz)
    v = np.linspace(0.0001, 1, hh, dtype=F32)[:, None]
    z = 1 / (v + 0.03)
    center = W * 0.5 + curve * W * (1 - v) ** 3 * 0.6
    half = W * (0.008 + 0.55 * v)
    X = c.X
    dx_ = np.abs(X - center) / half
    road = dx_ < 1
    curb = (dx_ >= 1) & (dx_ < 1.12)
    stripe = (np.floor(z * 1.2) % 2) == 0
    grass_strip = (np.floor(z * 0.6) % 2) == 0
    tex = S.tex()[int(hz):]
    asphalt = (c0 * 0.9 + c1 * 0.25) * (0.9 + tex[..., None] * 0.2)
    grass = mix(c1 * 0.5 + c0 * 0.2, mix(c1, c3, 0.15) * 0.7, grass_strip[..., None] * 0.35) * (0.85 + tex[..., None] * 0.3)
    grass = mix(grass, L.land, 0.4) * L.amb
    out = np.where(road[..., None], asphalt, grass)
    out = np.where((curb & stripe)[..., None], c2 * 0.95, out)
    out = np.where((curb & ~stripe)[..., None], mix(c3, WHITE, 0.3), out)
    dash = (np.abs(X - center) / half < 0.02) & ((np.floor(z * 0.8) % 2) == 0)
    out = np.where(dash[..., None], mix(c3, WHITE, 0.5) * 0.9, out)
    edge = (dx_ > 0.9) & (dx_ < 0.93)
    out = np.where(edge[..., None], mix(c3, WHITE, 0.5) * 0.85, out)
    out = mix(out, L.fog, np.exp(-v * 9)[..., None] * 0.7)
    c.a[int(hz):] = out
    # linii de viteză
    im, d = c.layer()
    vx, vy = W * 0.5 + curve * W * 0.6, hz
    for _ in range(60):
        ang = S.r(0, 2 * math.pi)
        r0 = m * S.r(0.35, 0.6)
        r1 = r0 + m * S.r(0.2, 0.5)
        d.line([(vx + math.cos(ang) * r0, vy + math.sin(ang) * r0 * 0.7),
                (vx + math.cos(ang) * r1, vy + math.sin(ang) * r1 * 0.7)], fill=int(255 * S.r(0.2, 0.6)), width=2)
    c.add(c.tomask(im, 1.5), mix(c3, WHITE, 0.6), 0.25)
    # mașina (vedere din spate, siluetă originală)
    cx_, cyb = W * 0.5, H * 0.95
    cw = m * (0.42 if not S.portrait else 0.55)
    ch = cw * 0.38
    im, d = c.layer()
    d.rounded_rectangle([cx_ - cw / 2, cyb - ch * 0.75, cx_ + cw / 2, cyb - ch * 0.15], radius=ch * 0.15, fill=255)
    d.polygon([(cx_ - cw * 0.32, cyb - ch * 0.75), (cx_ - cw * 0.22, cyb - ch * 1.15), (cx_ + cw * 0.22, cyb - ch * 1.15), (cx_ + cw * 0.32, cyb - ch * 0.75)], fill=255)
    d.rectangle([cx_ - cw * 0.55, cyb - ch * 1.05, cx_ + cw * 0.55, cyb - ch * 0.95], fill=255)  # eleron
    d.rectangle([cx_ - cw * 0.4, cyb - ch * 1.0, cx_ - cw * 0.36, cyb - ch * 0.75], fill=255)
    d.rectangle([cx_ + cw * 0.36, cyb - ch * 1.0, cx_ + cw * 0.4, cyb - ch * 0.75], fill=255)
    body = c.tomask(im, 0.8)
    c.paint(body, mix(c2, c0, 0.35) * (0.6 + 0.4 * smooth(cyb, cyb - ch * 1.2, c.Y))[..., None])
    for sgn in (-1, 1):  # roți
        c.disk(cx_ + sgn * cw * 0.38, cyb - ch * 0.12, ch * 0.0, BLACK)
        im, d = c.layer()
        d.rounded_rectangle([cx_ + sgn * cw * 0.38 - cw * 0.08, cyb - ch * 0.5, cx_ + sgn * cw * 0.38 + cw * 0.08, cyb], radius=ch * 0.08, fill=255)
        c.paint(c.tomask(im, 0.7), c0 * 0.4)
    im, d = c.layer()  # luneta
    d.polygon([(cx_ - cw * 0.25, cyb - ch * 0.8), (cx_ - cw * 0.18, cyb - ch * 1.08), (cx_ + cw * 0.18, cyb - ch * 1.08), (cx_ + cw * 0.25, cyb - ch * 0.8)], fill=255)
    c.paint(c.tomask(im, 0.6), mix(L.top, c0, 0.5), 0.9)
    for sgn in (-1, 1):  # stopuri
        lx = cx_ + sgn * cw * 0.33
        im, d = c.layer()
        d.rectangle([lx - cw * 0.1, cyb - ch * 0.62, lx + cw * 0.1, cyb - ch * 0.5], fill=255)
        c.paint(c.tomask(im, 0.6), mix(c2, WHITE, 0.3))
        c.glow(lx, cyb - ch * 0.56, cw * 0.08, c2, 1.0, sy=0.5)
    c.glow(cx_, cyb - ch * 0.3, cw * 0.06, mix(c2, WHITE, 0.4), 0.6)
    c.glow(cx_, cyb - ch * 0.05, cw * 0.6, BLACK, 0.0)


def st_ferma(S):
    c, L, W, H, m = S.c, S.L, S.W, S.H, S.m
    c0, c1, c2, c3 = S.P
    hz = S.hz - H * 0.05
    sky_top = mix(L.top, np.array([0.3, 0.55, 0.9], F32), 0.65 if S.tod == "zi" else 0.0)
    c.vgrad([(0, sky_top), (hz / H, L.bot), (1, L.bot)])
    if S.tod == "noapte":
        stars(S, hz)
    sx = W * (0.8 if not S.flip else 0.2)
    sy = hz - H * (0.3 if S.tod == "zi" else 0.08 if S.tod == "apus" else 0.28)
    sun(S, sx, sy, m * 0.045)
    # nori pufoși (cercuri)
    for _ in range(4):
        cx, cy = S.r(0, W), S.r(0.05, 0.3) * H
        im, d = c.layer()
        for k in range(9):
            rr = m * S.r(0.03, 0.07)
            ox = S.r(-0.13, 0.13) * m
            d.ellipse([cx + ox - rr, cy - rr * S.r(0.6, 1.2), cx + ox + rr, cy + rr * 0.6], fill=255)
        mk = c.tomask(im, 2)
        shade = smooth(cy + m * 0.05, cy - m * 0.05, c.Y)
        c.paint(mk, mix(mix(L.fog, L.top, 0.3), mix(L.sun, WHITE, 0.5), shade[..., None]), 0.9)
    # dealuri: depărtare -> aproape, cu parcele de culturi
    n = 4
    for i in range(n):
        depth = 1 - i / (n - 1)
        base = hz + H * (0.02 + 0.1 * i)
        xs = np.arange(W, dtype=F32)
        y = base - H * 0.06 * (np.sin(xs / W * S.r(2, 5) + S.r(0, 6)) * 0.5 + 0.5) - H * 0.03 * fbm1d(S.rng, W, W * 0.3, 3)
        mk = ridge_mask(S, y)
        # parcele: cel mai apropiat punct (Voronoi) -> culoare + rânduri de cultură
        pts = np.array([[S.r(0, W), S.r(base - H * 0.06, base + H * 0.12)] for _ in range(14)], F32)
        Xs, Ys = np.meshgrid(np.arange(0, W, 4, dtype=F32), np.arange(0, H, 4, dtype=F32))
        dd = (Xs[..., None] - pts[:, 0]) ** 2 + ((Ys[..., None] - pts[:, 1]) * 3) ** 2
        fid = np.argmin(dd, -1)
        fid = np.asarray(Image.fromarray(fid.astype(np.uint8)).resize((W, H), Image.NEAREST)).astype(np.int64)
        fcols = np.array([mix(c1, c3, S.r(0, 0.6)) if S.r() < 0.75 else mix(c3, c2, 0.15) for _ in range(14)], F32)
        angs = np.array([S.r(-1, 1) for _ in range(14)], F32)
        colimg = fcols[fid]
        rowsv = np.sin((c.X * angs[fid] * 0.3 + c.Y) * (0.12 + 0.25 * (1 - depth)))
        colimg = colimg * (1 + rowsv[..., None] * 0.06)
        colimg = colimg * (0.88 + S.tex()[..., None] * 0.25) * L.amb
        colimg = mix(colimg, L.fog, depth * 0.55)
        hedge = np.zeros((H, W), F32)
        hedge[:, 1:] += (fid[:, 1:] != fid[:, :-1])
        hedge[1:, :] += (fid[1:, :] != fid[:-1, :])
        hm = c.tomask(Image.fromarray((np.clip(hedge, 0, 1) * 255).astype(np.uint8)).filter(ImageFilter.MaxFilter(3)), 0.8)
        colimg = mix(colimg, mix(c0, L.fog, depth * 0.5), hm[..., None] * 0.7)
        c.paint(mk, colimg)
        rimband = np.clip(1 - (c.Y - y[None, :]) / (m * 0.006), 0, 1) * mk
        c.add(rimband, L.rim, 0.25)
        if i == 1:  # copaci rotunzi pe deal
            im, d = c.layer()
            for _ in range(10):
                x = S.r(0, W)
                round_tree(d, x, y[int(x)] + 4, m * S.r(0.05, 0.08), m * S.r(0.04, 0.06), S.rng)
            tm = c.tomask(im, 0.6)
            c.paint(tm, mix(c0 * 0.8 + c1 * 0.3, L.fog, 0.3) * (0.8 + S.tex()[..., None] * 0.4))
        if i == 2:  # hambar, siloz, moară de vânt
            bx = W * (0.62 if not S.flip else 0.25)
            by = y[int(bx)] + H * 0.03
            bw = m * 0.22
            bh = bw * 0.62
            im, d = c.layer()
            d.rectangle([bx, by - bh, bx + bw, by], fill=255)
            d.polygon([(bx - bw * 0.05, by - bh), (bx + bw * 0.12, by - bh * 1.45), (bx + bw * 0.5, by - bh * 1.72),
                       (bx + bw * 0.88, by - bh * 1.45), (bx + bw * 1.05, by - bh)], fill=255)
            barn = c.tomask(im, 0.6)
            c.paint(barn, c2 * (0.75 + 0.3 * smooth(bx, bx + bw, c.X))[..., None] * L.amb)
            im, d = c.layer()
            lw = max(3, int(m * 0.006))
            d.rectangle([bx + bw * 0.33, by - bh * 0.62, bx + bw * 0.67, by], outline=255, width=lw)
            d.line([(bx + bw * 0.33, by - bh * 0.62), (bx + bw * 0.67, by)], fill=255, width=lw)
            d.line([(bx + bw * 0.67, by - bh * 0.62), (bx + bw * 0.33, by)], fill=255, width=lw)
            d.line([(bx - bw * 0.05, by - bh), (bx + bw * 0.12, by - bh * 1.45), (bx + bw * 0.5, by - bh * 1.72),
                    (bx + bw * 0.88, by - bh * 1.45), (bx + bw * 1.05, by - bh)], fill=255, width=lw)
            d.rectangle([bx + bw * 0.42, by - bh * 1.35, bx + bw * 0.58, by - bh * 1.12], outline=255, width=lw)
            c.paint(c.tomask(im, 0.6), mix(c3, WHITE, 0.6) * L.amb)
            sx_ = bx + bw * 1.12
            sw = bw * 0.28
            im, d = c.layer()
            d.rectangle([sx_, by - bh * 1.6, sx_ + sw, by], fill=255)
            d.ellipse([sx_, by - bh * 1.6 - sw * 0.5, sx_ + sw, by - bh * 1.6 + sw * 0.5], fill=255)
            silo = c.tomask(im, 0.6)
            cyl = smooth(sx_, sx_ + sw, c.X)
            c.paint(silo, mix(mix(c3, c1, 0.3), WHITE, 0.2) * (0.6 + 0.6 * np.sin(cyl * math.pi * 0.9 + 0.2))[..., None] * L.amb)
            wx = bx - bw * 0.5
            im, d = c.layer()
            d.line([(wx, by), (wx, by - bh * 2.2)], fill=255, width=lw)
            d.line([(wx - bw * 0.08, by), (wx, by - bh * 2.2), (wx + bw * 0.08, by)], fill=255, width=lw)
            for k in range(12):
                a = k / 12 * 2 * math.pi
                d.line([(wx, by - bh * 2.2), (wx + math.cos(a) * bw * 0.16, by - bh * 2.2 + math.sin(a) * bw * 0.16)], fill=255, width=lw)
            c.paint(c.tomask(im, 0.6), mix(c0, L.fog, 0.2) * 0.8)
    # gard în prim-plan
    im, d = c.layer()
    fy = H * 0.9
    for k in range(-1, 12):
        x = W * k / 10 + W * 0.02
        d.rectangle([x, fy - m * 0.08, x + m * 0.014, H], fill=255)
    lw = max(4, int(m * 0.01))
    d.line([(0, fy - m * 0.06), (W, fy - m * 0.055)], fill=255, width=lw)
    d.line([(0, fy - m * 0.025), (W, fy - m * 0.02)], fill=255, width=lw)
    c.paint(c.tomask(im, 0.7), mix(c2, c0, 0.6) * 0.7 * L.amb)
    particles(S, 50, (0, hz, W, H), 1, m * 0.004, mix(c3, WHITE, 0.4), 0.6, glow=0.3)


def st_abstract_puzzle(S):
    c, W, H, m = S.c, S.W, S.H, S.m
    c0, c1, c2, c3 = S.P
    c.vgrad([(0, mix(c0, c1, 0.3)), (1, c0 * 0.8)])
    for _ in range(4):
        c.glow(S.r(0, W), S.r(0, H), m * S.r(0.25, 0.5), [c2, c3, c1][int(S.r(0, 3))], 0.25, 1.2)
    n = fbm2d(S.rng, W, H, m * 0.2, 5)
    c.a *= (0.85 + n * 0.3)[..., None]
    # tablă izometrică de plăci, cu cuburi ridicate și un traseu luminos
    t = m * (0.06 if not S.portrait else 0.075)
    ox, oy = W * 0.5, H * (0.38 if not S.portrait else 0.42)
    if S.flip:
        ox = W * 0.45
    N = 7
    heights = {}
    for i in range(N):
        for j in range(N):
            heights[(i, j)] = int(S.r(0, 3.4)) if S.r() < 0.35 else 0
    path = [(0, int(S.r(0, N)))]
    while path[-1][0] < N - 1:
        i, j = path[-1]
        if S.r() < 0.5 and 0 < j < N - 1:
            j += 1 if S.r() < 0.5 else -1
        else:
            i += 1
        path.append((i, j))
    for p in path:
        heights[p] = 0

    def iso(i, j, k):
        return ox + (i - j) * t, oy + (i + j) * t * 0.5 - k * t * 0.6

    faces = Image.new("RGBA", (W, H), (0, 0, 0, 0))
    fd = ImageDraw.Draw(faces)
    lw = max(2, int(m * 0.002))
    def rgb(v, a=255):
        return tuple(int(np.clip(x, 0, 1) * 255) for x in v) + (a,)
    for s in range(2 * N - 1):  # ordinea pictorului: din spate în față
        for i in range(N):
            j = s - i
            if not 0 <= j < N:
                continue
            k = heights[(i, j)]
            onp = (i, j) in path
            top = [iso(i, j, k), iso(i + 1, j, k), iso(i + 1, j + 1, k), iso(i, j + 1, k)]
            base = mix(c1, c3, 0.15 * k) if not onp else mix(c2, WHITE, 0.15)
            if k > 0:
                left = [iso(i, j + 1, k), iso(i + 1, j + 1, k), iso(i + 1, j + 1, 0), iso(i, j + 1, 0)]
                right = [iso(i + 1, j, k), iso(i + 1, j + 1, k), iso(i + 1, j + 1, 0), iso(i + 1, j, 0)]
                fd.polygon(left, fill=rgb(mix(c1, c0, 0.45)))
                fd.polygon(right, fill=rgb(mix(c1, c0, 0.25)))
            fd.polygon(top, fill=rgb(base), outline=rgb(mix(base, WHITE, 0.35)), width=lw)
    c.paint_rgba(faces)
    gim = Image.new("RGB", (W, H), (0, 0, 0))
    gd = ImageDraw.Draw(gim)
    pts = [iso(i + 0.5, j + 0.5, 0) for i, j in path]
    gd.line(pts, fill=rgb(c2)[:3], width=int(t * 0.18), joint="curve")
    c.add_rgb(gim, m * 0.01, 0.9)
    c.add_rgb(gim, m * 0.04, 0.5)
    ex, ey = pts[-1]
    c.glow(ex, ey - t * 0.3, t * 0.6, c3, 1.2)
    # forme plutitoare: cuburi și sfere
    for _ in range(int(S.r(7, 11))):
        x, y = S.r(0.05, 0.95) * W, S.r(0.05, 0.95) * H
        s = m * S.r(0.02, 0.06)
        if S.r() < 0.5:
            pts_top = [(x, y - s), (x + s, y - s * 0.5), (x, y), (x - s, y - s * 0.5)]
            im = Image.new("RGBA", (W, H), (0, 0, 0, 0))
            d = ImageDraw.Draw(im)
            d.polygon(pts_top, fill=rgb(mix(c3, WHITE, 0.2), 230))
            d.polygon([(x - s, y - s * 0.5), (x, y), (x, y + s), (x - s, y + s * 0.5)], fill=rgb(mix(c3, c0, 0.4), 230))
            d.polygon([(x + s, y - s * 0.5), (x, y), (x, y + s), (x + s, y + s * 0.5)], fill=rgb(mix(c3, c0, 0.2), 230))
            c.paint_rgba(im, blur=0.6)
        else:
            c.disk(x, y, s * 0.7, mix(c2, c0, 0.3))
            c.disk(x - s * 0.15, y - s * 0.15, s * 0.5, mix(c2, WHITE, 0.15), 0.8)
            c.glow(x - s * 0.25, y - s * 0.25, s * 0.2, WHITE, 0.6)
    # inele orbitale
    im, d = c.layer()
    for _ in range(3):
        x, y = S.r(0.1, 0.9) * W, S.r(0.1, 0.9) * H
        r = m * S.r(0.05, 0.15)
        d.ellipse([x - r, y - r * 0.4, x + r, y + r * 0.4], outline=255, width=max(2, int(m * 0.002)))
    c.add(c.tomask(im, 1), mix(c3, WHITE, 0.4), 0.5)
    particles(S, 90, (0, 0, W, H), 1, m * 0.004, mix(c3, WHITE, 0.5), 0.8, glow=0.4)


def st_stadion(S):
    c, L, W, H, m = S.c, S.L, S.W, S.H, S.m
    c0, c1, c2, c3 = S.P
    hz = S.hz - H * 0.02
    night = S.tod != "zi"
    top = c0 * 0.6 if night else mix(L.top, np.array([0.4, 0.6, 0.9], F32), 0.4)
    c.vgrad([(0, top), (0.45, mix(top, L.bot, 0.5)), (1, L.bot)])
    if S.tod == "noapte":
        stars(S, H * 0.3, 80)
    # tribune: inel de rânduri cu public
    st_top = hz - H * (0.28 if not S.portrait else 0.22)
    im, d = c.layer()
    d.polygon([(-W * 0.1, hz + H * 0.02), (-W * 0.1, st_top + H * 0.08), (W * 0.15, st_top),
               (W * 0.85, st_top), (W * 1.1, st_top + H * 0.08), (W * 1.1, hz + H * 0.02)], fill=255)
    stands = c.tomask(im, 0.6)
    rowsv = (np.sin(c.Y * math.pi / max(4, int(m * 0.006))) > -0.2).astype(F32)
    crowd_rng = np.random.default_rng(int(S.r(0, 1e9)))
    cs = max(4, int(m * 0.006))
    blk = crowd_rng.random((H // cs + 1, W // cs + 1)).astype(F32)
    blk = np.repeat(np.repeat(blk, cs, 0), cs, 1)[:H, :W]
    ccols = np.array([c2, c3, mix(c1, WHITE, 0.3), c0 * 0.5, mix(c2, c0, 0.3)], F32)
    cid = np.clip((blk * 5).astype(np.int64), 0, 4)
    crowd = ccols[cid] * (0.45 + 0.35 * rowsv[..., None])
    depthk = smooth(st_top, hz, c.Y)[..., None]
    crowd = mix(crowd * 0.55, crowd, depthk) * (0.6 if night else 0.85)
    c.paint(stands, crowd)
    # acoperiș și stâlpi de reflectoare
    im, d = c.layer()
    d.polygon([(-W * 0.1, st_top + H * 0.05), (W * 0.15, st_top - H * 0.03), (W * 0.85, st_top - H * 0.03),
               (W * 1.1, st_top + H * 0.05), (W * 1.1, st_top + H * 0.08), (W * 0.85, st_top),
               (W * 0.15, st_top), (-W * 0.1, st_top + H * 0.08)], fill=255)
    lights = []
    for fx in (0.08, 0.92) if not S.portrait else (0.12, 0.88):
        x = W * fx
        d.rectangle([x - m * 0.006, st_top - H * 0.2, x + m * 0.006, st_top + H * 0.05], fill=255)
        d.rectangle([x - m * 0.06, st_top - H * 0.27, x + m * 0.06, st_top - H * 0.2], fill=255)
        lights.append((x, st_top - H * 0.235))
    c.paint(c.tomask(im, 0.7), c0 * 0.5 + c1 * 0.05)
    # panouri LED fără text
    by0 = hz + H * 0.01
    im = Image.new("RGB", (W, H), (0, 0, 0))
    d = ImageDraw.Draw(im)
    x = 0
    while x < W:
        bw = W * S.r(0.08, 0.16)
        cc = [c2, c3, mix(c1, c3, 0.5)][int(S.r(0, 3))]
        d.rectangle([x, by0, x + bw - 4, by0 + H * 0.025], fill=tuple(int(v * 230) for v in cc))
        x += bw
    board = np.asarray(im, F32) / 255
    bm = (board.sum(-1) > 0).astype(F32)
    c.paint(bm, board)
    c.add_rgb(im, m * 0.01, 0.4)
    # gazon în perspectivă, cu dungi și marcaje
    py0 = int(by0 + H * 0.025)
    hh = H - py0
    v = np.linspace(0.0001, 1, hh, dtype=F32)[:, None]
    z = 1 / (v + 0.12)
    skew = (0.25 if S.variant == 3 else 0.0)
    u = (c.X - W * 0.5) / (W * (0.6 + 0.8 * v)) + skew * (1 - v)
    stripes = (np.floor(u * 8) % 2 == 0) if S.variant == 3 else (np.floor(z * 1.6) % 2 == 0)
    grass = mix(c1, mix(c1, c3, 0.2), stripes[..., None] * 0.6) * (0.85 + S.tex()[py0:, :, None] * 0.25)
    grass = grass * (0.7 + 0.3 * v[..., None]) * (1.0 if not night else 0.85)
    c.a[py0:] = grass
    im, d = c.layer()
    lw = max(3, int(m * 0.004))
    def P(uu, vv):
        return (W * 0.5 + (uu - skew * (1 - vv)) * W * (0.6 + 0.8 * vv), py0 + vv * hh)
    for uu in (-0.42, 0.42):
        d.line([P(uu, 0.05), P(uu, 1.0)], fill=255, width=lw)
    d.line([P(-0.42, 0.05), P(0.42, 0.05)], fill=255, width=lw)
    vm = 0.45
    d.line([P(-0.42, vm), P(0.42, vm)], fill=255, width=lw)
    ccx, ccy = P(0, vm)
    rw = W * (0.6 + 0.8 * vm) * 0.12
    d.ellipse([ccx - rw, ccy - rw * 0.28, ccx + rw, ccy + rw * 0.28], outline=255, width=lw)
    d.ellipse([ccx - 6, ccy - 3, ccx + 6, ccy + 3], fill=255)
    d.rectangle([P(-0.16, 0.05)[0], P(-0.16, 0.05)[1], P(0.16, 0.12)[0], P(0.16, 0.12)[1]], outline=255, width=lw)
    c.paint(c.tomask(im, 0.8), mix(c3, WHITE, 0.7), 0.85)
    # minge
    bx, by = P(S.r(-0.15, 0.15), 0.7)
    br = m * 0.012
    c.disk(bx + br * 0.4, by + br * 0.6, br, c0 * 0.4, 0.5)
    c.disk(bx, by, br, mix(c3, WHITE, 0.6))
    # reflectoare: fascicule + strălucire + raze
    for x, y in lights:
        im, d = c.layer()
        d.polygon([(x - m * 0.05, y), (x + m * 0.05, y), (W * 0.5 + (x - W * 0.5) * 0.2 + m * 0.3, H), (W * 0.5 + (x - W * 0.5) * 0.2 - m * 0.3, H)], fill=255)
        c.add(c.tomask(im, m * 0.05) * (1 - smooth(y, H, c.Y) * 0.8), mix(c3, WHITE, 0.5), 0.12 if night else 0.04)
        for k in range(5):
            for r_ in range(2):
                lx = x - m * 0.05 + m * 0.1 * (k + 0.5) / 5
                ly = y - m * 0.015 + r_ * m * 0.025
                c.disk(lx, ly, m * 0.008, mix(c3, WHITE, 0.9))
        c.glow(x, y, m * 0.08, mix(c3, WHITE, 0.6), 0.9 if night else 0.4)
        im, d = c.layer()
        d.line([(x - m * 0.4, y), (x + m * 0.4, y)], fill=255, width=3)
        d.line([(x, y - m * 0.25), (x, y + m * 0.25)], fill=255, width=2)
        c.add(c.tomask(im, 2), mix(c3, WHITE, 0.6), 0.6)
    fog_band(S, hz - H * 0.05, H * 0.08, mix(c3, c1, 0.4) * 0.6, 0.15)
    particles(S, 160, (0, 0, W, hz), 1, m * 0.004, c2, 0.8, glow=0.2)  # confetti
    particles(S, 120, (0, 0, W, hz), 1, m * 0.004, c3, 0.8)


def st_castel(S):
    c, L, W, H, m = S.c, S.L, S.W, S.H, S.m
    c0, c1, c2, c3 = S.P
    hz = S.hz
    c.vgrad([(0, L.top), (hz / H, L.bot), (1, L.bot)])
    if S.tod != "zi":
        stars(S, hz, None)
    mx_ = W * (0.7 if not S.flip else 0.3)
    my_ = H * (0.2 if S.portrait else 0.22)
    if S.tod == "noapte":
        c.glow(mx_, my_, m * 0.35, L.sun, 0.25, 1.4)
        c.disk(mx_, my_, m * 0.08, mix(c3, WHITE, 0.6))
        for _ in range(5):
            c.disk(mx_ + S.r(-0.5, 0.5) * m * 0.06, my_ + S.r(-0.5, 0.5) * m * 0.06, m * S.r(0.008, 0.02), mix(c3, c1, 0.3), 0.35)
    else:
        sun(S, mx_, my_ + (H * 0.2 if S.tod == "apus" else 0), m * 0.05)
    clouds(S, H * 0.05, hz * 0.85, mix(L.sun, L.bot, 0.5), 0.6, 0.55, 5, shade=mix(L.top, L.fog, 0.4))
    # munți în depărtare
    y = ridge_y(S, hz, H * 0.14, W * 0.35, ridged=True)
    paint_ridge(S, y, mix(L.land, L.fog, 0.75) * 1.15, 0.12, rim=L.rim * 0.6, slope_k=0.3)
    fog_band(S, hz, H * 0.04, L.fog, 0.5)
    # dealul cu castelul
    cx_ = W * (0.42 if not S.flip else 0.58)
    xs = np.arange(W, dtype=F32)
    u = m * (0.034 if not S.portrait else 0.042)
    hw = max(W * 0.25, u * 9)
    hill = hz + H * 0.12 - H * 0.16 * np.exp(-((xs - cx_) / hw) ** 4) - H * 0.012 * fbm1d(S.rng, W, W * 0.06, 4)
    top_y = float(hill[int(cx_)])
    im, d = c.layer()
    d.polygon([(cx_ - u * 7.5, H), (cx_ - u * 6.6, top_y), (cx_ + u * 6.4, top_y), (cx_ + u * 7.3, H)], fill=255)
    win = []
    def tower(x, w, h, cone):
        d.rectangle([x - w / 2, top_y - h, x + w / 2, top_y + u], fill=255)
        if cone:
            d.polygon([(x - w * 0.65, top_y - h), (x, top_y - h - w * 1.5), (x + w * 0.65, top_y - h)], fill=255)
            d.line([(x, top_y - h - w * 1.5), (x, top_y - h - w * 2.0)], fill=255, width=max(2, int(u * 0.08)))
            d.polygon([(x, top_y - h - w * 2.0), (x + w * 0.5, top_y - h - w * 1.88), (x, top_y - h - w * 1.76)], fill=255)
        else:
            k = 4
            for j in range(k + 1):
                xx = x - w / 2 + j * w / k - w * 0.06
                d.rectangle([xx, top_y - h - w * 0.2, xx + w * 0.13, top_y - h], fill=255)
        for j in range(int(h / (u * 1.6))):
            if S.r() < 0.45:
                win.append((x + S.r(-0.2, 0.2) * w, top_y - h + u * (0.8 + j * 1.6)))
    tower(cx_, u * 2.4, u * 6.5, True)
    tower(cx_ - u * 3.2, u * 1.6, u * 4.2, S.r() < 0.6)
    tower(cx_ + u * 3.4, u * 1.7, u * 4.8, True)
    tower(cx_ - u * 6.2, u * 1.4, u * 2.8, False)
    tower(cx_ + u * 6.0, u * 1.3, u * 3.2, S.r() < 0.5)
    d.rectangle([cx_ - u * 6.2, top_y - u * 2.0, cx_ + u * 6.0, top_y + u], fill=255)
    for j in range(25):
        xx = cx_ - u * 6.2 + j * u * 0.5
        d.rectangle([xx, top_y - u * 2.3, xx + u * 0.25, top_y - u * 2.0], fill=255)
    cm = c.tomask(im, 0.6)
    hm = ridge_mask(S, hill)
    allm = np.maximum(cm, hm)
    tone = mix(L.land * 0.8, L.fog, 0.3) * (0.85 + S.tex()[..., None] * 0.3)
    c.paint(allm, tone)
    side = smooth(cx_ - u * 8, cx_ + u * 8, c.X) if not S.flip else smooth(cx_ + u * 8, cx_ - u * 8, c.X)
    edge = np.clip(cm - np.roll(cm, int(u * 0.15), 1 if not S.flip else 1), 0, 1)
    c.add(edge * side, L.rim, 0.9)
    c.add(cm * side * smooth(top_y - u * 7, top_y, c.Y), L.rim, 0.12)
    c.glow(cx_, top_y - u * 3, u * 9, c2, 0.08, 1.0)
    for (x, yy) in win:
        c.disk(x, yy, u * 0.2, mix(c2, WHITE, 0.4))
        c.glow(x, yy, u * 0.7, c2, 0.6)
    fog_band(S, top_y + H * 0.06, H * 0.04, L.fog, 0.45)
    # potecă șerpuită spre castel
    im, d = c.layer()
    pts = []
    for t in np.linspace(0, 1, 40):
        yy = H * 1.02 - (H * 1.02 - top_y - u) * t
        xx = cx_ + math.sin(t * 7 + 1) * W * 0.12 * (1 - t) + (W * 0.1 if not S.flip else -W * 0.1) * (1 - t)
        pts.append((xx, yy))
    for k in range(len(pts) - 1):
        wd = int(m * 0.08 * (1 - k / len(pts)) + 3)
        d.line([pts[k], pts[k + 1]], fill=255, width=wd)
    c.paint(c.tomask(im, 2) * (c.Y > top_y), mix(L.fog, c3, 0.2) * 0.55 * L.amb, 0.7)
    # prim-plan: deal întunecat cu brazi
    yfg = ridge_y(S, H * 0.97, H * 0.1, W * 0.5, ridged=False)
    im, d = c.layer()
    for k in range(9):
        x = S.r(0, 0.25) * W if k % 2 == 0 else S.r(0.75, 1.0) * W
        pine(d, x, yfg[int(np.clip(x, 0, W - 1))] + 10, m * S.r(0.2, 0.42), m * S.r(0.09, 0.15))
    c.paint(np.maximum(ridge_mask(S, yfg), c.tomask(im, 0.8)), L.land * 0.35)
    birds(S, 6, (W * 0.15, H * 0.1, W * 0.85, hz * 0.7), c0 * 0.5, m * 0.01)


# ---------------------------------------------------------------------------
# Stiluri tematice noi (decembrie 2026): delta, adancuri, insule-plutitoare,
# teren-cartier, serpentine, raliu-desert. Fiecare are o compoziție proprie
# pentru copertă (cover), banner și trei capturi (variantele 1..3), ca
# imaginile unui joc să nu semene între ele. Stilurile vechi nu se schimbă.
# ---------------------------------------------------------------------------
def _light(S, tod, flip=False):
    """Alege momentul zilei și oglindirea pentru compoziția curentă."""
    S.tod = tod
    S.L = lighting(S.P, tod)
    S.flip = flip


def _layout(S):
    if S.kind == "cover":
        return "cover"
    if S.kind == "banner":
        return "banner"
    return "s%d" % S.variant


def _mirror_mask(S, mk, axis):
    """Oglindește o mască față de linia orizontală y = axis (doar sub ea)."""
    H = S.H
    axis = int(axis)
    out = np.zeros_like(mk)
    if axis >= H:
        return out
    ys = np.arange(max(axis, 0), H)
    src = 2 * axis - ys
    ok = (src >= 0) & (src < H)
    out[ys[ok]] = mk[src[ok]]
    return out


def _paint_refl(S, mk, color, axis, k=0.4, ref_color=None):
    """Pictează o formă care stă pe apă, cu reflexia ei estompată dedesubt."""
    c = S.c
    rm = _mirror_mask(S, mk, axis)
    if rm.any():
        im = Image.fromarray((rm * 255).astype(np.uint8)).filter(ImageFilter.GaussianBlur(S.m * 0.003))
        rm = np.asarray(im, F32) / 255.0
        rc = ref_color if ref_color is not None else np.asarray(color, F32) * 0.55
        c.paint(rm, rc, k)
    c.paint(mk, color)


def water_reflect(S, wy, tint, k=0.85, fade=0.6, rip=1.0):
    """Apă liniștită: oglindește tot ce e deasupra liniei wy, cu unduiri și dâre."""
    c, W, H, m = S.c, S.W, S.H, S.m
    wy = int(wy)
    h = H - wy
    if h <= 4:
        return
    src = np.clip(2 * wy - np.arange(wy, H) - 1, 0, H - 1)
    refl = c.a[src].copy()
    v = np.arange(h, dtype=F32) / h
    amp = m * 0.006 * (0.15 + v)
    sh = ((fbm1d(S.rng, h, max(2.0, m * 0.004), 3) - 0.5) * 2 * amp).astype(np.int64)
    idx = np.clip(np.arange(W)[None, :] + sh[:, None], 0, W - 1)
    refl = np.take_along_axis(refl, idx[..., None].repeat(3, 2), 1)
    im = Image.fromarray((np.clip(refl, 0, 1) * 255).astype(np.uint8)).filter(ImageFilter.GaussianBlur(m * 0.002))
    refl = np.asarray(im, F32) / 255.0
    t = (fade * v ** 0.8)[:, None, None]
    water = mix(refl * k, np.asarray(tint, F32), t)
    n = fbm2d(S.rng, W, h, m * 0.025, 3, ax=12)
    hi = smooth(0.6, 0.7, n) * (0.25 + v[:, None]) * rip
    lo = smooth(0.4, 0.3, n) * rip
    water = water * (1 - lo[..., None] * 0.2) + mix(S.L.sun, WHITE, 0.3) * hi[..., None] * 0.12
    c.a[wy:] = water


# --- forme desenate (pe un strat „L”, cu fill=255) ---------------------------
def d_reeds(ds, dp, dc, x, yb, h, rng, n=9, lean=0.0, w=3.0, spread=0.1, cat=0.3, plume=0.55):
    """Un smoc de stuf și papură: tulpini, frunze, spice pufoase (dp) și papură (dc)."""
    for _ in range(n):
        xx = x + rng.uniform(-1, 1) * h * spread
        hh = h * rng.uniform(0.55, 1.0)
        bend = (lean + rng.uniform(-0.12, 0.12)) * hh
        pts = [(xx + bend * t * t, yb - hh * t) for t in np.linspace(0, 1, 9)]
        ds.line(pts, fill=255, width=max(1, int(w)), joint="curve")
        tx, ty = pts[-1]
        r = rng.random()
        if r < plume:  # stuf: spic pufos, aplecat în direcția vântului
            pl = hh * rng.uniform(0.06, 0.1)
            dx = (lean + 0.06) * pl * 2
            dp.polygon([(tx - w * 0.8, ty + pl * 0.15), (tx + dx * 0.5 - pl * 0.22, ty - pl * 0.15),
                        (tx + dx + pl * 0.05, ty + pl * 0.55), (tx + w * 0.8, ty + pl * 0.2)], fill=255)
        elif r < plume + cat:  # papură: „țigara” maro sub vârf
            ch = hh * 0.13
            cx = xx + bend * 0.82
            cy = yb - hh * 0.86
            dc.rounded_rectangle([cx - w * 1.15, cy - ch * 0.5, cx + w * 1.15, cy + ch * 0.5], radius=w * 1.1, fill=255)
        if rng.random() < 0.5:  # frunză lungă, curbată
            sgn = 1 if rng.random() < 0.5 else -1
            lh = hh * rng.uniform(0.4, 0.7)
            lp = [(xx + sgn * lh * 0.35 * t * t + bend * 0.2 * t, yb - lh * t + lh * 0.25 * t ** 3) for t in np.linspace(0, 1, 8)]
            ds.line(lp, fill=255, width=max(1, int(w * 1.3)), joint="curve")


def reed_bed(S, items, stalk, plume, cat, w=3.0, blur=0.6, refl_axis=None, rim=0.0, **kw):
    """Desenează o listă de smocuri (x, yb, h) cu culorile date; opțional cu reflexie."""
    c = S.c
    i1, d1 = c.layer()
    i2, d2 = c.layer()
    i3, d3 = c.layer()
    for it in items:
        x, yb, h = it[:3]
        lean = it[3] if len(it) > 3 else kw.get("lean", 0.0)
        ww = it[4] if len(it) > 4 else w
        d_reeds(d1, d2, d3, x, yb, h, S.rng, n=kw.get("n", 9), lean=lean, w=ww,
                spread=kw.get("spread", 0.1), cat=kw.get("cat", 0.3), plume=kw.get("plume", 0.55))
    m1, m2, m3 = c.tomask(i1, blur), c.tomask(i2, blur * 1.6), c.tomask(i3, blur)
    allm = np.maximum(np.maximum(m1, m2), m3)
    if refl_axis is not None:
        rm = _mirror_mask(S, allm, refl_axis)
        rm = np.asarray(Image.fromarray((rm * 255).astype(np.uint8)).filter(ImageFilter.GaussianBlur(S.m * 0.003)), F32) / 255
        c.paint(rm, np.asarray(stalk, F32) * 0.6, 0.45)
    shade = 0.85 + S.tex()[..., None] * 0.3
    c.paint(m1, np.asarray(stalk, F32)[None, None, :] * shade)
    c.paint(m3, cat)
    c.paint(m2, plume)
    if rim:
        c.add(m2, S.L.sun, rim)
    return allm


def d_willow(d, x, yb, h, rng, lean=0.25):
    """Salcie aplecată peste apă: trunchi înclinat, coroană și ramuri care atârnă."""
    tx, ty = x + lean * h * 0.7, yb - h * 0.72
    tw = h * 0.05
    d.polygon([(x - tw * 1.4, yb), (tx - tw * 0.5, ty), (tx + tw * 0.5, ty), (x + tw * 1.4, yb)], fill=255)
    d.line([(tx, ty), (tx + lean * h * 0.25, ty - h * 0.15)], fill=255, width=int(tw * 0.8))
    cr = h * 0.36
    ccx, ccy = tx + lean * h * 0.12, ty - h * 0.08
    for _ in range(10):
        ox, oy = rng.uniform(-1, 1) * cr * 0.9, rng.uniform(-0.6, 0.35) * cr
        r = cr * rng.uniform(0.35, 0.55)
        d.ellipse([ccx + ox - r, ccy + oy - r * 0.7, ccx + ox + r, ccy + oy + r * 0.7], fill=255)
    for _ in range(26):  # ramuri plângătoare, de lungimi diferite
        u = rng.uniform(-1, 1)
        sx = ccx + u * cr * 1.05
        sy = ccy + (0.1 + 0.35 * (1 - u * u)) * cr
        ln = h * rng.uniform(0.15, 0.55) * (1 - 0.4 * abs(u))
        sw = rng.uniform(-0.03, 0.03) * h + u * h * 0.04
        pts = [(sx + sw * t * t, sy + ln * t) for t in np.linspace(0, 1, 6)]
        d.line(pts, fill=255, width=max(1, int(h * 0.009)), joint="curve")


def d_cottage(dw, dr, x, yb, w):
    """Casă cu acoperiș înalt de stuf; întoarce centrul ferestrei."""
    wh = w * 0.42
    dw.rectangle([x, yb - wh, x + w, yb], fill=255)
    dr.polygon([(x - w * 0.14, yb - wh * 0.92), (x + w * 0.15, yb - wh - w * 0.5), (x + w * 0.85, yb - wh - w * 0.5),
                (x + w * 1.14, yb - wh * 0.92)], fill=255)
    return (x + w * 0.3, yb - wh * 0.5), (x + w * 0.72, yb - wh * 0.5)


def d_lotca(d, x, y, L, rower=True, facing=1, oar=0.0):
    """Lotcă (barcă pescărească îngustă, cu capete ridicate) văzută din lateral, cu vâslaș."""
    pts_top, pts_bot = [], []
    for t in np.linspace(-1, 1, 25):
        tt = t * facing
        lift = 0.05 + 0.075 * abs(t) ** 3 + (0.02 * max(0, tt) ** 3)
        top = y - L * lift
        end = smooth(0.72, 1.0, abs(t))
        bot = y + L * 0.012 * (1 - end) + (top - y) * end
        pts_top.append((x + t * L * 0.5, top))
        pts_bot.append((x + t * L * 0.5, bot))
    d.polygon(pts_top + pts_bot[::-1], fill=255)
    if rower:
        rx = x - facing * L * 0.06
        bw = L * 0.075
        d.rounded_rectangle([rx - bw * 0.5, y - L * 0.21, rx + bw * 0.5, y - L * 0.04], radius=bw * 0.35, fill=255)
        hr = L * 0.034
        d.ellipse([rx - hr, y - L * 0.21 - hr * 2.0, rx + hr, y - L * 0.21 + hr * 0.1], fill=255)
        d.polygon([(rx - hr * 1.9, y - L * 0.235), (rx + hr * 1.9, y - L * 0.235), (rx, y - L * 0.29)], fill=255)  # pălărie
        for k, sgn in enumerate((1, -1)):  # două vâsle, în unghiuri diferite
            ox = facing * L * (0.32 + oar * 0.1) * (1 if k == 0 else 0.75)
            sx, sy = rx + facing * bw * 0.2, y - L * 0.15
            ex, ey = rx - ox * sgn * 0.0 + ox * (1 if k == 0 else -1), y + L * 0.03
            d.line([(sx, sy), (ex, ey)], fill=255, width=max(2, int(L * 0.011)))
            d.ellipse([ex - L * 0.035, ey - L * 0.012, ex + L * 0.035, ey + L * 0.012], fill=255)


def d_pelican(d_body, d_tip, d_bill, x, y, s, flap=0.0, facing=1):
    """Pelican în zbor: corp alb, aripi mari în V cu vârfuri negre, cioc lung cu pungă."""
    f = facing
    d_body.ellipse([x - s * 0.42, y - s * 0.11, x + s * 0.32, y + s * 0.11], fill=255)
    d_body.line([(x + f * s * 0.25, y - s * 0.02), (x + f * s * 0.38, y - s * 0.12)], fill=255, width=int(s * 0.1))
    d_body.ellipse([x + f * s * 0.36 - s * 0.075, y - s * 0.2, x + f * s * 0.36 + s * 0.075, y - s * 0.06], fill=255)
    d_body.polygon([(x - f * s * 0.38, y - s * 0.05), (x - f * s * 0.62, y - s * 0.02), (x - f * s * 0.38, y + s * 0.07)], fill=255)
    bx, by = x + f * s * 0.42, y - s * 0.15
    d_bill.polygon([(bx, by - s * 0.025), (bx + f * s * 0.62, by + s * 0.07), (bx + f * s * 0.6, by + s * 0.1),
                    (bx + f * s * 0.25, by + s * 0.17), (bx, by + s * 0.06)], fill=255)
    up = 0.75 - flap * 0.9
    for k, (root, span, ang) in enumerate([(-0.05, 1.0, 1.0), (0.08, 1.2, 1.0)]):
        rx_ = x + f * s * root
        tipx = rx_ - f * s * (0.55 if k == 0 else 0.1) * span
        tipy = y - s * up * span
        mid = ((rx_ + tipx) / 2 - f * s * 0.08, (y + tipy) / 2 - s * 0.06)
        poly = [(rx_ - f * s * 0.16, y - s * 0.02), mid, (tipx, tipy), (tipx + f * s * 0.2, tipy + s * 0.08),
                (rx_ + f * s * 0.18, y - s * 0.02)]
        d_body.polygon(poly, fill=255)
        # vârfurile negre ale aripii (penele „degete”)
        for j in range(4):
            u = 0.72 + 0.07 * j
            px = rx_ + (tipx - rx_) * u + f * s * 0.05 * j
            py = y + (tipy - y) * u + s * 0.04
            d_tip.polygon([(px - f * s * 0.04, py), (tipx + f * s * (0.02 + 0.04 * j) - f * s * 0.05, tipy - s * 0.02 + s * 0.035 * j),
                           (px + f * s * 0.07, py + s * 0.03)], fill=255)


def d_egret(d_body, d_bill, x, yb, s, facing=1, head_down=False):
    """Egretă / stârc alb în picioare: picioare lungi, gât în S, cioc ca un pumnal."""
    f = facing
    lw = max(2, int(s * 0.025))
    d_body.line([(x - f * s * 0.03, yb), (x - f * s * 0.02, yb - s * 0.46)], fill=255, width=lw)
    d_body.line([(x + f * s * 0.05, yb), (x + f * s * 0.03, yb - s * 0.46)], fill=255, width=lw)
    body = [(x - f * s * 0.34, yb - s * 0.42), (x - f * s * 0.15, yb - s * 0.62), (x + f * s * 0.12, yb - s * 0.66),
            (x + f * s * 0.2, yb - s * 0.56), (x + f * s * 0.05, yb - s * 0.43), (x - f * s * 0.2, yb - s * 0.4)]
    d_body.polygon(body, fill=255)
    if head_down:
        neck = [(x + f * s * 0.14, yb - s * 0.6), (x + f * s * 0.3, yb - s * 0.62), (x + f * s * 0.38, yb - s * 0.5)]
        hx, hy = x + f * s * 0.4, yb - s * 0.46
    else:
        neck = [(x + f * s * 0.13, yb - s * 0.6), (x + f * s * 0.22, yb - s * 0.72), (x + f * s * 0.12, yb - s * 0.83),
                (x + f * s * 0.17, yb - s * 0.96)]
        hx, hy = x + f * s * 0.19, yb - s * 0.97
    d_body.line(neck, fill=255, width=int(s * 0.06), joint="curve")
    d_body.ellipse([hx - s * 0.05, hy - s * 0.04, hx + s * 0.06, hy + s * 0.035], fill=255)
    tip = (hx + f * s * 0.26, hy + s * (0.1 if head_down else 0.02))
    d_bill.polygon([(hx + f * s * 0.04, hy - s * 0.018), tip, (hx + f * s * 0.04, hy + s * 0.02)], fill=255)


def d_lily(dp, df, x, y, r, rng, flower=False, sy=0.32):
    a0 = rng.uniform(0, 360)
    dp.pieslice([x - r, y - r * sy, x + r, y + r * sy], a0 + 14, a0 - 14 + 360, fill=255)
    if flower:
        fr = r * 0.42
        for k in range(7):
            a = k / 7 * 2 * math.pi + rng.uniform(-0.1, 0.1)
            px, py = x + math.cos(a) * fr, y - fr * 0.35 + math.sin(a) * fr * 0.45
            df.polygon([(x - fr * 0.12, y - fr * 0.3), (px, py - fr * 0.25), (x + fr * 0.12, y - fr * 0.3)], fill=255)
        df.ellipse([x - fr * 0.35, y - fr * 0.9, x + fr * 0.35, y - fr * 0.2], fill=255)


def lily_field(S, items, pad_col, flower_col, center_col):
    c = S.c
    ip, dp = c.layer()
    iF, dF = c.layer()
    centers = []
    for (x, y, r, fl) in items:
        d_lily(dp, dF, x, y, r, S.rng, fl)
        if fl:
            centers.append((x, y - r * 0.2, r))
    pm = c.tomask(ip, 0.6)
    c.paint(pm, np.asarray(pad_col, F32)[None, None, :] * (0.8 + S.tex()[..., None] * 0.35))
    rim = np.clip(pm - np.roll(pm, int(S.m * 0.003), 0), 0, 1)
    c.add(rim, mix(pad_col, WHITE, 0.4), 0.35)
    fm = c.tomask(iF, 0.5)
    c.paint(fm, flower_col)
    for (x, y, r) in centers:
        c.disk(x, y - r * 0.05, r * 0.08, center_col)
        c.glow(x, y - r * 0.1, r * 0.4, flower_col, 0.25)


def st_delta(S):
    c, W, H, m = S.c, S.W, S.H, S.m
    c0, c1, c2, c3 = S.P
    lay = _layout(S)
    tod = {"cover": "apus", "banner": "apus", "s1": "zi", "s2": "apus", "s3": "noapte"}[lay]
    _light(S, tod)
    L = S.L
    rng = S.rng
    wy = H * {"cover": 0.43, "banner": 0.52, "s1": 0.4, "s2": 0.5, "s3": 0.55}[lay]
    c.vgrad([(0, L.top), (wy / H, mix(L.bot, L.sun, 0.3)), (1, L.bot)])
    if tod == "noapte":
        stars(S, wy * 0.9)
    sx = W * {"cover": 0.6, "banner": 0.62, "s1": 0.78, "s2": 0.5, "s3": 0.22}[lay]
    sy = wy - H * {"apus": 0.07, "zi": 0.26, "noapte": 0.3}[tod]
    if tod == "noapte":
        c.glow(sx, sy, m * 0.3, L.sun, 0.22, 1.4)
        c.disk(sx, sy, m * 0.035, mix(c3, WHITE, 0.75))
    else:
        sun(S, sx, sy, m * 0.035, k=0.75)
    clouds(S, H * 0.03, wy * 0.85, mix(L.sun, L.bot, 0.4), 0.5, 0.56, 6, shade=mix(L.top, L.fog, 0.5))
    if tod != "noapte":
        god_rays(S, sx, sy, L.sun, 0.1)
    far = mix(mix(c0, c1, 0.5) * L.amb, L.fog, 0.55)
    # malul îndepărtat: o fâșie joasă de stuf, cu sălcii
    yb = ridge_y(S, wy + 2, H * 0.014, W * 0.06, ridged=False)
    im, d = c.layer()
    for _ in range(int(W / (m * 0.09))):
        x = S.r(0, W)
        d_willow(d, x, wy + 2, m * S.r(0.04, 0.08), rng, S.r(-0.3, 0.3))
    if lay in ("banner", "s3"):  # satul de pescari pe mal
        iw, dw = c.layer()
        ir, dr = c.layer()
        wins = []
        if lay == "banner":
            houses = [(W * (0.7 + 0.055 * k), m * S.r(0.05, 0.065)) for k in range(5)]
            shore_y = wy + H * 0.004
        else:
            houses = [(W * (0.5 + 0.12 * k) + S.r(-0.02, 0.02) * W, m * S.r(0.12, 0.15)) for k in range(4)]
            shore_y = wy + H * 0.005
        for hx, hw in houses:
            wins += d_cottage(dw, dr, hx, shore_y, hw)
            d_willow(d, hx - hw * 0.25, shore_y, hw * 1.6, rng, S.r(-0.3, 0.1))
        if lay == "s3":  # malul: o fâșie de pământ sub case
            d.polygon([(W * 0.42, wy + 4), (W * 0.47, wy - H * 0.01), (W * 1.02, wy - H * 0.02), (W * 1.02, wy + 4)], fill=255)
    mk = np.maximum(c.tomask(im, 0.8), ridge_mask(S, yb - H * 0.012 * fbm1d(rng, W, W * 0.01, 3)))
    mk = mk * (c.Y < wy + 3)
    c.paint(mk, far if lay != "s3" else mix(far, L.land * 0.6, 0.5))
    if lay in ("banner", "s3"):
        wall = mix(mix(c3, WHITE, 0.55), L.fog, 0.35 if lay == "banner" else 0.15) * L.amb
        roof = mix(mix(c2, c3, 0.35) * 0.75, L.fog, 0.3 if lay == "banner" else 0.1) * L.amb
        c.paint(c.tomask(iw, 0.6), wall)
        c.paint(c.tomask(ir, 0.6), roof)
        rr = c.tomask(ir, 0.6)
        c.add(np.clip(rr - np.roll(rr, int(m * 0.004), 0), 0, 1), L.rim, 0.4)
        for (wx, wy_) in wins:
            ws = m * (0.006 if lay == "banner" else 0.013)
            c.disk(wx, wy_, ws, mix(c3, WHITE, 0.3) if tod == "noapte" else mix(c0, c1, 0.3))
            if tod == "noapte":
                c.glow(wx, wy_, ws * 2.2, c3, 0.3)
    fog_band(S, wy, H * 0.022, L.fog, 0.5)
    water_reflect(S, wy, mix(c0, c1, 0.35) * L.amb, k=0.85, fade=0.55)
    # razele soarelui pe apă
    gl = np.exp(-((c.X - sx) / (m * (0.03 + 0.25 * np.clip((c.Y - wy) / H, 0, 1)))) ** 2) * (c.Y > wy)
    c.add(gl * smooth(0.5, 0.7, S.tex()), mix(L.sun, WHITE, 0.3), 0.35 if tod != "noapte" else 0.2)
    fog_band(S, wy + H * 0.03, H * 0.03, L.fog, 0.3)

    stalk_far = mix(mix(c1, c2, 0.4) * L.amb, L.fog, 0.35)
    stalk = mix(c1, c2, 0.45) * L.amb * 0.85
    plume = mix(c2, c3, 0.5) * (0.9 if tod != "noapte" else 0.55)
    catc = mix(c0, np.array([0.45, 0.28, 0.15], F32), 0.7) * L.amb
    pad = mix(c1, c2, 0.3) * L.amb * 0.85
    flower = mix(WHITE, np.array([1.0, 0.75, 0.85], F32), 0.3) * (0.95 if tod != "noapte" else 0.7)

    def island(x0, x1, y, h, dens=1.0, refl=True):
        items = [(S.r(x0, x1), y + S.r(-0.004, 0.004) * H, h * S.r(0.6, 1.1), S.r(-0.15, 0.25),
                  max(2.0, h * 0.012)) for _ in range(int((x1 - x0) / (h * 0.12) * dens) + 2)]
        return items

    pel_col = mix(WHITE, c3, 0.12) * (1.0 if tod != "noapte" else 0.6)
    bill_col = mix(c3, np.array([1.0, 0.55, 0.2], F32), 0.5)

    def pelicans(lst):
        ib, db = c.layer()
        it, dt = c.layer()
        il, dl = c.layer()
        for (x, y, s, fl, f) in lst:
            d_pelican(db, dt, dl, x, y, s, fl, f)
        bm = c.tomask(ib, 0.7)
        yy = np.zeros((H, 1), F32)
        for (x, y, s, fl, f) in lst:  # umbrire: aripile mai luminoase sus, corpul mai umbrit jos
            yy += (np.abs(c.Y - y) < s) * smooth(y + s * 0.12, y - s * 0.7, c.Y)
        c.paint(bm, pel_col * (0.72 + 0.28 * np.clip(yy, 0, 1))[..., None])
        c.add(np.clip(bm - np.roll(bm, -int(m * 0.004), 0), 0, 1), L.rim, 0.25)
        c.paint(c.tomask(it, 0.6), c0 * 0.6)
        c.paint(c.tomask(il, 0.6), bill_col)

    def boat(x, y, Lb, facing=1, oar=0.0):
        im, d = c.layer()
        d_lotca(d, x, y, Lb, True, facing, oar)
        bm = c.tomask(im, 0.7)
        hull = mix(c0, np.array([0.35, 0.22, 0.12], F32), 0.5) * (0.7 + L.amb * 0.3)
        _paint_refl(S, bm, hull, y + Lb * 0.012, 0.5)
        c.add(np.clip(bm - np.roll(bm, int(m * 0.004), 0), 0, 1), L.rim, 0.5)
        im2, d2 = c.layer()  # trena din apă
        for k in range(4):
            yy = y + Lb * (0.03 + 0.02 * k)
            d2.line([(x - facing * Lb * (0.55 + 0.25 * k), yy + Lb * 0.01 * k), (x + facing * Lb * 0.1, y + Lb * 0.02)],
                    fill=int(200 - 40 * k), width=max(2, int(Lb * 0.006)))
        c.add(c.tomask(im2, 1.5), mix(L.sun, WHITE, 0.4), 0.25)

    if lay == "cover":
        # canal îngust între doi pereți de stuf; lotca în mijloc, un pelican își ia zborul
        cx_ = W * 0.5
        bands = 6
        for b in range(bands):
            t0, t1 = b / bands, (b + 1) / bands
            items = []
            for _ in range(36):
                t = S.r(t0, t1)
                side = -1 if S.r() < 0.5 else 1
                x = cx_ + side * (W * 0.09 + t * W * 0.55) + S.r(-0.04, 0.04) * W
                ybb = wy + t ** 1.4 * H * 0.5 + H * 0.004
                h = H * (0.03 + 0.42 * t ** 1.3)
                items.append((x, ybb, h, side * -0.12 + S.r(-0.1, 0.1), max(2.0, 1.5 + t * m * 0.006)))
            colr = mix(stalk_far, stalk * (0.55 + 0.4 * (1 - t1)), t1)
            reed_bed(S, items, colr, mix(plume, L.fog, (1 - t1) * 0.4), catc, refl_axis=None,
                     rim=0.25 * (1 - t1), n=7)
        lily_field(S, [(S.r(0.3, 0.7) * W, H * S.r(0.6, 0.66), m * S.r(0.04, 0.07), S.r() < 0.4) for _ in range(8)],
                   pad, flower, c3)
        boat(W * 0.5, H * 0.565, m * 0.44, facing=1, oar=0.5)
        pelicans([(W * 0.4, H * 0.19, m * 0.28, 0.25, 1)])
        birds(S, 5, (W * 0.6, H * 0.1, W * 0.9, H * 0.3), mix(c0, L.top, 0.3), m * 0.012)
    elif lay == "banner":
        # deltă largă: canale, ostroave de stuf, satul pe mal, stoluri de pelicani
        for (x0, x1, y, h) in [(0.08, 0.38, 0.565, 0.06), (0.48, 0.66, 0.6, 0.07), (0.78, 1.02, 0.66, 0.1)]:
            reed_bed(S, island(W * x0, W * x1, H * y, H * h), mix(stalk_far, stalk, 0.5), plume, catc,
                     refl_axis=H * y + 2, rim=0.2, n=7)
        reed_bed(S, island(-W * 0.05, W * 0.2, H * 0.98, H * 0.42, 1.4), stalk * 0.7, plume * 0.85, catc,
                 rim=0.15, n=8)
        reed_bed(S, island(W * 0.86, W * 1.05, H * 1.0, H * 0.38, 1.4), stalk * 0.7, plume * 0.85, catc,
                 rim=0.15, n=8)
        lily_field(S, [(S.r(0.45, 0.85) * W, H * S.r(0.84, 0.97), m * S.r(0.04, 0.08), S.r() < 0.35) for _ in range(14)],
                   pad, flower, c3)
        boat(W * 0.36, H * 0.79, m * 0.36, facing=1, oar=0.3)
        pelicans([(W * (0.2 + 0.07 * k) + S.r(-0.01, 0.01) * W, H * (0.16 + 0.03 * (k % 3)), m * S.r(0.07, 0.09),
                   S.r(0, 0.7), 1) for k in range(6)])
    elif lay == "s1":
        # fotografie: două egrete în apa mică, printre nuferi; stuf apropiat pe margini
        reed_bed(S, island(W * 0.0, W * 0.3, H * 0.42, H * 0.06), stalk_far, plume, catc, refl_axis=H * 0.42, n=6)
        lily_field(S, [(S.r(0.05, 0.95) * W, H * S.r(0.5, 0.98), m * S.r(0.04, 0.1) * (0.6 + 0.6 * 1), S.r() < 0.3)
                       for _ in range(26)], pad, flower, c3)
        ib, db = c.layer()
        il, dl = c.layer()
        d_egret(db, dl, W * 0.44, H * 0.72, m * 0.42, 1)
        d_egret(db, dl, W * 0.62, H * 0.66, m * 0.33, -1, head_down=True)
        bm = c.tomask(ib, 0.7)
        _paint_refl(S, bm, mix(WHITE, c3, 0.1) * 0.95, H * 0.69, 0.35, mix(WHITE, c1, 0.5) * 0.7)
        c.add(np.clip(bm - np.roll(bm, int(m * 0.004), 1), 0, 1), L.rim, 0.25)
        c.paint(c.tomask(il, 0.6), bill_col)
        for side in (-1, 1):
            x0 = W * (0.0 if side < 0 else 0.86)
            reed_bed(S, island(x0, x0 + W * 0.14, H * 1.02, H * 0.85, 1.6), stalk * 0.6, plume * 0.8, catc,
                     rim=0.2, n=8)
    elif lay == "s2":
        # lotca văzută din spate traversează un lac larg; ostroave și o pontonă în depărtare
        for (x0, x1, y, h) in [(0.0, 0.3, 0.515, 0.05), (0.7, 1.0, 0.52, 0.06)]:
            reed_bed(S, island(W * x0, W * x1, H * y, H * h), stalk_far, plume, catc, refl_axis=H * y + 2, n=6)
        im, d = c.layer()  # ponton de lemn pe piloni
        px0, py = W * 0.74, H * 0.53
        d.rectangle([px0, py - H * 0.012, px0 + W * 0.16, py - H * 0.004], fill=255)
        for k in range(7):
            xx = px0 + W * 0.16 * k / 6
            d.rectangle([xx - 3, py - H * 0.02, xx + 3, py + H * 0.006], fill=255)
        _paint_refl(S, c.tomask(im, 0.6), mix(far, c0, 0.3), py, 0.4)
        # lotca din spate: corp alungit în perspectivă, vâslele întinse în lături
        bx, by = W * 0.5, H * 0.74
        bw = m * 0.13
        im, d = c.layer()
        d.polygon([(bx - bw, by - bw * 0.15), (bx - bw * 0.7, by + bw * 0.3), (bx + bw * 0.7, by + bw * 0.3),
                   (bx + bw, by - bw * 0.15), (bx + bw * 0.25, by - bw * 1.9), (bx, by - bw * 2.1), (bx - bw * 0.25, by - bw * 1.9)], fill=255)
        hull = c.tomask(im, 0.7)
        _paint_refl(S, hull, mix(c0, np.array([0.35, 0.22, 0.12], F32), 0.5), by + bw * 0.3, 0.5)
        im, d = c.layer()  # interiorul bărcii
        d.polygon([(bx - bw * 0.82, by - bw * 0.15), (bx + bw * 0.82, by - bw * 0.15), (bx + bw * 0.18, by - bw * 1.75),
                   (bx - bw * 0.18, by - bw * 1.75)], fill=255)
        c.paint(c.tomask(im, 0.7), mix(c0, np.array([0.5, 0.33, 0.18], F32), 0.6) * 0.8)
        im, d = c.layer()  # vâslașul și vâslele
        d.rounded_rectangle([bx - bw * 0.32, by - bw * 1.25, bx + bw * 0.32, by - bw * 0.35], radius=bw * 0.15, fill=255)
        d.ellipse([bx - bw * 0.17, by - bw * 1.58, bx + bw * 0.17, by - bw * 1.22], fill=255)
        d.polygon([(bx - bw * 0.36, by - bw * 1.42), (bx + bw * 0.36, by - bw * 1.42), (bx, by - bw * 1.75)], fill=255)
        for sgn in (-1, 1):
            d.line([(bx + sgn * bw * 0.3, by - bw * 0.95), (bx + sgn * bw * 2.6, by - bw * 0.05)], fill=255, width=int(bw * 0.07))
            ex, ey = bx + sgn * bw * 2.6, by - bw * 0.05
            d.ellipse([ex - bw * 0.3, ey - bw * 0.06, ex + bw * 0.3, ey + bw * 0.08], fill=255)
        rm = c.tomask(im, 0.7)
        _paint_refl(S, rm, c0 * 0.9 + c1 * 0.1, by + bw * 0.1, 0.35)
        c.add(np.clip(rm - np.roll(rm, int(m * 0.004), 0), 0, 1), L.rim, 0.6)
        im, d = c.layer()  # siajul în V
        for k in range(5):
            o = bw * (0.9 + k * 0.9)
            d.line([(bx - bw * 0.7, by + bw * 0.3), (bx - o * 1.4, by + o * 0.55)], fill=int(220 - 35 * k), width=max(2, int(m * 0.003)))
            d.line([(bx + bw * 0.7, by + bw * 0.3), (bx + o * 1.4, by + o * 0.55)], fill=int(220 - 35 * k), width=max(2, int(m * 0.003)))
        c.add(c.tomask(im, 2), mix(L.sun, WHITE, 0.5), 0.3)
        pelicans([(W * 0.3, H * 0.22, m * 0.12, 0.6, 1), (W * 0.38, H * 0.18, m * 0.1, 0.1, 1)])
        lily_field(S, [(S.r(0.0, 1.0) * W, H * S.r(0.86, 0.99), m * S.r(0.05, 0.09), S.r() < 0.3) for _ in range(9)],
                   pad, flower, c3)
    else:  # s3
        # satul de pescari la ora albastră: case cu stuf, ponton, lotci legate
        im, d = c.layer()
        px0, py = W * 0.46, H * 0.6
        d.rectangle([px0, py - H * 0.012, px0 + W * 0.3, py], fill=255)
        for k in range(9):
            xx = px0 + W * 0.3 * k / 8
            d.rectangle([xx - 4, py - H * 0.01, xx + 4, py + H * 0.03], fill=255)
        for k in range(3):  # pari cu plase întinse la uscat
            xx = W * (0.5 + 0.1 * k)
            d.rectangle([xx - 3, py - H * 0.12, xx + 3, py - H * 0.012], fill=255)
        _paint_refl(S, c.tomask(im, 0.6), mix(c0, np.array([0.3, 0.2, 0.12], F32), 0.4) * 0.9, py + H * 0.03, 0.4)
        im, d = c.layer()
        for k in range(2):
            x0, x1 = W * (0.5 + 0.1 * k), W * (0.6 + 0.1 * k)
            for j in range(9):
                y0 = py - H * 0.11 + j * H * 0.011
                d.line([(x0, y0), (x1, y0 + H * 0.01)], fill=200, width=2)
            for j in range(10):
                xx = x0 + (x1 - x0) * j / 9
                d.line([(xx, py - H * 0.11), (xx, py - H * 0.015)], fill=200, width=2)
        c.add(c.tomask(im, 0.6), mix(L.rim, WHITE, 0.2), 0.3)
        boat(W * 0.5, H * 0.66, m * 0.3, facing=-1, oar=0.0)
        im, d = c.layer()
        d_lotca(d, W * 0.73, H * 0.7, m * 0.34, False, 1)
        bm = c.tomask(im, 0.7)
        _paint_refl(S, bm, mix(c0, np.array([0.35, 0.22, 0.12], F32), 0.5) * 0.8, H * 0.7, 0.4)
        c.add(np.clip(bm - np.roll(bm, int(m * 0.004), 0), 0, 1), L.rim, 0.5)
        reed_bed(S, island(-W * 0.05, W * 0.38, H * 1.0, H * 0.5, 1.2), stalk * 0.6, plume * 0.7, catc, n=8, rim=0.2)
        particles(S, 40, (W * 0.3, H * 0.4, W, H * 0.7), m * 0.002, m * 0.004, c3, 0.8, glow=0.6)  # licurici
    particles(S, 90, (0, 0, W, H), 1, m * 0.003, mix(L.sun, WHITE, 0.5), 0.5, blur=1.5)
    c.vignette(0.25)


# --- adâncurile oceanului --------------------------------------------------
def _beam(S, x, y, ang, length, half, blur=None):
    """Con de lumină (far) care pornește din (x, y) în direcția ang; întoarce masca estompată."""
    c = S.c
    im, d = c.layer()
    a1, a2 = ang - half, ang + half
    pts = [(x, y)]
    for k in range(9):
        a = a1 + (a2 - a1) * k / 8
        pts.append((x + math.cos(a) * length, y + math.sin(a) * length))
    d.polygon(pts, fill=255)
    mk = c.tomask(im, float(blur or length * 0.06))
    dist = np.sqrt((c.X - x) ** 2 + (c.Y - y) ** 2) / length
    return mk * np.exp(-dist * 1.5)


def _rock_wall(S, side, xb, amp, cell, color, rim, rimk=0.6, y0=0.0):
    """Perete de stâncă zimțat pe o margine (side=-1 stânga, 1 dreapta)."""
    c, W, H = S.c, S.W, S.H
    n = fbm1d(S.rng, H, cell, 6, ridged=True)
    n = (n - n.min()) / (n.max() - n.min() + 1e-6)
    xs = (xb + amp * (n - 0.5) * 2)[:, None]
    if side < 0:
        mk = np.clip(xs - c.X + 0.5, 0, 1)
        edge = np.clip(1 - (xs - c.X) / (S.m * 0.012), 0, 1) * mk
    else:
        mk = np.clip(c.X - (W - xs) + 0.5, 0, 1)
        edge = np.clip(1 - (c.X - (W - xs)) / (S.m * 0.012), 0, 1) * mk
    mk = mk * (c.Y >= y0)
    strata = 0.9 + 0.1 * np.sin(c.Y * 0.05 + S.tex() * 6)
    colimg = np.asarray(color, F32)[None, None, :] * (strata * (0.8 + S.tex() * 0.4))[..., None]
    c.paint(mk, colimg)
    c.add(edge * (c.Y >= y0), rim, rimk)
    return mk


def d_sub(d, dg, x, y, s, f=1):
    """Submersibil mic, rotund (vedere laterală): corp, turelă, hublou (dg), patine, elice."""
    d.ellipse([x - s, y - s * 0.55, x + s, y + s * 0.55], fill=255)
    d.rounded_rectangle([x - s * 0.35, y - s * 0.82, x + s * 0.2, y - s * 0.35], radius=s * 0.1, fill=255)
    d.rectangle([x - s * 0.05, y - s * 1.0, x - s * 0.0, y - s * 0.8], fill=255)
    for k in (-0.5, 0.35):  # patine
        d.line([(x + s * k, y + s * 0.45), (x + s * k, y + s * 0.68)], fill=255, width=max(2, int(s * 0.06)))
    d.rounded_rectangle([x - s * 0.8, y + s * 0.64, x + s * 0.75, y + s * 0.74], radius=s * 0.05, fill=255)
    bx = x - f * s * 1.02
    d.rectangle([min(bx, bx + f * s * 0.2), y - s * 0.08, max(bx, bx + f * s * 0.2), y + s * 0.08], fill=255)
    d.ellipse([bx - f * s * 0.08 - s * 0.06, y - s * 0.32, bx - f * s * 0.08 + s * 0.06, y + s * 0.32], fill=255)
    d.line([(x + f * s * 0.7, y + s * 0.35), (x + f * s * 1.05, y + s * 0.55), (x + f * s * 1.2, y + s * 0.45)],
           fill=255, width=max(2, int(s * 0.06)))  # braț
    vx, vy, vr = x + f * s * 0.5, y - s * 0.05, s * 0.32
    dg.ellipse([vx - vr, vy - vr, vx + vr, vy + vr], fill=255)
    return (x + f * s * 0.93, y + s * 0.18), (x + f * s * 0.2, y - s * 0.78), (vx, vy, vr)


def sub_paint(S, x, y, s, f=1, tilt=0.0, lights=True, beam_len=None, beam_k=1.0):
    c, m = S.c, S.m
    c0, c1, c2, c3 = S.P
    im, d = c.layer()
    ig, dg = c.layer()
    l1, l2, (vx, vy, vr) = d_sub(d, dg, x, y, s, f)
    if tilt:
        im = im.rotate(-math.degrees(tilt), center=(x, y), resample=Image.BICUBIC)
        ig = ig.rotate(-math.degrees(tilt), center=(x, y), resample=Image.BICUBIC)

        def rot(px, py):
            dx, dy = px - x, py - y
            return x + dx * math.cos(tilt) - dy * math.sin(tilt), y + dx * math.sin(tilt) + dy * math.cos(tilt)
        l1, l2 = rot(*l1), rot(*l2)
        vx, vy = rot(vx, vy)
    body = c.tomask(im, 0.8)
    hull = mix(np.array([0.95, 0.8, 0.35], F32), c3, 0.35)
    lit = smooth(y + s * 0.6, y - s * 0.8, c.Y)
    c.paint(body, hull[None, None, :] * (0.25 + 0.55 * lit)[..., None])
    c.add(np.clip(body - np.roll(body, int(m * 0.005), 0), 0, 1), mix(c2, WHITE, 0.3), 0.6)
    glass = c.tomask(ig, 0.8)
    c.paint(glass, mix(c2, c3, 0.5) * (0.7 if lights else 0.25))
    c.glow(vx - vr * 0.3, vy - vr * 0.3, vr * 0.25, WHITE, 0.5 if lights else 0.15)
    if lights:
        ang = (0.0 if f > 0 else math.pi) + tilt
        bl = beam_len or m * 0.9
        bcol = mix(c3, WHITE, 0.65)
        for (lx, ly), k in ((l1, 1.0), (l2, 0.55)):
            bm = _beam(S, lx, ly, ang + (0.08 if k == 1.0 else -0.05) * f, bl, 0.26)
            c.add(bm, bcol, 0.9 * k * beam_k)
            c.glow(lx, ly, m * 0.02, mix(c3, WHITE, 0.8), 1.2)
        return ang, l1
    return None, l1


def d_jelly(d, dt, x, y, r, rng):
    d.pieslice([x - r, y - r * 0.8, x + r, y + r * 0.8], 180, 360, fill=255)
    for k in range(7):
        tx = x - r * 0.8 + r * 1.6 * k / 6
        ph = rng.uniform(0, 6)
        ln = r * rng.uniform(1.5, 3.0)
        pts = [(tx + math.sin(ph + t * 5) * r * 0.15, y + ln * t) for t in np.linspace(0, 1, 10)]
        dt.line(pts, fill=255, width=max(1, int(r * 0.06)), joint="curve")


def jellies(S, lst, col):
    c = S.c
    im, d = c.layer()
    it, dt = c.layer()
    for (x, y, r) in lst:
        d_jelly(d, dt, x, y, r, S.rng)
    jm = c.tomask(im, 1.0)
    c.add(jm, col, 0.55)
    c.add(c.tomask(it, 1.0), col, 0.4)
    c.add(c.tomask(im, S.m * 0.02), col, 0.5)
    for (x, y, r) in lst:
        c.glow(x, y - r * 0.2, r * 1.4, col, 0.2)


def leviathan(S, x, y, L, col, f=1, eye=True, spots=True, alpha=0.8):
    """Creatură uriașă abia ghicită în întuneric: corp alungit, coadă, ochi luminos."""
    c, m = S.c, S.m
    c0, c1, c2, c3 = S.P
    im, d = c.layer()
    pts_t, pts_b = [], []
    for t in np.linspace(0, 1, 40):
        xx = x + f * (0.5 - t) * L
        th = L * 0.11 * math.sin(math.pi * min(1, t * 1.15) ** 0.7) * (1 - t) ** 0.4 + L * 0.004
        yy = y + math.sin(t * 3.0) * L * 0.03
        pts_t.append((xx, yy - th))
        pts_b.append((xx, yy + th * 0.8))
    d.polygon(pts_t + pts_b[::-1], fill=255)
    tx, ty = pts_t[-1]
    d.polygon([(tx, ty), (tx - f * L * 0.08, ty - L * 0.08), (tx - f * L * 0.05, ty + L * 0.01), (tx - f * L * 0.08, ty + L * 0.09)], fill=255)
    for k in range(3):  # înotătoare
        bx = x + f * (0.3 - 0.2 * k) * L
        d.polygon([(bx, y + L * 0.05), (bx - f * L * 0.12, y + L * 0.17), (bx - f * L * 0.08, y + L * 0.06)], fill=255)
    mk = c.tomask(im, m * 0.006)
    c.paint(mk, col, alpha)
    rim = np.clip(mk - np.roll(mk, int(m * 0.01), 0), 0, 1)
    c.add(rim, c2, 0.25)
    if spots:
        for k in range(16):
            t = 0.12 + 0.05 * k
            xx = x + f * (0.5 - t) * L
            yy = y + math.sin(t * 3.0) * L * 0.03 - L * 0.03 * (1 - t)
            c.glow(xx, yy, m * 0.006, c3, 0.9)
            c.disk(xx, yy, m * 0.003, mix(c3, WHITE, 0.5))
    if eye:
        ex, ey = x + f * 0.4 * L, y - L * 0.02
        c.glow(ex, ey, L * 0.06, c3, 0.7)
        im, d = c.layer()  # ochi în formă de migdală, cu pupilă verticală
        er = L * 0.03
        d.polygon([(ex - er * 1.6, ey), (ex - er * 0.6, ey - er * 0.75), (ex + er * 0.6, ey - er * 0.75), (ex + er * 1.6, ey),
                   (ex + er * 0.6, ey + er * 0.75), (ex - er * 0.6, ey + er * 0.75)], fill=255)
        c.paint(c.tomask(im, 1.0), mix(c3, WHITE, 0.35))
        im, d = c.layer()
        d.ellipse([ex - er * 0.2, ey - er * 0.65, ex + er * 0.2, ey + er * 0.65], fill=255)
        c.paint(c.tomask(im, 1.0), c0)


def st_adancuri(S):
    c, W, H, m = S.c, S.W, S.H, S.m
    c0, c1, c2, c3 = S.P
    lay = _layout(S)
    _light(S, "noapte")
    rng = S.rng
    deep = {"cover": 0.55, "banner": 0.5, "s1": 0.75, "s2": 0.95, "s3": 0.25}[lay]
    top = mix(mix(c1, c2, 0.55), c1 * 0.5, deep)
    c.vgrad([(0, top), (0.45, mix(c1 * 0.8, c0, deep * 0.6)), (1, c0 * 0.6)])
    # razele de lumină care coboară de la suprafață
    rx = W * {"cover": 0.4, "banner": 0.5, "s1": 0.6, "s2": 0.3, "s3": 0.55}[lay]
    ry = -H * 0.6
    ang = np.arctan2(c.Y - ry, c.X - rx)
    a1 = fbm1d(rng, 2048, 26, 3)
    idx = ((ang + math.pi) / (2 * math.pi) * 2047).astype(np.int64)
    rays = smooth(0.5, 0.78, a1[idx]) * smooth(H * (0.95 - deep * 0.4), 0, c.Y)
    c.add(rays, mix(c2, c3, 0.25), 0.35 * (1.2 - deep))
    if lay == "s3":  # suprafața văzută de jos (unduiri)
        n = fbm2d(rng, W, int(H * 0.1), m * 0.03, 3, ax=3)
        c.a[:int(H * 0.1)] += (smooth(0.55, 0.7, n)[..., None] * mix(c2, WHITE, 0.5) * 0.35 *
                               smooth(H * 0.1, 0, c.Y[:int(H * 0.1)])[..., None])
    # zăpadă marină (în spate)
    particles(S, 500, (0, 0, W, H), 1, m * 0.0025, mix(c2, WHITE, 0.4), 0.35, blur=0.8)
    wall = mix(c0, c1, 0.35)
    rim = mix(c2, c3, 0.2)
    if lay == "cover":
        leviathan(S, W * 0.8, H * 0.5, W * 0.85, mix(c0, c1, 0.25), f=-1, eye=True, spots=True, alpha=0.5)
        for i, (xb, a, k) in enumerate([(0.3, 0.06, 0.25), (0.22, 0.05, 0.6)]):
            colr = mix(mix(c1, c2, 0.2), wall, k)
            _rock_wall(S, -1, W * xb, W * a, H * 0.12, colr, rim, 0.3 * k)
            _rock_wall(S, 1, W * (xb - 0.02), W * a, H * 0.12, colr, rim, 0.3 * k)
        ang_, _ = sub_paint(S, W * 0.42, H * 0.25, m * 0.19, 1, tilt=0.45, beam_len=H * 0.55)
        jellies(S, [(W * 0.78, H * 0.16, m * 0.035), (W * 0.2, H * 0.48, m * 0.025)], c3)
        particles(S, 30, (W * 0.3, H * 0.05, W * 0.6, H * 0.25), m * 0.003, m * 0.009, mix(c2, WHITE, 0.6), 0.5)  # bule
    elif lay == "s1":
        # stația de cercetare părăsită pe fundul mării, cu lumini care pâlpâie
        yb = ridge_y(S, H * 0.86, H * 0.08, W * 0.3, ridged=True)
        paint_ridge(S, yb, mix(c1, c0, 0.4), 0.2, rim=rim * 0.5)
        im, d = c.layer()
        sx0, sy0 = W * 0.52, H * 0.78
        mods = [(0.0, 0.0, 0.2, 0.07), (0.22, -0.02, 0.14, 0.09), (0.05, -0.1, 0.1, 0.06)]
        wins = []
        for (ox, oy, ww, hh) in mods:
            x0, y0 = sx0 + ox * W, sy0 + oy * H
            d.rounded_rectangle([x0, y0 - hh * H, x0 + ww * W, y0], radius=hh * H * 0.45, fill=255)
            for k in range(int(ww * 30)):
                if S.r() < 0.6:
                    wins.append((x0 + ww * W * (k + 0.7) / (ww * 30 + 0.4), y0 - hh * H * 0.5))
        d.ellipse([sx0 + W * 0.36, sy0 - H * 0.2, sx0 + W * 0.46, sy0 - H * 0.02], fill=255)  # cupolă
        for k in range(6):  # piloni
            xx = sx0 + W * 0.42 * k / 5
            d.rectangle([xx, sy0 - 4, xx + m * 0.008, sy0 + H * 0.08], fill=255)
        d.line([(sx0 + W * 0.13, sy0 - H * 0.16), (sx0 + W * 0.13, sy0 - H * 0.32)], fill=255, width=int(m * 0.006))
        mk = c.tomask(im, 0.8)
        c.paint(mk, mix(c1, c0, 0.25) * (0.8 + S.tex()[..., None] * 0.3))
        c.add(np.clip(mk - np.roll(mk, int(m * 0.006), 0), 0, 1), rim, 0.5)
        for (wx, wy_) in wins:
            on = S.r() < 0.75
            col_ = mix(c3, np.array([1.0, 0.85, 0.5], F32), 0.5) if S.r() < 0.7 else c2
            c.disk(wx, wy_, m * 0.006, col_ * (1 if on else 0.3))
            if on:
                c.glow(wx, wy_, m * 0.02, col_, 0.4)
        c.glow(sx0 + W * 0.13, sy0 - H * 0.32, m * 0.02, np.array([1.0, 0.3, 0.25], F32), 1.2)
        im, d = c.layer()  # cabluri rupte
        for k in range(3):
            x0 = sx0 + W * S.r(0.0, 0.3)
            pts = [(x0 + t * W * 0.12 * (1 if k % 2 else -1), sy0 - H * 0.05 + math.sin(t * 3) * H * 0.08 + t * H * 0.1)
                   for t in np.linspace(0, 1, 12)]
            d.line(pts, fill=255, width=max(2, int(m * 0.004)), joint="curve")
        c.paint(c.tomask(im, 0.8), c0 * 0.6)
        _rock_wall(S, -1, W * 0.1, W * 0.05, H * 0.1, wall, rim, 0.3)
        sub_paint(S, W * 0.27, H * 0.42, m * 0.15, 1, tilt=0.18, beam_len=W * 0.45)
        jellies(S, [(W * 0.72, H * 0.25, m * 0.05), (W * 0.84, H * 0.42, m * 0.035), (W * 0.62, H * 0.12, m * 0.03)], c3)
        particles(S, 20, (W * 0.15, H * 0.2, W * 0.25, H * 0.4), m * 0.003, m * 0.008, mix(c2, WHITE, 0.6), 0.5)
    elif lay == "s2":
        # submersibilul stă ascuns cu farurile stinse; o umbră uriașă trece prin întuneric
        leviathan(S, W * 0.85, H * 0.4, W * 1.05, mix(c0, c1, 0.3) * 1.1, f=-1, eye=True, spots=True, alpha=0.9)
        yb = ridge_y(S, H * 0.98, H * 0.12, W * 0.4, ridged=True)
        paint_ridge(S, yb, c0 * 0.9, 0.2, rim=rim * 0.3)
        _rock_wall(S, -1, W * 0.17, W * 0.05, H * 0.1, wall * 0.9, rim, 0.25)
        sub_paint(S, W * 0.26, H * 0.7, m * 0.11, 1, tilt=0.0, lights=False)
        particles(S, 14, (W * 0.24, H * 0.5, W * 0.3, H * 0.66), m * 0.002, m * 0.006, mix(c2, WHITE, 0.5), 0.5)
        im, d = c.layer()  # plante bioluminiscente pe fund
        for _ in range(26):
            x = S.r(0.35, 1.0) * W
            yy = yb[int(np.clip(x, 0, W - 1))] + 4
            hh = m * S.r(0.03, 0.09)
            d.line([(x, yy), (x + S.r(-0.2, 0.2) * hh, yy - hh)], fill=255, width=max(2, int(m * 0.004)))
            c.glow(x, yy - hh, m * 0.008, c3, 0.8)
        c.add(c.tomask(im, 1), mix(c2, c3, 0.5), 0.5)
    else:  # s3
        # mai aproape de suprafață: fund stâncos cu corali luminoși, banc de pești, bule
        yb = ridge_y(S, H * 0.92, H * 0.18, W * 0.35, ridged=True)
        paint_ridge(S, yb, mix(c1, c2, 0.2) * 0.7, 0.25, rim=rim * 0.6)
        im, d = c.layer()
        for _ in range(40):
            x = S.r(0, W)
            yy = yb[int(np.clip(x, 0, W - 1))] + 6
            hh = m * S.r(0.03, 0.1)
            for k in range(4):
                a = -math.pi / 2 + (k - 1.5) * 0.35 + S.r(-0.1, 0.1)
                d.line([(x, yy), (x + math.cos(a) * hh, yy + math.sin(a) * hh)], fill=255, width=max(2, int(m * 0.006)))
        cm = c.tomask(im, 0.8)
        c.paint(cm, mix(c2, c1, 0.3) * 0.8)
        c.add(cm, c3, 0.15)
        im, d = c.layer()  # banc de pești
        fx, fy = W * 0.7, H * 0.3
        for _ in range(60):
            x, y = fx + S.r(-0.15, 0.15) * W, fy + S.r(-0.08, 0.08) * H
            fs = m * S.r(0.008, 0.014)
            d.ellipse([x - fs, y - fs * 0.4, x + fs, y + fs * 0.4], fill=255)
            d.polygon([(x - fs * 0.9, y), (x - fs * 1.6, y - fs * 0.5), (x - fs * 1.6, y + fs * 0.5)], fill=255)
        c.paint(c.tomask(im, 0.6), mix(c1, c0, 0.3), 0.85)
        sub_paint(S, W * 0.4, H * 0.55, m * 0.16, 1, tilt=0.12, beam_len=W * 0.5, beam_k=0.6)
        particles(S, 40, (W * 0.2, H * 0.1, W * 0.35, H * 0.5), m * 0.003, m * 0.01, mix(c2, WHITE, 0.6), 0.45)
        jellies(S, [(W * 0.88, H * 0.6, m * 0.03)], c3)
    particles(S, 260, (0, 0, W, H), 1, m * 0.003, mix(c2, WHITE, 0.6), 0.5, blur=0.6)
    c.vignette(0.55)



# --- insule plutitoare -----------------------------------------------------
def puff(S, cx, cy, w, h, lit, shade, alpha=1.0, n=14, blur=None):
    """Nor pufos din cercuri, luminat de sus."""
    c = S.c
    im, d = c.layer()
    for _ in range(n):
        ox = S.r(-0.5, 0.5) * w
        r = h * S.r(0.35, 0.7) * (1 - abs(ox) / w)
        oy = S.r(-0.2, 0.25) * h
        d.ellipse([cx + ox - r * 1.2, cy + oy - r, cx + ox + r * 1.2, cy + oy + r * 0.8], fill=255)
    d.rounded_rectangle([cx - w * 0.5, cy, cx + w * 0.5, cy + h * 0.45], radius=h * 0.2, fill=255)
    mk = c.tomask(im, blur or S.m * 0.004)
    sh = smooth(cy + h * 0.4, cy - h * 0.5, c.Y)
    c.paint(mk, mix(np.asarray(shade, F32), np.asarray(lit, F32), sh[..., None]), alpha)
    return mk


def cloud_sea(S, y, lit, shade, h=None):
    """Mare de nori sub insule: un rând de nori pufoși și o pătură plină dedesubt."""
    c, W, H, m = S.c, S.W, S.H, S.m
    h = h or m * 0.12
    x = -W * 0.1
    while x < W * 1.1:
        ww = m * S.r(0.25, 0.5)
        puff(S, x, y + S.r(-0.3, 0.3) * h, ww, h * S.r(0.8, 1.3), lit, shade, 1.0, 10)
        x += ww * S.r(0.45, 0.7)
    c.paint(smooth(y + h * 0.1, y + h * 0.5, c.Y) * np.ones((1, W), F32), shade)
    clouds(S, y + h * 0.3, H, lit, 0.5, 0.5, 4, shade=shade)


def d_balloon(de, db, x, y, r):
    """Balon cu aer cald: anvelopă (de) și nacelă cu sfori (db)."""
    de.ellipse([x - r, y - r, x + r, y + r * 0.9], fill=255)
    de.polygon([(x - r * 0.93, y + r * 0.25), (x - r * 0.28, y + r * 1.35), (x + r * 0.28, y + r * 1.35), (x + r * 0.93, y + r * 0.25)], fill=255)
    for sx in (-0.26, -0.09, 0.09, 0.26):
        db.line([(x + r * sx, y + r * 1.33), (x + r * sx * 0.8, y + r * 1.75)], fill=255, width=max(1, int(r * 0.025)))
    db.rounded_rectangle([x - r * 0.26, y + r * 1.72, x + r * 0.26, y + r * 2.02], radius=r * 0.05, fill=255)


def balloon(S, x, y, r, col_a, col_b):
    c = S.c
    ie, de = c.layer()
    ib, db = c.layer()
    d_balloon(de, db, x, y, r)
    em = c.tomask(ie, 0.8)
    stripes = (np.floor((c.X - x) / (r * 0.33) + 0.5) % 2)[..., None] * np.ones((S.H, 1, 1), F32)
    colimg = mix(np.asarray(col_a, F32), np.asarray(col_b, F32), stripes)
    lit = 0.6 + 0.5 * smooth(x + r, x - r * 0.6, c.X) * smooth(y + r * 1.3, y - r, c.Y)
    c.paint(em, colimg * lit[..., None])
    c.paint(c.tomask(ib, 0.7), np.array([0.35, 0.22, 0.14], F32))
    c.glow(x - r * 0.4, y - r * 0.45, r * 0.25, WHITE, 0.25)


def d_cottage2(dw, dr, dd, x, yb, w):
    """Căsuță cu acoperiș în două ape, horn, ușă și ferestre (dd)."""
    wh = w * 0.55
    dw.rectangle([x - w / 2, yb - wh, x + w / 2, yb], fill=255)
    dr.polygon([(x - w * 0.62, yb - wh), (x, yb - wh - w * 0.55), (x + w * 0.62, yb - wh)], fill=255)
    dr.rectangle([x + w * 0.2, yb - wh - w * 0.5, x + w * 0.34, yb - wh - w * 0.18], fill=255)
    dd.rounded_rectangle([x - w * 0.1, yb - wh * 0.6, x + w * 0.1, yb], radius=w * 0.05, fill=255)
    dd.rectangle([x - w * 0.38, yb - wh * 0.7, x - w * 0.2, yb - wh * 0.4], fill=255)
    dd.rectangle([x + w * 0.2, yb - wh * 0.7, x + w * 0.38, yb - wh * 0.4], fill=255)
    return [(x - w * 0.29, yb - wh * 0.55), (x + w * 0.29, yb - wh * 0.55)]


def d_windmill(d, x, yb, h, rot=0.3):
    d.polygon([(x - h * 0.14, yb), (x - h * 0.08, yb - h * 0.75), (x + h * 0.08, yb - h * 0.75), (x + h * 0.14, yb)], fill=255)
    d.polygon([(x - h * 0.11, yb - h * 0.75), (x, yb - h * 0.92), (x + h * 0.11, yb - h * 0.75)], fill=255)
    hx, hy = x, yb - h * 0.78
    for k in range(4):
        a = rot + k * math.pi / 2
        ex, ey = hx + math.cos(a) * h * 0.55, hy + math.sin(a) * h * 0.55
        px, py = -math.sin(a) * h * 0.07, math.cos(a) * h * 0.07
        d.line([(hx, hy), (ex, ey)], fill=255, width=max(2, int(h * 0.02)))
        d.polygon([(hx + (ex - hx) * 0.25, hy + (ey - hy) * 0.25), (ex, ey), (ex + px, ey + py),
                   (hx + (ex - hx) * 0.25 + px, hy + (ey - hy) * 0.25 + py)], fill=255)


def d_sheep(dw, dk, x, yb, s):
    """Oaie pufoasă „din nori”: lână albă (dw), cap și picioare închise (dk)."""
    for (ox, oy, r) in [(-0.3, -0.55, 0.3), (0.0, -0.65, 0.34), (0.3, -0.55, 0.3), (-0.15, -0.4, 0.3), (0.18, -0.4, 0.3)]:
        dw.ellipse([x + ox * s - r * s, yb + oy * s - r * s, x + ox * s + r * s, yb + oy * s + r * s], fill=255)
    dk.ellipse([x + s * 0.45, yb - s * 0.78, x + s * 0.75, yb - s * 0.45], fill=255)
    for lx in (-0.3, -0.1, 0.15, 0.32):
        dk.rectangle([x + lx * s - s * 0.04, yb - s * 0.25, x + lx * s + s * 0.04, yb], fill=255)


def tex_ns(S):
    """Ca S.tex(), dar fără cusături: decupaj dintr-o textură de 2x2 ori mai mare în loc de np.roll.
    Consumă din S.rng exact ca S.tex(), deci restul scenei rămâne neschimbat."""
    if S._tex is None:
        S._tex = fbm2d(S.rng, S.W, S.H, S.m * 0.09, 6)
    dy, dx = int(S.rng.integers(S.H)), int(S.rng.integers(S.W))
    big = getattr(S, "_texbig", None)
    if big is None:
        r2 = np.random.default_rng([int(S.variant), int(abs(float(S._tex[0, 0])) * 1e6) & 0xFFFFFFFF, 11])
        big = S._texbig = fbm2d(r2, S.W * 2, S.H * 2, S.m * 0.09, 6)
    return big[dy:dy + S.H, dx:dx + S.W]


def floating_island(S, x, y, w, depth=0.0, garden=True, house=False, mill=False, trees=2, sheep=0,
                    greenhouse=False, pumpkins=3, pier=False, fog=None):
    """Insulă plutitoare: suprafață cu iarbă, straturi de grădină, iar dedesubt un con de stâncă
    cu rădăcini atârnate. Întoarce înălțimea suprafeței (y) pentru a așeza alte obiecte."""
    c, m = S.c, S.m
    c0, c1, c2, c3 = S.P
    L = S.L
    fogc = L.fog if fog is None else fog
    ry = w * 0.1
    def fogged(col_, k=1.0):
        return mix(np.asarray(col_, F32) * L.amb, fogc, depth * 0.6 * k)
    # partea de jos: con zimțat de pământ și stâncă
    im, d = c.layer()
    pts = [(x - w * 0.5, y)]
    n = 9
    for k in range(1, n):
        t = k / n
        xx = x - w * 0.5 + w * t
        dep = w * (0.75 * (1 - abs(t - 0.5) * 2) ** 0.8 + 0.08) * S.r(0.75, 1.1)
        pts.append((xx, y + dep))
    pts.append((x + w * 0.5, y))
    d.polygon(pts, fill=255)
    d.ellipse([x - w * 0.5, y - ry, x + w * 0.5, y + ry * 1.2], fill=255)
    under = c.tomask(im, 0.8)
    earth = np.array([0.42, 0.28, 0.22], F32)
    rock = mix(c0, np.array([0.45, 0.38, 0.45], F32), 0.4)
    strata = smooth(y + w * 0.05, y + w * 0.35, c.Y)
    colimg = mix(earth, rock, strata[..., None]) * (0.75 + tex_ns(S)[..., None] * 0.4)
    colimg = colimg * (1 - 0.45 * smooth(y, y + w * 0.7, c.Y))[..., None]
    side = smooth(x + w * 0.4, x - w * 0.4, c.X)
    colimg = colimg * (0.75 + 0.35 * side)[..., None]
    c.paint(under, fogged(colimg))
    im, d = c.layer()  # rădăcini și liane
    for _ in range(int(w / (m * 0.03)) + 3):
        xx = x + S.r(-0.4, 0.4) * w
        ln = w * S.r(0.1, 0.35) * (1 - abs(xx - x) / w * 1.5)
        pts = [(xx + math.sin(t * 4 + xx) * w * 0.01, y + ry * 0.8 + ln * t) for t in np.linspace(0, 1, 8)]
        d.line(pts, fill=255, width=max(1, int(w * 0.006)), joint="curve")
    c.paint(c.tomask(im, 0.7), fogged(mix(c1, c0, 0.4)), 0.9)
    # suprafața
    im, d = c.layer()
    d.ellipse([x - w * 0.5, y - ry, x + w * 0.5, y + ry], fill=255)
    top = c.tomask(im, 0.8)
    grass = mix(c1, c3, 0.15) * (0.85 + tex_ns(S)[..., None] * 0.3)
    grass = grass * (0.8 + 0.35 * smooth(y + ry, y - ry, c.Y))[..., None]
    c.paint(top, fogged(grass))
    im, d = c.layer()  # marginea de iarbă care atârnă peste mal
    for k in range(int(w / (m * 0.012))):
        xx = x - w * 0.49 + w * 0.98 * k / max(1, int(w / (m * 0.012)) - 1)
        yy = y + ry * math.sqrt(max(0.0, 1 - ((xx - x) / (w * 0.5)) ** 2))
        d.polygon([(xx - m * 0.008, yy - 2), (xx, yy + m * S.r(0.01, 0.025)), (xx + m * 0.008, yy - 2)], fill=255)
    c.paint(c.tomask(im, 0.6), fogged(mix(c1, c0, 0.25)))
    c.add(np.clip(top - np.roll(top, int(m * 0.004), 0), 0, 1), L.rim, 0.4)
    if garden:  # straturi de grădină: rânduri de pământ și verdeață, cu flori
        gx0, gx1 = x - w * 0.36, x + w * (0.02 if house or mill else 0.3)
        im, d = c.layer()
        d.ellipse([gx0, y - ry * 0.6, gx1, y + ry * 0.7], fill=255)
        gm = c.tomask(im, 0.6) * top
        rows = (np.floor((c.Y - (c.X - x) * 0.08) / max(3.0, ry * 0.16)) % 2)
        soil = np.array([0.4, 0.25, 0.18], F32)
        leaf = mix(c1, c3, 0.3)
        c.paint(gm, fogged(mix(soil, leaf, rows[..., None]) * (0.85 + tex_ns(S)[..., None] * 0.3)))
        fl = []
        for _ in range(int(w / (m * 0.015))):
            fx = S.r(gx0 + w * 0.03, gx1 - w * 0.03)
            fy = y + S.r(-0.4, 0.5) * ry
            fl.append((fx, fy))
        for (fx, fy) in fl:
            col_ = c2 if S.r() < 0.6 else c3
            c.disk(fx, fy, m * 0.0045 * (1 - depth * 0.5), fogged(col_, 0.6))
            if S.tod == "noapte":
                c.glow(fx, fy, m * 0.01, col_, 0.4)
    objs = []
    if pumpkins:
        for _ in range(pumpkins):
            px = x + S.r(-0.3, 0.1) * w
            py = y + S.r(-0.2, 0.5) * ry
            pr = w * 0.025
            float_ = S.r() < 0.4
            if float_:
                py -= w * S.r(0.05, 0.12)
            objs.append(("p", px, py, pr))
    if trees:
        im, d = c.layer()
        for k in range(trees):
            tx = x + w * (0.38 - 0.1 * k) * (1 if k % 2 == 0 else -1.05)
            round_tree(d, tx, y + ry * 0.1, w * S.r(0.22, 0.3), w * S.r(0.16, 0.2), S.rng)
        tm = c.tomask(im, 0.7)
        c.paint(tm, fogged(mix(c1, c0, 0.25) * (0.8 + tex_ns(S)[..., None] * 0.35)))
        c.add(np.clip(tm - np.roll(np.roll(tm, int(m * 0.005), 0), -int(m * 0.004), 1), 0, 1), L.rim, 0.35)
    if house:
        iw, dw = c.layer()
        ir, dr = c.layer()
        idd, dd = c.layer()
        hx = x + w * 0.16
        wins = d_cottage2(dw, dr, dd, hx, y + ry * 0.05, w * 0.2)
        c.paint(c.tomask(iw, 0.6), fogged(mix(c3, WHITE, 0.55) * (0.75 + 0.3 * smooth(hx - w * 0.1, hx + w * 0.1, c.X))[..., None]))
        c.paint(c.tomask(ir, 0.6), fogged(mix(c2, np.array([0.75, 0.3, 0.35], F32), 0.6)))
        night = S.tod == "noapte"
        c.paint(c.tomask(idd, 0.6), fogged(mix(c3, WHITE, 0.3) if night else mix(c0, np.array([0.4, 0.25, 0.18], F32), 0.5)))
        if night:
            for (wx, wy_) in wins:
                c.glow(wx, wy_, w * 0.04, c3, 0.5)
    if mill:
        im, d = c.layer()
        d_windmill(d, x + w * 0.2, y + ry * 0.1, w * 0.45, S.r(0, 1.5))
        mm = c.tomask(im, 0.7)
        c.paint(mm, fogged(mix(c3, WHITE, 0.5) * 0.9))
        c.add(np.clip(mm - np.roll(mm, int(m * 0.004), 1), 0, 1), L.rim, 0.4)
    if greenhouse:
        im, d = c.layer()
        gx, gw_ = x - w * 0.05, w * 0.3
        gh = gw_ * 0.45
        d.rectangle([gx - gw_ / 2, y - gh, gx + gw_ / 2, y + ry * 0.2], fill=255)
        d.pieslice([gx - gw_ / 2, y - gh - gw_ * 0.3, gx + gw_ / 2, y - gh + gw_ * 0.3], 180, 360, fill=255)
        gm = c.tomask(im, 0.6)
        c.paint(gm, fogged(mix(c2, WHITE, 0.6)), 0.45)
        im, d = c.layer()
        for k in range(6):
            xx = gx - gw_ / 2 + gw_ * k / 5
            d.line([(xx, y - gh), (xx, y + ry * 0.2)], fill=255, width=max(2, int(m * 0.003)))
        d.arc([gx - gw_ / 2, y - gh - gw_ * 0.3, gx + gw_ / 2, y - gh + gw_ * 0.3], 180, 360, fill=255, width=max(2, int(m * 0.003)))
        c.paint(c.tomask(im, 0.5), fogged(WHITE * 0.95), 0.8)
        for _ in range(6):
            c.disk(gx + S.r(-0.4, 0.4) * gw_, y - gh * S.r(0.0, 0.6), m * 0.006, fogged(c2))
    for (_, px, py, pr) in objs:
        c.disk(px, py, pr, fogged(np.array([1.0, 0.6, 0.2], F32)))
        c.disk(px - pr * 0.3, py - pr * 0.3, pr * 0.5, fogged(np.array([1.0, 0.78, 0.4], F32)), 0.6)
        c.disk(px, py - pr * 1.0, pr * 0.2, fogged(c1))
    if sheep:
        iw, dw = c.layer()
        ik, dk = c.layer()
        for k in range(sheep):
            d_sheep(dw, dk, x + w * (-0.25 + 0.18 * k), y + ry * 0.35, w * 0.07)
        c.paint(c.tomask(iw, 0.7), fogged(mix(WHITE, c2, 0.15)))
        c.paint(c.tomask(ik, 0.6), fogged(c0 * 0.8))
    if pier:
        im, d = c.layer()
        px0 = x + w * 0.45
        d.rectangle([px0, y - ry * 0.1, px0 + w * 0.25, y + ry * 0.12], fill=255)
        for k in range(4):
            xx = px0 + w * 0.25 * k / 3
            d.rectangle([xx - 2, y - ry * 0.6, xx + 3, y + ry * 0.1], fill=255)
        c.paint(c.tomask(im, 0.6), fogged(np.array([0.5, 0.33, 0.22], F32)))
        c.glow(px0 + w * 0.25, y - ry * 0.6, m * 0.012, c3, 0.8 if S.tod == "noapte" else 0.3)
    return y


def rope_bridge(S, x0, y0, x1, y1, sag, col):
    c, m = S.c, S.m
    im, d = c.layer()
    def cat(off, n=30):
        return [(x0 + (x1 - x0) * t, y0 + (y1 - y0) * t + sag * 4 * t * (1 - t) + off) for t in np.linspace(0, 1, n)]
    deck = cat(0)
    d.line(cat(-m * 0.03), fill=255, width=max(2, int(m * 0.003)))
    d.line(deck, fill=255, width=max(2, int(m * 0.004)))
    pk = cat(0, 22)
    for (px, py) in pk:
        d.line([(px - m * 0.004, py - 2), (px + m * 0.004, py + m * 0.008)], fill=255, width=max(3, int(m * 0.007)))
    for (px, py), (qx, qy) in zip(cat(0, 12), cat(-m * 0.03, 12)):
        d.line([(px, py), (qx, qy)], fill=255, width=max(1, int(m * 0.002)))
    c.paint(c.tomask(im, 0.6), col)


def st_insule_plutitoare(S):
    c, W, H, m = S.c, S.W, S.H, S.m
    c0, c1, c2, c3 = S.P
    lay = _layout(S)
    tod = {"cover": "zi", "banner": "apus", "s1": "zi", "s2": "apus", "s3": "noapte"}[lay]
    _light(S, tod)
    L = S.L
    sky_top = mix(c0, np.array([0.35, 0.55, 0.9], F32), 0.55) if tod == "zi" else (mix(c0, c2, 0.25) if tod == "apus" else c0 * 0.6)
    sky_bot = mix(c2, WHITE, 0.35) if tod == "zi" else (mix(c2, c3, 0.45) if tod == "apus" else mix(c0, c2, 0.3))
    c.vgrad([(0, sky_top), (0.75, sky_bot), (1, sky_bot)])
    if tod == "noapte":
        stars(S, H * 0.8, int(W * H / 3000))
    sx = W * {"cover": 0.78, "banner": 0.5, "s1": 0.85, "s2": 0.3, "s3": 0.8}[lay]
    sy = H * {"cover": 0.14, "banner": 0.62, "s1": 0.12, "s2": 0.62, "s3": 0.16}[lay]
    if tod == "noapte":
        c.glow(sx, sy, m * 0.25, mix(c2, WHITE, 0.4), 0.25, 1.4)
        c.disk(sx, sy, m * 0.04, mix(c3, WHITE, 0.7))
    else:
        sun(S, sx, sy, m * 0.045, k=0.8)
    lit = mix(WHITE, c3, 0.15) if tod == "zi" else (mix(c3, c2, 0.4) if tod == "apus" else mix(c2, c0, 0.55))
    shade = mix(c2, c0, 0.25) if tod != "noapte" else mix(c0, c2, 0.25) * 0.8
    farfog = mix(sky_bot, sky_top, 0.3)
    # nori îndepărtați și insule mici în depărtare
    for _ in range(5):
        puff(S, S.r(0, W), H * S.r(0.15, 0.55), m * S.r(0.15, 0.3), m * S.r(0.04, 0.07), mix(lit, farfog, 0.4), mix(shade, farfog, 0.5), 0.6)
    if lay == "cover":
        floating_island(S, W * 0.12, H * 0.2, W * 0.2, depth=0.8, garden=False, trees=1, pumpkins=0, fog=farfog)
        floating_island(S, W * 0.9, H * 0.42, W * 0.22, depth=0.7, garden=True, trees=1, pumpkins=0, fog=farfog)
        cloud_sea(S, H * 0.66, lit, shade, m * 0.14)
        balloon(S, W * 0.72, H * 0.17, m * 0.07, c2, mix(c3, WHITE, 0.2))
        floating_island(S, W * 0.47, H * 0.38, W * 0.8, garden=True, house=True, trees=2, sheep=2, pumpkins=4)
        for _ in range(4):
            puff(S, S.r(0.1, 0.9) * W, H * S.r(0.5, 0.62), m * S.r(0.2, 0.3), m * S.r(0.05, 0.07), lit, shade, 0.9)
    elif lay == "banner":
        cloud_sea(S, H * 0.78, lit, shade)
        floating_island(S, W * 0.15, H * 0.35, W * 0.18, depth=0.4, trees=2, mill=True, pumpkins=0)
        floating_island(S, W * 0.5, H * 0.45, W * 0.32, house=True, trees=2, sheep=2)
        floating_island(S, W * 0.84, H * 0.38, W * 0.2, depth=0.3, greenhouse=True, trees=1, pumpkins=2)
        rope_bridge(S, W * 0.24, H * 0.36, W * 0.34, H * 0.45, H * 0.05, np.array([0.45, 0.3, 0.2], F32) * L.amb)
        rope_bridge(S, W * 0.66, H * 0.45, W * 0.74, H * 0.385, H * 0.04, np.array([0.45, 0.3, 0.2], F32) * L.amb)
        balloon(S, W * 0.33, H * 0.15, m * 0.06, c2, mix(c3, WHITE, 0.2))
    elif lay == "s1":
        # aproape de grădină: straturi mari, dovleci care plutesc, un nor mic de ploaie
        cloud_sea(S, H * 0.85, lit, shade)
        floating_island(S, W * 0.85, H * 0.3, W * 0.16, depth=0.6, garden=False, trees=1, pumpkins=0, fog=farfog)
        floating_island(S, W * 0.42, H * 0.5, W * 1.05, garden=True, house=False, trees=1, sheep=3, pumpkins=7)
        rc = puff(S, W * 0.3, H * 0.15, m * 0.32, m * 0.08, mix(WHITE, c0, 0.25), mix(c0, WHITE, 0.3), 1.0)
        im, d = c.layer()
        for _ in range(90):
            x, y = W * 0.3 + S.r(-0.13, 0.13) * W, H * S.r(0.2, 0.47)
            d.line([(x, y), (x - m * 0.004, y + m * 0.03)], fill=int(255 * S.r(0.4, 0.9)), width=2)
        c.add(c.tomask(im, 0.8), mix(c2, WHITE, 0.6), 0.5)
    elif lay == "s2":
        # trei insule legate prin poduri de frânghie, moară de vânt și seră, la apus
        cloud_sea(S, H * 0.78, lit, shade)
        floating_island(S, W * 0.16, H * 0.4, W * 0.26, mill=True, trees=1, pumpkins=0, garden=True)
        floating_island(S, W * 0.52, H * 0.55, W * 0.3, house=True, trees=1, sheep=2, garden=False, pumpkins=2)
        floating_island(S, W * 0.85, H * 0.36, W * 0.24, greenhouse=True, trees=1, pumpkins=0, garden=True)
        rope_bridge(S, W * 0.28, H * 0.41, W * 0.38, H * 0.55, H * 0.06, np.array([0.4, 0.27, 0.18], F32) * L.amb)
        rope_bridge(S, W * 0.66, H * 0.55, W * 0.74, H * 0.37, H * 0.05, np.array([0.4, 0.27, 0.18], F32) * L.amb)
        birds(S, 5, (W * 0.3, H * 0.12, W * 0.7, H * 0.25), c0 * 0.7, m * 0.012)
    else:  # s3
        # seara: negustorul cu balonul acostează la ponton
        cloud_sea(S, H * 0.82, lit, shade)
        floating_island(S, W * 0.12, H * 0.28, W * 0.16, depth=0.6, trees=1, pumpkins=0, garden=False, fog=mix(c0, c2, 0.2))
        floating_island(S, W * 0.4, H * 0.55, W * 0.55, house=True, trees=2, garden=True, pumpkins=3, pier=True)
        balloon(S, W * 0.79, H * 0.3, m * 0.12, mix(c2, c0, 0.2), mix(c3, c0, 0.3))
        c.glow(W * 0.79, H * 0.3 + m * 0.22, m * 0.03, c3, 0.8)
        im, d = c.layer()
        d.line([(W * 0.79, H * 0.3 + m * 0.24), (W * 0.67 + W * 0.0, H * 0.55)], fill=255, width=2)
        c.paint(c.tomask(im, 0.5), mix(c3, WHITE, 0.3) * 0.6)
        particles(S, 40, (W * 0.2, H * 0.4, W * 0.7, H * 0.6), m * 0.002, m * 0.004, c3, 0.9, glow=0.6)
    particles(S, 70, (0, 0, W, H), 1, m * 0.003, mix(c3, WHITE, 0.5), 0.5, blur=1.2)
    c.vignette(0.2)



# --- terenul de minifotbal dintre blocuri -----------------------------------
class Cam:
    """Cameră simplă cu perspectivă peste un plan orizontal (X lateral, Z adâncime, metri)."""

    def __init__(self, cx, hz, f, h):
        self.cx, self.hz, self.f, self.h = cx, hz, f, h

    def p(self, X, Z, Y=0.0):
        return (self.cx + self.f * X / Z, self.hz + self.f * (self.h - Y) / Z)

    def s(self, size, Z):
        return self.f * size / Z


def d_player(ds, dk, x, yb, h, pose=0, f=1, dsh=None):
    """Jucător stilizat: tricou (ds), cap, brațe, șort și picioare (dk). pose: 0 aleargă, 1 șutează, 2 alunecă."""
    u = h / 8.0
    dsh = dsh or dk
    if pose == 2:  # alunecare în genunchi, trunchiul lăsat pe spate, brațele sus în V
        hip = (x, yb - u * 2.3)
        sh = (x - f * u * 0.7, yb - u * 5.4)
        legs = [[hip, (x + f * u * 1.4, yb - u * 0.5), (x - f * u * 0.9, yb - u * 0.3)],
                [hip, (x + f * u * 1.0, yb - u * 0.4), (x - f * u * 1.5, yb - u * 0.2)]]
        for lg in legs:
            dk.line(lg, fill=255, width=int(u * 0.8), joint="curve")
            ex, ey = lg[-1]
            dsh.ellipse([ex - u * 0.65, ey - u * 0.35, ex + u * 0.45, ey + u * 0.3], fill=255)
        dsh.polygon([(hip[0] - u * 0.8, hip[1] - u * 0.6), (hip[0] + u * 0.8, hip[1] - u * 0.6),
                    (hip[0] + u * 1.0, hip[1] + u * 0.7), (hip[0] - u * 1.0, hip[1] + u * 0.7)], fill=255)
        arms = [((sh[0], sh[1] + u * 0.3), (x - f * u * 2.4, yb - u * 8.0)), ((sh[0], sh[1] + u * 0.3), (x + f * u * 0.9, yb - u * 8.3))]
    else:
        hip = (x, yb - u * 3.6)
        sh = (x + f * u * (0.5 if pose == 0 else -0.3), yb - u * 6.4)
        if pose == 0:
            legs = [[hip, (x + f * u * 1.2, yb - u * 2.0), (x + f * u * 0.8, yb)],
                    [hip, (x - f * u * 0.6, yb - u * 1.8), (x - f * u * 2.0, yb - u * 1.0)]]
            arms = [((sh[0], sh[1] + u * 0.3), (x - f * u * 1.4, yb - u * 4.6)), ((sh[0], sh[1] + u * 0.3), (x + f * u * 1.8, yb - u * 5.2))]
        else:  # piciorul de șut ridicat sus
            legs = [[hip, (x - f * u * 0.2, yb - u * 1.8), (x - f * u * 0.4, yb)],
                    [hip, (x + f * u * 1.6, yb - u * 4.4), (x + f * u * 3.2, yb - u * 5.6)]]
            arms = [((sh[0], sh[1] + u * 0.3), (x - f * u * 2.4, yb - u * 6.6)), ((sh[0], sh[1] + u * 0.3), (x + f * u * 1.2, yb - u * 4.6))]
        for lg in legs:
            dk.line(lg, fill=255, width=int(u * 0.8), joint="curve")
            ex, ey = lg[-1]
            dsh.ellipse([ex - u * 0.55, ey - u * 0.4, ex + u * 0.65, ey + u * 0.3], fill=255)
        dsh.polygon([(hip[0] - u * 0.75, hip[1] - u * 0.6), (hip[0] + u * 0.75, hip[1] - u * 0.6),
                    (hip[0] + u * 0.85, hip[1] + u * 0.7), (hip[0] - u * 0.85, hip[1] + u * 0.7)], fill=255)
    ds.polygon([(sh[0] - u * 1.0, sh[1]), (sh[0] + u * 1.0, sh[1]), (hip[0] + u * 0.8, hip[1] - u * 0.4),
                (hip[0] - u * 0.8, hip[1] - u * 0.4)], fill=255)
    for a, b in arms:
        ds.line([a, ((a[0] + b[0]) / 2, (a[1] + b[1]) / 2)], fill=255, width=int(u * 0.75))
        dk.line([((a[0] + b[0]) / 2, (a[1] + b[1]) / 2), b], fill=255, width=int(u * 0.6))
    dk.ellipse([sh[0] - u * 0.55, sh[1] - u * 1.35, sh[0] + u * 0.55, sh[1] - u * 0.05], fill=255)
    dsh.pieslice([sh[0] - u * 0.6, sh[1] - u * 1.45, sh[0] + u * 0.6, sh[1] - u * 0.35], 180, 360, fill=255)  # păr


def players(S, lst, kits, skin):
    """lst: (x, yb, h, poză, orientare, echipă)."""
    c = S.c
    for team in (0, 1):
        ims, ds = c.layer()
        imk, dk = c.layer()
        imh, dh = c.layer()
        any_ = False
        for (x, yb, h, pose, f, tm) in lst:
            if tm == team:
                d_player(ds, dk, x, yb, h, pose, f, dh)
                any_ = True
        if any_:
            km = c.tomask(imk, 0.7)
            sm = c.tomask(ims, 0.7)
            hm = c.tomask(imh, 0.7)
            c.paint(km, skin)
            c.paint(hm, S.c0 * 0.7)
            c.paint(sm, kits[team])
            allm = np.maximum(np.maximum(km, sm), hm)
            c.add(np.clip(allm - np.roll(allm, -int(S.m * 0.003), 1), 0, 1), S.L.rim, 0.5)


def ball(S, x, y, r, col, dark):
    c = S.c
    c.glow(x, y, r * 2.5, col, 0.25)
    c.disk(x, y, r, col)
    for k in range(5):
        a = k / 5 * 2 * math.pi + 0.3
        c.disk(x + math.cos(a) * r * 0.62, y + math.sin(a) * r * 0.62, r * 0.2, dark)
    c.disk(x, y, r * 0.24, dark)


def apartment_blocks(S, cam, Z, xr, hmin, hmax, col, wincol, litp, fogk=0.0, balcony=True, seed_people=False):
    """Blocuri de locuințe (P+4 ... P+10) cu ferestre în grilă și balcoane; unele ferestre luminate."""
    c, m = S.c, S.m
    im, d = c.layer()
    wim = Image.new("RGB", (S.W, S.H), (0, 0, 0))
    wd = ImageDraw.Draw(wim)
    bim, bd = c.layer()
    X = xr[0]
    wcol = tuple(int(v * 255) for v in np.clip(wincol, 0, 1))
    people = []
    while X < xr[1]:
        bw = S.r(24, 48)
        bh = S.r(hmin, hmax)
        zz = Z + S.r(-4, 6)
        x0, yb = cam.p(X, zz)
        x1, yt = cam.p(X + bw, zz, bh)
        d.rectangle([x0, yt, x1, yb], fill=255)
        d.rectangle([x0 + (x1 - x0) * 0.1, yt - cam.s(1.2, zz), x0 + (x1 - x0) * 0.22, yt], fill=255)
        floors = max(3, int(bh / 2.8))
        cols = max(3, int(bw / 3.2))
        fh = (yb - yt) / floors
        cw = (x1 - x0) / cols
        for i in range(floors - 1):
            for j in range(cols):
                wx0 = x0 + cw * (j + 0.25)
                wy0 = yt + fh * (i + 0.3)
                if S.r() < litp:
                    shade_ = S.r(0.6, 1.0)
                    wd.rectangle([wx0, wy0, wx0 + cw * 0.5, wy0 + fh * 0.45], fill=tuple(int(v * shade_) for v in wcol))
                    if seed_people and S.r() < 0.25:
                        people.append((wx0 + cw * 0.25, wy0 + fh * 0.6, fh))
            if balcony:
                for j in range(0, cols, 2):
                    bd.rectangle([x0 + cw * (j + 0.1), yt + fh * (i + 0.78), x0 + cw * (j + 1.9), yt + fh * (i + 1.0)], fill=255)
        X += bw + S.r(3, 14)
    mk = c.tomask(im, 0.6)
    colimg = np.asarray(col, F32)[None, None, :] * (0.85 + S.tex()[..., None] * 0.25)
    c.paint(mk, mix(colimg, S.L.fog, fogk))
    c.paint(c.tomask(bim, 0.5) * mk, mix(np.asarray(col, F32) * 1.25, S.L.fog, fogk))
    c.add_rgb(wim, 0.6, 0.9 * (1 - fogk * 0.6))
    c.add_rgb(wim, m * 0.006, 0.35 * (1 - fogk * 0.6))
    return people


def mesh(S, mask, col, alpha=0.5, spacing=None):
    """Plasă de sârmă (romburi) peste o zonă dată de mască."""
    c = S.c
    sp = spacing or S.m * 0.012
    k = math.pi / sp
    a = np.abs(np.sin((c.X + c.Y) * k))
    b = np.abs(np.sin((c.X - c.Y) * k))
    wire = np.maximum(smooth(0.25, 0.0, a), smooth(0.25, 0.0, b))
    c.paint(mask * wire, col, alpha)


def light_pole(S, cam, X, Z, hgt, col, on=1.0):
    c, m = S.c, S.m
    x0, y0 = cam.p(X, Z)
    x1, y1 = cam.p(X, Z, hgt)
    pw = max(3.0, cam.s(0.35, Z))
    im, d = c.layer()
    d.polygon([(x0 - pw, y0), (x1 - pw * 0.5, y1), (x1 + pw * 0.5, y1), (x0 + pw, y0)], fill=255)
    hw = cam.s(1.6, Z)
    d.rectangle([x1 - hw, y1 - hw * 0.55, x1 + hw, y1 + hw * 0.1], fill=255)
    c.paint(c.tomask(im, 0.7), mix(S.c0, S.c1, 0.2) * 0.6)
    lamps = []
    for i in range(3):
        for j in range(2):
            lx = x1 - hw * 0.7 + hw * 0.7 * i
            ly = y1 - hw * 0.35 + hw * 0.3 * j
            c.disk(lx, ly, hw * 0.18, mix(col, WHITE, 0.8 * on + 0.1))
            lamps.append((lx, ly))
    if on:
        c.glow(x1, y1 - hw * 0.2, hw * 2.5, col, 0.9 * on)
        c.glow(x1, y1 - hw * 0.2, hw * 9, col, 0.25 * on, 1.2)
    return x1, y1


def pitch(S, cam, x0, x1, z0, z1, grass, line, goals=True, stripes=8, near_goal=True):
    """Teren sintetic cu dungi, marcaje albe și porți mici cu plasă."""
    c, m = S.c, S.m
    corners = [cam.p(x0, z0), cam.p(x1, z0), cam.p(x1, z1), cam.p(x0, z1)]
    im, d = c.layer()
    d.polygon(corners, fill=255)
    pm = c.tomask(im, 0.6)
    # dungi: adâncimea Z dedusă din y
    Zs = cam.f * cam.h / np.maximum(c.Y - cam.hz, 1)
    band = (np.floor((Zs - z0) / ((z1 - z0) / stripes)) % 2)
    g = np.asarray(grass, F32)
    colimg = mix(g, g * 1.18, band[..., None] * np.ones((1, S.W, 1), F32)) * (0.88 + S.tex()[..., None] * 0.2)
    c.paint(pm, colimg)
    im, d = c.layer()
    def seg(a, b, n=12, Y=0.0):
        pts = [cam.p(a[0] + (b[0] - a[0]) * t, a[1] + (b[1] - a[1]) * t, Y) for t in np.linspace(0, 1, n)]
        d.line(pts, fill=255, width=max(2, int(m * 0.0035)))
    m_ = 0.6
    seg((x0 + m_, z0 + m_), (x1 - m_, z0 + m_))
    seg((x1 - m_, z0 + m_), (x1 - m_, z1 - m_))
    seg((x1 - m_, z1 - m_), (x0 + m_, z1 - m_))
    seg((x0 + m_, z1 - m_), (x0 + m_, z0 + m_))
    zm = (z0 + z1) / 2
    seg((x0 + m_, zm), (x1 - m_, zm))
    xc = (x0 + x1) / 2
    circ = [cam.p(xc + math.cos(a) * 3.0, zm + math.sin(a) * 3.0) for a in np.linspace(0, 2 * math.pi, 40)]
    d.line(circ, fill=255, width=max(2, int(m * 0.0035)))
    for zz, sgn in ((z0 + m_, 1), (z1 - m_, -1)):  # semicercurile de la porți
        arc = [cam.p(xc + math.cos(a) * 6.0, zz + sgn * math.sin(a) * 6.0) for a in np.linspace(0, math.pi, 24)]
        d.line(arc, fill=255, width=max(2, int(m * 0.0035)))
    c.paint(c.tomask(im, 0.7) * pm, line, 0.85)
    if goals:
        for zz, back in ((z1 - m_, 1.2), (z0 + m_, -1.2)):
            if zz < 1.5 or (back < 0 and not near_goal):
                continue
            gw, gh = 1.5, 2.0
            im, d = c.layer()
            inn, dn = c.layer()
            fl = [cam.p(xc - gw, zz), cam.p(xc - gw, zz, gh), cam.p(xc + gw, zz, gh), cam.p(xc + gw, zz)]
            bk = [cam.p(xc - gw, zz + back), cam.p(xc - gw, zz + back * 0.5, gh), cam.p(xc + gw, zz + back * 0.5, gh), cam.p(xc + gw, zz + back)]
            dn.polygon(fl[:3] + fl[3:] , fill=255)
            dn.polygon([fl[0], fl[1], bk[1], bk[0]], fill=255)
            dn.polygon([fl[3], fl[2], bk[2], bk[3]], fill=255)
            dn.polygon([fl[1], fl[2], bk[2], bk[1]], fill=255)
            d.line(fl, fill=255, width=max(3, int(cam.s(0.12, zz))))
            nm = c.tomask(inn, 0.6)
            mesh(S, nm, mix(line, WHITE, 0.3), 0.45, spacing=max(4.0, cam.s(0.2, zz)))
            c.paint(c.tomask(im, 0.6), line)
    return pm


def st_teren_cartier(S):
    c, W, H, m = S.c, S.W, S.H, S.m
    c0, c1, c2, c3 = S.P
    lay = _layout(S)
    tod = {"cover": "apus", "banner": "apus", "s1": "zi", "s2": "noapte", "s3": "apus"}[lay]
    _light(S, tod)
    L = S.L
    if tod == "zi":
        stops = [(0, mix(c0, np.array([0.35, 0.55, 0.85], F32), 0.6)), (0.6, mix(np.array([0.7, 0.8, 0.9], F32), c3, 0.2)), (1, mix(c3, WHITE, 0.4))]
    elif tod == "apus":
        stops = [(0, mix(c0, np.array([0.25, 0.3, 0.55], F32), 0.5)), (0.45, mix(np.array([0.85, 0.45, 0.4], F32), c3, 0.3)), (0.75, mix(c3, WHITE, 0.25)), (1, c3)]
    else:
        stops = [(0, c0 * 0.5), (0.7, mix(c0, np.array([0.25, 0.3, 0.5], F32), 0.5)), (1, mix(c0, c3, 0.2))]
    c.vgrad(stops)
    if tod == "noapte":
        stars(S, H * 0.5, 120)
    grass = c1 * (0.95 if tod != "noapte" else 0.75)
    line = mix(c2, WHITE, 0.2)
    block = mix(c0, np.array([0.55, 0.5, 0.48], F32), 0.35 if tod == "zi" else 0.2) * (1.0 if tod != "noapte" else 0.7)
    win = mix(c3, WHITE, 0.25)
    kits = [mix(c1, WHITE, 0.15), mix(c2, WHITE, 0.0) * 0.95]
    skin = mix(np.array([0.85, 0.62, 0.48], F32), c0, 0.35)
    asphalt = mix(c0, np.array([0.3, 0.3, 0.32], F32), 0.4)
    if lay == "cover":
        cam = Cam(W * 0.5, H * 0.42, W * 1.0, 1.1)
        sun(S, W * 0.7, H * 0.36, m * 0.05, k=0.8)
        apartment_blocks(S, cam, 120, (-80, 80), 25, 38, mix(block, L.fog, 0.4), win, 0.15, fogk=0.35)
        apartment_blocks(S, cam, 62, (-60, 40), 14, 30, block, win, 0.3, balcony=True)
        im, d = c.layer()
        d.rectangle([0, cam.p(0, 40)[1], W, H], fill=255)
        c.paint(c.tomask(im, 0.5), asphalt)
        pitch(S, cam, -10, 10, 3.0, 34, grass, line, near_goal=False)
        im, d = c.layer()  # gardul de plasă din spatele terenului
        a, b = cam.p(-60, 34.5), cam.p(60, 34.5, 4.5)
        d.rectangle([0, b[1], W, a[1]], fill=255)
        fm = c.tomask(im, 0.5)
        mesh(S, fm, mix(c2, c0, 0.15), 0.8, m * 0.012)
        for k in range(-6, 7):
            px, py = cam.p(k * 4.0, 34.5)
            c.paint(c.tomask(_rect(S, px - 2, b[1], px + 2, py), 0.5), c0 * 0.6)
        lx, ly = light_pole(S, cam, -11.5, 20, 11, mix(c3, WHITE, 0.5), 1.0)
        bm = _beam(S, lx, ly, math.pi * 0.36, H * 0.6, 0.25)
        c.add(bm, mix(c3, WHITE, 0.5), 0.35)
        light_pole(S, cam, 11.5, 30, 11, mix(c3, WHITE, 0.5), 0.7)
        players(S, [(W * 0.5, H * 0.62, H * 0.3, 1, 1, 0), (W * 0.82, H * 0.52, H * 0.1, 0, -1, 1),
                    (W * 0.2, H * 0.5, H * 0.08, 0, 1, 0), (W * 0.36, H * 0.49, H * 0.06, 0, -1, 1)], kits, skin)
        ball(S, W * 0.75, H * 0.3, m * 0.032, mix(c2, WHITE, 0.5), c0)
        im, d = c.layer()
        for k in range(6):
            d.line([(W * 0.68 - k * m * 0.03, H * 0.33 + k * m * 0.012), (W * 0.74 - k * m * 0.01, H * 0.305)], fill=150, width=2)
        c.add(c.tomask(im, 2), mix(c3, WHITE, 0.4), 0.35)
    elif lay == "s1":
        # cameră ridicată deasupra terenului; blocurile împrejur, două echipe
        cam = Cam(W * 0.5, H * 0.1, W * 0.78, 12.0)
        apartment_blocks(S, cam, 95, (-120, 120), 25, 40, block, win, 0.06)
        im, d = c.layer()
        d.rectangle([0, cam.p(0, 90)[1], W, H], fill=255)
        c.paint(c.tomask(im, 0.5), asphalt * (0.9 + S.tex()[..., None] * 0.2))
        im, d = c.layer()  # copaci de cartier pe margini
        for k in range(8):
            X = S.r(-30, -14) if k % 2 else S.r(14, 30)
            Z = S.r(25, 85)
            x_, y_ = cam.p(X, Z)
            round_tree(d, x_, y_, cam.s(7, Z), cam.s(5, Z), S.rng)
        c.paint(c.tomask(im, 0.6), mix(c1, c0, 0.5) * (0.8 + S.tex()[..., None] * 0.3))
        pitch(S, cam, -10, 10, 18, 62, grass, line)
        im, d = c.layer()
        a1, a2, a3, a4 = cam.p(-11, 17), cam.p(11, 17), cam.p(11, 63), cam.p(-11, 63)
        b1, b2, b3, b4 = cam.p(-11, 17, 4), cam.p(11, 17, 4), cam.p(11, 63, 4), cam.p(-11, 63, 4)
        for q in ([a4, a3, b3, b4], [a1, a4, b4, b1], [a2, a3, b3, b2]):
            d.polygon(q, fill=255)
        mesh(S, c.tomask(im, 0.5), mix(c2, c0, 0.2), 0.5, m * 0.008)
        im, d = c.layer()
        for (p, q) in ((a4, b4), (a3, b3), (a1, b1), (a2, b2)):
            d.line([p, q], fill=255, width=4)
        d.line([b1, b4, b3, b2], fill=255, width=3)
        c.paint(c.tomask(im, 0.5), c0 * 0.7)
        pl = []
        for k in range(10):
            X, Z = S.r(-8, 8), S.r(22, 58)
            x_, y_ = cam.p(X, Z)
            pl.append((x_, y_, cam.s(1.8, Z) * 1.3, 0, 1 if S.r() < 0.5 else -1, k % 2))
        pl.sort(key=lambda q: q[1])
        players(S, pl, kits, skin)
        bx, by = cam.p(1, 36)
        ball(S, bx, by - m * 0.01, m * 0.008, mix(c2, WHITE, 0.5), c0)
        for X, Z in ((-12, 18), (12, 18), (-12, 62), (12, 62)):
            light_pole(S, cam, X, Z, 10, mix(c3, WHITE, 0.5), 0.2)
    elif lay == "s2":
        # noapte: mingea în plasa porții mici, golgheterul alunecă, vecinii privesc de la balcoane
        cam = Cam(W * 0.42, H * 0.3, W * 0.8, 1.6)
        people = apartment_blocks(S, cam, 40, (-40, 40), 22, 34, block, win, 0.45, seed_people=True)
        im, d = c.layer()
        for (x_, y_, fh) in people:
            d.ellipse([x_ - fh * 0.08, y_ - fh * 0.42, x_ + fh * 0.08, y_ - fh * 0.25], fill=255)
            d.rectangle([x_ - fh * 0.12, y_ - fh * 0.25, x_ + fh * 0.12, y_], fill=255)
        c.paint(c.tomask(im, 0.5), c0 * 0.4)
        im, d = c.layer()
        d.rectangle([0, cam.p(0, 30)[1], W, H], fill=255)
        c.paint(c.tomask(im, 0.5), asphalt * 0.6)
        pitch(S, cam, -10, 10, 1.0, 10, grass, line, goals=True, near_goal=False)
        im, d = c.layer()
        a, b = cam.p(-40, 11.5), cam.p(40, 11.5, 4)
        d.rectangle([0, b[1], W, a[1]], fill=255)
        mesh(S, c.tomask(im, 0.5), mix(c2, c0, 0.4), 0.45, m * 0.01)
        lx, ly = light_pole(S, cam, 7, 12, 9, mix(c3, WHITE, 0.6), 1.0)
        c.add(_beam(S, lx, ly, math.pi * 0.62, H * 0.9, 0.3), mix(c3, WHITE, 0.5), 0.3)
        gx, gy = cam.p(0.7, 10.2, 0.9)
        gx -= W * 0.05
        ball(S, gx + W * 0.05, gy, m * 0.03, mix(c2, WHITE, 0.6), c0)
        im, d = c.layer()
        for k in range(6):
            r_ = m * (0.03 + 0.02 * k)
            d.arc([gx + W * 0.05 - r_, gy - r_ * 0.7, gx + W * 0.05 + r_, gy + r_ * 0.7], 200, 340, fill=180, width=2)
        c.add(c.tomask(im, 1.5), mix(c3, WHITE, 0.6), 0.3)
        players(S, [(W * 0.74, H * 0.86, H * 0.42, 2, -1, 0), (W * 0.2, H * 0.8, H * 0.3, 0, 1, 1)], kits, skin)
    else:  # s3
        # de după gard, la apus: plasa în prim-plan, meciul dincolo de ea
        cam = Cam(W * 0.5, H * 0.45, W * 0.9, 1.7)
        sun(S, W * 0.25, H * 0.4, m * 0.06, k=0.9)
        apartment_blocks(S, cam, 70, (-90, 90), 16, 30, block, win, 0.2, fogk=0.15)
        im, d = c.layer()
        d.rectangle([0, cam.p(0, 60)[1], W, H], fill=255)
        c.paint(c.tomask(im, 0.5), asphalt)
        pitch(S, cam, -10, 10, 6, 46, grass, line, near_goal=False)
        pl = []
        for k in range(8):
            X, Z = S.r(-8, 8), S.r(10, 40)
            x_, y_ = cam.p(X, Z)
            pl.append((x_, y_, cam.s(1.8, Z) * 1.25, 0, 1 if S.r() < 0.5 else -1, k % 2))
        pl.sort(key=lambda q: q[1])
        players(S, pl, kits, skin)
        bx, by = cam.p(-1, 18)
        ball(S, bx, by - m * 0.01, m * 0.01, mix(c2, WHITE, 0.5), c0)
        light_pole(S, cam, -12, 30, 11, mix(c3, WHITE, 0.5), 0.6)
        light_pole(S, cam, 12, 12, 11, mix(c3, WHITE, 0.5), 0.6)
        im, d = c.layer()
        d.rectangle([0, 0, W, H], fill=255)
        mesh(S, c.tomask(im), c0 * 0.5, 0.6, m * 0.06)
        im, d = c.layer()
        for xx in (W * 0.08, W * 0.92):
            d.rectangle([xx - m * 0.012, 0, xx + m * 0.012, H], fill=255)
        d.rectangle([0, H * 0.12, W, H * 0.12 + m * 0.012], fill=255)
        c.paint(c.tomask(im, 0.6), c0 * 0.5)
    particles(S, 60, (0, 0, W, H * 0.6), 1, m * 0.003, mix(c3, WHITE, 0.5), 0.5, blur=1.2)
    c.vignette(0.3)


def _rect(S, x0, y0, x1, y1):
    im, d = S.c.layer()
    d.rectangle([min(x0, x1), min(y0, y1), max(x0, x1), max(y0, y1)], fill=255)
    return im



# --- serpentine de munte și mașini de raliu --------------------------------
def _xf(x, y, L, ang, sq=1.0):
    """Transformă puncte locale (u înainte, v lateral; unități = L) în coordonate de ecran."""
    ca, sa = math.cos(ang), math.sin(ang)
    def f(u, v):
        return (x + (u * ca - v * sa) * L, y + (u * sa + v * ca) * L * sq)
    return f


def car_top(S, x, y, L, ang, body, stripe, sq=1.0, lights=True, drift=0.0):
    """Mașină de raliu văzută de sus (lungime L, orientare ang): caroserie, dungă, parbriz, roți."""
    c, m = S.c, S.m
    x, y, L, ang = float(x), float(y), float(L), float(ang)
    T = _xf(x, y, L, ang + drift, sq)
    ib, db = c.layer()
    iw, dw = c.layer()
    isr, dsr = c.layer()
    ik, dk = c.layer()
    for (u, v) in ((0.3, -0.27), (0.3, 0.27), (-0.32, -0.27), (-0.32, 0.27)):  # roți
        dk.polygon([T(u - 0.1, v - 0.05), T(u + 0.1, v - 0.05), T(u + 0.1, v + 0.05), T(u - 0.1, v + 0.05)], fill=255)
    pts = []
    for a in np.linspace(0, 2 * math.pi, 40):
        cu, sv = math.cos(a), math.sin(a)
        u = 0.5 * np.sign(cu) * abs(cu) ** 0.35
        v = 0.24 * np.sign(sv) * abs(sv) ** 0.35
        pts.append(T(u, v))
    db.polygon(pts, fill=255)
    dsr.polygon([T(0.5, -0.05), T(-0.5, -0.05), T(-0.5, 0.05), T(0.5, 0.05)], fill=255)
    dw.polygon([T(0.2, -0.17), T(0.08, -0.19), T(0.08, 0.19), T(0.2, 0.17)], fill=255)
    dw.polygon([T(-0.2, -0.16), T(-0.28, -0.15), T(-0.28, 0.15), T(-0.2, 0.16)], fill=255)
    dk.polygon([T(-0.47, -0.26), T(-0.53, -0.26), T(-0.53, 0.26), T(-0.47, 0.26)], fill=255)  # eleron
    c.paint(c.tomask(ik, 0.6), BLACK + 0.05)
    bm = c.tomask(ib, 0.7)
    c.paint(bm, body)
    c.add(np.clip(bm - np.roll(bm, int(m * 0.003), 0), 0, 1), WHITE, 0.25)
    c.paint(c.tomask(isr, 0.6) * bm, stripe)
    c.paint(c.tomask(iw, 0.6), mix(S.c0, S.c1, 0.4) * 0.8)
    c.paint(c.tomask(ik, 0.6) * (1 - bm), BLACK + 0.05)
    if lights:
        for v in (-0.17, 0.17):
            hx, hy = T(0.5, v)
            c.glow(hx, hy, L * 0.06, mix(S.c3, WHITE, 0.85), 1.0)
            bmk = _beam(S, hx, hy, math.atan2(math.sin(ang + drift) * sq, math.cos(ang + drift)), L * 2.2, 0.22)
            c.add(bmk, mix(S.c3, WHITE, 0.8), 0.35)
        for v in (-0.18, 0.18):
            tx, ty = T(-0.5, v)
            c.glow(tx, ty, L * 0.04, np.array([1.0, 0.15, 0.1], F32), 0.9)


def car_rear(S, cx, cyb, cw, body, stripe, lights=True):
    """Mașină de raliu văzută din spate: caroserie, lunetă, eleron, roți late, stopuri."""
    c, m = S.c, S.m
    ch = cw * 0.5
    im, d = c.layer()
    d.rounded_rectangle([cx - cw / 2, cyb - ch * 0.78, cx + cw / 2, cyb - ch * 0.12], radius=ch * 0.18, fill=255)
    d.polygon([(cx - cw * 0.38, cyb - ch * 0.76), (cx - cw * 0.27, cyb - ch * 1.2), (cx + cw * 0.27, cyb - ch * 1.2), (cx + cw * 0.38, cyb - ch * 0.76)], fill=255)
    d.rectangle([cx - cw * 0.5, cyb - ch * 1.18, cx + cw * 0.5, cyb - ch * 1.08], fill=255)
    for sgn in (-1, 1):
        d.rectangle([cx + sgn * cw * 0.33 - cw * 0.02, cyb - ch * 1.12, cx + sgn * cw * 0.33 + cw * 0.02, cyb - ch * 0.9], fill=255)
    bm = c.tomask(im, 0.8)
    c.paint(bm, body * (0.6 + 0.5 * smooth(cyb, cyb - ch * 1.2, c.Y))[..., None])
    im, d = c.layer()
    d.rectangle([cx - cw * 0.07, cyb - ch * 1.2, cx + cw * 0.07, cyb - ch * 0.12], fill=255)
    c.paint(c.tomask(im, 0.6) * bm, stripe)
    im, d = c.layer()
    d.polygon([(cx - cw * 0.31, cyb - ch * 0.82), (cx - cw * 0.23, cyb - ch * 1.1), (cx + cw * 0.23, cyb - ch * 1.1), (cx + cw * 0.31, cyb - ch * 0.82)], fill=255)
    c.paint(c.tomask(im, 0.6), mix(S.c0, S.c1, 0.4) * 0.7)
    for sgn in (-1, 1):
        im, d = c.layer()
        d.rounded_rectangle([cx + sgn * cw * 0.4 - cw * 0.1, cyb - ch * 0.42, cx + sgn * cw * 0.4 + cw * 0.1, cyb + ch * 0.02], radius=cw * 0.03, fill=255)
        c.paint(c.tomask(im, 0.6), BLACK + 0.04)
        lx = cx + sgn * cw * 0.33
        im, d = c.layer()
        d.rectangle([lx - cw * 0.09, cyb - ch * 0.66, lx + cw * 0.09, cyb - ch * 0.54], fill=255)
        c.paint(c.tomask(im, 0.6), np.array([1.0, 0.35, 0.25], F32))
        if lights:
            c.glow(lx, cyb - ch * 0.6, cw * 0.09, np.array([1.0, 0.2, 0.1], F32), 1.0, sy=0.5)
    c.add(np.clip(bm - np.roll(bm, int(m * 0.004), 0), 0, 1), S.L.rim, 0.6)


def switchbacks(S, cx, ybot, ytop, half_bot, half_top, n, w_bot, w_top, drop=0.25):
    """Drum în serpentine pe un versant: întoarce lista (x, y, lățime, vector exterior, e_ac_de_păr)."""
    pts = []
    span = (ybot - ytop) / n
    y = ybot
    side = -1
    for i in range(n):
        r = span * (1 - drop) / 2
        xa, xb = -side, side
        for t in np.linspace(0, 1, 16, endpoint=False):
            pts.append((xa + (xb - xa) * t, y - span * drop * t, (0.0, 1.0), False))
        y -= span * drop
        cyy = y - r
        for a in np.linspace(math.pi / 2, -math.pi / 2, 14, endpoint=False):
            ux = math.cos(a) * side
            pts.append((xb + ux * 0.0, cyy + math.sin(a) * r, (ux, math.sin(a)), True, r))
        y -= 2 * r
        side = -side
    out = []
    for p in pts:
        u, yy, nv, hp = p[0], p[1], p[2], p[3]
        k = (yy - ytop) / (ybot - ytop)
        half = half_top + (half_bot - half_top) * k
        w = w_top + (w_bot - w_top) * k
        x = cx + u * half
        if hp:
            x += nv[0] * p[4] * 1.6 * (0.6 + 0.4 * k)
        out.append((x, yy, w, nv, hp))
    return out


def draw_road(S, path, asphalt, edge, rail=None, dashes=True):
    c, m = S.c, S.m
    ie, de = c.layer()
    ia, da = c.layer()
    idd, dd = c.layer()
    ir, dr = c.layer()
    for i in range(len(path) - 1):
        (x0, y0, w0, n0, h0), (x1, y1, w1, n1, h1) = path[i], path[i + 1]
        de.line([(x0, y0), (x1, y1)], fill=255, width=int(w0 * 1.18) + 1)
        de.ellipse([x0 - w0 * 0.59, y0 - w0 * 0.59, x0 + w0 * 0.59, y0 + w0 * 0.59], fill=255)
        da.line([(x0, y0), (x1, y1)], fill=255, width=int(w0) + 1)
        da.ellipse([x0 - w0 * 0.5, y0 - w0 * 0.5, x0 + w0 * 0.5, y0 + w0 * 0.5], fill=255)
        if dashes and i % 3 == 0:
            dd.line([(x0, y0), (x1, y1)], fill=255, width=max(1, int(w0 * 0.06)))
        if rail is not None:
            o0 = (x0 + n0[0] * w0 * 0.72, y0 + n0[1] * w0 * 0.6)
            o1 = (x1 + n1[0] * w1 * 0.72, y1 + n1[1] * w1 * 0.6)
            if n0[0] * n1[0] + n0[1] * n1[1] > 0.6:
                dr.line([o0, o1], fill=255, width=max(2, int(w0 * 0.09)))
            if i % 2 == 0:
                dr.line([o0, (o0[0], o0[1] + w0 * 0.25)], fill=255, width=max(2, int(w0 * 0.06)))
    em = c.tomask(ie, 0.7)
    am = c.tomask(ia, 0.7)
    c.paint(em, edge)
    c.paint(am, np.asarray(asphalt, F32)[None, None, :] * (0.85 + S.tex()[..., None] * 0.3))
    c.paint(c.tomask(idd, 0.5) * am, edge, 0.7)
    if rail is not None:
        c.paint(c.tomask(ir, 0.6), rail)
    return np.maximum(em, c.tomask(ir, 0.6))


def slope_pines(S, n, box, avoid, col, hmin, hmax):
    c = S.c
    im, d = c.layer()
    x0, y0, x1, y1 = box
    for _ in range(n):
        x, y = S.r(x0, x1), S.r(y0, y1)
        xi, yi = int(np.clip(x, 0, S.W - 1)), int(np.clip(y, 0, S.H - 1))
        if avoid is not None and avoid[yi, xi] > 0.05:
            continue
        k = (y - y0) / max(1, (y1 - y0))
        hh = hmin + (hmax - hmin) * k
        pine(d, x, y, hh, hh * 0.5)
    tm = c.tomask(im, 0.6)
    if avoid is not None:
        tm = tm * (1 - np.clip(avoid * 1.5, 0, 1))
    c.paint(tm, np.asarray(col, F32)[None, None, :] * (0.8 + S.tex()[..., None] * 0.35))
    return tm


def st_serpentine(S):
    c, W, H, m = S.c, S.W, S.H, S.m
    c0, c1, c2, c3 = S.P
    lay = _layout(S)
    tod = {"cover": "apus", "banner": "apus", "s1": "apus", "s2": "apus", "s3": "zi"}[lay]
    _light(S, tod)
    L = S.L
    body = mix(c3, np.array([1.0, 0.45, 0.1], F32), 0.3)
    stripe = mix(c2, WHITE, 0.6)
    asphalt = mix(c0, c1, 0.45)
    edge = mix(c2, WHITE, 0.4) * 0.9
    rail = mix(c2, WHITE, 0.3)
    pinec = mix(c0, np.array([0.12, 0.25, 0.18], F32), 0.6)
    slope = mix(np.array([0.2, 0.32, 0.22], F32), c1, 0.45)
    if lay == "s3":
        # vedere de sus (dronă) asupra unui singur ac de păr, cu mașina în derapaj
        c.a[:] = slope * 0.85
        c.a *= (0.85 + S.tex() * 0.3)[..., None]
        n = fbm2d(S.rng, W, H, m * 0.15, 4)
        c.a *= (0.85 + 0.25 * n)[..., None]
        path = []
        R = H * 0.26
        cx_, cy_ = W * 0.58, H * 0.4
        for x in np.linspace(-W * 0.1, cx_, 30, endpoint=False):
            path.append((x, cy_ + R + (cx_ - x) * 0.08, H * 0.13, (0.0, 1.0), False))
        for a in np.linspace(math.pi / 2, -math.pi / 2, 40, endpoint=False):
            path.append((cx_ + math.cos(a) * R * 1.05, cy_ + math.sin(a) * R, H * 0.13, (math.cos(a), math.sin(a)), True))
        for x in np.linspace(cx_, -W * 0.1, 30):
            path.append((x, cy_ - R - (cx_ - x) * 0.12, H * 0.13, (0.0, -1.0), False))
        rm = draw_road(S, path, asphalt, edge, rail=None)
        im, d = c.layer()  # parapet pe exteriorul curbei
        for a in np.linspace(math.pi * 0.62, -math.pi * 0.62, 60):
            d.ellipse([cx_ + math.cos(a) * R * 1.05 * 1.42 - 6, cy_ + math.sin(a) * R * 1.32 - 6,
                       cx_ + math.cos(a) * R * 1.05 * 1.42 + 6, cy_ + math.sin(a) * R * 1.32 + 6], fill=255)
        pts = [(cx_ + math.cos(a) * R * 1.05 * 1.42, cy_ + math.sin(a) * R * 1.32) for a in np.linspace(math.pi * 0.62, -math.pi * 0.62, 60)]
        d.line(pts, fill=255, width=int(m * 0.012))
        c.paint(c.tomask(im, 0.7), rail)
        im, d = c.layer()  # urme de frână
        for off in (-0.05, 0.05):
            pts = [(cx_ + math.cos(a) * R * (0.95 + off), cy_ + math.sin(a) * R * (0.92 + off)) for a in np.linspace(math.pi * 0.45, -math.pi * 0.05, 30)]
            d.line(pts, fill=255, width=int(m * 0.008))
        c.paint(c.tomask(im, 1.5), c0 * 0.6, 0.6)
        im, d = c.layer()  # brazi văzuți de sus: stele verzi
        for _ in range(150):
            x, y = S.r(0, W), S.r(0, H)
            if rm[int(y), int(x)] > 0.05 or (abs(x - cx_) < R * 1.6 and abs(y - cy_) < R * 1.5 and ((x - cx_) / (R * 1.6)) ** 2 + ((y - cy_) / (R * 1.4)) ** 2 < 1):
                continue
            r = m * S.r(0.025, 0.05)
            pts = []
            for k in range(16):
                a = k / 16 * 2 * math.pi
                rr = r * (1.0 if k % 2 == 0 else 0.6)
                pts.append((x + math.cos(a) * rr, y + math.sin(a) * rr))
            d.polygon(pts, fill=255)
        tm = c.tomask(im, 0.7)
        c.paint(np.clip(tm * 3, 0, 1) * 0.0 + tm, pinec * (0.8 + S.tex()[..., None] * 0.4))
        sh = np.clip(np.roll(np.roll(tm, int(m * 0.012), 0), int(m * 0.012), 1) - tm, 0, 1)
        c.paint(sh, BLACK, 0.35)
        c.add(np.clip(tm - np.roll(np.roll(tm, int(m * 0.006), 0), int(m * 0.006), 1), 0, 1), mix(L.sun, c3, 0.3), 0.25)
        ax, ay = cx_ + R * 1.0, cy_ + R * 0.1
        car_top(S, ax, ay, m * 0.2, -math.pi / 2 - 0.3, body, stripe, 1.0, lights=False, drift=0.5)
        particles(S, 60, (ax - m * 0.12, ay + m * 0.02, ax + m * 0.08, ay + m * 0.2), m * 0.004, m * 0.012, mix(c2, WHITE, 0.2), 0.6, blur=2, add=False)
        c.vignette(0.35)
        return
    # cer de apus, munți în planuri
    hz = H * {"cover": 0.3, "banner": 0.4, "s1": 0.38, "s2": 0.3}[lay]
    c.vgrad([(0, L.top), (hz / H, mix(L.bot, c3, 0.35)), (1, L.bot)])
    sx = W * {"cover": 0.7, "banner": 0.75, "s1": 0.3, "s2": 0.8}[lay]
    sun(S, sx, hz - H * 0.04, m * 0.04, color=mix(c3, WHITE, 0.4), k=1.0)
    clouds(S, H * 0.02, hz * 0.9, mix(c3, c2, 0.5), 0.5, 0.55, 6, shade=mix(L.top, c1, 0.4))
    for i in range(3):
        y = ridge_y(S, hz + H * 0.03 * i, H * (0.16 - 0.04 * i), W * (0.4 - 0.08 * i), ridged=True)
        mk = paint_ridge(S, y, mix(mix(c1, c0, 0.3 + 0.2 * i), L.fog, 0.6 - 0.2 * i), 0.12, rim=mix(c3, c2, 0.3) * 0.7, slope_k=0.3)
        if i == 0:
            snow = (c.Y - y[None, :]) < H * 0.04 * (0.4 + S.tex())
            c.paint(mk * snow, mix(c2, L.fog, 0.3), 0.8)
        fog_band(S, hz + H * 0.03 * i + H * 0.03, H * 0.03, L.fog, 0.45)
    if lay in ("cover", "s2", "banner"):
        # versantul cu serpentine, văzut de sus și din față
        top_y = H * (0.32 if lay == "cover" else 0.36)
        im, d = c.layer()
        d.polygon([(-W * 0.1, H), (-W * 0.1, top_y + H * 0.05), (W * 0.3, top_y), (W * 0.7, top_y - H * 0.02), (W * 1.1, top_y + H * 0.06), (W * 1.1, H)], fill=255)
        fm = c.tomask(im, 2)
        face = slope * (0.75 + S.tex()[..., None] * 0.35) * (0.7 + 0.4 * smooth(H, top_y, c.Y))[..., None]
        c.paint(fm, mix(face, L.fog, 0.15))
        if lay == "cover":
            path = switchbacks(S, W * 0.5, H * 0.98, H * 0.36, W * 0.3, W * 0.2, 5, m * 0.08, m * 0.028, drop=0.18)
        else:
            path = switchbacks(S, W * 0.5, H * 1.02, H * 0.4, W * 0.3, W * 0.18, 4, m * 0.085, m * 0.028, drop=0.15)
        rm = draw_road(S, path, asphalt, edge, rail=rail)
        slope_pines(S, 500 if lay == "cover" else 650, (0, top_y + H * 0.02, W, H), rm, pinec, m * 0.025, m * 0.11)
        fog_band(S, top_y + H * 0.08, H * 0.04, L.fog, 0.3)
        # mașina, pe un ac de păr
        tx_, ty_ = {"cover": (0.75, 0.47), "banner": (0.7, 0.62), "s2": (0.6, 0.62)}[lay]
        hp_only = lay == "cover"
        k = min((i for i in range(len(path) - 1) if path[i][4] or not hp_only),
                key=lambda i: (path[i][0] - W * tx_) ** 2 + (path[i][1] - H * ty_) ** 2)
        x, y, w, nv, _ = path[k]
        x2, y2 = path[k + 1][0], path[k + 1][1]
        ang = math.atan2(y2 - y, x2 - x)
        cl = w * (2.8 if lay == "cover" else 2.4)
        car_top(S, x, y, cl, ang, body, stripe, 0.75, lights=True, drift=0.35)
        particles(S, 40, (x - cl, y - cl * 0.3, x + cl * 0.3, y + cl * 0.6), m * 0.003, m * 0.01, mix(c2, c1, 0.3), 0.5, blur=2, add=False)
        if lay in ("s2", "banner"):
            k2 = min(range(len(path) - 1), key=lambda i: (path[i][0] - W * 0.35) ** 2 + (path[i][1] - H * 0.48) ** 2)
            car_top(S, path[k2][0], path[k2][1], path[k2][2] * 2.0, math.atan2(path[k2 + 1][1] - path[k2][1], path[k2 + 1][0] - path[k2][0]),
                    mix(c2, WHITE, 0.3), body, 0.75, lights=True)
    else:  # s1: cameră de urmărire, mașina din spate iese dintr-un ac de păr
        hz2 = H * 0.5
        im, d = c.layer()
        d.polygon([(-W * 0.1, H), (-W * 0.1, H * 0.42), (W * 0.5, H * 0.38), (W * 1.1, H * 0.45), (W * 1.1, H)], fill=255)
        fm = c.tomask(im, 2)
        c.paint(fm, mix(slope * (0.75 + S.tex()[..., None] * 0.35), L.fog, 0.2))
        up = switchbacks(S, W * 0.45, H * 0.6, H * 0.42, W * 0.25, W * 0.18, 2, m * 0.04, m * 0.02, drop=0.2)
        rm1 = draw_road(S, up, asphalt, edge, rail=rail)
        # drumul din fața mașinii, în perspectivă (rând cu rând), care cotește spre acul de păr
        y0r = int(H * 0.6)
        hh = H - y0r
        v = np.linspace(0.0001, 1, hh, dtype=F32)[:, None]
        z = 1 / (v + 0.04)
        sx0 = up[0][0]
        center = W * 0.52 + (sx0 - W * 0.52) * (1 - v) ** 2.2 - W * 0.12 * np.sin(v * math.pi) * (1 - v)
        half = W * (0.012 + 0.42 * v ** 1.15)
        dx_ = np.abs(c.X - center) / half
        road = (dx_ < 1).astype(F32)
        tex = S.tex()[y0r:]
        out = np.asarray(asphalt, F32) * (0.85 + tex[..., None] * 0.3)
        edgel = ((dx_ > 0.88) & (dx_ < 0.94)).astype(F32)
        dash = ((dx_ < 0.025) & ((np.floor(z * 0.9) % 2) == 0)).astype(F32)
        sub = c.a[y0r:]
        sub += (out - sub) * road[..., None]
        sub += (np.asarray(edge, F32) - sub) * (np.maximum(edgel, dash) * road)[..., None]
        rm2 = np.zeros((H, W), F32)
        rm2[y0r:] = np.clip(road + (dx_ < 1.4), 0, 1)
        im, d = c.layer()  # parapetul din dreapta: stâlpi și balustradă
        rail_pts = []
        for j in range(0, hh, 2):
            xr = float(center[j, 0] + half[j, 0] * 1.12)
            rail_pts.append((xr, y0r + j - half[j, 0] * 0.12))
            if int(z[j, 0] * 1.3) != int(z[min(j + 2, hh - 1), 0] * 1.3):
                d.line([(xr, y0r + j), (xr, y0r + j - half[j, 0] * 0.2)], fill=255, width=max(2, int(half[j, 0] * 0.02)))
        d.line(rail_pts, fill=255, width=max(2, int(m * 0.006)))
        c.paint(c.tomask(im, 0.7), rail)
        rm = np.maximum(rm1, rm2)
        slope_pines(S, 600, (0, H * 0.4, W, H * 0.98), rm, pinec, m * 0.02, m * 0.2)
        fog_band(S, H * 0.5, H * 0.05, L.fog, 0.35)
        car_rear(S, W * 0.52, H * 0.9, m * 0.5, body, stripe)
        particles(S, 80, (W * 0.25, H * 0.8, W * 0.8, H), m * 0.003, m * 0.01, mix(c2, c1, 0.4), 0.5, blur=2, add=False)
    particles(S, 80, (0, 0, W, H), 1, m * 0.003, mix(c3, WHITE, 0.5), 0.4, blur=1.2)
    c.vignette(0.3)



# --- raliu prin deșert -----------------------------------------------------
def dune_ridge(S, base, amp, freq, lit, shd, fog, depth, flip=False, crest=None):
    """O dună cu creastă: latura luminată și latura umbrită. Întoarce profilul y."""
    c, W, H = S.c, S.W, S.H
    xs = np.arange(W, dtype=F32)
    y = base - amp * (np.sin(xs / W * freq + S.r(0, 6)) * 0.6 + fbm1d(S.rng, W, W * 0.3, 3) * 0.8)
    if crest is not None:  # o creastă mai înaltă într-un punct dat (pentru săritura mașinii)
        cx_, cy_, cw_ = crest
        y = np.minimum(y, cy_ + ((xs - cx_) / cw_) ** 2 * H * 0.2)
        kz = max(5, int(W / 10))  # netezire largă: fără cute verticale la îmbinarea cu parabola
        y = np.convolve(np.pad(y, kz, mode="edge"), np.ones(kz, F32) / kz, mode="same")[kz:-kz]
    kk = max(41, int(W / 25)) if crest is None else max(41, int(W / 6))
    sl = np.convolve(np.gradient(y), np.ones(kk, F32) / kk, mode="same")
    side = smooth(-0.12, 0.12, -sl if not flip else sl)[None, :]
    dist = np.clip(c.Y - y[None, :], 0, None)
    k = side * np.exp(-dist / (H * 0.07)) + (1 - np.exp(-dist / (H * 0.07))) * 0.55
    colimg = mix(np.asarray(shd, F32), np.asarray(lit, F32), k[..., None])
    kr = max(9, int(W / 6))
    ysm = np.convolve(np.pad(y, kr, mode="edge"), np.ones(kr, F32) / kr, mode="same")[kr:-kr]
    rip = np.sin((c.Y - ysm[None, :] * 0.6) * 0.22 + c.X * 0.018) * 0.035 * (1 - depth)
    colimg = colimg * (1 + rip[..., None] + (S.tex()[..., None] - 0.5) * 0.1)
    colimg = mix(colimg, np.asarray(fog, F32), depth * 0.6)
    c.paint(ridge_mask(S, y), colimg)
    rim = np.clip(1 - dist / (S.m * 0.004), 0, 1) * ridge_mask(S, y)
    c.add(rim, np.asarray(lit, F32), 0.25 * (1 - depth))
    return y


def dust_trail(S, x, y, dirx, length, height, lit, shade, alpha=0.9, r0=None):
    """Trena de praf ridicată de roți: se lărgește și se ridică în spatele vehiculului."""
    c, m = S.c, S.m
    r0 = r0 or length * 0.06
    im, d = c.layer()
    n = 46
    blobs = []
    for i in range(n):
        t = i / (n - 1)
        cx = x - dirx * length * t + S.r(-0.03, 0.03) * length
        cy = y - height * t ** 0.8 - S.r(0, 0.4) * r0
        r = r0 * (1 + 4.5 * t ** 0.9) * S.r(0.7, 1.15)
        blobs.append((t, cx, cy, r))
    for (t, cx, cy, r) in blobs[::-1]:  # din coadă spre roți: norii denși de lângă roți rămân deasupra
        d.ellipse([cx - r * 1.3, cy - r, cx + r * 1.3, cy + r * 0.8], fill=int(40 + 215 * (1 - t) ** 0.7))
    mk = c.tomask(im, length * 0.02)
    bx0, bx1 = int(max(0, min(x, x - dirx * length) - length * 0.4)), int(min(S.W, max(x, x - dirx * length) + length * 0.4))
    by0, by1 = int(max(0, y - height - length * 0.5)), int(min(S.H, y + length * 0.2))
    if bx1 > bx0 and by1 > by0:
        nz = fbm2d(S.rng, bx1 - bx0, by1 - by0, max(4.0, length * 0.06), 4)
        mk[by0:by1, bx0:bx1] *= 0.55 + 0.7 * nz
    lt = smooth(y, y - height * 1.2, c.Y)
    colimg = mix(np.asarray(shade, F32), np.asarray(lit, F32), lt[..., None] * np.ones((1, S.W, 1), F32))
    c.paint(np.clip(mk, 0, 1), colimg, alpha)


def car_side(S, x, yb, L, f=1, tilt=0.0, body=None, accent=None, lights=False, wheel_drop=0.0):
    """Mașină de raliu-raid văzută din lateral: caroserie înaltă, roți mari, bară de proiectoare."""
    c, m = S.c, S.m
    c0, c1, c2, c3 = S.P
    body = mix(WHITE, c3, 0.25) if body is None else body
    accent = c1 if accent is None else accent

    def P(u, v):
        return (x + f * u * L, yb + v * L)
    ib, db = c.layer()
    iw, dw = c.layer()
    ia, da = c.layer()
    ik, dk = c.layer()
    shell = [P(-0.5, -0.15), P(-0.52, -0.38), P(-0.3, -0.42), P(-0.22, -0.6), P(0.1, -0.62), P(0.24, -0.42),
             P(0.5, -0.37), P(0.55, -0.24), P(0.5, -0.13)]
    db.polygon(shell, fill=255)
    dw.polygon([P(-0.17, -0.43), P(-0.13, -0.56), P(0.07, -0.57), P(0.17, -0.43)], fill=255)
    da.polygon([P(-0.52, -0.3), P(0.53, -0.29), P(0.53, -0.25), P(-0.52, -0.25)], fill=255)
    da.polygon([P(-0.1, -0.42), P(0.08, -0.42), P(-0.02, -0.2), P(-0.2, -0.2)], fill=255)
    dk.rectangle([min(P(-0.2, -0.66)[0], P(0.06, -0.63)[0]), P(-0.2, -0.66)[1], max(P(-0.2, -0.66)[0], P(0.06, -0.63)[0]), P(0.06, -0.62)[1]], fill=255)
    wr = 0.135
    wheels = [(-0.3, -0.135 + wheel_drop), (0.33, -0.135 + wheel_drop)]
    for (u, v) in wheels:
        cx, cy = P(u, v)
        dk.ellipse([cx - wr * L, cy - wr * L, cx + wr * L, cy + wr * L], fill=255)
        db.pieslice([cx - wr * 1.15 * L, cy - wr * 1.15 * L, cx + wr * 1.15 * L, cy + wr * 1.1 * L], 180, 360, fill=0)
    for im_ in (ib, iw, ia, ik):
        pass
    ims = [ib, iw, ia, ik]
    if tilt:
        ims = [im_.rotate(-math.degrees(tilt) * f, center=(x, yb), resample=Image.BICUBIC) for im_ in ims]
    bm, wm, am, km = [c.tomask(im_, 0.7) for im_ in ims]
    lit = 0.7 + 0.45 * smooth(yb, yb - L * 0.7, c.Y)
    c.paint(km, BLACK + 0.06)
    c.paint(bm, np.asarray(body, F32)[None, None, :] * lit[..., None])
    c.paint(am * bm, accent)
    c.paint(wm, mix(c0, c1, 0.3) * 0.9)
    c.add(np.clip(bm - np.roll(bm, int(m * 0.004), 0), 0, 1), mix(c3, WHITE, 0.5), 0.5)
    for (u, v) in wheels:  # jante
        cx, cy = P(u, v)
        if tilt:
            dx, dy = cx - x, cy - yb
            a = tilt * f
            cx, cy = x + dx * math.cos(a) - dy * math.sin(a), yb + dx * math.sin(a) + dy * math.cos(a)
        c.disk(cx, cy, wr * L * 0.5, mix(c2, WHITE, 0.3) * 0.8)
        c.disk(cx, cy, wr * L * 0.18, c0)
    if lights:
        hx, hy = P(0.52, -0.36)
        if tilt:
            dx, dy = hx - x, hy - yb
            a = tilt * f
            hx, hy = x + dx * math.cos(a) - dy * math.sin(a), yb + dx * math.sin(a) + dy * math.cos(a)
        c.glow(hx, hy, L * 0.06, mix(c3, WHITE, 0.8), 1.2)
        c.add(_beam(S, hx, hy, (0 if f > 0 else math.pi) + tilt * f + 0.05 * f, L * 2.5, 0.18), mix(c3, WHITE, 0.7), 0.4)
    return P


def d_flag(dp, df, x, yb, h, f=1, wave=0.0):
    dp.line([(x, yb), (x, yb - h)], fill=255, width=max(2, int(h * 0.03)))
    fw = h * 0.42
    pts = [(x, yb - h), (x + f * fw, yb - h + h * 0.08 + wave * h * 0.05), (x, yb - h + h * 0.24)]
    df.polygon(pts, fill=255)


def checkpoint(S, x, yb, s, cols):
    """Punct de control fără text: doi stâlpi cu banderolă, steaguri și un cort cu copertină."""
    c, m = S.c, S.m
    ip, dp = c.layer()
    ifl = [c.layer() for _ in cols]
    for k in range(5):
        xx = x + (k - 2) * s * 0.55
        d_flag(dp, ifl[k % len(cols)][1], xx, yb + s * 0.02 * k, s * S.r(0.75, 1.0), 1, S.r(-1, 1))
    dp.rectangle([x - s * 2.0, yb - s * 1.3, x - s * 1.94, yb], fill=255)
    dp.rectangle([x + s * 1.94, yb - s * 1.3, x + s * 2.0, yb], fill=255)
    it, dt = c.layer()
    dt.rectangle([x - s * 2.0, yb - s * 1.32, x + s * 2.0, yb - s * 1.15], fill=255)  # banderolă
    tx = x + s * 3.0
    dt.polygon([(tx - s * 0.9, yb - s * 0.6), (tx, yb - s * 0.9), (tx + s * 0.9, yb - s * 0.6)], fill=255)  # cort
    dp.rectangle([tx - s * 0.85, yb - s * 0.6, tx - s * 0.8, yb], fill=255)
    dp.rectangle([tx + s * 0.8, yb - s * 0.6, tx + s * 0.85, yb], fill=255)
    c.paint(c.tomask(ip, 0.6), S.c0 * 0.8)
    c.paint(c.tomask(it, 0.6), cols[0])
    for (im, _), col_ in zip(ifl, cols):
        fm = c.tomask(im, 0.6)
        c.paint(fm, col_)
        c.add(np.clip(fm - np.roll(fm, int(m * 0.003), 0), 0, 1), WHITE, 0.3)


def tracks(S, pts, w, col, alpha=0.5):
    """Urme de roți pe nisip: două linii paralele de-a lungul traseului."""
    c = S.c
    im, d = c.layer()
    for off in (-1, 1):
        q = []
        for i in range(len(pts)):
            x, y, s = pts[i]
            q.append((x, y + off * s * 0.5))
        for i in range(len(q) - 1):
            d.line([q[i], q[i + 1]], fill=255, width=max(2, int(pts[i][2] * 0.18)))
    mk = c.tomask(im, 1.0)
    c.paint(mk, col, alpha)
    c.add(np.clip(np.roll(mk, -3, 0) - mk, 0, 1), mix(S.c3, WHITE, 0.5), 0.2)


def st_raliu_desert(S):
    c, W, H, m = S.c, S.W, S.H, S.m
    c0, c1, c2, c3 = S.P
    lay = _layout(S)
    tod = {"cover": "zi", "banner": "apus", "s1": "zi", "s2": "zi", "s3": "apus"}[lay]
    _light(S, tod)
    L = S.L
    hz = H * {"cover": 0.42, "banner": 0.5, "s1": 0.42, "s2": 0.45, "s3": 0.5}[lay]
    top = mix(L.top, np.array([0.35, 0.55, 0.85], F32), 0.5) if tod == "zi" else mix(L.top, c1, 0.25)
    c.vgrad([(0, top), (hz / H * 0.7, mix(top, L.bot, 0.6)), (hz / H, mix(L.bot, c3, 0.3)), (1, L.bot)])
    sx = W * {"cover": 0.7, "banner": 0.62, "s1": 0.22, "s2": 0.8, "s3": 0.3}[lay]
    sy = hz - H * (0.3 if tod == "zi" else 0.06)
    sun(S, sx, sy, m * 0.05, color=mix(c3, WHITE, 0.5), k=0.9)
    clouds(S, H * 0.04, hz * 0.6, mix(L.sun, L.bot, 0.4), 0.3, 0.6, 9)
    lit = mix(c2, c3, 0.35) * L.amb
    shd = mix(c1, c0, 0.4) * L.amb
    fog = mix(L.fog, c2, 0.3)
    # creste îndepărtate
    y_far = dune_ridge(S, hz + H * 0.01, H * 0.03, 3, lit, shd, fog, 1.0)
    if lay == "banner":  # canion de piatră roșie în stânga, oază cu palmieri în dreapta
        im, d = c.layer()
        d.polygon([(-W * 0.02, hz + H * 0.08), (-W * 0.02, hz - H * 0.3), (W * 0.06, hz - H * 0.33), (W * 0.12, hz - H * 0.26),
                   (W * 0.18, hz - H * 0.27), (W * 0.25, hz - H * 0.12), (W * 0.3, hz + H * 0.08)], fill=255)
        rk = c.tomask(im, 0.8)
        strata = 0.85 + 0.15 * np.sin(c.Y * 0.08 + S.tex() * 3)
        c.paint(rk, mix(c1, np.array([0.6, 0.2, 0.12], F32), 0.4) * (strata * (0.75 + 0.3 * smooth(W * 0.3, 0, c.X)))[..., None] * L.amb)
        c.add(np.clip(rk - np.roll(rk, int(m * 0.006), 1), 0, 1), L.sun, 0.4)
        im, d = c.layer()
        for k in range(4):
            px, pyb = W * (0.84 + 0.04 * k), hz + H * 0.03
            ph = m * S.r(0.12, 0.18)
            pts = [(px + ph * 0.15 * tt * tt, pyb - ph * tt) for tt in np.linspace(0, 1, 10)]
            d.line(pts, fill=255, width=max(3, int(m * 0.006)))
            tx_, ty_ = pts[-1]
            for fr in range(7):
                a = -math.pi + fr * math.pi / 6
                fl = ph * 0.4
                fp = [(tx_ + math.cos(a) * fl * tt, ty_ + math.sin(a) * fl * tt + fl * 0.35 * tt * tt) for tt in np.linspace(0, 1, 8)]
                d.line(fp, fill=255, width=max(3, int(m * 0.007)))
        c.paint(c.tomask(im, 0.7), mix(c0, np.array([0.2, 0.3, 0.15], F32), 0.5) * L.amb)
        c.paint(c.tomask(_rect(S, W * 0.82, hz + H * 0.02, W * 1.0, hz + H * 0.04), 2), mix(np.array([0.3, 0.6, 0.6], F32), L.sun, 0.4), 0.8)
    fog_band(S, hz + H * 0.01, H * 0.03, fog, 0.4)
    body = mix(WHITE, c3, 0.3)
    dlit = mix(c2, WHITE, 0.35) * (1.0 if tod == "zi" else 0.85)
    dshd = mix(c1, c2, 0.3) * 0.85
    if lay == "cover":
        y1 = dune_ridge(S, hz + H * 0.07, H * 0.05, 3, lit, shd, fog, 0.6)
        for k in range(3):  # convoiul din depărtare
            vx = W * (0.15 + 0.12 * k)
            vy = float(y1[int(vx)]) + 2
            car_side(S, vx, vy, m * 0.035, 1, 0, mix(body, fog, 0.4), mix(c1, fog, 0.4))
            dust_trail(S, vx - m * 0.02, vy - m * 0.005, 1, m * 0.15, m * 0.04, mix(lit, fog, 0.3), mix(shd, fog, 0.4), 0.7)
        cx_, cy_ = W * 0.5, H * 0.52
        yd = dune_ridge(S, H * 0.62, H * 0.06, 2, lit, shd, fog, 0.0, crest=(cx_ - W * 0.12, cy_, W * 0.25))
        dust_trail(S, W * 0.38, H * 0.44, 1, W * 0.6, H * 0.15, mix(c2, WHITE, 0.55), mix(c1, c2, 0.45), 1.0, r0=m * 0.07)
        car_side(S, W * 0.56, H * 0.41, m * 0.5, 1, -0.24, body, c1, wheel_drop=0.04)
        particles(S, 140, (W * 0.2, H * 0.4, W * 0.55, H * 0.56), m * 0.002, m * 0.007, mix(c2, WHITE, 0.3), 0.8, add=False)
        sun_haze = smooth(H * 0.6, 0, c.Y) * np.exp(-((c.X - sx) / W) ** 2 * 3)
        c.add(sun_haze, L.sun, 0.12)
    elif lay == "banner":
        y1 = dune_ridge(S, hz + H * 0.08, H * 0.05, 4, lit, shd, fog, 0.5)
        y2 = dune_ridge(S, hz + H * 0.22, H * 0.06, 3, lit, shd, fog, 0.2)
        for k, (vx, vy, s) in enumerate([(0.62, 0.66, 0.09), (0.46, 0.64, 0.07), (0.33, 0.62, 0.055)]):
            yy = H * vy
            dust_trail(S, W * vx - m * s * 0.8, yy - m * s * 0.2, 1, W * 0.3 * (s / 0.09), H * 0.12 * (s / 0.09), dlit, dshd, 0.95)
            car_side(S, W * vx, yy, m * s * 2.4, 1, 0.0, body if k == 0 else mix(c3, WHITE, 0.3 * k), c1)
        tracks(S, [(W * x_, H * (0.67 + 0.05 * x_), m * 0.025) for x_ in np.linspace(0, 0.6, 30)], m * 0.02, shd, 0.4)
        checkpoint(S, W * 0.76, H * 0.7, m * 0.1, [c3, c1, mix(c3, WHITE, 0.4)])
        y3 = dune_ridge(S, H * 1.0, H * 0.05, 2, lit, shd, fog, 0.0)
    elif lay == "s1":
        # mașina gonește peste dune, cu trena de praf și urmele în urmă
        y1 = dune_ridge(S, hz + H * 0.06, H * 0.05, 4, lit, shd, fog, 0.6)
        y2 = dune_ridge(S, hz + H * 0.2, H * 0.07, 3, lit, shd, fog, 0.3)
        y3 = dune_ridge(S, H * 0.98, H * 0.06, 2, lit, shd, fog, 0.0)
        tracks(S, [(W * x_, H * (0.78 + 0.08 * (0.55 - x_)), m * 0.03) for x_ in np.linspace(-0.05, 0.52, 40)], m * 0.03, shd, 0.5)
        dust_trail(S, W * 0.52, H * 0.75, 1, W * 0.6, H * 0.22, mix(c2, c1, 0.3), mix(c1, c0, 0.35), 1.0, r0=m * 0.06)
        car_side(S, W * 0.62, H * 0.78, m * 0.48, 1, -0.04, body, c1)
        particles(S, 100, (W * 0.35, H * 0.65, W * 0.6, H * 0.82), m * 0.002, m * 0.006, mix(c2, WHITE, 0.3), 0.8, add=False)
    elif lay == "s2":
        # punct de control cu steaguri; mașina sosește cu trena de praf
        y1 = dune_ridge(S, hz + H * 0.08, H * 0.05, 3, lit, shd, fog, 0.5, flip=True)
        y2 = dune_ridge(S, H * 0.98, H * 0.12, 2, lit, shd, fog, 0.0, flip=True)
        checkpoint(S, W * 0.32, H * 0.72, m * 0.16, [c3, c1, mix(c3, WHITE, 0.5)])
        tracks(S, [(W * x_, H * (0.8 - 0.12 * (x_ - 0.5))) + (m * 0.035,) for x_ in np.linspace(0.6, 1.05, 30)], m * 0.03, shd, 0.5)
        dust_trail(S, W * 0.68, H * 0.77, -1, W * 0.4, H * 0.15, dlit, dshd, 0.95, r0=m * 0.04)
        car_side(S, W * 0.6, H * 0.8, m * 0.36, -1, 0.02, body, c1)
    else:  # s3: convoi la amurg, cu farurile aprinse peste creasta dunei
        stars(S, hz * 0.6, 120)
        y1 = dune_ridge(S, hz + H * 0.12, H * 0.08, 3, lit * 0.8, shd * 0.7, fog, 0.3)
        for k, (vx, s) in enumerate([(0.62, 0.32), (0.4, 0.22), (0.24, 0.15)]):
            vy = float(y1[int(W * vx)]) + 2
            dust_trail(S, W * vx - m * s * 0.35, vy - m * s * 0.1, 1, W * 0.25 * s / 0.3, H * 0.12 * s / 0.3, mix(L.sun, dlit, 0.5), dshd * 0.6, 0.9)
            car_side(S, W * vx, vy, m * s, 1, -0.06, mix(body, c2, 0.3) * 0.85, c1, lights=True)
        y2 = dune_ridge(S, H * 0.98, H * 0.08, 2, lit * 0.75, shd * 0.6, fog, 0.0)
    # vânt cu nisip
    im, d = c.layer()
    for _ in range(50):
        x, y = S.r(-0.2, 1) * W, S.r(hz, H)
        d.line([(x, y), (x + m * S.r(0.1, 0.3), y - m * 0.01)], fill=int(255 * S.r(0.2, 0.5)), width=2)
    c.add(c.tomask(im, 2), c3, 0.2)
    particles(S, 100, (0, hz - H * 0.1, W, H), 1, m * 0.003, mix(c3, WHITE, 0.4), 0.5, blur=1)
    c.vignette(0.3)


NEW_STYLES = {
    "delta": (st_delta, "apus"),
    "adancuri": (st_adancuri, "noapte"),
    "insule-plutitoare": (st_insule_plutitoare, "zi"),
    "teren-cartier": (st_teren_cartier, "apus"),
    "serpentine": (st_serpentine, "apus"),
    "raliu-desert": (st_raliu_desert, "zi"),
}
NEW_PALETTES = {
    "delta": "#10303b,#2f6f6a,#a8b98a,#f6d47a",
    "adancuri": "#020c14,#0a3346,#3aa6a0,#c6ff6b",
    "insule-plutitoare": "#22385e,#4f9d69,#f2c6de,#ffe066",
    "teren-cartier": "#16222e,#2e7d32,#f4f4f4,#ffb300",
    "serpentine": "#14181f,#35424f,#d9dde2,#ff6a1a",
    "raliu-desert": "#2b1a12,#a0522d,#e8b77a,#ffd23f",
}


STYLE_FUNCS = {
    "munti": (st_munti, "apus"),
    "spatiu": (st_spatiu, "noapte"),
    "oras-neon": (st_oras_neon, "noapte"),
    "padure": (st_padure, "zi"),
    "ocean": (st_ocean, "apus"),
    "desert": (st_desert, "zi"),
    "temnita-pixel": (st_temnita_pixel, "apus"),
    "circuit-curse": (st_circuit_curse, "apus"),
    "ferma": (st_ferma, "zi"),
    "abstract-puzzle": (st_abstract_puzzle, "zi"),
    "stadion": (st_stadion, "noapte"),
    "castel": (st_castel, "noapte"),
}
# stilurile tematice adăugate ulterior (cele vechi rămân neschimbate)
STYLE_FUNCS.update(NEW_STYLES)
STYLES += [s for s in NEW_STYLES if s not in STYLES]
DEFAULT_PALETTES.update(NEW_PALETTES)


# ---------------------------------------------------------------------------
# Interfață de joc (HUD) fără text, pentru „capturi din joc”
# ---------------------------------------------------------------------------
def draw_hud(img, S):
    W, H, m = img.size[0], img.size[1], min(img.size)
    rng = np.random.default_rng([int(S.variant), 99, int(S.rng.integers(1 << 30))])
    c0, c1, c2, c3 = S.P
    def rgb(v, a=255):
        return tuple(int(np.clip(x, 0, 1) * 255) for x in v) + (a,)
    ov = Image.new("RGBA", (W, H), (0, 0, 0, 0))
    d = ImageDraw.Draw(ov)
    pad = m * 0.035
    panel = (8, 10, 18, 150)
    line = (255, 255, 255, 200)
    lw = max(2, int(m * 0.003))
    # portret + bare de viață și energie (stânga sus)
    pr = m * 0.055
    pcx, pcy = pad + pr, pad + pr
    d.ellipse([pcx - pr, pcy - pr, pcx + pr, pcy + pr], fill=panel, outline=line, width=lw)
    d.ellipse([pcx - pr * 0.35, pcy - pr * 0.55, pcx + pr * 0.35, pcy + pr * 0.1], fill=rgb(c3, 230))
    d.pieslice([pcx - pr * 0.65, pcy + pr * 0.05, pcx + pr * 0.65, pcy + pr * 1.2], 180, 360, fill=rgb(c3, 230))
    bx = pcx + pr * 1.25
    bw, bh = m * 0.34, m * 0.03
    hp = rng.uniform(0.45, 0.95)
    en = rng.uniform(0.3, 0.9)
    for k, (frac, cc) in enumerate([(hp, (0.9, 0.22, 0.22)), (en, tuple(mix(c3, np.array([0.2, 0.6, 1.0], F32), 0.5)))]):
        y = pcy - pr * 0.55 + k * bh * 1.5
        ww = bw * (1 - 0.25 * k)
        d.rounded_rectangle([bx, y, bx + ww, y + bh], radius=bh * 0.35, fill=panel, outline=line, width=lw)
        fx = bx + lw * 2 + (ww - lw * 4) * frac
        d.rounded_rectangle([bx + lw * 2, y + lw * 2, fx, y + bh - lw * 2], radius=bh * 0.25,
                            fill=tuple(int(v * 255) for v in cc) + (235,))
        d.rectangle([bx + lw * 2, y + lw * 2, fx, y + bh * 0.42], fill=(255, 255, 255, 60))
        for s in range(1, 10):  # segmente
            sx = bx + ww * s / 10
            d.line([(sx, y + lw * 2), (sx, y + bh - lw * 2)], fill=(0, 0, 0, 90), width=max(1, lw // 2))
    # contor din forme (sus, centru): romburi pline/goale + monedă
    cx = W / 2
    cy = pad + m * 0.02
    nfull = int(rng.integers(2, 6))
    for k in range(6):
        x = cx + (k - 2.5) * m * 0.045
        r = m * 0.016
        poly = [(x, cy - r), (x + r, cy), (x, cy + r), (x - r, cy)]
        d.polygon(poly, fill=rgb(c2, 235) if k < nfull else (20, 20, 30, 140), outline=line, width=max(1, lw // 2))
    # minihartă (dreapta sus)
    mr = m * 0.11
    mcx, mcy = W - pad - mr, pad + mr
    mm = Image.new("RGBA", (int(mr * 2) + 2, int(mr * 2) + 2), (0, 0, 0, 0))
    md = ImageDraw.Draw(mm)
    md.rectangle([0, 0, mm.size[0], mm.size[1]], fill=rgb(mix(c0, c1, 0.4), 200))
    for _ in range(9):
        x, y, r = rng.uniform(0, mr * 2), rng.uniform(0, mr * 2), rng.uniform(mr * 0.15, mr * 0.45)
        md.ellipse([x - r, y - r * 0.7, x + r, y + r * 0.7], fill=rgb(mix(c1, c3, rng.uniform(0, 0.5)), 220))
    pts = [(rng.uniform(0, mr * 2), rng.uniform(0, mr * 2)) for _ in range(5)]
    md.line(pts, fill=(240, 230, 200, 200), width=max(2, lw))
    for _ in range(4):
        x, y = rng.uniform(mr * 0.3, mr * 1.7), rng.uniform(mr * 0.3, mr * 1.7)
        md.ellipse([x - 5, y - 5, x + 5, y + 5], fill=(235, 60, 60, 255))
    qx, qy = rng.uniform(mr * 0.3, mr * 1.7), rng.uniform(mr * 0.3, mr * 1.7)
    md.polygon([(qx, qy - 9), (qx + 7, qy), (qx, qy + 9), (qx - 7, qy)], fill=rgb(c2))
    mask = Image.new("L", mm.size, 0)
    if S.variant == 2:
        ImageDraw.Draw(mask).rounded_rectangle([0, 0, mm.size[0] - 1, mm.size[1] - 1], radius=mr * 0.2, fill=255)
    else:
        ImageDraw.Draw(mask).ellipse([0, 0, mm.size[0] - 1, mm.size[1] - 1], fill=255)
    ov.paste(mm, (int(mcx - mr), int(mcy - mr)), mask)
    if S.variant == 2:
        d.rounded_rectangle([mcx - mr, mcy - mr, mcx + mr, mcy + mr], radius=mr * 0.2, outline=line, width=lw * 2)
    else:
        d.ellipse([mcx - mr, mcy - mr, mcx + mr, mcy + mr], outline=line, width=lw * 2)
    d.polygon([(mcx, mcy - mr * 0.12), (mcx + mr * 0.08, mcy + mr * 0.08), (mcx, mcy + mr * 0.03), (mcx - mr * 0.08, mcy + mr * 0.08)], fill=(255, 255, 255, 255))
    d.polygon([(mcx, mcy - mr - m * 0.02), (mcx + m * 0.012, mcy - mr), (mcx - m * 0.012, mcy - mr)], fill=rgb(c2))
    # bară de inventar (jos, centru)
    ns = 8
    ss = m * 0.075
    gap = ss * 0.18
    tot = ns * ss + (ns - 1) * gap
    x0 = W / 2 - tot / 2
    y0 = H - pad - ss
    sel = int(rng.integers(0, ns))
    for k in range(ns):
        x = x0 + k * (ss + gap)
        d.rounded_rectangle([x, y0, x + ss, y0 + ss], radius=ss * 0.15, fill=panel,
                            outline=rgb(c2) if k == sel else (255, 255, 255, 140), width=lw * (2 if k == sel else 1))
        icx, icy, r = x + ss / 2, y0 + ss / 2, ss * 0.27
        kind = (k + S.variant) % 6
        if k >= 6:
            continue
        if kind == 0:  # poțiune
            d.ellipse([icx - r, icy - r * 0.6, icx + r, icy + r * 1.1], fill=(220, 60, 80, 255))
            d.rectangle([icx - r * 0.3, icy - r * 1.2, icx + r * 0.3, icy - r * 0.5], fill=(200, 200, 210, 255))
        elif kind == 1:  # lamă
            d.line([(icx - r, icy + r), (icx + r, icy - r)], fill=(225, 230, 240, 255), width=int(r * 0.35))
            d.line([(icx - r * 0.9, icy + r * 0.2), (icx - r * 0.2, icy + r * 0.9)], fill=rgb(c2), width=int(r * 0.3))
        elif kind == 2:  # cristal
            d.polygon([(icx, icy - r * 1.1), (icx + r * 0.7, icy), (icx, icy + r * 1.1), (icx - r * 0.7, icy)], fill=rgb(c3))
        elif kind == 3:  # scut
            d.polygon([(icx - r, icy - r), (icx + r, icy - r), (icx + r, icy), (icx, icy + r * 1.1), (icx - r, icy)], fill=rgb(mix(c1, WHITE, 0.3)))
        elif kind == 4:  # monede
            for j in range(3):
                d.ellipse([icx - r * 0.6, icy + r * (0.4 - j * 0.45) - r * 0.3, icx + r * 0.6, icy + r * (0.4 - j * 0.45) + r * 0.3], fill=(240, 200, 70, 255), outline=(150, 110, 30, 255))
        else:  # cheie
            d.ellipse([icx - r, icy - r, icx - r * 0.1, icy - r * 0.1], outline=(240, 210, 120, 255), width=int(r * 0.25))
            d.line([(icx - r * 0.35, icy - r * 0.35), (icx + r, icy + r)], fill=(240, 210, 120, 255), width=int(r * 0.25))
        for j in range(int(rng.integers(1, 4))):  # puncte de cantitate (fără cifre)
            d.ellipse([x + ss - (j + 1) * ss * 0.15, y0 + ss * 0.8, x + ss - (j + 1) * ss * 0.15 + ss * 0.08, y0 + ss * 0.88], fill=(255, 255, 255, 220))
    # abilități cu timp de reîncărcare (jos, dreapta)
    ar = m * 0.042
    for k in range(3):
        x = W - pad - ar - k * ar * 2.5
        y = H - pad - ar
        d.ellipse([x - ar, y - ar, x + ar, y + ar], fill=panel, outline=line, width=lw)
        frac = rng.uniform(0, 1)
        d.pieslice([x - ar * 0.85, y - ar * 0.85, x + ar * 0.85, y + ar * 0.85], -90, -90 + 360 * frac, fill=rgb(mix(c3, c2, k / 2), 170))
    # marcaj de obiectiv în scenă
    tx, ty = W * rng.uniform(0.35, 0.65), H * rng.uniform(0.3, 0.5)
    r = m * 0.018
    d.polygon([(tx, ty - r), (tx + r * 0.7, ty), (tx, ty + r), (tx - r * 0.7, ty)], outline=rgb(c2), width=lw)
    d.line([(tx, ty + r * 1.3), (tx, ty + r * 2.2)], fill=rgb(c2, 200), width=lw)
    # cătare discretă în centru
    ccx, ccy = W / 2, H / 2
    for dx, dy in ((1, 0), (-1, 0), (0, 1), (0, -1)):
        d.line([(ccx + dx * m * 0.008, ccy + dy * m * 0.008), (ccx + dx * m * 0.018, ccy + dy * m * 0.018)], fill=(255, 255, 255, 170), width=lw)
    sh = ov.split()[3].filter(ImageFilter.GaussianBlur(m * 0.004))
    base = img.convert("RGBA")
    base.paste((0, 0, 0, 255), (int(m * 0.002), int(m * 0.003)), sh.point(lambda v: int(v * 0.5)))
    return Image.alpha_composite(base, ov).convert("RGB")


# ---------------------------------------------------------------------------
# Generare procedurală (punctul de intrare)
# ---------------------------------------------------------------------------
def parse_palette(s, style):
    s = s or DEFAULT_PALETTES[style]
    parts = [p.strip() for p in s.split(",") if p.strip()]
    if len(parts) != 4:
        raise SystemExit("--palette trebuie să aibă exact 4 culori: #a,#b,#c,#d")
    return [col(p) for p in parts]


def procedural(style, kind, palette=None, seed=1, variant=1, mirror=False, gamma=1.0, gain=1.0):
    """mirror = oglindire pe orizontală; gamma și gain = luminarea scenei, înainte de HUD."""
    if style not in STYLE_FUNCS:
        raise SystemExit("stil necunoscut: %s (alege din: %s)" % (style, ", ".join(STYLES)))
    if variant not in (1, 2, 3):
        raise SystemExit("--variant trebuie să fie 1, 2 sau 3")
    fn, base_tod = STYLE_FUNCS[style]
    P = parse_palette(palette, style)
    S = Scene(style, kind, P, seed, variant, base_tod)
    S.no_grain = False
    fn(S)
    c = S.c
    if S.flip:
        c.a = c.a[:, ::-1].copy()
    if mirror:
        c.a = c.a[:, ::-1].copy()
    if style != "temnita-pixel":
        c.bloom(0.72, k=0.45)
        c.vignette(0.4)
    else:
        c.vignette(0.3)
    if not S.no_grain:
        c.grain(0.014)
    if gamma != 1.0 or gain != 1.0:
        c.a = np.clip(np.clip(c.a, 0, 1) ** gamma * gain, 0, 1)
    img = c.to_image(0.15 if style != "temnita-pixel" else 0.0)
    if kind == "shot":
        img = draw_hud(img, S)
    out = img.resize(SIZES[kind], Image.LANCZOS)
    if style == "temnita-pixel":
        out = img.resize(SIZES[kind], Image.BOX)
    return out


# ---------------------------------------------------------------------------
# Imaginile catalogului
# ---------------------------------------------------------------------------
# Titlul, stilul și paleta fiecărui joc sunt în jocuri.json („title”, „sceneStyle”, „palette”).
# Tabelul are numai ce nu se află acolo: (seed, variantă[, opțiuni]) pentru fiecare imagine.
# Opțiuni: mirror, gamma și gain sunt argumentele lui procedural(); crop = captura este un
# decupaj (stânga, sus, dreapta, jos) din bannerul desenat cu acel seed și acea variantă,
# mărit cu „cel mai apropiat vecin”.
CATALOG_IMAGES = {
    "strajerii-bucegilor": {
        "cover": (701, 2), "banner": (711, 1, {"mirror": True}),
        "shot-1": (102, 1), "shot-2": (103, 2), "shot-3": (104, 3)},
    "delta-de-argint": {
        "cover": (101, 1), "banner": (101, 1),
        "shot-1": (102, 1), "shot-2": (103, 2), "shot-3": (104, 3)},
    "cetatea-de-lut": {
        "cover": (301, 1),
        "shot-1": (302, 1), "shot-2": (303, 2), "shot-3": (304, 3)},
    "noaptea-strigoilor": {
        "cover": (211, 1, {"mirror": True}), "banner": (206, 2, {"gamma": 0.8, "gain": 1.12}),
        "shot-1": (202, 1), "shot-2": (221, 2, {"gamma": 0.8, "gain": 1.12}),
        "shot-3": (204, 3, {"gamma": 0.78, "gain": 1.15})},
    "dambovita-2089": {
        "cover": (202, 1), "banner": (202, 2),
        "shot-1": (203, 1), "shot-2": (204, 2), "shot-3": (205, 3)},
    "serpentine-carpatine": {
        "cover": (501, 1),
        "shot-1": (502, 1), "shot-2": (503, 2), "shot-3": (504, 3)},
    "ultima-orbita": {
        "cover": (305, 1), "banner": (822, 1, {"mirror": True}),
        "shot-1": (302, 1), "shot-2": (303, 2), "shot-3": (312, 3)},
    "vanatorul-de-comete": {
        "cover": (801, 3, {"mirror": True}),
        "shot-1": (204, 1), "shot-2": (205, 2), "shot-3": (811, 3, {"mirror": True})},
    "turnul-ceasornicarului": {
        "cover": (321, 1),
        "shot-1": (322, 1), "shot-2": (323, 2), "shot-3": (324, 3)},
    "cartea-prismelor": {
        "cover": (405, 1),
        "shot-1": (402, 1), "shot-2": (403, 2), "shot-3": (404, 3)},
    "gradina-de-pe-nor": {
        "cover": (301, 1),
        "shot-1": (302, 1), "shot-2": (303, 2), "shot-3": (304, 3)},
    "liga-de-cartier": {
        "cover": (401, 1),
        "shot-1": (402, 1), "shot-2": (403, 2), "shot-3": (404, 3)},
    "coborarea-alba": {
        "cover": (861, 3),
        "shot-1": (502, 1), "shot-2": (503, 2), "shot-3": (504, 3)},
    "raliul-dunelor": {
        "cover": (601, 1), "banner": (601, 1),
        "shot-1": (602, 1), "shot-2": (603, 2), "shot-3": (604, 3)},
    "sub-cetatea-uitata": {
        "cover": (341, 1),
        "shot-1": (342, 1), "shot-2": (412, 2, {"crop": (200, 290, 840, 650)}), "shot-3": (344, 3)},
    "coroana-de-cenusa": {
        "cover": (605, 1),
        "shot-1": (602, 1), "shot-2": (603, 2), "shot-3": (604, 3)},
    "abisul-tacut": {
        "cover": (201, 1),
        "shot-1": (202, 1), "shot-2": (203, 2), "shot-3": (204, 3)},
    "padurea-licuricilor": {
        "cover": (402, 1),
        "shot-1": (352, 1), "shot-2": (406, 1), "shot-3": (405, 2)},
}
# Regula: scena folosește paleta în ordinea din catalog, iar accentul titlului este ultima
# culoare a paletei. Excepțiile (indici în paleta din catalog):
CATALOG_PALETTE_ORDER = {"coroana-de-cenusa": (0, 1, 3, 2)}
CATALOG_ACCENT = {"vanatorul-de-comete": 2}


def draw_catalog(catalog, out_dir, slugs=()):
    """Desenează imaginile jocurilor (toate sau numai cele din slugs) în <out_dir>/<slug>/."""
    with open(catalog, encoding="utf-8") as f:
        games = {g["slug"]: g for g in json.load(f)["games"]}
    for slug in slugs or games:
        if slug not in games or slug not in CATALOG_IMAGES:
            raise SystemExit("jocul „%s” lipsește din catalog sau din CATALOG_IMAGES" % slug)
        game = games[slug]
        palette = ",".join(game["palette"][i] for i in CATALOG_PALETTE_ORDER.get(slug, (0, 1, 2, 3)))
        accent = game["palette"][CATALOG_ACCENT.get(slug, 3)]
        for name, (seed, variant, *rest) in CATALOG_IMAGES[slug].items():
            opts = dict(*rest)  # copie; {} dacă imaginea nu are opțiuni
            crop = opts.pop("crop", None)
            kind = "banner" if crop else name.split("-")[0]
            path = os.path.join(out_dir, slug, name + ".jpg")
            q, sz = save_jpeg(procedural(game["sceneStyle"], kind, palette, seed, variant, **opts), path, kind)
            if crop:
                img = load_rgb(path).crop(crop).resize(SIZES["shot"], Image.NEAREST)
                q, sz = save_jpeg(img, path, "shot")
            elif kind == "cover":
                q, sz = title_cover(path, game["title"], accent)[:2]
            print("OK %s  calitate=%d  %.0f KB" % (path, q, sz / 1000), flush=True)


# ---------------------------------------------------------------------------
# Linia de comandă
# ---------------------------------------------------------------------------
def main(argv=None):
    try:  # consola Windows: afișăm diacriticele fără erori
        sys.stdout.reconfigure(encoding="utf-8", errors="replace")
    except Exception:
        pass
    ap = argparse.ArgumentParser(prog="imagini.py", description="Trusa de imagini Stream")
    sub = ap.add_subparsers(dest="cmd", required=True)

    here = os.path.dirname(os.path.abspath(__file__))
    c = sub.add_parser("catalog", help="toate imaginile jocurilor din catalog")
    c.add_argument("slug", nargs="*", help="numai aceste jocuri (implicit: toate)")
    c.add_argument("--json", default=os.path.join(here, "jocuri.json"))
    c.add_argument("--out", default=os.path.join(here, "img"))

    a = sub.add_parser("finalize", help="decupare + redimensionare + JPEG")
    a.add_argument("intrare")
    a.add_argument("iesire")
    a.add_argument("--kind", required=True, choices=list(SIZES))

    b = sub.add_parser("title", help="titlul pe copertă")
    b.add_argument("cover")
    b.add_argument("titlu")
    b.add_argument("--accent", default=None)
    b.add_argument("--out", default=None, help="alt fișier de ieșire (implicit: suprascrie)")
    b.add_argument("--font", default=None, help="ex. segoeuib.ttf")

    p = sub.add_parser("procedural", help="ilustrație procedurală originală")
    p.add_argument("iesire")
    p.add_argument("--style", required=True, choices=STYLES)
    p.add_argument("--kind", required=True, choices=list(SIZES))
    p.add_argument("--palette", default=None)
    p.add_argument("--seed", type=int, default=1)
    p.add_argument("--variant", type=int, default=1, choices=[1, 2, 3])

    sub.add_parser("fonts", help="verifică diacriticele fonturilor")

    args = ap.parse_args(argv)
    if args.cmd == "catalog":
        draw_catalog(args.json, args.out, args.slug)
    elif args.cmd == "finalize":
        q, sz = finalize(args.intrare, args.iesire, args.kind)
        print("OK %s  %s  calitate=%d  %.0f KB" % (args.iesire, "x".join(map(str, SIZES[args.kind])), q, sz / 1000))
    elif args.cmd == "title":
        q, sz, fnt, size, lines = title_cover(args.cover, args.titlu, args.accent, args.out, args.font)
        print("OK titlu %r pe %d rânduri, font %s %dpx, calitate=%d, %.0f KB" % (" / ".join(lines), len(lines), fnt, size, q, sz / 1000))
    elif args.cmd == "procedural":
        img = procedural(args.style, args.kind, args.palette, args.seed, args.variant)
        if args.iesire.lower().endswith(".png"):  # ciornă fără pierderi, de trecut apoi prin „finalize”
            os.makedirs(os.path.dirname(os.path.abspath(args.iesire)), exist_ok=True)
            img.save(args.iesire, "PNG")
            print("OK %s  stil=%s kind=%s seed=%d var=%d  PNG" % (
                args.iesire, args.style, args.kind, args.seed, args.variant))
            return
        q, sz = save_jpeg(img, args.iesire, args.kind)
        print("OK %s  stil=%s kind=%s seed=%d var=%d  calitate=%d  %.0f KB" % (
            args.iesire, args.style, args.kind, args.seed, args.variant, q, sz / 1000))
    elif args.cmd == "fonts":
        for n in FONT_CANDIDATES:
            p_ = os.path.join(FONT_DIR, n)
            if os.path.exists(p_):
                miss = font_missing_chars(p_)
                print("%-18s %s" % (n, "toate diacriticele OK" if not miss else "lipsesc: " + "".join(miss)))
            else:
                print("%-18s nu există" % n)


if __name__ == "__main__":
    main()
