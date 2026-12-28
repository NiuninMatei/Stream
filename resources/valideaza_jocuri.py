"""Verifică fișierul jocuri.json (catalogul magazinului Stream).

Rulare:  python -I valideaza_jocuri.py [cale/jocuri.json]   (implicit: cel de lângă program)
Ieșire: 0 dacă totul e în regulă, 1 dacă există erori (listate pe ecran).
"""
import json
import re
import sys
from collections import Counter
from datetime import date
from pathlib import Path

CALE_IMPLICITA = Path(__file__).resolve().parent / "jocuri.json"

GENURI = {
    "actiune": "Acțiune", "aventura": "Aventură", "rpg": "RPG", "strategie": "Strategie",
    "simulare": "Simulare", "curse": "Curse", "puzzle": "Puzzle", "horror": "Horror",
    "sport": "Sport", "indie": "Indie",
}
STILURI = {"munti", "spatiu", "oras-neon", "padure", "ocean", "desert", "temnita-pixel",
           "circuit-curse", "ferma", "abstract-puzzle", "stadion", "castel",
           # stiluri tematice adăugate în imagini.py (decembrie 2026)
           "delta", "adancuri", "insule-plutitoare", "teren-cartier", "serpentine", "raliu-desert"}
REDUCERI = [10, 20, 25, 40, 50, 75]
SUFIX = "no text, no letters, no logos, no watermark"
RE_SLUG = re.compile(r"^[a-z0-9]+(?:-[a-z0-9]+)*$")
RE_CULOARE = re.compile(r"^#[0-9a-f]{6}$")
CHEI_JOC = {"slug", "title", "shortDescription", "description", "priceCents", "discountPercent",
            "developer", "publisher", "releaseDate", "genres", "isFeatured", "requirements",
            "images", "soundtrack", "soundtrackMood", "sceneStyle", "palette", "artPrompts"}
CHEI_CERINTE = {"os", "processor", "memory", "graphics", "storage"}


def luminozitate(hexa):
    r, g, b = (int(hexa[i:i + 2], 16) for i in (1, 3, 5))
    return 0.2126 * r + 0.7152 * g + 0.0722 * b


def verifica(cale):
    erori = []
    brut = cale.read_bytes()
    if brut.startswith(b"\xef\xbb\xbf"):
        erori.append("fișierul are BOM")
    date_json = json.loads(brut.decode("utf-8"))

    # Genuri
    genuri = date_json.get("genres", [])
    if {g.get("slug"): g.get("name") for g in genuri} != GENURI or len(genuri) != 10:
        erori.append("lista de genuri nu are exact cele 10 genuri cerute")

    jocuri = date_json.get("games", [])
    if len(jocuri) != 18:
        erori.append(f"sunt {len(jocuri)} jocuri, nu 18")

    sluguri = [j.get("slug") for j in jocuri]
    for s, n in Counter(sluguri).items():
        if n > 1:
            erori.append(f"slug repetat: {s}")
    titluri = [j.get("title") for j in jocuri]
    if len(set(titluri)) != len(titluri):
        erori.append("titluri repetate")

    frecventa_genuri = Counter()
    gratuite, reduceri, recomandate, cu_muzica = 0, [], 0, 0
    firme = set()

    for j in jocuri:
        s = j.get("slug", "?")
        e = lambda mesaj: erori.append(f"[{s}] {mesaj}")  # noqa: E731
        if set(j) != CHEI_JOC:
            e(f"chei diferite: lipsă {CHEI_JOC - set(j)}, în plus {set(j) - CHEI_JOC}")
            continue
        if not RE_SLUG.match(s):
            e("slug invalid")
        if not j["title"].strip():
            e("titlu gol")
        sd = j["shortDescription"]
        if not 40 <= len(sd) <= 160:
            e(f"shortDescription are {len(sd)} caractere")
        paragrafe = j["description"].split("\n\n")
        if not 3 <= len(paragrafe) <= 5 or any(len(p.strip()) < 80 or "\n" in p for p in paragrafe):
            e(f"description: {len(paragrafe)} paragrafe sau paragrafe prea scurte")

        pret, red = j["priceCents"], j["discountPercent"]
        if not isinstance(pret, int) or not isinstance(red, int):
            e("preț sau reducere nu sunt numere întregi")
        elif pret == 0:
            gratuite += 1
            if red:
                e("joc gratuit cu reducere")
        elif not (1999 <= pret <= 24999 and pret % 100 == 99):
            e(f"preț invalid: {pret}")
        if red:
            reduceri.append(red)

        firme.update([j["developer"], j["publisher"]])
        try:
            zi = date.fromisoformat(j["releaseDate"])
            if not date(2023, 3, 1) <= zi <= date(2026, 11, 30):
                e("releaseDate în afara intervalului")
        except ValueError:
            e("releaseDate invalidă")

        g = j["genres"]
        if not 1 <= len(g) <= 3 or len(set(g)) != len(g) or any(x not in GENURI for x in g):
            e(f"genuri invalide: {g}")
        frecventa_genuri.update(g)

        cer = j["requirements"]
        if set(cer) != CHEI_CERINTE or any(not str(v).strip() for v in cer.values()):
            e("requirements incomplete")

        img, ap = j["images"], j["artPrompts"]
        if img.get("cover") != f"{s}/cover.jpg":
            e("cover greșit")
        if img.get("screenshots") != [f"{s}/shot-{i}.jpg" for i in (1, 2, 3)]:
            e("screenshots greșite")
        if j["isFeatured"] is True:
            recomandate += 1
            if img.get("banner") != f"{s}/banner.jpg" or not ap.get("banner"):
                e("joc recomandat fără banner")
        elif j["isFeatured"] is False:
            if img.get("banner") is not None or ap.get("banner") is not None:
                e("joc nerecomandat cu banner")
        else:
            e("isFeatured nu e boolean")

        if j["soundtrack"] is not None:
            cu_muzica += 1
            if j["soundtrack"] != f"{s}.mp3" or not j["soundtrackMood"] or not j["isFeatured"]:
                e("soundtrack invalid sau pe joc nerecomandat")
        elif j["soundtrackMood"] is not None:
            e("soundtrackMood fără soundtrack")

        if j["sceneStyle"] not in STILURI:
            e(f"sceneStyle nepermis: {j['sceneStyle']}")
        pal = j["palette"]
        if len(pal) != 4 or any(not RE_CULOARE.match(c) for c in pal):
            e(f"paletă invalidă: {pal}")
        elif not (luminozitate(pal[0]) < 80 and luminozitate(pal[3]) > luminozitate(pal[0])
                  and luminozitate(pal[3]) > 120):
            e("paleta: prima culoare nu e întunecată sau ultima nu e accent luminos")

        prompturi = [ap.get("cover")] + list(ap.get("screenshots") or [])
        if ap.get("banner"):
            prompturi.append(ap["banner"])
        if len(ap.get("screenshots") or []) != 3:
            e("artPrompts.screenshots nu are 3 elemente")
        for p in prompturi:
            if not isinstance(p, str) or len(p) < 120 or not p.endswith(SUFIX):
                e(f"prompt invalid: {str(p)[:60]}...")
            elif re.search(r"[ăâîșțĂÂÎȘȚ]", p):
                e("prompt cu diacritice (trebuie în engleză)")

    for gen in GENURI:
        if frecventa_genuri[gen] < 2:
            erori.append(f"genul {gen} apare la {frecventa_genuri[gen]} jocuri")
    if gratuite != 2:
        erori.append(f"{gratuite} jocuri gratuite, nu 2")
    if sorted(reduceri) != REDUCERI:
        erori.append(f"reduceri {sorted(reduceri)}, nu {REDUCERI}")
    if recomandate != 6:
        erori.append(f"{recomandate} jocuri recomandate, nu 6")
    if cu_muzica != 3:
        erori.append(f"{cu_muzica} jocuri cu soundtrack, nu 3")
    if not 8 <= len(firme) <= 10:
        erori.append(f"{len(firme)} studiouri/editori distincți, nu 8-10")

    rezumat = {
        "jocuri": len(jocuri), "gratuite": gratuite, "reduceri": sorted(reduceri),
        "recomandate": recomandate, "cu_soundtrack": cu_muzica, "firme": len(firme),
        "genuri": dict(frecventa_genuri), "stiluri": dict(Counter(j.get("sceneStyle") for j in jocuri)),
    }
    return erori, rezumat


def main():
    sys.stdout.reconfigure(encoding="utf-8")
    cale = Path(sys.argv[1]) if len(sys.argv) > 1 else CALE_IMPLICITA
    try:
        erori, rezumat = verifica(cale)
    except (OSError, ValueError) as ex:
        print(f"EROARE: nu pot citi {cale}: {ex}")
        return 1
    print(json.dumps(rezumat, ensure_ascii=False, indent=1))
    if erori:
        print(f"\n{len(erori)} erori:")
        for mesaj in erori:
            print(" -", mesaj)
        return 1
    print("\nOK: jocuri.json respectă toate regulile.")
    return 0


if __name__ == "__main__":
    sys.exit(main())
