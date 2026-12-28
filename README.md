# Stream

Stream este un magazin web de jocuri fictive, realizat ca proiect de facultate la disciplina „Dezvoltarea aplicațiilor WEB”.

Depozitul public: <https://github.com/NiuninMatei/Stream>

Vizitatorul răsfoiește catalogul (căutare, filtre, sortare, paginare) și vede pagina fiecărui joc: galerie tip carusel, descriere, cerințe de sistem, fragment din coloana sonoră și recenzii. Utilizatorul autentificat are coș, portofel simulat, bibliotecă (descărcarea unui pachet ZIP și rambursarea unui joc plătit în 14 zile, dacă nu a fost descărcat), listă de dorințe, recenzii, istoricul comenzilor și pagina contului. Administratorul are un panou cu statistici și administrează jocurile (cu încărcare de imagini și audio), genurile și utilizatorii, vede toate comenzile și poate șterge orice recenzie.

Toate jocurile sunt fictive, iar plățile sunt simulate: nu se folosește niciun card și nu se transferă bani reali.

Proiect educațional, necomercial. Numele aplicației, sigla, jocurile, studiourile, editorii, imaginile și sunetele sunt create pentru acest proiect și nu au nicio legătură cu vreo platformă de distribuție sau companie existentă. Imaginile sunt generate procedural, iar fragmentele muzicale sunt sintetizate notă cu notă, cu programe scrise pentru acest proiect.

Tehnologii: PHP 8.2 fără framework, MySQL (MariaDB din XAMPP), HTML, CSS scris de mână și JavaScript simplu. Composer este folosit doar pentru autoload (PSR-4) și PHPUnit. Aplicația rulează fără internet; doar `composer install` îl cere, o singură dată.

## Cerințe

- XAMPP 8.2.12 (PHP 8.2.12, Apache, MariaDB 10.4), cu extensiile `pdo_mysql`, `mbstring`, `fileinfo` și `zip` active. Primele trei sunt active implicit; `zip` nu este: în `C:\xampp\php\php.ini` se caută rândul `;extension=zip`, se șterge `;` din fața lui, se salvează fișierul și se repornește Apache din XAMPP Control Panel;
- Composer 2;
- comanda `php` disponibilă în terminal (de exemplu din „Shell” în XAMPP Control Panel sau cu `C:\xampp\php` adăugat în `PATH`).

## Instalare pe XAMPP

Comenzile se rulează din folderul proiectului: depozitul clonat cu `git clone https://github.com/NiuninMatei/Stream.git`, folderul `Stream-main` din arhiva ZIP descărcată de pe GitHub ori folderul `Stream` din arhiva predată. Mai jos, `<calea-proiectului>` este calea completă a acestui folder.

1. Pornește **Apache** și **MySQL** din XAMPP Control Panel.
2. Instalează dependențele (o singură dată, cere internet):

   ```
   composer install
   ```

3. Creează fișierul de configurare `.env` din `.env.example` (în `cmd`; în Git Bash, `cp .env.example .env`):

   ```
   copy .env.example .env
   ```

   Valorile implicite se potrivesc cu XAMPP: baza `stream`, utilizatorul `root` fără parolă, portul `3306`. Dacă serverul MySQL folosește alt port sau o parolă, ori dacă baza trebuie să aibă alt nume, se modifică `DB_PORT`, `DB_USER`, `DB_PASS`, respectiv `DB_NAME`. Pasul se poate sări: scriptul de la pasul 4 creează singur `.env` dacă lipsește.

4. Instalează baza de date și datele demo. Scriptul verifică versiunea PHP și extensiile, completează în `.env` un `APP_KEY` aleator, creează baza din `DB_NAME` (implicit `stream`) și importă `database/schema.sql` și `database/seed.sql`. **Atenție:** instalarea recreează tabelele, deci datele existente se pierd.

   ```
   php bin/install.php
   ```

5. Creează în `C:\xampp\htdocs` o joncțiune către folderul `public`, ca Apache să servească aplicația (în `cmd`; în PowerShell comanda se scrie după `cmd /c`; joncțiunile nu cer drepturi de administrator):

   ```
   mklink /J C:\xampp\htdocs\stream "<calea-proiectului>\public"
   ```

   Numele joncțiunii (`stream`) dă adresa aplicației: `http://localhost/<nume>/`. Dacă Apache folosește alt port decât 80, adresa devine `http://localhost:<port>/stream/`.

6. Deschide în browser: <http://localhost/stream/>

   Adresa <http://localhost/stream/health> arată, în format JSON, starea aplicației și a conexiunii la baza de date.

Calea de bază (`/stream`) se detectează automat. Aplicația merge și dacă proiectul întreg este copiat în `C:\xampp\htdocs` (fișierul `.htaccess` din rădăcină trimite cererile în `public/`). Dacă detectarea nu se potrivește unei instalări neobișnuite, calea se poate fixa în `.env`, prin `APP_BASE_PATH`.

`database/seed.sql`, imaginile jocurilor și fragmentele sonore sunt deja în depozit, deci nu trebuie generate.

### Instalare alternativă, din phpMyAdmin

1. În phpMyAdmin (<http://localhost/phpmyadmin/>) creează baza de date `stream` cu colaționarea `utf8mb4_unicode_ci`.
2. Selectează baza `stream` și importă, în ordine, `database/schema.sql`, apoi `database/seed.sql`.
3. Copiază `.env.example` ca `.env` și completează `APP_KEY` cu un șir aleator lung (de exemplu rezultatul comenzii `php -r "echo bin2hex(random_bytes(32));"`).
4. Continuă cu pașii 5 și 6 de mai sus.

## Conturi demo

| Utilizator | E-mail | Parolă | Rol | Observații |
|---|---|---|---|---|
| `admin` | `admin@stream.test` | `admin1234` | administrator | |
| `jucator` | `jucator@stream.test` | `parola1234` | utilizator | 4 jocuri (unul retras din magazin, unul rambursabil), recenzii, listă de dorințe, un joc în coș |
| `andreea`, `mihai`, `ioana`, `radu` | `<nume>@stream.test` | `parola1234` | utilizator | câte 3 jocuri și 3 recenzii |
| `elena` | `elena@stream.test` | `parola1234` | utilizator | cont **dezactivat** (nu se poate autentifica) |

După o demonstrație, `php bin/install.php` readuce datele demo la starea inițială. Fișierele încărcate din administrare rămân în `public/uploads` și se pot șterge manual, în afară de `.gitkeep` și `.htaccess`.

## Rulare cu serverul încorporat PHP

Pentru dezvoltare, fără Apache (MySQL trebuie să ruleze):

```
php -S 127.0.0.1:8000 -t public
```

apoi <http://127.0.0.1:8000/>. Serverul încorporat ignoră fișierele `.htaccess`, deci se folosește doar pentru dezvoltare; în rest aplicația rulează prin Apache.

În timpul dezvoltării, în `.env` se pune `APP_DEBUG=true`: avertismentele PHP devin excepții și paginile de eroare arată detaliile. În mod obișnuit valoarea este `APP_DEBUG=false` (detaliile ajung doar în `storage/logs/app.log`).

## Teste

Testele sunt unitare (116 cazuri, fără bază de date), în `tests/Unit`.

- În **Git Bash** (afișează direct diacriticele din numele testelor):

  ```
  php vendor/bin/phpunit --testdox
  ```

- În **cmd** sau **PowerShell**, întâi se trece consola pe UTF-8, altfel diacriticele apar greșit:

  ```
  chcp 65001
  composer test
  ```

## Structura folderelor

```
Stream/
├── app/
│   ├── Contracts/      interfețele (reguli de validare, depozite, tranzacții)
│   ├── Controllers/    controllerele; Admin/ pentru panoul de administrare
│   ├── Core/           nucleul: Application, Router, Container, Request, Response, Session, Csrf, Auth, View
│   ├── Enums/          enumerările (rolul utilizatorului, tipul tranzacției, sortarea)
│   ├── Exceptions/     excepțiile aplicației (toate extind AppException)
│   ├── Models/         modelele (Game, User, Order...)
│   ├── Repositories/   depozitele PDO: singurul loc cu SQL
│   ├── Services/       regulile de afaceri (coș, comandă, rambursare, portofel...)
│   ├── Support/        obiecte ajutătoare (bani, paginare, filtre, politica de rambursare...)
│   ├── Validation/     validatorul și regulile de validare
│   ├── Views/          șabloanele PHP (layout-uri, parțiale, pagini, erori)
│   └── helpers.php     funcțiile folosite în vederi: e(), url(), asset(), csrf_field()...
├── bin/                install.php (instalarea), build-seed.php (generarea datelor demo)
├── config/             routes.php (rutele), services.php (legăturile containerului)
├── database/           schema.sql, seed.sql
├── docs/               documentația (descrisă sub arbore)
├── public/             rădăcina web: index.php, assets/ (CSS, JS, imagini, audio), uploads/
├── resources/
│   ├── demo/           valorile și coperta unui joc nou, pentru formularul „Adaugă un joc”, cu programul care a desenat-o
│   ├── e2e/            proba.js: captura unei pagini în Chrome fără interfață (Node.js)
│   ├── jocuri.json     catalogul: genurile și jocurile, cu textele lor
│   └── *.py            imagini.py și muzica.py (generatoarele), valideaza_jocuri.py și planse.py (verificări), ai_flux.py (o probă cu un generator AI, nefolosită)
├── storage/logs/       jurnalul aplicației (app.log)
└── tests/              testele PHPUnit (Unit/) și datele de test (Support/)
```

Documentația are patru părți: [docs/specificatie.md](docs/specificatie.md) este specificația tehnică după care a fost scris codul, cu o anexă care spune unde diferă codul final; [docs/ghid.html](docs/ghid.html) este ghidul de studiu al proiectului, o singură pagină HTML (GitHub îi arată doar sursa, deci fișierul se descarcă și se deschide în browser); [docs/licente](docs/licente) conține verificările din spatele secțiunii „Autori, resurse și licențe”; [docs/verificari.md](docs/verificari.md) spune ce s-a verificat pe aplicație, cu ce rezultat și ce nu s-a verificat. Programul [docs/verifica_ghid.py](docs/verifica_ghid.py) (`python docs/verifica_ghid.py`, numai cu biblioteca standard) verifică dacă linkurile și fragmentele de cod din ghid și linkurile din acest README se potrivesc cu fișierele din depozit.

Traseul unei cereri: `public/index.php` → `Application` → `Router` → verificarea CSRF și a accesului → `Controller` → `Service` (la acțiunile care modifică date; paginile de citire cer datele direct depozitelor) → `Repository` → `Model`; răspunsul este randat de `View` din `app/Views`.

## Cerințele din barem → unde se văd

Conturi: `jucator@stream.test` / `parola1234` (utilizator), `admin@stream.test` / `admin1234` (administrator).

| Nota | Cerință | În aplicație | În cod |
|---|---|---|---|
| 4 | Cel puțin 4 scenarii complet funcționale | catalogul (căutare, filtre, sortare, paginare); coș → „Finalizează comanda” din portofel; „Biblioteca”: descărcare și „Cere rambursarea”; „Administrare” → „Jocuri”: adăugare, editare, retragere; în plus contul, recenziile, lista de dorințe | [routes.php](config/routes.php); [StoreController](app/Controllers/StoreController.php), [CheckoutService](app/Services/CheckoutService.php), [RefundService](app/Services/RefundService.php), [GameAdminService](app/Services/GameAdminService.php) |
| 4 | HTML, PHP, MySQL | orice pagină (Ctrl+U arată HTML-ul primit); baza `stream` în phpMyAdmin, 13 tabele | [app/Views](app/Views), [app](app), [schema.sql](database/schema.sql), [Database](app/Core/Database.php) |
| 5 | Arhitectură MVC | „Adaugă în coș” pe pagina unui joc: POST, redirecționare 303, pagina jocului cu mesajul | [index.php](public/index.php) → [Application](app/Core/Application.php) → [Router](app/Core/Router.php) → [CartController](app/Controllers/CartController.php); modele în [app/Models](app/Models), vederi în [app/Views](app/Views) |
| 5 | Separarea straturilor | în editor, căutarea globală cu expresie regulată și „Match Case”, `SELECT\|INSERT INTO\|UPDATE\|DELETE FROM` în `app`: numai `app/Repositories` și `SELECT 1` din `Database` | reguli în [app/Services](app/Services), SQL numai în [app/Repositories](app/Repositories), afișare numai în [app/Views](app/Views); de exemplu [CartController](app/Controllers/CartController.php) → [CartService](app/Services/CartService.php) → [PdoCartRepository](app/Repositories/PdoCartRepository.php); paginile care doar afișează citesc direct din depozite, prin interfețe |
| 6 | Imagini, text, tabele | coperte, carusel și galerie; descrierea jocului; tabelele: cerințe de sistem, portofel, comenzi, „Despre”, administrare | [img/games](public/assets/img/games), [games/show.php](app/Views/games/show.php), [game-card.php](app/Views/partials/game-card.php), [wallet/index.php](app/Views/wallet/index.php), [about.php](app/Views/pages/about.php) |
| 6 | Link-uri funcționale | meniul, subsolul, cardurile de joc, genurile, „Toate ofertele”, paginarea | [helpers.php](app/helpers.php) (`url()`), [header.php](app/Views/partials/header.php), [footer.php](app/Views/partials/footer.php), [pagination.php](app/Views/partials/pagination.php) |
| 6 | Audio (opțional) | „Coloana sonoră” pe pagina jocului (de exemplu „Străjerii Bucegilor”) | [games/show.php](app/Views/games/show.php), [assets/audio](public/assets/audio) |
| 7 | Cel puțin 3 clase | — | [app](app): 113 clase, de exemplu [Game](app/Models/Game.php), [CheckoutService](app/Services/CheckoutService.php), [PdoGameRepository](app/Repositories/PdoGameRepository.php) |
| 7 | Cel puțin o interfață definită și folosită | „Creează cont” cu parola `abcdefgh` și o confirmare diferită: „Verifică datele marcate în formular.” și erorile sub câmpuri | [RuleInterface](app/Contracts/RuleInterface.php), folosită de [Validator](app/Validation/Validator.php), implementată în [Rules](app/Validation/Rules); interfețele depozitelor din [app/Contracts](app/Contracts), legate în [services.php](config/services.php) |
| 7 | Autentificare | „Creează cont”, „Autentificare”, „Deconectare”; contul dezactivat `elena`; blocarea după 5 încercări greșite | [AuthController](app/Controllers/AuthController.php), [AuthService](app/Services/AuthService.php), [PasswordHasher](app/Services/PasswordHasher.php), [Auth](app/Core/Auth.php), [Session](app/Core/Session.php) |
| 7 | Autorizare | ca `jucator`: `/admin` → 403, comanda altui utilizator (`/orders/4`) → 404 | nivelul fiecărei rute în [routes.php](config/routes.php) ([AccessLevel](app/Core/AccessLevel.php)), verificat în [Application::authorize](app/Core/Application.php#L141-L166); [AdminController](app/Controllers/Admin/AdminController.php); [PdoOrderRepository::findByIdForUser](app/Repositories/PdoOrderRepository.php#L55-L66) |
| 8 | Moștenire | paginile de administrare au alt layout | [Controller](app/Controllers/Controller.php) → [AdminController](app/Controllers/Admin/AdminController.php) → [controllerele de administrare](app/Controllers/Admin); [PdoRepository](app/Repositories/PdoRepository.php) → depozite; [AppException](app/Exceptions/AppException.php) → [excepții](app/Exceptions); [LengthRule](app/Validation/Rules/LengthRule.php) → [MinLength](app/Validation/Rules/MinLength.php), [MaxLength](app/Validation/Rules/MaxLength.php) |
| 8 | Cel puțin 2 excepții relevante tratate | „Fonduri insuficiente…” în coș; refuzul rambursării; contul dezactivat; paginile 403, 404 și 503 | aruncate în [CheckoutService](app/Services/CheckoutService.php), prinse în [CartController](app/Controllers/CartController.php); [LibraryController](app/Controllers/LibraryController.php), [AuthController](app/Controllers/AuthController.php); tratarea centrală în [ErrorHandler](app/Core/ErrorHandler.php) |
| 8 | Carusel de imagini | banda mare de sus de pe pagina principală și galeria de pe pagina jocului | [carousel.js](public/assets/js/carousel.js), [carousel.css](public/assets/css/carousel.css), [home/index.php](app/Views/home/index.php) |
| 9 | Cel puțin 2 fișiere CSS | orice pagină | 8 fișiere în [assets/css](public/assets/css), încărcate în [main.php](app/Views/layouts/main.php) și [admin.php](app/Views/layouts/admin.php) |
| 9 | Cel puțin 10 proprietăți CSS | orice pagină | [base.css](public/assets/css/base.css) (variabilele), [layout.css](public/assets/css/layout.css), [components.css](public/assets/css/components.css), [carousel.css](public/assets/css/carousel.css), [store.css](public/assets/css/store.css) |
| 9 | Design responsive | de la 375 px la ecran lat: meniul cu buton sub 900 px, grile de 2–4 coloane, tabele derulabile | [layout.css](public/assets/css/layout.css) (mobile first, 600 / 900 / 1200 px), [components.css](public/assets/css/components.css) (`.table-wrapper`), [app.js](public/assets/js/app.js) (meniul) |
| 10 | Cel puțin 5 teste PHPUnit | `php vendor/bin/phpunit --testdox`: 116 teste | [tests/Unit](tests/Unit), de exemplu [CartServiceTest](tests/Unit/Services/CartServiceTest.php), [CheckoutServiceTest](tests/Unit/Services/CheckoutServiceTest.php); [phpunit.xml](phpunit.xml) |
| 10 | Protecție CSRF | câmpul ascuns `_token` din fiecare formular POST; fără el, 403 „Formular expirat” | [Csrf](app/Core/Csrf.php), `csrf_field()` în [helpers.php](app/helpers.php#L38-L41), verificarea în [Application](app/Core/Application.php#L110-L113) |
| 10 | Protecție XSS | `<script>alert(1)</script>` în căutare sau într-o recenzie apare ca text | `e()` în [helpers.php](app/helpers.php), antetul Content-Security-Policy în [Application](app/Core/Application.php) |
| 10 | Protecție SQL Injection | căutarea `' OR 1=1 -- ` dă 0 rezultate; `?sort=` cu text străin revine la sortarea implicită | interogări pregătite în [PdoRepository](app/Repositories/PdoRepository.php); sortarea dintr-o listă fixă: [GameSort](app/Enums/GameSort.php), [PdoGameRepository](app/Repositories/PdoGameRepository.php) |
| 10 | Git | [istoricul de commit-uri](https://github.com/NiuninMatei/Stream/commits/main), [ramurile](https://github.com/NiuninMatei/Stream/branches) `catalog`, `cont`, `comert`, `administrare`, unite în `main` ([graficul](https://github.com/NiuninMatei/Stream/network)) | [.gitignore](.gitignore), [.env.example](.env.example), [.gitattributes](.gitattributes) |
| 10 | Clean Code | — | `declare(strict_types=1)`, clase `final`, constante în locul numerelor, metode scurte cu nume clare: [CheckoutService](app/Services/CheckoutService.php), [AuthService](app/Services/AuthService.php), [RefundPolicy](app/Support/RefundPolicy.php); cod comun o singură dată: [Controller](app/Controllers/Controller.php) |

## Regenerarea datelor demo (opțional)

Pasul acesta nu face parte din instalare: `database/seed.sql`, imaginile și sunetele sunt deja în depozit. Textele, prețurile și cerințele jocurilor vin din catalogul [resources/jocuri.json](resources/jocuri.json), imaginile sunt desenate de [resources/imagini.py](resources/imagini.py), iar fragmentele muzicale sunt sintetizate de [resources/muzica.py](resources/muzica.py); [bin/build-seed.php](bin/build-seed.php) scrie din catalog `database/seed.sql` și copiază imaginile și sunetele în `public/assets`.

E nevoie de Windows (titlurile de pe coperți folosesc fontul Bahnschrift, livrat cu el), de Python 3.12 și, pentru instalarea bibliotecilor, de internet. Comenzile se rulează din folderul proiectului, după `composer install`, în `cmd` sau PowerShell (în Git Bash, cu `/` în loc de `\`):

```
python -m venv .venv
.venv\Scripts\python -m pip install -r resources\requirements.txt
.venv\Scripts\python resources\valideaza_jocuri.py
.venv\Scripts\python resources\imagini.py catalog
.venv\Scripts\python resources\muzica.py resources\audio
php bin\build-seed.php resources\jocuri.json
```

Primele două pregătesc mediul Python, a treia verifică fișierul `jocuri.json`, a patra desenează cele 78 de imagini în `resources/img` (durează 4–5 minute), a cincea scrie cele 3 fișiere MP3 în `resources/audio`, iar ultima ia imaginile și sunetele din aceste două foldere, aflate lângă catalog. Fără argument, `build-seed.php` afișează modul de folosire și se oprește.

Folderele `resources/img` și `resources/audio` nu sunt urmărite de Git, fiindcă ar dubla fișierele din `public/assets`. Când se schimbă numai texte din catalog, ele se pot umple fără Python, prin copierea folderelor din `public/assets/img/games`, respectiv a fișierelor din `public/assets/audio`. Cu versiunile din `resources/requirements.txt`, imaginile și sunetele regenerate au ieșit identice octet cu octet cu cele din depozit; cu alte versiuni ori pe alt procesor pot apărea diferențe mici, de rotunjire.

## Autori, resurse și licențe

Autorul proiectului este Niunin Matei-Gabriel. Proiectul a fost scris cu asistentul AI Claude, dezvoltat de Anthropic, la cererea și sub îndrumarea autorului: autorul a ales tema și tehnologiile, a dat cerințele și a cerut corecturile, iar asistentul a proiectat aplicația și a scris codul, textele și resursele. Contribuția asistentului se vede în istoricul Git: commit-urile de cod ale aplicației au în mesaj rândul `Co-Authored-By: Claude Fable 5.2 <noreply@anthropic.com>`. Rândul numește modelul Claude Fable 5.2, care a coordonat lucrul; o mare parte din cod, din texte și din resurse a fost scrisă de modelul Claude Opus 5.5, la indicațiile lui Claude Fable 5.2. Commit-urile din 28 decembrie 2026 au adăugat `docs/` și `resources/` fără să schimbe aplicația (versiunea predată este commit-ul `e5a6e6c`) și au rândul `Co-Authored-By: Claude Opus 5.6 <noreply@anthropic.com>`. Cele două commit-uri cu imaginile și fragmentele muzicale ale jocurilor (`3f45664` și `b039d04`) și cel cu coperta demonstrativă din `resources/demo` nu au un asemenea rând, deși și aceste resurse sunt făcute de asistent (vezi tabelul). Istoricul a fost înregistrat de asistent la sfârșitul fiecărei etape de lucru, când schimbările etapei au fost împărțite în commit-uri pe subiecte; de aceea commit-urile apar grupate în timp.

### Ce conține depozitul

| Resursa | Autorul | Cum a fost făcută | Licență ori termeni |
|---|---|---|---|
| Codul sursă (PHP, SQL, HTML, CSS, JavaScript, testele) | Claude (asistent AI, Anthropic), la cererea și sub îndrumarea autorului proiectului | scris direct | starea licenței e descrisă mai jos; nu conține cod preluat de la terți |
| Textele: jocurile, studiourile și editorii fictivi, recenziile și conturile demo, textele interfeței | Claude (asistent AI, Anthropic) | scrise direct; `database/seed.sql` este generat din ele de `bin/build-seed.php` | text original; numele reale din cerințele de sistem (Windows, Intel Core, AMD Athlon, FX, A8, Ryzen și Radeon, NVIDIA GeForce, DirectX și OpenGL) sunt mărci ale deținătorilor lor, folosite doar ca să numească componentele |
| Imaginile jocurilor: 18 coperți, 54 de capturi și 6 bannere (`public/assets/img/games`) | Claude (asistent AI, Anthropic) | desenate procedural de un program scris pentru acest proiect, în Python, cu NumPy și Pillow; titlurile de pe coperți sunt scrise cu fontul Bahnschrift (Microsoft Corporation), livrat cu Windows | fără imagini, texturi ori fotografii terțe; fișierul fontului nu este în depozit. Pagina Microsoft „Font redistribution FAQ” tratează crearea de fișiere grafice ca pe tipărire și permite includerea în aplicații a imaginilor JPEG cu text făcute cu fonturile Windows, cu condiția ca produsul folosit să nu fie licențiat anume pentru uz casnic, de student ori necomercial (imaginile au fost făcute pe Windows 11 Pro) |
| Sigla și faviconul (`public/assets/img/favicon.svg`, `app/Views/partials/logo.php`) | Claude (asistent AI, Anthropic) | SVG scris direct, ca text | fără resurse terțe |
| Fragmentele muzicale: 3 fișiere MP3 (`public/assets/audio`) | Claude (asistent AI, Anthropic) | compuse notă cu notă și sintetizate de un program scris pentru acest proiect, în Python, cu NumPy; codate MP3 cu lameenc (codorul LAME) | fără eșantioane ori resurse terțe; licența LGPL a lameenc și a LAME privește codorul, nu sunetul produs |
| Catalogul jocurilor (`resources/jocuri.json`) și programele ajutătoare: cele în Python din `resources`, `docs/verifica_ghid.py` și `resources/e2e/proba.js` | Claude (asistent AI, Anthropic), la cererea și sub îndrumarea autorului proiectului | scrise direct; `resources/e2e/package-lock.json` este generat de npm. Câmpul `artPrompts` din catalog păstrează descrieri în engleză, scrise la început pentru un generator AI de imagini, încercat cu `resources/ai_flux.py`: `imagini.py` nu le citește și nicio imagine din depozit nu provine din ele | starea licenței e descrisă mai jos; nu conțin cod preluat de la terți |
| Kitul de demonstrație: valorile și coperta unui joc fictiv (`resources/demo`) | Claude (asistent AI, Anthropic) | valorile sunt scrise direct; coperta este desenată de `coperta-demo.py`, cu Python și Pillow, iar textul de pe ea este scris cu fonturile Segoe UI și Segoe UI Bold (Microsoft Corporation), livrate cu Windows | fără imagini, texturi ori fotografii terțe; fișierele fonturilor nu sunt în depozit, iar pentru textul scris cu ele e valabil ce spune rândul cu imaginile jocurilor |
| Documentația (`docs`) | Claude (asistent AI, Anthropic), la cererea și sub îndrumarea autorului proiectului | scrisă direct, în Markdown și HTML; fragmentele de cod din ea sunt ale acestui proiect | text original |
| Pictogramele și fonturile paginii | Claude (asistent AI, Anthropic), pentru markup și CSS; fonturile cu care se afișează textul și caracterele Unicode sunt cele instalate pe dispozitivul vizitatorului și aparțin deținătorilor lor | pictogramele sunt caractere Unicode (‹ › ▶ ❚❚) și forme desenate în CSS; textul folosește fonturile de sistem ale vizitatorului, din lista declarată în `public/assets/css/base.css` | depozitul nu conține fișiere de fonturi ori de pictograme |

### Programe și biblioteci folosite

| Programul ori biblioteca | La ce a folosit | Licența | Autorul ori deținătorul |
|---|---|---|---|
| PHP 8.2.12 | limbajul și interpretorul aplicației | The PHP License 3.01 | The PHP Group |
| Apache HTTP Server 2.4.58 | serverul web | Apache License 2.0 | The Apache Software Foundation |
| MariaDB 10.4.32 | baza de date | GNU GPL v2 | MariaDB Corporation, MariaDB Foundation și comunitatea de contribuitori (pe baza MySQL, al cărui deținător este Oracle Corporation) |
| XAMPP 8.2.12 | pachetul care instalează PHP, Apache și MariaDB pe Windows | GNU GPL v2; componentele își păstrează licențele proprii | Apache Friends |
| phpMyAdmin 5.2.1 | vizualizarea bazei de date (opțional; aplicația nu îl folosește) | GNU GPL v2 | proiectul phpMyAdmin |
| Composer 2.11.4 | instalarea dependențelor și autoloader-ul PSR-4 generat în `vendor/` | MIT | Nils Adermann, Jordi Boggiano |
| PHPUnit 11.5.58 | testele unitare (numai la dezvoltare) | BSD-3-Clause | Sebastian Bergmann |
| 26 de dependențe ale PHPUnit (`sebastian/*`, `phpunit/php-*`, `phar-io/*`, `theseer/tokenizer`, `nikic/php-parser`, `myclabs/deep-copy`, `staabm/side-effects-detector`) | instalate automat odată cu PHPUnit (numai la dezvoltare) | 24 BSD-3-Clause; 2 MIT (`myclabs/deep-copy`, `staabm/side-effects-detector`) | Sebastian Bergmann și ceilalți autori trecuți în `composer.lock` și în fișierele lor de licență |
| Git 2.56.1 (Git for Windows) | controlul versiunilor | GNU GPL v2 | proiectul Git și proiectul Git for Windows |
| Python 3.12.10 | rularea programelor care au desenat imaginile și au sintetizat muzica | PSF License, versiunea 2 | Python Software Foundation |
| NumPy 2.5.5 | calculul imaginilor și al sunetului | BSD-3-Clause AND 0BSD AND MIT AND Zlib AND CC0-1.0 | NumPy Developers |
| Pillow 13.0.0, cu FreeType 2.14.3 și libjpeg-turbo 3.2.0 incluse în pachet | desenul, randarea titlurilor (FreeType) și codarea JPEG (libjpeg-turbo) | MIT-CMU (Pillow); FreeType License ori GNU GPL v2, la alegere (FreeType); licența IJG și BSD-3-Clause (libjpeg-turbo) | Jeffrey 'Alex' Clark și contribuitorii (Pillow, pe baza PIL: Secret Labs AB, Fredrik Lundh); The FreeType Project (David Turner, Robert Wilhelm, Werner Lemberg); D. R. Commander și contribuitorii (libjpeg-turbo), pe baza codului Independent JPEG Group |
| lameenc 1.9.0, cu codorul LAME 4.0 inclus | codarea MP3 a fragmentelor muzicale | LGPL-3.0-or-later (lameenc); GNU Library General Public License, versiunea 2 (LAME, după fișierul COPYING din sursele LAME) | Chris Staite (lameenc); dezvoltatorii proiectului LAME |
| fontul Bahnschrift 2.07 | titlurile de pe coperți | font Microsoft livrat cu Windows, folosit după termenii Microsoft | Microsoft Corporation (designer Aaron Bell) |
| fonturile Segoe UI și Segoe UI Bold | textul de pe coperta demonstrativă și din planșele de control | fonturi Microsoft livrate cu Windows, folosite după termenii Microsoft | Microsoft Corporation |

Niciunul dintre aceste programe nu este inclus în depozit: mediul de rulare (XAMPP, cu PHP, Apache, MariaDB și phpMyAdmin) se instalează separat, dependențele Composer se instalează cu `composer install` în folderul `vendor/`, care nu este urmărit de Git, iar Python, bibliotecile lui și fonturile Bahnschrift și Segoe UI nu fac parte din depozit. Programele de desen și de sinteză, scrise pentru acest proiect, sunt în `resources`. Pentru verificări s-au mai folosit puppeteer-core 26.2.0 (Apache-2.0), rulat cu Node.js 26.13.0 (MIT), împreună cu Google Chrome, și miniaudio 1.73 (MIT), care a decodat MP3-urile la măsurarea nivelului sonor; ele nu au produs nimic din depozit, în afară de `resources/e2e/package-lock.json`, scris de npm, care vine cu Node.js.

Depozitul nu conține cod, imagini, sunete ori fonturi preluate de la terți, iar aplicația nu încarcă nimic din afara ei (nici CDN, nici fonturi web). Nicio imagine și niciun sunet nu provine de la un generator AI de imagini ori de muzică. Despre licența proiectului însuși: depozitul nu conține un fișier de licență și nu acordă o licență de reutilizare, iar în `composer.json` câmpul `license` are valoarea `proprietary`.
