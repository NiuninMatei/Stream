# Stream

Stream este un magazin web de jocuri fictive, realizat ca proiect de facultate la disciplina „Dezvoltarea aplicațiilor WEB”.

Vizitatorul răsfoiește catalogul (căutare, filtre, sortare, paginare) și vede pagina fiecărui joc: galerie tip carusel, descriere, cerințe de sistem, fragment din coloana sonoră și recenzii. Utilizatorul autentificat are coș, portofel simulat, bibliotecă (descărcarea unui pachet ZIP și rambursare în 14 zile dacă jocul nu a fost descărcat), listă de dorințe, recenzii, istoricul comenzilor și pagina contului. Administratorul are un panou cu statistici și administrează jocurile (cu încărcare de imagini și audio), genurile și utilizatorii, vede toate comenzile și poate șterge orice recenzie.

Toate jocurile sunt fictive, iar plățile sunt simulate: nu se folosește niciun card și nu se transferă bani reali.

Proiect educațional, necomercial. Numele aplicației, sigla, jocurile, studiourile, editorii, imaginile și sunetele sunt create pentru acest proiect și nu au nicio legătură cu vreo platformă de distribuție sau companie existentă. Imaginile sunt generate procedural, iar fragmentele muzicale sunt sintetizate notă cu notă, cu programe scrise pentru acest proiect.

Tehnologii: PHP 8.2 fără framework, MySQL (MariaDB din XAMPP), HTML, CSS scris de mână și JavaScript simplu. Composer este folosit doar pentru autoload (PSR-4) și PHPUnit. Aplicația rulează fără internet; doar `composer install` îl cere, o singură dată.

## Cerințe

- XAMPP 8.2.12 (PHP 8.2.12, Apache, MariaDB 10.4), cu extensiile `pdo_mysql`, `mbstring`, `fileinfo` și `zip` active (sunt active implicit);
- Composer 2;
- comanda `php` disponibilă în terminal (de exemplu din „Shell” în XAMPP Control Panel sau cu `C:\xampp\php` adăugat în `PATH`).

## Instalare pe XAMPP

Comenzile se rulează din folderul proiectului (rădăcina depozitului clonat). Mai jos, `<calea-proiectului>` este calea completă a acestui folder.

1. Pornește **Apache** și **MySQL** din XAMPP Control Panel.
2. Instalează dependențele (o singură dată, cere internet):

   ```
   composer install
   ```

3. Creează fișierul de configurare `.env` din `.env.example` (în `cmd`; în Git Bash, `cp .env.example .env`):

   ```
   copy .env.example .env
   ```

   Valorile implicite se potrivesc cu XAMPP: baza `stream`, utilizatorul `root` fără parolă, portul `3306`. Dacă MySQL-ul tău are alt port sau o parolă, modifică `DB_PORT`, `DB_USER` și `DB_PASS`. Pasul se poate sări: scriptul de la pasul 4 creează singur `.env` dacă lipsește.

4. Instalează baza de date și datele demo. Scriptul verifică versiunea PHP și extensiile, completează în `.env` un `APP_KEY` aleator, creează baza `stream` și importă `database/schema.sql` și `database/seed.sql`. **Atenție:** instalarea recreează tabelele, deci datele existente se pierd.

   ```
   php bin/install.php
   ```

5. Fă aplicația accesibilă prin Apache cu o joncțiune (în `cmd`; joncțiunile nu cer drepturi de administrator):

   ```
   mklink /J C:\xampp\htdocs\stream <calea-proiectului>\public
   ```

6. Deschide în browser: <http://localhost/stream/>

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

După o demonstrație, `php bin/install.php` readuce datele demo la starea inițială.

## Rulare cu serverul încorporat PHP

Pentru dezvoltare, fără Apache (MySQL trebuie să ruleze):

```
php -S 127.0.0.1:8000 -t public
```

apoi <http://127.0.0.1:8000/>. Serverul încorporat ignoră fișierele `.htaccess`, deci se folosește doar pentru dezvoltare; prezentarea se face prin Apache.

În timpul dezvoltării, în `.env` se pune `APP_DEBUG=true`: avertismentele PHP devin excepții și paginile de eroare arată detaliile. La prezentare valoarea este `APP_DEBUG=false` (detaliile ajung doar în `storage/logs/app.log`).

## Teste

Testele sunt unitare (115 cazuri, fără bază de date), în `tests/Unit`.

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
├── public/             rădăcina web: index.php, assets/ (CSS, JS, imagini, audio), uploads/
├── storage/logs/       jurnalul aplicației (app.log)
└── tests/              testele PHPUnit (Unit/) și datele de test (Support/)
```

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
| 10 | Cel puțin 5 teste PHPUnit | `php vendor/bin/phpunit --testdox`: 115 teste | [tests/Unit](tests/Unit), de exemplu [CartServiceTest](tests/Unit/Services/CartServiceTest.php), [CheckoutServiceTest](tests/Unit/Services/CheckoutServiceTest.php); [phpunit.xml](phpunit.xml) |
| 10 | Protecție CSRF | câmpul ascuns `_token` din fiecare formular POST; fără el, 403 „Formular expirat” | [Csrf](app/Core/Csrf.php), `csrf_field()` în [helpers.php](app/helpers.php#L38-L41), verificarea în [Application](app/Core/Application.php#L110-L113) |
| 10 | Protecție XSS | `<script>alert(1)</script>` în căutare sau într-o recenzie apare ca text | `e()` în [helpers.php](app/helpers.php), antetul Content-Security-Policy în [Application](app/Core/Application.php) |
| 10 | Protecție SQL Injection | căutarea `' OR 1=1 -- ` dă 0 rezultate; `?sort=` cu text străin revine la sortarea implicită | interogări pregătite în [PdoRepository](app/Repositories/PdoRepository.php); sortarea dintr-o listă fixă: [GameSort](app/Enums/GameSort.php), [PdoGameRepository](app/Repositories/PdoGameRepository.php) |
| 10 | Git | [istoricul de commit-uri](https://github.com/NiuninMatei/Stream/commits/main), [ramurile](https://github.com/NiuninMatei/Stream/branches) `catalog`, `cont`, `comert`, `administrare`, unite în `main` ([graficul](https://github.com/NiuninMatei/Stream/network)) | [.gitignore](.gitignore), [.env.example](.env.example), [.gitattributes](.gitattributes) |
| 10 | Clean Code | — | `declare(strict_types=1)`, clase `final`, constante în locul numerelor, metode scurte cu nume clare: [CheckoutService](app/Services/CheckoutService.php), [AuthService](app/Services/AuthService.php), [RefundPolicy](app/Support/RefundPolicy.php); cod comun o singură dată: [Controller](app/Controllers/Controller.php) |

## Regenerarea datelor demo (opțional, doar pentru autor)

Pasul acesta nu face parte din instalare: `database/seed.sql`, imaginile și sunetele sunt deja în depozit. Scriptul de mai jos le regenerează dintr-un catalog JSON propriu al autorului, care nu face parte din depozit, apoi copiază imaginile și sunetele în `public/assets`:

```
php bin/build-seed.php <cale/către/jocuri.json>
```

Fără argument, scriptul afișează modul de folosire și se oprește.
