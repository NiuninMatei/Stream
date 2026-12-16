# Stream

Stream este un magazin web de jocuri fictive, realizat ca proiect de semestru la disciplina „Dezvoltarea aplicațiilor WEB”.

Vizitatorul răsfoiește catalogul (căutare, filtre, sortare, paginare) și vede pagina fiecărui joc: galerie tip carusel, descriere, cerințe de sistem, fragment din coloana sonoră și recenzii. Utilizatorul autentificat are coș, portofel simulat, bibliotecă (descărcarea unui pachet ZIP și rambursare în 14 zile dacă jocul nu a fost descărcat), listă de dorințe, recenzii, istoricul comenzilor și pagina contului. Administratorul are un panou cu statistici și administrează jocurile (cu încărcare de imagini și audio), genurile, utilizatorii, comenzile și recenziile.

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

Traseul unei cereri: `public/index.php` → `Application` → `Router` → verificarea CSRF și a accesului → `Controller` → `Service` → `Repository` → `Model`; răspunsul este randat de `View` din `app/Views`.

## Cerință → unde se vede

| Cerință | În aplicație | În cod |
|---|---|---|
| Scenarii funcționale | magazinul, pagina jocului, coșul, portofelul, biblioteca, panoul de administrare | catalog: `StoreController`, `PdoGameRepository::search`; coș și comandă: `CartController`, `CartService`, `CheckoutService`; recenzii: `ReviewController`, `ReviewService`; rambursare: `RefundService`; portofel: `WalletService`; cont: `AuthService`; administrarea jocurilor: `Admin\GameAdminController`, `GameAdminService` |
| HTML, PHP, MySQL | toate paginile | `app/Views`, `app/`, `database/schema.sql`, interogările din `app/Repositories` |
| MVC și separarea straturilor | — | rutele în `config/routes.php` → `app/Controllers` → `app/Services` (regulile) → `app/Repositories` (singurul loc cu SQL) → `app/Models`; afișarea numai în `app/Views` |
| Imagini, text, tabele | coperte și capturi, cerințele de sistem, portofelul, comenzile, pagina „Despre”, administrarea | `public/assets/img/games`, `games/show.php`, `wallet/index.php`, `orders/index.php`, `pages/about.php`, `app/Views/admin` |
| Link-uri | meniul, subsolul, cardurile de joc, genurile, paginarea | `partials/header.php`, `partials/footer.php`, `partials/game-card.php`, `partials/pagination.php` |
| Audio | fragmentul din coloana sonoră, pe pagina jocului | `games/show.php`, `public/assets/audio` |
| Carusel | pagina principală și galeria de pe pagina jocului | `home/index.php`, `games/show.php`, `public/assets/js/carousel.js`, `public/assets/css/carousel.css` |
| CSS și responsive | orice pagină, de la telefon la ecran lat | 8 fișiere în `public/assets/css` (variabilele în `base.css`), mobile first cu 600 / 900 / 1200 px; tabelele late se derulează în `.table-wrapper` |
| JavaScript | meniul de pe telefon, caruselul, confirmările, previzualizarea imaginilor | `public/assets/js` (3 fișiere, fără biblioteci) |
| Clase și interfețe | — | peste 60 de clase; `RuleInterface` (11 reguli de validare, în `app/Validation/Rules`) și interfețele depozitelor din `app/Contracts`, legate în `config/services.php` |
| Moștenire | — | `Controller` → `AdminController` → controllerele de administrare; `PdoRepository` → depozite; `AppException` → excepții; `LengthRule` → `MinLength`, `MaxLength` |
| Excepții | mesajele de eroare, paginile 403, 404, 500 și 503 | `app/Exceptions`, prinse în controllere (de exemplu `CartController`, `LibraryController`, `WalletController`); tratarea centrală în `Core/ErrorHandler.php` |
| Autentificare și autorizare | autentificarea, contul, panoul de administrare (doar pentru administratori) | `AuthService` (blocare după încercări greșite), `PasswordHasher`, `Core/Auth.php`, `Core/AccessLevel.php`, `AdminController` |
| CSRF, XSS, SQL Injection | orice formular | `Core/Csrf.php` + `csrf_field()`; `e()` și antetul CSP din `Core/Application.php`; interogări pregătite în `app/Repositories` |
| Teste | — | `tests/Unit` (115 teste) |
| Git | — | `.gitignore`, `.env.example`, istoricul de commit-uri |

## Regenerarea datelor demo (opțional, doar pentru autor)

Pasul acesta nu face parte din instalare: `database/seed.sql`, imaginile și sunetele sunt deja în depozit. Scriptul de mai jos le regenerează dintr-un catalog JSON propriu al autorului, care nu face parte din depozit, apoi copiază imaginile și sunetele în `public/assets`:

```
php bin/build-seed.php <cale/către/jocuri.json>
```

Fără argument, scriptul afișează modul de folosire și se oprește.
