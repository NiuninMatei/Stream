# Stream

Stream este un magazin web de jocuri fictive, realizat ca proiect de semestru la disciplina „Dezvoltarea aplicațiilor WEB”.

Vizitatorul răsfoiește catalogul (căutare, filtre, sortare, paginare) și vede pagina fiecărui joc: galerie tip carusel, descriere, cerințe de sistem, fragment din coloana sonoră și recenzii. Utilizatorul autentificat are coș, portofel simulat, bibliotecă (descărcarea unui pachet ZIP și rambursare în 14 zile dacă jocul nu a fost descărcat), listă de dorințe, recenzii, istoricul comenzilor și pagina contului. Administratorul are un panou cu statistici și administrează jocurile (cu încărcare de imagini și audio), genurile, utilizatorii, comenzile și recenziile.

Toate jocurile sunt fictive, iar plățile sunt simulate: nu se folosește niciun card și nu se transferă bani reali.

Tehnologii: PHP 8.2 fără framework, MySQL (MariaDB din XAMPP), HTML, CSS scris de mână și JavaScript simplu. Composer este folosit doar pentru autoload (PSR-4) și PHPUnit. Aplicația rulează fără internet; doar `composer install` îl cere, o singură dată.

## Cerințe

- XAMPP 8.2.12 (PHP 8.2.12, Apache, MariaDB 10.4), cu extensiile `pdo_mysql`, `mbstring`, `fileinfo` și `zip` active (sunt active implicit);
- Composer 2.

## Instalare

Comenzile se rulează din folderul proiectului, `C:\Users\Matei\DAW\Stream`.

1. Pornește **Apache** și **MySQL** din XAMPP Control Panel.
2. Instalează dependențele (o singură dată, cere internet):

   ```
   composer install
   ```

3. Doar dacă s-a schimbat conținutul demo (`_lucru/continut/jocuri.json`), regenerează `database/seed.sql` și copiază imaginile și sunetele:

   ```
   php bin/build-seed.php
   ```

4. Instalează baza de date și datele demo. Scriptul creează `.env` din `.env.example` (cu un `APP_KEY` aleator), creează baza `stream` și importă `schema.sql` și `seed.sql`. **Atenție:** instalarea recreează tabelele, deci datele existente se pierd.

   ```
   php bin/install.php
   ```

5. Fă aplicația accesibilă prin Apache cu o joncțiune (în `cmd`; joncțiunile nu cer drepturi de administrator):

   ```
   mklink /J C:\xampp\htdocs\stream C:\Users\Matei\DAW\Stream\public
   ```

6. Deschide în browser: <http://localhost/stream/>

Calea de bază (`/stream`) se detectează automat. Aplicația merge și dacă proiectul întreg este copiat în `C:\xampp\htdocs` (fișierul `.htaccess` din rădăcină trimite cererile în `public/`). Dacă detectarea nu se potrivește unei instalări neobișnuite, calea se poate fixa în `.env`, prin `APP_BASE_PATH`.

### Instalare alternativă, din phpMyAdmin

1. În phpMyAdmin (<http://localhost/phpmyadmin/>) creează baza de date `stream` cu colaționarea `utf8mb4_unicode_ci`.
2. Selectează baza `stream` și importă, în ordine, `database/schema.sql`, apoi `database/seed.sql`.
3. Copiază `.env.example` ca `.env` și completează `APP_KEY` cu un șir aleator lung (de exemplu rezultatul comenzii `php -r "echo bin2hex(random_bytes(32));"`).
4. Continuă cu pașii 5 și 6 de mai sus.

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

## Conturi demo

| Utilizator | E-mail | Parolă | Rol | Observații |
|---|---|---|---|---|
| `admin` | `admin@stream.test` | `admin1234` | administrator | |
| `jucator` | `jucator@stream.test` | `parola1234` | utilizator | 4 jocuri (unul retras din magazin, unul rambursabil), recenzii, listă de dorințe, un joc în coș |
| `andreea`, `mihai`, `ioana`, `radu` | `<nume>@stream.test` | `parola1234` | utilizator | câte 3 jocuri și 3 recenzii |
| `elena` | `elena@stream.test` | `parola1234` | utilizator | cont **dezactivat** (nu se poate autentifica) |

După o demonstrație, `php bin/install.php` readuce datele demo la starea inițială.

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

## Criterii de evaluare → unde se găsesc

| Criteriu | Fișiere |
|---|---|
| Scenarii funcționale | catalog (`StoreController`, `PdoGameRepository::search`), coș și comandă (`CartController`, `CartService`, `CheckoutService`), recenzii (`ReviewController`, `ReviewService`), administrarea jocurilor (`Admin\GameAdminController`, `GameAdminService`), rambursare (`RefundService`), portofel (`WalletService`), cont (`AuthService`) |
| HTML, PHP, MySQL | `app/Views`, `app/`, `database/schema.sql`, `app/Repositories` |
| MVC | `app/Models` + `app/Repositories` + `app/Services`, `app/Views`, `app/Controllers`; rutele în `config/routes.php` |
| Separarea straturilor | reguli în `app/Services`, SQL numai în `app/Repositories`, afișare numai în `app/Views` |
| Imagini, text, tabele | `public/assets/img/games`, pagina jocului (cerințe de sistem), portofelul, comenzile, pagina „Despre”, administrarea |
| Link-uri | navigația (`partials/header.php`, `partials/footer.php`), cardurile de joc, genurile, paginarea |
| Audio | fragmentul din coloana sonoră pe pagina jocului (`games/show.php`, `public/assets/audio`) |
| Clase, interfețe | peste 60 de clase; `RuleInterface` și interfețele din `app/Contracts` |
| Autentificare, autorizare | `AuthService`, `PasswordHasher`, `Core/Auth.php`, `Core/AccessLevel.php`, `AdminController` |
| Moștenire | `Controller` → `AdminController`; `PdoRepository` → depozite; `AppException` → excepții; `LengthRule` → `MinLength`, `MaxLength` |
| Excepții | `app/Exceptions`, prinse în controllere; `Core/ErrorHandler.php` pentru cele tratate central |
| Carusel | `public/assets/js/carousel.js`, `public/assets/css/carousel.css` |
| CSS și responsive | 8 fișiere în `public/assets/css` (variabilele în `base.css`), mobile first cu 600 / 900 / 1200 px |
| Teste | `tests/Unit` (115 teste) |
| CSRF, XSS, SQL Injection | `Core/Csrf.php` + `csrf_field()`; `e()` și antetul CSP din `Core/Application.php`; interogări pregătite în `app/Repositories` |
| Git | `.gitignore`, `.env.example`, istoricul de commit-uri |
