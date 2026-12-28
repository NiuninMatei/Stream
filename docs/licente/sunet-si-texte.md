# Inventar de autori și licențe: sunetul și textele

Autor: Claude (asistent AI, Anthropic), la cererea și sub îndrumarea autorului proiectului. Verificările au fost făcute pe 2026-12-16. Regenerarea și cifrele despre depozit au fost refăcute pe 2026-12-28 și privesc commit-ul `e5a6e6c`.

## A. Cele trei fișiere MP3 din `public/assets/audio`

### A1. Cum sunt făcute
- Programul `resources/muzica.py` importă doar `argparse`, `sys`, `wave`, `pathlib`, `numpy` și, la salvare, `lameenc` (`grep -n "import\|requests\|http\|open("`). Nu citește niciun fișier audio, nu încarcă eșantioane și nu face cereri de rețea. Singurul `open(` din program scrie un WAV, și doar când se dă opțiunea `--wav`.
- Totul se calculează: sinteză aditivă (sume de sinusoide armonice cu anvelopă), zgomot pseudo-aleator `numpy.random.default_rng(seed)` cu semințele fixe 1, 2 și 3, reverberație prin convoluție cu un răspuns la impuls sintetic și filtre FFT. Melodiile, acordurile și ritmurile sunt scrise notă cu notă în cod (listele `theme`, `var`, `nai`, `mel`, `chords`).

### A2. Regenerare și comparare
Comanda, cu versiunile bibliotecilor din `resources/requirements.txt`: `python resources/muzica.py <folder>`
```
OK ...\strajerii-bucegilor.mp3  29.0 s  vârf -6.0 dBFS  RMS -18.0 dBFS  453 KB
OK ...\delta-de-argint.mp3      29.4 s  vârf -7.0 dBFS  RMS -18.2 dBFS  460 KB
OK ...\ultima-orbita.mp3        27.2 s  vârf -6.0 dBFS  RMS -18.6 dBFS  425 KB
```
Toate trei fișierele regenerate sunt identice octet cu octet cu cele din depozit. Sumele SHA-256, egale între fișierul regenerat și cel din depozit:
- delta-de-argint.mp3: 4868911572b7efc898445eaef2e7c0d94ce138b48a3e95dc8f947b79ae96e0b7
- strajerii-bucegilor.mp3: 48a5e05a4a1ba4c4e42b982cf92930a16d1042a32e1b90bc99eff93d320be020
- ultima-orbita.mp3: e7c6d902d5e0e99acb0035f03c611d06d86ec62c2097dd10679260dc48e205cd

Istoric (`git log -- public/assets/audio`):
- `3f45664` (16.12, 18:01): prima versiune;
- `b039d04` (16.12, 20:00): versiunea refăcută, cu volum mai mic și acompaniament aliniat.

Ambele commit-uri au autorul Git „Niunin Matei-Gabriel” și nu au rândul Co-Authored-By. Prima versiune rămâne în istoricul public, dar nu se mai poate regenera, pentru că programul s-a schimbat între timp. Și ea a fost produsă de `muzica.py`: înainte de schimbare, programul de atunci o reproducea octet cu octet.

### A3. Bibliotecile (din metadatele pachetelor instalate)
| Unealtă | Versiune | Licență (din metadate) | Deținător |
|---|---|---|---|
| Python | 3.12.10 | PSF License, versiunea 2 | Python Software Foundation |
| numpy | 2.5.5 | `License-Expression: BSD-3-Clause AND 0BSD AND MIT AND Zlib AND CC0-1.0`; LICENSE.txt: „Copyright (c) 2005-2025, NumPy Developers” | NumPy Developers |
| lameenc | 1.9.0 | `License-Expression: LGPL-3.0-or-later`; fișierul LICENSE este GNU LGPL v3 | Chris Staite (github.com/chrisstaite/lameenc) |
| LAME, codorul MP3 împachetat de lameenc | 4.0 | GNU LGPL. Fișierul COPYING din sursele LAME: „GNU LIBRARY GENERAL PUBLIC LICENSE Version 2, June 1991”. Pagina lame.sourceforge.io/license.txt trimite tot la LGPL. Decodorul mpglib este sub GPL, dar codarea nu îl folosește. | dezvoltatorii LAME (lame.sourceforge.io) |

Versiunea 4.0 a LAME reiese din două surse independente:
- `CMakeLists.txt` din depozitul lameenc de pe GitHub descarcă arhiva `lame-4.0.tar.gz` de pe SourceForge;
- fiecare MP3 conține șirul `LAME4.0`, pe care codorul îl scrie în datele auxiliare ale cadrelor.

### A4. Etichetele fișierelor MP3 (citite cu Python)
- Toate trei încep direct cu un cadru MPEG (`fffb90`): nu au ID3v2, ID3v1 (`TAG`), APE, `Xing` sau `Info`.
- Singura marcă din fișiere este `LAME4.0`, adică versiunea codorului.
- Fișierele nu au titlu, artist, drepturi de autor ori comentariu (TIT2, TPE1, TCOP și COMM lipsesc).
- Antetul cadrului: MPEG-1 Layer III, 128 kbps, 44 100 Hz, joint stereo.

### A5. S-a folosit vreun serviciu de generare de muzică?
Nu. Programul nu face cereri de rețea și nu citește fișiere audio, iar regenerarea identică arată că el produce fișierele din depozit. Nici în jurnalele de lucru ale proiectului nu apare vreun apel către un serviciu de generare de muzică ori vreo descărcare de sunete.

## B. Textele
- **Numele și descrierile jocurilor, studiourile, editorii, cerințele de sistem** vin din `resources/jocuri.json`, scris direct de Claude Opus 5.5, fără căutări pe web ori alte surse.
- `seed.sql` este generat din `jocuri.json` de `bin/build-seed.php` (antetul: „Generat de bin/build-seed.php — nu edita manual. Sursa: jocuri.json”). Toate cele 90 de câmpuri verificate (titlu, descriere scurtă, descriere, dezvoltator, editor × 18) se regăsesc literal în seed.sql.
- **Recenziile demo, utilizatorii demo și textele tranzacțiilor** sunt constante scrise în `bin/build-seed.php`: `POSITIVE_REVIEW_TEXTS`, `NEGATIVE_REVIEW_TEXTS`, `MULTIPLAYER_REVIEW_TEXTS`, `DEMO_USERS` și `DEPOSIT_DESCRIPTION` („Adăugare de fonduri (simulare)”).
- **Textele interfeței** sunt în `app/Views`. Cele 24 de commit-uri care ating vederile, cele 3 ale `bin/build-seed.php`, cele 3 ale `seed.sql` și cele 3 ale `DownloadService.php` au toate rândul „Co-Authored-By: Claude Fable 5.2”. În total sunt 60 de asemenea rânduri în istoric.
- Textele au fost scrise de două modele Claude: cele mai multe de Claude Opus 5.5, la indicațiile lui Claude Fable 5.2, care a coordonat lucrul. Rândul din commit-uri îl numește numai pe al doilea.
- Dintre vederi, numai pagina „Despre” (`app/Views/pages/about.php`) numește autorul proiectului și asistentul AI; ea trimite la secțiunea „Autori, resurse și licențe” din README. Celelalte vederi nu conțin mențiuni despre licențe ori autori (`grep -i "licen|autor|claude|anthropic|https?://" app/Views`; în rest apare doar namespace-ul SVG w3.org).

### Sondaj de nume (9 căutări pe web, 2026-12-16: 9 studiouri și editori, 17 dintre cele 18 titluri)
| Nume căutate | Rezultat |
|---|---|
| Lumen Est Publishing | nicio firmă cu acest nume |
| Fulger Alb Studios, Pixel Fântână | nimic |
| Orbital Nouă Games, Cerneală și Cod, Atelierul Vâlcan | nimic cu aceste nume |
| Studioul Ciocârlia, Dealul cu Mori Interactive, Editura Hora Digitală | nimic |
| Coroana de Cenușă, Noaptea Strigoilor, Ultima Orbită | niciun joc cu aceste titluri |
| Străjerii Bucegilor, Dâmbovița 2089, Abisul Tăcut, Turnul Ceasornicarului | nimic |
| Delta de Argint, Cetatea de Lut, Serpentine Carpatine, Vânătorul de Comete | nimic |
| Pădurea Licuricilor | nimic |
| Liga de Cartier, Cartea Prismelor, Grădina de pe Nor, Raliul Dunelor, Coborârea Albă | nimic |

Rezultat: niciunul dintre cele 9 studiouri și editori și niciunul dintre cele 17 titluri căutate nu este numele unui produs ori al unei firme reale găsite. Titlul „Sub Cetatea Uitată” nu a fost căutat.

Singurele nume reale din texte sunt cele din cerințele de sistem: Windows 10, Intel Core, AMD (Athlon, FX, A8, Ryzen, Radeon), NVIDIA GeForce, DirectX și OpenGL. Sunt folosite doar ca să numească componentele. Sunt mărci comerciale ale deținătorilor lor, nu conținut preluat.

## C. Pachetul ZIP generat la descărcare (`app/Services/DownloadService.php`)
Arhiva conține două fișiere text, construite în cod:
- `README.txt`: titlul jocului, „Dezvoltator: …”, „Editor: …” și rândul „Stream este un proiect de facultate: jocul este fictiv, iar pachetul conține doar acest fișier și licența.”;
- `licenta.txt`: „Licență personală”, jocul, utilizatorul, o cheie HMAC-SHA256 de forma XXXXX-XXXXX-XXXXX-XXXXX și data emiterii.

„Licența” din arhivă este o licență fictivă de utilizare a jocului, nu o licență a proiectului. Arhiva nu conține niciun text despre licența codului ori a resurselor și nu numește autorul proiectului ori asistentul AI: apar doar dezvoltatorul și editorul fictiv al jocului.

## D. Baza de date demo (`database/seed.sql`, 238 de rânduri)
Baza are inserări în 12 tabele: users, genres, games, game_genres, game_screenshots, reviews, orders, order_items, library_items, wallet_transactions, wishlist_items, cart_items.
- Nu conține niciun URL (`grep https?://` nu găsește nimic).
- Singurele adrese de e-mail sunt cele 7 conturi demo `@stream.test`, un domeniu rezervat pentru teste.
- Parolele sunt hash-uri bcrypt generate local.
- Căile spre imagini și sunete sunt relative, sub `assets/...`.
- Textele vin toate din `jocuri.json` și din constantele din `build-seed.php`.

Nimic din baza de date nu este preluat de la terți, cu excepția mărcilor de componente din cerințele de sistem (vezi secțiunea B).
