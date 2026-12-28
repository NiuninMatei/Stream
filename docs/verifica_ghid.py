"""Verifică automat ghidul de studiu și linkurile din README.

Ce verifică, în docs/ghid.html și în README.md:
  (a) fiecare link spre GitHub: fișierul există în depozitul local și intervalul de rânduri există;
  (b) fiecare fragment de cod (figure class="cod"): rândurile lui, fără cele care conțin doar «…»,
      cu spațiile normalizate și entitățile decodate, se regăsesc în ordine în intervalul din link;
      textul linkului din figcaption („cale, rândurile A–B”) se potrivește cu adresa;
  (c) fiecare link intern (#id) duce la un id existent, iar id-urile sunt unice;
  (d) fiecare link relativ din README.md există pe disc (și intervalul #L.., dacă are);
  (e) HTML-ul are etichetele închise corect.

Afișează fiecare abatere și un total; iese cu codul 1 dacă există abateri.

Folosește numai biblioteca standard Python.
Rulare: python docs/verifica_ghid.py
Autor: Claude (asistent AI, Anthropic)
"""

from __future__ import annotations

import html
import re
import sys
from html.parser import HTMLParser
from pathlib import Path

DEPOZIT = Path(__file__).resolve().parents[1]
GHID = DEPOZIT / "docs" / "ghid.html"
README = DEPOZIT / "README.md"

PREFIX_GITHUB = "https://github.com/NiuninMatei/Stream/"
RE_GITHUB = re.compile(
    r"^https://github\.com/NiuninMatei/Stream/(?:blob|tree)/main/([^#?]*)(?:#L(\d+)(?:-L(\d+))?)?$"
)
# pagini ale depozitului (nu fișiere) la care se poate face legătură
PAGINI_DEPOZIT = {"", "commits/main", "branches", "network", "tree/main"}
ELEMENTE_VIDE = {"area", "base", "br", "col", "embed", "hr", "img", "input", "link", "meta",
                 "source", "track", "wbr"}

abateri: list[str] = []


def abatere(loc: str, mesaj: str) -> None:
    abateri.append(f"{loc}: {mesaj}")


def normalizeaza(rand: str) -> str:
    return " ".join(html.unescape(rand).split())


_cache_fisiere: dict[Path, list[str] | None] = {}


def randuri_fisier(cale: Path) -> list[str] | None:
    if cale not in _cache_fisiere:
        try:
            text = cale.read_text(encoding="utf-8")
        except (OSError, UnicodeDecodeError):
            _cache_fisiere[cale] = None
        else:
            _cache_fisiere[cale] = text.split("\n")
    return _cache_fisiere[cale]


class Analizor(HTMLParser):
    """Strânge id-urile, link-urile, fragmentele de cod și erorile de închidere a etichetelor."""

    def __init__(self, nume: str) -> None:
        super().__init__(convert_charrefs=False)
        self.nume = nume
        self.stiva: list[tuple[str, int]] = []
        self.iduri: list[tuple[str, int]] = []
        self.linkuri: list[tuple[str, int]] = []
        self.figuri: list[dict] = []
        self.figura: dict | None = None
        self.in_figcaption = False
        self.in_cod = False
        self.erori: list[str] = []

    def handle_starttag(self, tag, attrs):
        a = dict(attrs)
        rand = self.getpos()[0]
        if "id" in a:
            self.iduri.append((a["id"], rand))
        if tag == "a" and "href" in a:
            self.linkuri.append((a["href"] or "", rand))
            if self.in_figcaption and self.figura is not None:
                self.figura["href"] = a["href"]
                self.figura["text_link"] = ""
                self.figura["in_link"] = True
        if tag == "figure" and "cod" in (a.get("class") or "").split():
            self.figura = {"rand": rand, "href": None, "text_link": "", "cod": "", "in_link": False}
        if tag == "figcaption":
            self.in_figcaption = True
        if tag == "code" and self.figura is not None and self.stiva and self.stiva[-1][0] == "pre":
            self.in_cod = True
        if tag not in ELEMENTE_VIDE:
            self.stiva.append((tag, rand))

    def handle_startendtag(self, tag, attrs):
        a = dict(attrs)
        if "id" in a:
            self.iduri.append((a["id"], self.getpos()[0]))

    def handle_endtag(self, tag):
        rand = self.getpos()[0]
        if tag in ELEMENTE_VIDE:
            return
        if not self.stiva:
            self.erori.append(f"rândul {rand}: </{tag}> fără etichetă deschisă")
            return
        deschis, rand_deschis = self.stiva[-1]
        if deschis != tag:
            self.erori.append(
                f"rândul {rand}: </{tag}> închide <{deschis}> deschis la rândul {rand_deschis}"
            )
            # recuperare: scoate până la eticheta potrivită, dacă există
            for i in range(len(self.stiva) - 1, -1, -1):
                if self.stiva[i][0] == tag:
                    del self.stiva[i:]
                    break
        else:
            self.stiva.pop()
        if tag == "a" and self.figura is not None:
            self.figura["in_link"] = False
        if tag == "figcaption":
            self.in_figcaption = False
        if tag == "code":
            self.in_cod = False
        if tag == "figure" and self.figura is not None:
            self.figuri.append(self.figura)
            self.figura = None

    def _text(self, text: str) -> None:
        if self.figura is None:
            return
        if self.in_cod:
            self.figura["cod"] += text
        if self.figura.get("in_link"):
            self.figura["text_link"] += text

    def handle_data(self, data):
        self._text(data)

    def handle_entityref(self, name):
        self._text(f"&{name};")

    def handle_charref(self, name):
        self._text(f"&#{name};")

    def close(self):
        super().close()
        for tag, rand in self.stiva:
            if tag not in ("html", "body", "head"):
                self.erori.append(f"<{tag}> deschis la rândul {rand} nu este închis")


statistici = {"linkuri_github": 0, "figuri": 0, "randuri_cod": 0, "linkuri_interne": 0,
              "linkuri_readme": 0}


def verifica_link_github(loc: str, href: str) -> tuple[list[str], int, int] | None:
    statistici["linkuri_github"] += 1
    if href[len(PREFIX_GITHUB):].rstrip("/") in PAGINI_DEPOZIT:
        return None
    m = RE_GITHUB.match(href)
    if not m:
        abatere(loc, f"link GitHub cu formă neașteptată: {href}")
        return None
    cale_rel, de_la, pana_la = m.group(1), m.group(2), m.group(3)
    cale = DEPOZIT / cale_rel
    if not cale.exists():
        abatere(loc, f"fișierul nu există: {cale_rel}")
        return None
    if de_la is None:
        return None
    if cale.is_dir():
        abatere(loc, f"interval de rânduri pe un folder: {href}")
        return None
    randuri = randuri_fisier(cale)
    if randuri is None:
        abatere(loc, f"fișierul nu se poate citi ca text: {cale_rel}")
        return None
    a = int(de_la)
    b = int(pana_la) if pana_la else a
    numar = len(randuri) - (1 if randuri and randuri[-1] == "" else 0)
    if a < 1 or b < a or b > numar:
        abatere(loc, f"intervalul L{a}-L{b} nu există în {cale_rel} ({numar} rânduri)")
        return None
    return randuri, a, b


def verifica_figura(nume: str, fig: dict) -> None:
    loc = f"{nume}, rândul {fig['rand']} (figure.cod)"
    href = fig.get("href")
    if not href:
        abatere(loc, "figcaption fără link")
        return
    if not href.startswith(PREFIX_GITHUB):
        abatere(loc, f"linkul din figcaption nu duce la GitHub: {href}")
        return
    rezultat = verifica_link_github(loc, href)
    m = RE_GITHUB.match(href)
    if m:
        cale_rel, de_la, pana_la = m.group(1), m.group(2), m.group(3)
        text = normalizeaza(fig.get("text_link", ""))
        if de_la is None:
            abatere(loc, f"linkul fragmentului nu are interval de rânduri: {href}")
        else:
            b = pana_la or de_la
            asteptat = (f"{cale_rel}, rândurile {de_la}–{b}" if de_la != b
                        else f"{cale_rel}, rândul {de_la}")
            if text != asteptat:
                abatere(loc, f"textul linkului «{text}» nu corespunde adresei (aștept «{asteptat}»)")
    if rezultat is None:
        return
    randuri, a, b = rezultat
    interval = [normalizeaza(r) for r in randuri[a - 1:b]]
    cod = html.unescape(fig["cod"])
    linii = [normalizeaza(r) for r in cod.split("\n")]
    linii = [r for r in linii if r and r != "…"]
    if not linii:
        abatere(loc, "fragment de cod gol")
        return
    if len(cod.strip("\n").split("\n")) > 20:
        abatere(loc, f"fragmentul are {len(cod.strip(chr(10)).split(chr(10)))} rânduri (maxim 20)")
    statistici["figuri"] += 1
    statistici["randuri_cod"] += len(linii)
    poz = 0
    for linie in linii:
        gasit = None
        for i in range(poz, len(interval)):
            if interval[i] == linie:
                gasit = i
                break
        if gasit is None:
            if linie in interval[:poz]:
                abatere(loc, f"rând în altă ordine decât în fișier: «{linie}»")
            else:
                abatere(loc, f"rând care nu există în {m.group(1)} L{a}-L{b}: «{linie}»")
            continue
        poz = gasit + 1


def verifica_html(nume: str, text: str) -> None:
    p = Analizor(nume)
    p.feed(text)
    p.close()
    for e in p.erori:
        abatere(nume, f"HTML: {e}")
    vazute: dict[str, int] = {}
    for i, rand in p.iduri:
        if i in vazute:
            abatere(nume, f"id duplicat «{i}» (rândurile {vazute[i]} și {rand})")
        else:
            vazute[i] = rand
    for href, rand in p.linkuri:
        loc = f"{nume}, rândul {rand}"
        if href.startswith("#"):
            statistici["linkuri_interne"] += 1
            if href[1:] not in vazute:
                abatere(loc, f"link intern spre un id inexistent: {href}")
        elif href.startswith(PREFIX_GITHUB):
            verifica_link_github(loc, href)
        elif href.startswith(("http://", "https://")):
            pass
        else:
            abatere(loc, f"link de formă neașteptată: {href}")
    for fig in p.figuri:
        verifica_figura(nume, fig)


def verifica_readme() -> None:
    text = README.read_text(encoding="utf-8")
    for nr, linie in enumerate(text.split("\n"), 1):
        for m in re.finditer(r"\[[^\]]*\]\(([^)\s]+)\)", linie):
            tinta = m.group(1)
            loc = f"README.md, rândul {nr}"
            statistici["linkuri_readme"] += 1
            if tinta.startswith(PREFIX_GITHUB):
                verifica_link_github(loc, tinta)
                continue
            if tinta.startswith(("http://", "https://", "mailto:", "#")):
                continue
            cale_rel, _, ancora = tinta.partition("#")
            cale = DEPOZIT / cale_rel
            if not cale.exists():
                abatere(loc, f"linkul relativ duce la un fișier inexistent: {tinta}")
                continue
            mr = re.fullmatch(r"L(\d+)(?:-L(\d+))?", ancora) if ancora else None
            if mr:
                verifica_link_github(loc, f"{PREFIX_GITHUB}blob/main/{cale_rel}#{ancora}")


def main() -> int:
    if GHID.exists():
        verifica_html(GHID.name, GHID.read_text(encoding="utf-8"))
    else:
        abatere(str(GHID), "ghidul nu există")
    numar_abateri_ghid = len(abateri)
    verifica_readme()
    numar_abateri_readme = len(abateri) - numar_abateri_ghid

    for a in abateri:
        print(a)
    print()
    print(f"Abateri în ghid: {numar_abateri_ghid}, în README: {numar_abateri_readme}")
    print("Verificate (ghid + README): "
          f"{statistici['linkuri_github']} linkuri GitHub, {statistici['figuri']} fragmente de cod "
          f"({statistici['randuri_cod']} rânduri), {statistici['linkuri_interne']} linkuri interne, "
          f"{statistici['linkuri_readme']} linkuri în README")
    print(f"Total abateri: {len(abateri)}")
    return 1 if abateri else 0


if __name__ == "__main__":
    sys.stdout.reconfigure(encoding="utf-8")
    sys.exit(main())
