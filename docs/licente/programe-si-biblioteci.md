# Inventar: programe și biblioteci (dovezi)

Autor: Claude (asistent AI, Anthropic), la cererea și sub îndrumarea autorului proiectului. Verificările au fost făcute pe 2026-12-16, direct pe programele instalate și pe depozit. Cifrele despre depozit privesc commit-ul `e5a6e6c` și au fost recalculate pe 2026-12-28.

## A. Ce declară depozitul (Composer)

- `composer.json`: `"license": "proprietary"`; `require`: numai `php ^8.2` și extensiile `ext-fileinfo`, `ext-mbstring`, `ext-pdo`, `ext-pdo_mysql`, `ext-zip` (nu cere niciun pachet); `require-dev`: `phpunit/phpunit ^11.5`.
- `php composer.phar licenses --format=json` (Composer 2.11.4): 27 de pachete. `composer.lock` are `packages` = 0 și `packages-dev` = 27. Prin urmare toate pachetele sunt numai pentru dezvoltare și teste.
- Cerut direct: `phpunit/phpunit` 11.5.58. Celelalte 26 sunt dependențe directe ori indirecte ale lui (câmpul `require` din lock).
- Ce se folosește la rulare: doar autoloader-ul generat de Composer (`public/index.php:13-20` face require pe `vendor/autoload.php`). Fișierele lui sunt în `vendor/composer`, cu LICENSE MIT, „Copyright (c) Nils Adermann, Jordi Boggiano”.
- `vendor` nu este în depozit: `git ls-files | grep -c '^vendor/'` = 0; `git check-ignore -v vendor/` → `.gitignore:1:/vendor/`.

| Pachet | Versiune | Licență | Autori (composer.lock; acolo unde lipsesc, rândul Copyright din vendor/.../LICENSE) |
|---|---|---|---|
| phpunit/phpunit (direct) | 11.5.58 | BSD-3-Clause | Sebastian Bergmann (LICENSE: Copyright (c) 2001-2026, Sebastian Bergmann) |
| phpunit/php-code-coverage | 11.0.12 | BSD-3-Clause | Sebastian Bergmann |
| phpunit/php-file-iterator | 5.1.1 | BSD-3-Clause | Sebastian Bergmann |
| phpunit/php-invoker | 5.0.1 | BSD-3-Clause | Sebastian Bergmann |
| phpunit/php-text-template | 4.0.1 | BSD-3-Clause | Sebastian Bergmann |
| phpunit/php-timer | 7.0.1 | BSD-3-Clause | Sebastian Bergmann |
| sebastian/cli-parser | 3.0.2 | BSD-3-Clause | Sebastian Bergmann |
| sebastian/code-unit | 3.0.3 | BSD-3-Clause | Sebastian Bergmann |
| sebastian/code-unit-reverse-lookup | 4.0.1 | BSD-3-Clause | Sebastian Bergmann |
| sebastian/comparator | 6.3.3 | BSD-3-Clause | Sebastian Bergmann, Jeff Welch, Volker Dusch, Bernhard Schussek |
| sebastian/complexity | 4.0.1 | BSD-3-Clause | Sebastian Bergmann |
| sebastian/diff | 6.0.2 | BSD-3-Clause | Sebastian Bergmann, Kore Nordmann |
| sebastian/environment | 7.2.1 | BSD-3-Clause | Sebastian Bergmann |
| sebastian/exporter | 6.3.2 | BSD-3-Clause | Sebastian Bergmann, Jeff Welch, Volker Dusch, Adam Harvey, Bernhard Schussek |
| sebastian/global-state | 7.0.2 | BSD-3-Clause | Sebastian Bergmann |
| sebastian/lines-of-code | 3.0.1 | BSD-3-Clause | Sebastian Bergmann |
| sebastian/object-enumerator | 6.0.1 | BSD-3-Clause | Sebastian Bergmann |
| sebastian/object-reflector | 4.0.1 | BSD-3-Clause | Sebastian Bergmann |
| sebastian/recursion-context | 6.0.3 | BSD-3-Clause | Sebastian Bergmann, Jeff Welch, Adam Harvey |
| sebastian/type | 5.1.3 | BSD-3-Clause | Sebastian Bergmann |
| sebastian/version | 5.0.2 | BSD-3-Clause | Sebastian Bergmann |
| phar-io/manifest | 2.0.4 | BSD-3-Clause | Arne Blankerts, Sebastian Heuer, Sebastian Bergmann |
| phar-io/version | 3.2.1 | BSD-3-Clause | Arne Blankerts, Sebastian Heuer, Sebastian Bergmann |
| theseer/tokenizer | 1.3.1 | BSD-3-Clause | Arne Blankerts |
| nikic/php-parser | v5.10.0 | BSD-3-Clause | Nikita Popov |
| myclabs/deep-copy | 1.14.0 | MIT | lock fără autori; LICENSE: Copyright (c) 2013 My C-Sense |
| staabm/side-effects-detector | 1.0.5 | MIT | lock fără autori; LICENSE: Copyright (c) 2021 Markus Staab |

## B. Mediul de rulare

| Program | Versiune (comanda) | Licență (fișier de pe disc) | Deținător |
|---|---|---|---|
| XAMPP | 8.2.12-0 (`C:\xampp\properties.ini`; `readme_en.txt`: „ApacheFriends XAMPP Version 8.2.12”) | GNU GPL v2 (`C:\xampp\licenses\xampp\gpl.txt`; `licenses\xampp-control-panel\LICENSE` tot GPL v2) | Apache Friends (numele din readme) |
| PHP | 8.2.12 (`php -v`) | The PHP License, version 3.01 (`C:\xampp\php\license.txt`) | The PHP Group (Copyright (c) 1999 - 2022) |
| Apache HTTP Server | 2.4.58 Win64, build Apache Lounge VS17 (`httpd.exe -v`) | Apache License 2.0 (`C:\xampp\apache\LICENSE.txt`); `NOTICE.txt`: „Copyright 2023 The Apache Software Foundation” | The Apache Software Foundation |
| MariaDB | 10.4.32 (`mysqld.exe --version`) | GNU GPL v2 (`C:\xampp\mysql\COPYING`; în `licenses\mysql` și COPYING.LIB) | MariaDB Corporation, MariaDB Foundation și comunitatea de contribuitori (`mysql\README.md`), pe baza MySQL, al cărui deținător este Oracle Corporation |
| phpMyAdmin (din XAMPP, pomenit în README pentru a vedea baza) | 5.2.1 (`Version.php`) | GNU GPL v2 (`phpMyAdmin\LICENSE`) | proiectul phpMyAdmin |
| Composer | 2.11.4 (`composer --version`) | MIT (LICENSE din `composer.phar`) | Nils Adermann, Jordi Boggiano |
| Git | 2.56.1.windows.2 (`git --version`) | GNU GPL v2 (`C:\Program Files\Git\LICENSE.txt`, cu nota lui Linus Torvalds) | proiectul Git / Git for Windows |

## C. Uneltele care au produs resursele (folderul `resources`)

- Python 3.12.10, într-un mediu virtual. Licența: PSF License, versiunea 2 (`LICENSE.txt` din instalarea Python), Python Software Foundation.
- Pachetele instalate (citite cu `importlib.metadata`, câmpurile License-Expression/License):

| Pachet | Versiune | Licență | Autor (metadate) | Rol |
|---|---|---|---|---|
| numpy | 2.5.5 | BSD-3-Clause AND 0BSD AND MIT AND Zlib AND CC0-1.0 | Travis E. Oliphant et al. | calcul în `imagini.py` (desen procedural) și `muzica.py` (sinteză) |
| pillow | 13.0.0 | MIT-CMU | Jeffrey 'Alex' Clark | desen, decupare și JPEG în `imagini.py` și `demo/coperta-demo.py`; planșe în `planse.py` |
| lameenc | 1.9.0 | LGPL-3.0-or-later | Chris Staite | codare MP3 în `muzica.py` (`save_mp3`), cu codorul LAME 4.0 inclus (vezi `sunet-si-texte.md`, secțiunea A3) |
| miniaudio | 1.73 | MIT | Irmen de Jong | nu este importat în unelte; a fost folosit la verificarea sunetului (decodarea MP3 pentru măsurători de nivel) |
| cffi | 2.1.1 | MIT-0 | Armin Rigo, Maciej Fijalkowski | dependență a lui miniaudio |
| pycparser | 3.12 | BSD-3-Clause | Eli Bendersky | dependență a lui cffi |
| pip | 25.0.1 | MIT | The pip developers | instalarea pachetelor |

- Pillow include și alte biblioteci. Imaginile proiectului trec prin două dintre ele (versiunile sunt citite cu `PIL.features`): FreeType 2.14.3, care randează titlurile (FreeType License ori GNU GPL v2, la alegere; David Turner, Robert Wilhelm, Werner Lemberg), și libjpeg-turbo 3.2.0, care codează JPEG (licența IJG și BSD-3-Clause; D. R. Commander și contribuitorii, pe baza codului Independent JPEG Group).
- La început a fost încercat și un generator AI de imagini (FLUX.1 [schnell]), cu scriptul de probă `resources/ai_flux.py`. Nicio imagine din depozit nu vine de acolo: toate cele 78 de imagini ale jocurilor ies identice octet cu octet la regenerarea cu `imagini.py` (vezi `imagini.md`, secțiunile 3 și 4).
- `valideaza_jocuri.py` și `ai_flux.py` folosesc numai biblioteca standard.
- Fonturi: `imagini.py` scrie titlurile cu fonturi din `C:\Windows\Fonts`, în ordinea bahnschrift, segoeuib, impact, arialbd. Toate au diacriticele (`imagini.py fonts`), deci titlurile de pe coperți sunt scrise cu primul, Bahnschrift (vezi `imagini.md`, secțiunea 6). Planșele de control ale lui `planse.py` și coperta demonstrativă folosesc Segoe UI. În tabela name a fonturilor scrie „Microsoft supplied font”, iar drepturile sunt ale Microsoft Corporation (Bahnschrift, Segoe UI) și ale Monotype (Impact, Arial).

## D. Uneltele de verificare

- `resources/e2e/package.json` cere `puppeteer-core ^26.2.0`. Pachetul instalat: 26.2.0, Apache-2.0, autor „The Chromium Authors”. Dependențele lui au licențe MIT, ISC, Apache-2.0 și BSD-3-Clause (devtools-protocol).
- Node.js v26.13.0 (MIT). Browserul: `proba.js` folosește `C:/Program Files/Google/Chrome/Application/chrome.exe`, adică Google Chrome, la data verificărilor versiunea 159.0.8154.59, cu mențiunea „Copyright 2026 Google LLC”.
- `docs/verifica_ghid.py`, care compară ghidul și linkurile din README cu fișierele din depozit, folosește numai biblioteca standard Python.
- Aceste unelte nu au produs nimic din depozit, în afară de `resources/e2e/package-lock.json`, scris de npm, care vine cu Node.js.

## E. Cod al altcuiva în depozit (commit-ul `e5a6e6c`, 307 fișiere urmărite)

- `git grep` după copyright, (c), license, SPDX, „all rights reserved”, MIT, Apache sau GNU nu găsește niciun antet de licență. În afara README-ului (secțiunea „Autori, resurse și licențe”), a lui `composer.lock` și a paginii „Despre”, care trimite la acea secțiune, singurele rezultate sunt „cheia de licență” fictivă din `DownloadService.php` și din testul lui, `"license": "proprietary"` din `composer.json` și un comentariu din `Response.php` despre configurarea Apache.
- `git grep` după normalize/reset.css, bootstrap, tailwind, jquery, font-awesome, Google Fonts, CDN-uri și stackoverflow nu găsește nimic (doar `bootstrap="vendor/autoload.php"` din phpunit.xml).
- Niciun fișier minificat. Singurele fișiere cu linii de peste 400 de caractere sunt `database/seed.sql`, cu date, și `README.md`, cu paragrafe și rânduri de tabel. CSS-ul are 2.699 de rânduri, iar JS-ul 248.
- Comentariile în engleză din app, public, bin, config și tests: 0 rezultate.
- Resetarea din `base.css` are doar `box-sizing` și `margin: 0`, idiomuri generice, nu o resetare cunoscută copiată.
- Fonturile din pagină sunt doar stive de fonturi de sistem (`system-ui`, „Segoe UI”, Roboto...). Nu există `@font-face` și niciun fișier de font în depozit.
- Fără încărcări din afară: toate `<script>` și `<link>` folosesc `asset(...)` local. Antetul `Content-Security-Policy: default-src 'self'` a fost confirmat cu curl pe aplicația pornită (2026-12-16). Paginile `/`, `/store`, `/games/delta-de-argint` și `/login` (cereri GET) nu au nicio adresă externă, cu excepția spațiului de nume `http://www.w3.org` din SVG; pagina „Despre” are un link spre depozitul public. CSS-ul și JS-ul servite nu au adrese externe și nu folosesc fetch sau XHR.
- Text cu mărci reale: `seed.sql` pomenește în cerințele de sistem plăci și procesoare reale (NVIDIA, AMD, Intel). Sunt date, nu cod (vezi `sunet-si-texte.md`, secțiunea B).

## F. Licența depozitului

- `composer.json`: `"license": "proprietary"`.
- Nu există niciun fișier LICENSE, COPYING, NOTICE, AUTHORS sau CREDITS (`git ls-files`).
- README spune la început: „Proiect educațional, necomercial... imaginile și sunetele sunt create pentru acest proiect... Imaginile sunt generate procedural, iar fragmentele muzicale sunt sintetizate notă cu notă, cu programe scrise pentru acest proiect.” Secțiunea lui „Autori, resurse și licențe” numește autorul proiectului, contribuția asistentului AI, autorii resurselor și licențele programelor folosite.
- Commit-uri până la `e5a6e6c`: 62, toate cu autorul „Niunin Matei-Gabriel”; 60 au „Co-Authored-By: Claude Fable 5.2”. Celelalte două sunt commit-urile cu resursele jocurilor, `3f45664` și `b039d04`.
