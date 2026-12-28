# Dovezi: imaginile și grafica din depozitul Stream

Autor: Claude (asistent AI, Anthropic), la cererea și sub îndrumarea autorului proiectului. Verificările au fost făcute pe 2026-12-16. Regenerarea și cifrele despre depozit au fost refăcute pe 2026-12-28 și privesc commit-ul `e5a6e6c`.

## 1. Ce fișiere grafice urmărește Git

`git ls-files | grep -iE '\.(png|jpe?g|webp|gif|svg|ico|avif|bmp|woff2?|ttf|otf|eot)$'` dă **79** de fișiere:

- `public/assets/img/favicon.svg` (sigla, aceeași cu cea desenată inline în `app/Views/partials/logo.php`);
- 78 de JPEG în `public/assets/img/games/<slug>/`, pentru 18 jocuri: 18 coperți `cover.jpg` (600x800), 54 de capturi `shot-1..3.jpg` (1280x720) și 6 bannere `banner.jpg` (1280x720) la jocurile recomandate (dambovita-2089, delta-de-argint, noaptea-strigoilor, raliul-dunelor, strajerii-bucegilor, ultima-orbita).

Nu există în depozit fișiere de font, PNG, ICO, WEBP ori alte imagini. După `e5a6e6c` s-a adăugat coperta demonstrativă `resources/demo/coperta-demo.jpg` (secțiunea 10).
Istoric: `git log --all -- public/assets/img` dă două commit-uri. Primul e `dfd4daa` (favicon.svg). Al doilea e `3f45664`, cu cele 78 de JPEG adăugate o singură dată și fără versiuni anterioare.

## 2. Uneltele din `resources`

- `imagini.py`. Subcomenzile lui sunt: `procedural` (ilustrație desenată din cod cu numpy și Pillow, deterministă după stil, paletă, seed și variantă), `finalize` (decupare, redimensionare, JPEG progresiv, calitate 86), `title` (scrie titlul pe copertă cu un font din `C:\Windows\Fonts`), `fonts` și `catalog` (toate imaginile jocurilor, după `jocuri.json` și tabelul `CATALOG_IMAGES`). Singurele fișiere citite din afară sunt catalogul și fonturile: `ImageFont.truetype` din `FONT_DIR = C:\Windows\Fonts`, prin lista `FONT_CANDIDATES = bahnschrift, segoeuib, impact, arialbd`. `Image.open` apare doar în `load_rgb`, care citește imaginile intermediare ale programului. Nu folosește rețea, texturi ori fotografii.
- `planse.py` face planșe de control (contact sheet) pentru verificare, cu fontul `segoeui.ttf`. Nu produce nimic din depozit.
- `ai_flux.py` este scriptul încercării din secțiunea 3; nici el nu a produs nimic din depozit. `demo/coperta-demo.py` desenează coperta demonstrativă (secțiunea 10).

## 3. Încercarea cu un generator AI de imagini (2026-12-16, ore UTC)

Înainte ca toate imaginile să fie desenate de `imagini.py`, a fost încercat și modelul FLUX.1 [schnell], printr-un Space public Hugging Face, cu scriptul de probă `resources/ai_flux.py` (prima cerere a fost trimisă direct, înainte de a fi scris scriptul). Ce s-a întâmplat:

- 14:19–14:21: două probe, un turn pe faleză și un banner de test. Nu au legătură cu jocurile.
- ~14:23: o copertă pentru **strajerii-bucegilor** (seed 42), folosită temporar. Bannerul și prima captură au eșuat.
- ~14:28: o copertă pentru **cetatea-de-lut**, care n-a fost folosită. Au urmat erori de cotă.
- 14:23 și 14:36: alte încercări (bannerele delta-de-argint și strajerii-bucegilor) au eșuat.
- 14:37: coperta strajerii-bucegilor a fost înlocuită cu una desenată de `imagini.py` (munti, seed 701, varianta 2, apoi titlul).
- 14:42: toate fișierele WEBP primite de la generator au fost șterse.

Imaginile au intrat în depozit abia după aceea, la 16:01 (commit-ul `3f45664`, 18:01 ora României), deci nicio imagine generată cu AI nu se află nici în istoricul Git.

Catalogul `resources/jocuri.json` păstrează, în câmpul `artPrompts`, descrieri vizuale în engleză scrise pentru varianta cu un generator AI. `imagini.py` nu le citește: din catalog folosește numai `slug`, `title`, `sceneStyle` și `palette`.

## 4. Dovada tare: regenerarea octet cu octet

Verificarea din 2026-12-16 a refăcut fiecare imagine cu lanțul exact de comenzi folosit la realizarea ei. Aceiași parametri sunt acum în tabelul `CATALOG_IMAGES` din `resources/imagini.py`, iar pe 2026-12-28 verificarea a fost repetată cu comanda `python resources/imagini.py catalog`. Lanțul pentru fiecare joc:

- **6 jocuri**: delta-de-argint/delta/101, abisul-tacut/adancuri/201, gradina-de-pe-nor/insule-plutitoare/301, liga-de-cartier/teren-cartier/401, serpentine-carpatine/serpentine/501, raliul-dunelor/raliu-desert/601 (joc/stil/seed). Lanțul: `procedural` .png, apoi `finalize`, apoi `title` (accentul este palette[3]). Bannerul are seed-ul jocului și varianta 1; capturile au seed+v și varianta v.
- **dambovita-2089**: oras-neon, seed 202. Coperta are varianta 1 și `title "Dâmbovița 2089" #ff4fa3`. Bannerul are varianta 2. Capturile au seed-urile 203–205 și variantele 1–3.
- **vanatorul-de-comete**: spatiu. Capturile 1–2 au seed-urile 204/205. shot-3 și coperta sunt oglindite (seed-urile 811 v3 și 801 v3), iar titlul este `title "Vânătorul de comete" #4ee6f0`.
- **strajerii-bucegilor**: munti. Capturile au seed-urile 102–104. Coperta are seed 701 v2 și titlu. Bannerul are seed 711 v1, oglindit.
- **noaptea-strigoilor**: padure. shot-1 are seed 202. shot-2 are 221 v2 (γ 0.8, ×1.12), shot-3 are 204 v3 (γ 0.78, ×1.15), bannerul are 206 v2 (γ 0.8, ×1.12). Coperta are 211 v1, oglindită, cu titlu.
- **ultima-orbita**: spatiu. Capturile au seed-urile 302, 303 și 312 v3. Coperta are seed 305 și titlu `#ffd166`. Bannerul are 822 v1, oglindit.
- **cartea-prismelor**: abstract-puzzle, cu capturile 402–404 și coperta 405. **coborarea-alba**: munti, cu capturile 502–504 și coperta 861 v3 cu titlu. **coroana-de-cenusa**: castel, cu capturile 602–604 și coperta 605.
- **cetatea-de-lut**: castel 301–304. **turnul-ceasornicarului**: abstract-puzzle 321–324. **sub-cetatea-uitata**: temnita-pixel 341, 342, 344. Acolo shot-2 este decupajul (200,290,840,650) din bannerul 412 v2, mărit NEAREST și trecut prin `finalize`. **padurea-licuricilor**: padure, cu coperta 402, capturile 352 v1, 406 v1 și 405 v2.

Oglindirea și luminarea (γ urmat de un factor) se aplică scenei înainte de HUD; sunt opțiunile `mirror`, `gamma` și `gain` ale funcției `procedural`.

Rezultat, la ambele verificări: **IDENTIC: 78, DIFERIT: 0** (MD5 egal pentru fiecare fișier, de exemplu `abisul-tacut/cover.jpg 7b8d8130b3e4185e190b333f1d937529`). Identitatea octet cu octet cere aceleași versiuni ale bibliotecilor (`resources/requirements.txt`) și un procesor cu aceleași instrucțiuni; altfel pot apărea diferențe mici, de rotunjire.
Concluzie: toate cele 78 de imagini ale jocurilor sunt desenate de programul imagini.py. Niciuna nu provine dintr-un model AI. FLUX.1 [schnell] nu are nicio contribuție în depozit, așa că licența modelului nu se aplică.

## 5. Bibliotecile folosite de program (metadatele pachetelor instalate)

`python -m pip list` și `importlib.metadata` dau:

- Python 3.12.10;
- **Pillow 13.0.0**: `License-Expression: MIT-CMU`, autor „Jeffrey 'Alex' Clark”. `LICENSE` numește deținătorii: Secret Labs AB (1997-2011), Fredrik Lundh și contribuitorii (1995-2011), Jeffrey 'Alex' Clark și contribuitorii (din 2010). Pachetul include FreeType 2.14.3, folosit la titluri, și libjpeg-turbo 3.2.0, folosit la codarea JPEG (licențele lor sunt în `programe-si-biblioteci.md`, secțiunea C);
- **NumPy 2.5.5**: `License-Expression: BSD-3-Clause AND 0BSD AND MIT AND Zlib AND CC0-1.0`. `LICENSE.txt` conține „Copyright (c) 2005-2025, NumPy Developers”, licența BSD cu 3 clauze;
- celelalte pachete instalate (lameenc, miniaudio, cffi, pycparser) nu sunt importate de imagini.py.

## 6. Fonturile din titlurile copertelor

- `pick_font(98)` întoarce `C:\Windows\Fonts\bahnschrift.ttf`, cu varianta „Bold SemiCondensed”. Comanda `title` afișează fontul folosit (de exemplu „font bahnschrift.ttf 98px”), iar copertele refăcute cu el ies identice, deci toate titlurile sunt scrise cu Bahnschrift. `imagini.py fonts` arată că bahnschrift are toate diacriticele, deci e mereu prima alegere.
- Tabela „name” a fontului: drepturile sunt ale Microsoft Corporation (2018), care e și producătorul; Family „Bahnschrift”; Version „Version 2.07;210929233650”; Designer „Aaron Bell”. Descrierea licenței spune că fontul e livrat de Microsoft și că poate fi folosit la crearea, afișarea și tipărirea de conținut, după termenii produsului Microsoft cu care a venit; mai permite încorporarea în conținut, după restricțiile din font, și trimiterea temporară la o imprimantă, iar altă folosire nu. Trimite la `https://docs.microsoft.com/typography/about`. OS/2 fsType = 8 (editable embedding).
- Pagina oficială Microsoft despre redistribuirea fonturilor (https://learn.microsoft.com/en-us/typography/fonts/font-faq, actualizată pe 2024-11-19, citită pe 2026-12-16):
  - tratează crearea de fișiere grafice ca pe tipărire;
  - permite includerea în aplicații a imaginilor GIF, PNG ori JPEG cu text făcute cu fonturile Windows, cu condiția ca produsul folosit să nu fie licențiat anume pentru uz casnic, de student ori necomercial. Imaginile au fost făcute pe Windows 11 Pro;
  - nu permite redistribuirea fonturilor Windows. Depozitul nu conține fișierul fontului, ci doar titluri randate ca pixeli în JPEG.
- HUD-ul capturilor nu conține text (în draw_hud nu există apeluri `.text`); singurele apeluri `.text` sunt în `title_cover`.

## 7. Metadatele imaginilor

Pillow citește toate cele 78 de fișiere la fel: JPEG RGB, cu un singur segment APP0 JFIF 1.1 (densitate 1:1), progresiv. Nu au EXIF (0 câmpuri), profil ICC, comentarii, XMP, câmpul Software ori semnături C2PA (`grep -a` după Exif/XMP/Adobe/Software/ICC/c2pa nu dă rezultate).

## 8. Sigla și faviconul

`favicon.svg` are 12 rânduri de SVG scris direct, ca text: un `linearGradient` #A78BFA→#FB7185, un `rect` rx=10 și trei `path` „M8 16c6-6 10 6 16 0s10 6 16 0”. Nu are metadate de editor (Inkscape/Illustrator). Conținutul scris la realizare este identic octet cu octet cu fișierul (MD5 b653db036bb7b029751bf237a1791c61). Commit-ul `dfd4daa` are rândul „Co-Authored-By: Claude Fable 5.2”. `app/Views/partials/logo.php` conține același desen inline și textul „Stream”.

## 9. Pictogramele și fonturile paginii

- Pictogramele interfeței sunt caractere Unicode ori CSS. Carusel: „‹” și „›” în `home/index.php`, „❚❚” și „▶” în `carousel.js`. Butonul hamburger e făcut din trei `span.nav-toggle__bar` desenate cu CSS. Punctele caruselului vin din CSS (`content: ""`). Restul sunt degradeuri CSS (`background-image: var(--gradient-accent)` și `linear-gradient`).
- Nu există fonturi de pictograme, `@font-face`, Google Fonts ori fișiere de font în depozit. `base.css` declară doar fonturile sistemului: `--font-sans: system-ui, -apple-system, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif` și `--font-mono: ui-monospace, "Cascadia Mono", Consolas, monospace`. După pagina Microsoft citată, numele fonturilor Windows pot fi puse într-o listă CSS, pentru că fontul se folosește pe dispozitivul vizitatorului.
- În `app/Views` sunt 11 etichete `<img>`: 9 afișează imaginile jocurilor (coperte, bannere, capturi), iar 2 previzualizează fișierele alese în formularul de administrare.

## 10. Coperta demonstrativă (`resources/demo/coperta-demo.jpg`)

JPEG de 600x800, 26.201 de octeți, pentru jocul fictiv „Lumina Deltei” din `resources/demo/joc-demo.txt`, cu care se încearcă formularul „Adaugă un joc”. Este desenată de Claude cu Python și Pillow (un degrade, un disc și o siluetă de munți), fără imagini terțe. Titlul este scris cu Segoe UI Bold, iar subtitlul cu Segoe UI, fonturi ale Microsoft Corporation livrate cu Windows; pentru ele sunt valabile observațiile din secțiunea 6. Programul care a desenat-o este `resources/demo/coperta-demo.py`; la verificările din 2026-12-16 și 2026-12-28, desenul refăcut a ieșit identic octet cu octet (MD5 1f2e10eb6af5c282f5ccb7334ca2cae2).
