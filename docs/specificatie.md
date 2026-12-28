# SPEC — „Stream”, platformă de distribuție digitală de jocuri (proiect DAW)

Specificația tehnică după care a fost scris codul. Autor: Claude (asistent AI, Anthropic), la cererea și sub îndrumarea autorului proiectului. Codul a fost împărțit în șase pachete de lucru (F0A, F0B, P1–P4, secțiunea 15), scrise tot de asistent. Tot ce un pachet datorează altuia este fixat aici: nume de clasă, namespace, semnătură, excepție, fișier, rută, câmp de formular, coloană, clasă CSS, variabilă de vedere. Ce nu este scris aici nu face parte din contractul dintre pachete; diferențele acceptate dintre specificație și codul final sunt în anexă.

Trimiterile de tipul „(L10)” indică laboratorul DAW care predă principiul aplicat. Laboratoarele folosesc Node.js/SQLite; proiectul aplică aceleași principii în PHP/MySQL.

---

## 0. Rezumat

**Ce este.** „Stream” este un magazin web de jocuri fictive: vizitatorul răsfoiește catalogul (căutare, filtre, sortare, paginare), vede pagina unui joc (galerie tip carusel, descriere, cerințe de sistem, fragment audio, recenzii); utilizatorul autentificat are coș, portofel simulat, cumpărare din portofel, bibliotecă (descărcare pachet ZIP, rambursare în 14 zile dacă jocul nu a fost descărcat), listă de dorințe, recenzii, istoric de comenzi și cont; administratorul are panou cu statistici și administrează jocuri (cu încărcare de imagini și audio), genuri, utilizatori, comenzi și recenzii.

**Hotărâri-cheie.**

| Temă | Hotărâre |
|---|---|
| Stivă | PHP 8.2.12 fără framework, MariaDB 10.4 (XAMPP), HTML + CSS scris de mână + JavaScript simplu; Composer doar pentru autoload PSR-4 și PHPUnit ^11.5. Aplicația rulează fără internet (doar `composer install` îl cere, o singură dată, la instalare). |
| Arhitectură | MVC cu strat de servicii: `public/index.php` → `Application` → `Router` → (CSRF, acces) → `Controller` → `Service` (pentru operațiile care modifică date sau aplică reguli) → `Repository` (singurul loc cu SQL) → `Model`; paginile de citire fără reguli citesc direct din depozite, prin interfețe; răspunsul este randat de `View` din `app/Views`. |
| Injectare | `Container` mic (bind interfață → clasă, instanțe unice pe cerere, autowiring prin reflecție). Legăturile stau în `config/services.php`. |
| Interfețe | `RuleInterface` (reguli de validare polimorfice), 10 interfețe de depozit + `TransactionManagerInterface`: serviciile depind de interfețe, testele folosesc dubluri. |
| Moștenire | `Controller` → `AdminController` → controllerele admin; `PdoRepository` → depozite; `AppException` → toate excepțiile; `LengthRule` → `MinLength`, `MaxLength`. |
| Excepții | Excepțiile de domeniu sunt prinse în controllerul care a pornit operația (mesaj flash + redirect); `ValidationException` este tratată central (erori + valori vechi în sesiune, redirect înapoi); 401/403/404/500/503 la `ErrorHandler`. |
| Bani | Întregi în bani (`*_cents`), afișare „129,99 lei”, „Gratuit” pentru 0. Portofelul este o **simulare** (fără plată reală). |
| Securitate | Token CSRF pe sesiune verificat central la orice POST; `e()` la orice afișare + CSP strict fără inline; numai interogări pregătite; bcrypt cost 12; sesiune HttpOnly/SameSite=Lax cu regenerare la login, logout și schimbarea parolei; limitarea autentificării (5 eșecuri / 15 min / e-mail+IP); verificarea proprietarului în fiecare interogare (`AND user_id = ?`); operațiile cu bani ale unui utilizator rulează în tranzacții, pe rând (blocarea rândului utilizatorului); încărcări verificate pe conținut. |
| Interfață | Temă întunecată proprie (bleumarin-cerneală, degrade violet → roz-coral, turcoaz-mentă pentru prețuri), 8 fișiere CSS, mobile-first (600/900/1200 px), carusel propriu (`carousel.js`) refolosit pe pagina principală și în galeria jocului. |
| Teste | Numai unitare, fără bază de date, cu `#[TestDox]` în română, tiparul Arrange–Act–Assert; 115 cazuri (secțiunea 14); `composer test`. |
| Rulare | `http://localhost/stream/` prin joncțiunea `C:\xampp\htdocs\stream → Stream\public`; merge și cu proiectul copiat în `htdocs` și cu `php -S 127.0.0.1:8000 -t public`. Calea de bază se detectează automat. |
| Date demo | 18 jocuri fictive, 10 genuri, 7 conturi (`admin@stream.test` / `admin1234`, `jucator@stream.test` / `parola1234` și 5 utilizatori cu recenzii); `bin/build-seed.php` generează `database/seed.sql`, `bin/install.php` instalează tot. |
| Pachete de lucru | F0A (nucleu și schelet de interfață) și F0B (domeniu și date) se scriu simultan, cu o primă etapă de livrări reciproce (15.2); apoi P1 (catalog și recenzii), P2 (cont), P3 (comerț), P4 (administrare) în paralel. Fiecare fișier are un singur proprietar (secțiunea 2). |
| Git | Istoricul se construiește la integrare, pe funcționalități, pe măsură ce pachetele sunt verificate: cel puțin 15 commit-uri, niciodată un commit unic cu tot proiectul (15.9). |

**Traseul unei cereri:** `public/index.php` încarcă autoload-ul și apelează `Application::boot(...)->run()`; `Request` se construiește din superglobale și calculează calea fără calea de bază; sesiunea pornește; `Router` caută ruta (altfel 404); la POST se verifică tokenul CSRF (altfel 403); se verifică nivelul de acces al rutei (vizitator neautentificat pe rută protejată → redirect la `/login?next=...`, rol insuficient → 403); `Container` creează controllerul cu dependențele lui; acțiunea validează intrarea, apelează un serviciu (sau, la paginile de citire, un depozit) și întoarce un `Response` (vedere sau redirect 303); se adaugă antetele de securitate; `send()`.

**Cum lucrează containerul și funcțiile din vederi:** `Container` citește prin `ReflectionClass` tipurile parametrilor din constructorul controllerului și creează fiecare dependență la fel, recursiv; pentru o interfață folosește legătura din `config/services.php`, iar în teste aceeași interfață primește o dublură. `ViewState` păstrează pentru cererea curentă calea de bază și sesiunea, ca funcțiile `url()`, `csrf_field()` și `old()` să nu ceară parametri.

---

## 1. Criterii → îndeplinire

Legendă pentru coloana „Demonstrație”: pașii prin care se arată funcționalitatea, cu aplicația pornită la `http://localhost/stream/`.

| Nota | Criteriu | Funcționalitate și fișiere | De ce este justificat (nu formal) | Demonstrație |
|---|---|---|---|---|
| 4 | Minimum 4 scenarii complet funcționale | (1) căutare și filtrare în catalog: `StoreController`, `PdoGameRepository::search`; (2) coș → cumpărare din portofel: `CartController`, `CartService`, `CheckoutService`; (3) recenzie adăugată, editată, ștearsă: `ReviewController`, `ReviewService`; (4) adăugare / editare / retragere / ștergere joc: `Admin\GameAdminController`, `GameAdminService`; (5) rambursare: `LibraryController::refund`, `RefundService`; (6) adăugare de fonduri: `WalletController`, `WalletService`; (7) înregistrare / autentificare / schimbarea parolei. | Sunt fluxurile reale ale unui magazin digital; fiecare modifică baza de date și se vede imediat în altă pagină (coș → bibliotecă → comenzi → portofel). | Caut „noapte” → 1 rezultat (Noaptea Strigoilor); „Resetează”, bifez „Doar reduceri” → 6 jocuri; cumpăr „Serpentine Carpatine” din coșul contului `jucator`; scriu, editez și șterg o recenzie; ca admin adaug un joc cu copertă (kitul din 13.4, data lansării = data demonstrației) și îl văd primul în `/store`. |
| 4 | HTML, PHP, MySQL | Vederi PHP care produc HTML5 semantic (`app/Views`), logica în PHP 8.2 (`app/`), date în MariaDB/MySQL (`database/schema.sql`, depozitele PDO). | Sunt tehnologiile cerute; MySQL ține toate datele aplicației. MariaDB este varianta MySQL inclusă în XAMPP și folosește același protocol, același SQL și același driver `pdo_mysql`; schema și sesiunea (`sql_mode` din 6.6) sunt scrise să se comporte identic și pe MySQL 8 (4.1, 15.3, punctul 3). | O vedere, un depozit și tabela în phpMyAdmin. |
| 5 | Pattern-ul MVC | Model: `app/Models` + `app/Repositories`, cu regulile de afaceri în stratul de servicii `app/Services`; View: `app/Views`; Controller: `app/Controllers`. Rutare centrală în `config/routes.php`. | Fiecare cerere trece prin același traseu; controllerele sunt subțiri (3.1, regula 9): nu conțin SQL, HTML sau reguli de afaceri; operațiile care modifică date trec printr-un serviciu. | Urmăresc „Adaugă în coș” de la formular la `CartController::add` → `CartService::add` → `PdoCartRepository::add` → redirect → `cart/index.php`. |
| 5 | Separarea logicii de prezentare și de accesul la date | Reguli în `app/Services`, SQL numai în `app/Repositories`, afișare numai în `app/Views` (L14: tabelul „Responsabilități pe straturi”). | Serviciile se testează fără bază de date tocmai pentru că depind de interfețe, nu de PDO. | `CheckoutServiceTest` rulează fără MySQL. |
| 6 | Imagini, text, tabele | Coperte, bannere, capturi (`public/assets/img/games`), descrieri; tabele: cerințe de sistem, tranzacții de portofel, comenzi, detaliul comenzii, reguli de plată (pagina „Despre”), tabelele din administrare. | Tabelele conțin date tabelare reale (L2: `thead`, `th scope="col"`), nu sunt folosite pentru așezare. | Pagina unui joc, pagina portofelului, pagina „Despre”. |
| 6 | Link-uri funcționale | Navigația, cardurile de joc, genurile (→ `/store?genre=...`), paginarea, linkurile din subsol, linkurile din comenzi către jocuri. Toate construite cu `url()`. | Navigarea în magazin depinde de ele; nu există linkuri moarte (verificat pe lista din 15.8). | Clic pe un gen de pe pagina principală → catalog filtrat. |
| 6 | Audio (opțional) | Fragment din coloana sonoră pe pagina jocului (`<audio controls>`), încărcabil de administrator (MP3 ≤ 6 MB). | Un magazin de jocuri prezintă și muzica jocului. | Pornesc fragmentul pe pagina unui joc. |
| 7 | Minimum 3 clase | Peste 60 de clase: `Router`, `Container`, `CartService`, `Game`, `PdoGameRepository` și celelalte. | Fiecare clasă are o singură responsabilitate (secțiunea 3). | Arborele `app/`. |
| 7 | Minimum o interfață | `RuleInterface` (11 implementări folosite polimorfic de `Validator`), 10 interfețe de depozit, `TransactionManagerInterface`. | Interfețele permit (a) reguli de validare interschimbabile și (b) înlocuirea bazei de date cu dubluri în teste. | `Validator::validate` apelează `$rule->passes()` fără să știe ce regulă este; `CartServiceTest` înlocuiește depozitele cu dubluri: `createStub(GameRepositoryInterface::class)`, `createStub(LibraryRepositoryInterface::class)` și `createMock(CartRepositoryInterface::class)`, care verifică faptul că `add` nu este apelat. |
| 7 | Autentificare | `AuthService` (register, attempt, changePassword), `PasswordHasher` (bcrypt cost 12, L10), `Auth` (sesiunea), `AuthController`. | Coșul, portofelul și biblioteca sunt personale. | Autentificare `jucator`, deconectare, autentificare `admin` (scenariul din 13.4). Opțional: înregistrarea unui cont nou și blocarea, încercată pe `radu@stream.test`, ca `jucator` și `admin` să rămână utilizabile: cinci încercări cu parola `gresit1`, apoi a șasea cu parola corectă `parola1234` → „Prea multe încercări eșuate. Încearcă din nou peste 15 minute.” (verificarea blocării se face înaintea parolei). Reluare: `php bin/install.php` sau `TRUNCATE login_attempts` în phpMyAdmin. |
| 7 | Autorizare | Nivel de acces pe fiecare rută (`AccessLevel`: public, guest, user, admin), `AdminController` care refuză non-adminii, verificarea proprietarului în servicii și depozite (`AND user_id = ?`, L9/L11/L14), 401 → redirect la login, 403 → pagină „Acces interzis” (L10). | Un utilizator nu poate vedea comanda altuia (IDOR) și nu poate intra în `/admin`. | Ca `jucator` deschid `/admin` → 403; `/orders/1` (comanda lui) → 200, apoi `/orders/4` → 404. Comanda există: ca `admin`, în `/admin/orders`, se vede rândul #4 al lui `andreea`. În `PdoOrderRepository::findByIdForUser` condiția este `WHERE o.id = ? AND o.user_id = ?`; răspunsul este 404, nu 403, ca să nu se confirme existența resursei altcuiva. |
| 8 | Moștenire | `Controller` → `AdminController` → 5 controllere admin (suprascrie `layout()`); `PdoRepository` → 10 depozite; `AppException` → 17 excepții (fiecare definește `statusCode()`); `LengthRule` → `MinLength`, `MaxLength`. | Codul comun (randare, redirect, legarea parametrilor PDO, codul HTTP) este scris o singură dată. | `AdminController::layout()` și `PdoRepository::fetchAll()`. |
| 8 | Tratarea a minimum 2 excepții relevante | `InsufficientFundsException`, `GameAlreadyOwnedException`, `EmptyCartException`, `RefundNotAllowedException`, `ReviewNotAllowedException`, `GameHasPurchasesException`, `InvalidUploadException`, `TooManyLoginAttemptsException`, `AccountDisabledException`, `WalletLimitExceededException`, `DomainRuleException` prinse cu `try/catch` în controllere; `ValidationException`, `NotFoundException`, `ForbiddenException`, `CsrfTokenException`, `DatabaseUnavailableException` tratate central de `ErrorHandler`. | Sunt situațiile reale ale magazinului: fonduri insuficiente, rambursare după descărcare sau după 14 zile, joc cu achiziții care nu poate fi șters, MySQL oprit. | Ca `jucator` adaug „Coroana de Cenușă” și „Dâmbovița 2089” lângă „Serpentine Carpatine” (total 519,97 lei > sold 343,04 lei) → „Finalizează comanda” → „Fonduri insuficiente…”; în Bibliotecă descarc „Serpentine Carpatine”, apoi, fără reîncărcarea paginii, apăs „Cere rambursarea” → mesajul de refuz (`RefundNotAllowedException` prinsă în `LibraryController::refund`); ca admin încerc să șterg un joc cumpărat → mesajul care propune retragerea. Opțional: după deconectare opresc MySQL din XAMPP → pagina 503 prietenoasă. |
| 8 | Carusel / slideshow | `public/assets/js/carousel.js` + `carousel.css`, refolosit pe pagina principală (jocuri recomandate, redare automată) și în galeria de capturi a jocului. | Prezintă jocurile recomandate și capturile; merge și fără JavaScript (scroll-snap). | Butoane, puncte, săgeți de la tastatură, pauză la hover. |
| 9 | Minimum 2 fișiere CSS | 8 fișiere: `base.css`, `layout.css`, `components.css`, `carousel.css`, `store.css`, `account.css`, `commerce.css`, `admin.css`. | Fiecare fișier are o responsabilitate (variabile, așezare, componente, zone ale aplicației). | `<head>` din layout. |
| 9 | Minimum 10 proprietăți CSS | Peste 40: `display:grid`, `grid-template-columns` cu `auto-fill`/`minmax`, `gap`, `scroll-snap-type`, `object-fit`, `aspect-ratio`, `position:sticky`, `background-image` (degrade), `border-radius`, `box-shadow`, `transition`, `overflow-x`, variabile CSS și altele. | Sunt cele necesare temei și responsive-ului (L3). | `base.css` (variabilele) și `layout.css`. |
| 9 | Design responsive | Mobile-first cu `@media (min-width: 600px / 900px / 1200px)` (L3), meniu hamburger sub 900 px, grile `auto-fill` + `minmax`, tabele în `.table-wrapper` cu derulare orizontală, imagini fluide. | Magazinul trebuie folosit și de pe telefon. | DevTools → modul dispozitiv: 375 px, 768 px, 1280 px. |
| 10 | Minimum 5 teste PHPUnit | 115 teste unitare în `tests/Unit` (secțiunea 14), `composer test`. | Testează regulile reale: prețul final, rambursarea în 14 zile, checkout-ul, limitarea autentificării (L13: Arrange–Act–Assert). | În Git Bash (terminal UTF-8, diacriticele din numele testelor apar corect): `php vendor/bin/phpunit --testdox`; în PowerShell sau cmd (pagina de cod 852 pe un Windows în română) numai după `chcp 65001`, apoi `composer test`. |
| 10 | Protecție CSRF | `Csrf` (token `random_bytes(32)` pe sesiune, `hash_equals`), `csrf_field()` în fiecare formular POST, verificare centrală în `Application::handle`; cookie SameSite=Lax (L10, L11). | Toate modificările de stare sunt POST (inclusiv deconectarea și descărcarea). | DevTools → șterg valoarea câmpului `_token` → trimit → pagina 403 „Formularul a expirat…”. |
| 10 | Protecție XSS | `e()` la orice afișare, `nl2br(e(...))` pentru textele lungi, CSP strict fără inline, `X-Content-Type-Options` (L4, L11). | Recenziile și numele de utilizator sunt text introdus de utilizatori. | Scriu în recenzie `<script>alert(1)</script>` → apare ca text. |
| 10 | Protecție SQL Injection | Numai `prepare` + parametri legați în `PdoRepository`; `ORDER BY` prin listă albă (`GameSort` + `match`); `LIMIT/OFFSET` legați ca întregi; `LIKE` cu `ESCAPE '!'` (L9, L11). | Căutarea și sortarea vin din URL. | Caut `' OR 1=1 -- ` → zero rezultate; `?sort=id;DROP` → sortarea implicită. |
| 10 | Git | Repository cu `.gitignore` (fără `vendor/`, `.env`, jurnale, încărcări), `.env.example` comis, commit-uri mici pe funcționalități, la imperativ, în română (L13), după planul din 15.9 (cel puțin 15). | Istoricul arată cum a crescut proiectul. | `git log --oneline` |
| 10 | Clean Code | Convențiile din secțiunea 3: tipuri stricte, clase `final`, metode scurte, nume care spun intenția, constante în loc de numere magice, fără cod duplicat, același tipar la fiecare funcționalitate. | Calitatea codului este un criteriu în sine; tiparul uniform face orice fișier ușor de citit. | `CartService`: 3 metode publice, cea mai lungă (`add`) de 15 rânduri cu tot cu comentariu, nume care spun intenția, excepții documentate cu `@throws`; apoi `CartServiceTest`. |
| Obs. | Funcționalități demonstrabile și integrate | Toate funcționalitățile sunt legate între ele (coș → comandă → bibliotecă → portofel → recenzie) și accesibile din navigație. | — | Scenariul demonstrației din 13.4, după verificările din 13.9. |
| Obs. | Cerințe folosite justificat | Fiecare cerință tehnică rezolvă o problemă a magazinului (coloana „De ce”). | — | — |
| Obs. | Organizarea și calitatea codului | Arbore pe responsabilități (secțiunea 2), teste, README cu pașii de instalare. | — | — |

---

## 2. Arborele complet de fișiere

Rădăcina: folderul proiectului. Coloana din dreapta este pachetul proprietar (singurul care scrie fișierul). „gen.” = fișier generat de un script al pachetului indicat, nu scris de mână.

```
Stream/
├── .env.example                                   F0A
├── .gitignore                                     F0A
├── .htaccess                                      F0A   (rădăcină: totul → public/)
├── composer.json                                  F0A
├── composer.lock                                  F0A (generat de `composer install`; se comite)
├── phpunit.xml                                    F0A
├── README.md                                      F0A   (P1–P4 trimit textul secțiunilor lor la integrare)
├── app/
│   ├── helpers.php                                F0A
│   ├── Contracts/
│   │   ├── RuleInterface.php                      F0A
│   │   ├── TransactionManagerInterface.php        F0B
│   │   ├── UserRepositoryInterface.php            F0B
│   │   ├── GameRepositoryInterface.php            F0B
│   │   ├── GenreRepositoryInterface.php           F0B
│   │   ├── CartRepositoryInterface.php            F0B
│   │   ├── WishlistRepositoryInterface.php        F0B
│   │   ├── LibraryRepositoryInterface.php         F0B
│   │   ├── OrderRepositoryInterface.php           F0B
│   │   ├── ReviewRepositoryInterface.php          F0B
│   │   ├── WalletTransactionRepositoryInterface.php F0B
│   │   └── LoginAttemptRepositoryInterface.php    F0B
│   ├── Core/
│   │   ├── AccessLevel.php                        F0A   (enum public|guest|user|admin)
│   │   ├── Application.php                        F0A
│   │   ├── Auth.php                               F0A
│   │   ├── Config.php                             F0A   (cititorul .env; rolul „Env/Config”)
│   │   ├── Container.php                          F0A
│   │   ├── Csrf.php                               F0A
│   │   ├── Database.php                           F0A
│   │   ├── ErrorHandler.php                       F0A
│   │   ├── HttpContext.php                        F0A
│   │   ├── RedirectGuard.php                      F0A
│   │   ├── Request.php                            F0A
│   │   ├── Response.php                           F0A
│   │   ├── Route.php                              F0A
│   │   ├── RouteMatch.php                         F0A
│   │   ├── Router.php                             F0A
│   │   ├── Session.php                            F0A
│   │   ├── UploadedFile.php                       F0A
│   │   ├── View.php                               F0A
│   │   └── ViewState.php                          F0A
│   ├── Controllers/
│   │   ├── Controller.php                         F0A   (abstract)
│   │   ├── HomeController.php                     P1
│   │   ├── StoreController.php                    P1
│   │   ├── GameController.php                     P1
│   │   ├── ReviewController.php                   P1
│   │   ├── PageController.php                     P1
│   │   ├── AuthController.php                     P2
│   │   ├── AccountController.php                  P2
│   │   ├── WalletController.php                   P2
│   │   ├── CartController.php                     P3
│   │   ├── LibraryController.php                  P3
│   │   ├── WishlistController.php                 P3
│   │   ├── OrderController.php                    P3
│   │   └── Admin/
│   │       ├── AdminController.php                F0A   (abstract)
│   │       ├── DashboardController.php            P4
│   │       ├── GameAdminController.php            P4
│   │       ├── GenreAdminController.php           P4
│   │       ├── UserAdminController.php            P4
│   │       └── OrderAdminController.php           P4
│   ├── Enums/
│   │   ├── UserRole.php                           F0B
│   │   ├── TransactionType.php                    F0B
│   │   └── GameSort.php                           F0B
│   ├── Exceptions/
│   │   ├── AppException.php                       F0B   (abstract)
│   │   ├── NotFoundException.php                  F0B
│   │   ├── ForbiddenException.php                 F0B
│   │   ├── UnauthorizedException.php              F0B
│   │   ├── CsrfTokenException.php                 F0B
│   │   ├── ValidationException.php                F0B
│   │   ├── DatabaseUnavailableException.php       F0B
│   │   ├── InsufficientFundsException.php         F0B
│   │   ├── GameAlreadyOwnedException.php          F0B
│   │   ├── EmptyCartException.php                 F0B
│   │   ├── RefundNotAllowedException.php          F0B
│   │   ├── ReviewNotAllowedException.php          F0B
│   │   ├── GameHasPurchasesException.php          F0B
│   │   ├── InvalidUploadException.php             F0B
│   │   ├── TooManyLoginAttemptsException.php      F0B
│   │   ├── AccountDisabledException.php           F0B
│   │   ├── WalletLimitExceededException.php       F0B
│   │   └── DomainRuleException.php                F0B
│   ├── Models/
│   │   ├── User.php                               F0B
│   │   ├── Genre.php                              F0B
│   │   ├── Game.php                               F0B
│   │   ├── Screenshot.php                         F0B
│   │   ├── Review.php                             F0B
│   │   ├── Order.php                              F0B
│   │   ├── OrderItem.php                          F0B
│   │   ├── LibraryItem.php                        F0B
│   │   ├── WalletTransaction.php                  F0B
│   │   └── GameSales.php                          F0B
│   ├── Repositories/
│   │   ├── PdoRepository.php                      F0B   (abstract)
│   │   ├── PdoUserRepository.php                  F0B
│   │   ├── PdoGameRepository.php                  F0B
│   │   ├── PdoGenreRepository.php                 F0B
│   │   ├── PdoCartRepository.php                  F0B
│   │   ├── PdoWishlistRepository.php              F0B
│   │   ├── PdoLibraryRepository.php               F0B
│   │   ├── PdoOrderRepository.php                 F0B
│   │   ├── PdoReviewRepository.php                F0B
│   │   ├── PdoWalletTransactionRepository.php     F0B
│   │   ├── PdoLoginAttemptRepository.php          F0B
│   │   └── PdoTransactionManager.php              F0B
│   ├── Services/
│   │   ├── ReviewService.php                      P1
│   │   ├── AuthService.php                        P2
│   │   ├── PasswordHasher.php                     P2
│   │   ├── WalletService.php                      P2
│   │   ├── CartService.php                        P3
│   │   ├── CheckoutService.php                    P3
│   │   ├── RefundService.php                      P3
│   │   ├── DownloadService.php                    P3
│   │   ├── WishlistService.php                    P3
│   │   ├── GameAdminService.php                   P4
│   │   ├── GenreAdminService.php                  P4
│   │   ├── UserAdminService.php                   P4
│   │   └── FileUploader.php                       P4
│   ├── Support/
│   │   ├── Money.php                              F0B
│   │   ├── Slugger.php                            F0B
│   │   ├── Paginator.php                          F0B
│   │   ├── GameFilter.php                         F0B
│   │   ├── GameData.php                           F0B
│   │   ├── GameUploads.php                        F0B
│   │   ├── Cart.php                               F0B
│   │   ├── RefundPolicy.php                       F0B
│   │   ├── ReviewSummary.php                      F0B
│   │   └── WalletPolicy.php                       F0B
│   ├── Validation/
│   │   ├── Validator.php                          F0A
│   │   └── Rules/
│   │       ├── LengthRule.php                     F0A   (abstract)
│   │       ├── Required.php                       F0A
│   │       ├── Email.php                          F0A
│   │       ├── MinLength.php                      F0A
│   │       ├── MaxLength.php                      F0A
│   │       ├── IntegerRange.php                   F0A
│   │       ├── InList.php                         F0A
│   │       ├── Matches.php                        F0A
│   │       ├── SameAs.php                         F0A
│   │       ├── StrongPassword.php                 F0A
│   │       ├── DateFormat.php                     F0A
│   │       └── PriceFormat.php                    F0A
│   └── Views/
│       ├── layouts/
│       │   ├── main.php                           F0A
│       │   └── admin.php                          F0A
│       ├── partials/
│       │   ├── header.php                         F0A
│       │   ├── footer.php                         F0A
│       │   ├── flash.php                          F0A
│       │   ├── logo.php                           F0A
│       │   ├── price.php                          F0A
│       │   ├── empty-state.php                    F0A
│       │   ├── game-card.php                      P1
│       │   └── pagination.php                     P1
│       ├── errors/
│       │   ├── 403.php                            F0A
│       │   ├── 404.php                            F0A
│       │   ├── 500.php                            F0A
│       │   └── 503.php                            F0A
│       ├── home/index.php                         P1
│       ├── store/index.php                        P1
│       ├── games/show.php                         P1
│       ├── pages/about.php                        P1
│       ├── auth/login.php                         P2
│       ├── auth/register.php                      P2
│       ├── account/show.php                       P2
│       ├── wallet/index.php                       P2
│       ├── cart/index.php                         P3
│       ├── library/index.php                      P3
│       ├── wishlist/index.php                     P3
│       ├── orders/index.php                       P3
│       ├── orders/show.php                        P3
│       └── admin/
│           ├── dashboard.php                      P4
│           ├── games/index.php                    P4
│           ├── games/form.php                     P4
│           ├── genres/index.php                   P4
│           ├── users/index.php                    P4
│           └── orders/index.php                   P4
├── bin/
│   ├── install.php                                F0B
│   └── build-seed.php                             F0B
├── config/
│   ├── routes.php                                 F0A
│   └── services.php                               F0A
├── database/
│   ├── schema.sql                                 F0B
│   └── seed.sql                                   F0B gen. (de bin/build-seed.php, comis în Git)
├── public/
│   ├── index.php                                  F0A
│   ├── .htaccess                                  F0A
│   ├── assets/
│   │   ├── css/
│   │   │   ├── base.css                           F0A
│   │   │   ├── layout.css                         F0A
│   │   │   ├── components.css                     F0A
│   │   │   ├── carousel.css                       P1
│   │   │   ├── store.css                          P1
│   │   │   ├── account.css                        P2
│   │   │   ├── commerce.css                       P3
│   │   │   └── admin.css                          P4
│   │   ├── js/
│   │   │   ├── app.js                             F0A
│   │   │   ├── carousel.js                        P1
│   │   │   └── admin.js                           P4
│   │   ├── img/
│   │   │   ├── favicon.svg                        F0A   (aceeași siglă ca partials/logo.php)
│   │   │   └── games/<slug>/cover.jpg, banner.jpg, shot-N.jpg   F0B gen. (copiate de build-seed)
│   │   └── audio/<slug>.mp3                       F0B gen. (copiate de build-seed)
│   └── uploads/
│       ├── .htaccess                              F0A   (fără execuție PHP; nosniff + CSP sandbox)
│       └── .gitkeep                               F0A
├── storage/
│   └── logs/.gitkeep                              F0A   (app.log apare la rulare, ignorat de Git)
└── tests/
    ├── Support/
    │   └── Fixtures.php                           F0B
    └── Unit/
        ├── HelpersTest.php                        F0A
        ├── Core/
        │   ├── RouterTest.php                     F0A
        │   ├── RequestTest.php                    F0A
        │   ├── CsrfTest.php                       F0A
        │   ├── ContainerTest.php                  F0A
        │   ├── RedirectGuardTest.php              F0A
        │   └── ResponseTest.php                   F0A
        ├── Validation/
        │   ├── ValidatorTest.php                  F0A
        │   └── RulesTest.php                      F0A
        ├── Models/
        │   ├── GameTest.php                       F0B
        │   └── UserTest.php                       F0B
        ├── Support/
        │   ├── MoneyTest.php                      F0B
        │   ├── SluggerTest.php                    F0B
        │   ├── PaginatorTest.php                  F0B
        │   ├── CartTest.php                       F0B
        │   ├── RefundPolicyTest.php               F0B
        │   ├── GameFilterTest.php                 F0B
        │   └── ReviewSummaryTest.php              F0B
        └── Services/
            ├── ReviewServiceTest.php              P1
            ├── AuthServiceTest.php                P2
            ├── PasswordHasherTest.php             P2
            ├── WalletServiceTest.php              P2
            ├── CartServiceTest.php                P3
            ├── CheckoutServiceTest.php            P3
            ├── RefundServiceTest.php              P3
            ├── DownloadServiceTest.php            P3
            ├── WishlistServiceTest.php            P3
            ├── GameAdminServiceTest.php           P4
            ├── GenreAdminServiceTest.php          P4
            ├── UserAdminServiceTest.php           P4
            └── FileUploaderTest.php               P4
```

Fișiere care **nu** intră în Git: `vendor/`, `.env`, `storage/logs/*.log`, `public/uploads/*` (în afară de `.htaccess` și `.gitkeep`), `.phpunit.cache/`. Imaginile și sunetele generate de `build-seed` **intră** în Git (sunt conținutul demo; aplicația trebuie să pornească după clonare, fără să fie generate din nou).

Joncțiunea pentru Apache se face manual, o singură dată: `mklink /J C:\xampp\htdocs\stream "<calea-proiectului>\public"`, din `cmd`; joncțiunile nu cer drepturi de administrator.

---

## 3. Convenții de cod

### 3.1 Reguli generale (toate pachetele)

1. Fiecare fișier PHP începe cu `<?php`, un rând gol, `declare(strict_types=1);`, un rând gol, `namespace ...;` (excepție: vederile și `config/*.php`, `public/index.php`, `bin/*.php`, `app/helpers.php` au `declare(strict_types=1);` dar nu au namespace; vederile nu au nici `declare`, pentru că sunt șabloane incluse).
2. PSR-12: 4 spații în PHP; acolada clasei și a metodei pe rând nou; o clasă pe fișier; `use` sortate alfabetic; virgulă finală în listele de parametri scrise pe mai multe rânduri.
3. Clasele sunt `final` dacă nu sunt gândite pentru moștenire. Clasele de bază sunt `abstract`. Modelele și obiectele-valoare sunt `final readonly class` (PHP 8.2).
4. Tipuri peste tot: proprietăți, parametri, rezultate. Tablourile au docblock cu forma lor (`@param list<int> $ids`, `@return list<Game>`, `@return array<string, string>`).
5. Fiecare clasă are un docblock de 1–3 rânduri în română care spune **rolul** ei. Comentariile din cod explică **de ce**, nu ce.
6. Nume: clase `PascalCase`, metode și variabile `camelCase`, constante `UPPER_SNAKE_CASE`, tabele și coloane `snake_case` la plural, rute în engleză cu litere mici și cratimă. Metodele booleene încep cu `is`, `has`, `can`, `owns`, `contains`, `exists`.
7. Fără numere magice: orice prag are o constantă cu nume (`RefundPolicy::REFUND_WINDOW_DAYS = 14`, `AuthService::MAX_FAILED_ATTEMPTS = 5`).
8. Metode scurte (țintă ≤ 20 de linii), `return` timpuriu în loc de `else` după `return`, fără cod comentat, fără cod mort (fiecare metodă publică are cel puțin un apelant, în aplicație sau într-un test), fără `var_dump`/`echo` în afara vederilor.
9. Controllerele: citesc intrarea și o validează; paginile de citire fără reguli (catalog, pagina jocului, comenzi, cont, panou) citesc direct din depozitele de care au nevoie, prin interfețe; orice acțiune POST care modifică date sau aplică o regulă apelează exact un serviciu; aleg vederea sau redirectul. Fără SQL, fără HTML, fără reguli de afaceri (regulile stau în servicii sau, când țin de o singură entitate, în metodele modelului, de exemplu `Game::isVisibleTo()`).
10. Serviciile: conțin regulile, depind numai de interfețe din `app/Contracts`, de clase din `app/Support`, `app/Models`, `app/Enums`, `app/Exceptions`, de `PasswordHasher` și `FileUploader`. Nu citesc `$_POST`, `$_SESSION` și nu produc HTML.
11. Depozitele: singurul loc cu SQL. Cuvinte-cheie SQL cu majuscule, coloane enumerate explicit (fără `SELECT *`, L9), numai `prepare` + parametri `?` (L9, L11). Resursele unui utilizator se citesc și se modifică mereu cu `AND user_id = ?` (L9, L11, L14). Excepții permise, cu proprietarul verificat înainte în același flux (semnăturile din secțiunea 7 nu se schimbă): `OrderRepositoryInterface::itemsFor` (după `findByIdForUser`), `addItem` (comanda tocmai creată în aceeași tranzacție), `markItemRefunded` (după `LibraryRepositoryInterface::find($userId, ...)`), `ReviewRepositoryInterface::findById` și `delete` (după verificarea autor/administrator din `ReviewService::delete`). Întorc modele (`Game::fromRow(...)`) sau scalari, niciodată `PDOStatement`.
12. Vederile: numai afișare. Orice valoare afișată trece prin `e()` (textele lungi prin `nl2br(e(...))`). Sintaxa alternativă `<?php if (...): ?> … <?php endif; ?>`, `<?php foreach (...): ?> … <?php endforeach; ?>`, `<?= ... ?>`. 2 spații în HTML. Fără atribute `style`, fără `<script>` cu cod, fără `on*=`. Fiecare vedere începe cu un docblock `@var` pentru variabilele primite.
13. Formulare: `method="post"`, `action="<?= e(url('/cale')) ?>"`, primul copil `<?= csrf_field() ?>`. Fiecare câmp are `<label for>` + `id` (L2). Validarea HTML (`required`, `minlength`, `maxlength`, `min`, `max`) este doar pentru UX; serverul validează din nou (L2, L8, L11).
14. Texte pentru utilizator în română cu diacritice corecte (ș, ț cu virgulă), ghilimele românești „…”.
15. CSS: 2 spații, o proprietate pe rând, clase BEM simple din vocabularul secțiunii 11 (nu se inventează clase noi în afara fișierului CSS propriu; o clasă nouă se definește în fișierul CSS al pachetului și se consemnează la predarea pachetului, după regulile comune din 15), fără `!important` (singura excepție: regula `[hidden] { display: none !important; }` din `base.css`, 11.8), fără selectori de ID pentru stil (L3).
16. JavaScript: fără biblioteci, fiecare fișier este un IIFE `(() => { 'use strict'; ... })();`, încărcat cu `defer`, `const`/`let`, `===`, `addEventListener`, `textContent` (niciodată `innerHTML` cu date, L4), selecție prin atribute `data-*` (secțiunea 11.8), nu prin clase CSS.
17. Teste: `final class XTest extends TestCase`, metode `testCeva(): void` cu `#[TestDox('Descriere în română')]`, comentarii `// Arrange`, `// Act`, `// Assert` (L13). Dubluri numai pentru interfețe (`createStub` când doar întoarce valori, `createMock` când verificăm apelul).
18. Git: commit-uri mici, mesaj la imperativ în română („Adaugă coșul de cumpărături”), un commit pe funcționalitate terminată și verificată, după planul din 15.9 (commit-urile se fac la integrare, nu în pachete); niciodată `.env` sau `vendor/` (L10, L13).

### 3.2 Exemplu de controller (tiparul tuturor acțiunilor POST)

```php
<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\HttpContext;
use App\Core\Response;
use App\Exceptions\GameAlreadyOwnedException;
use App\Services\CartService;
use App\Services\CheckoutService;
use App\Validation\Rules\IntegerRange;
use App\Validation\Rules\Required;

/**
 * Coșul utilizatorului: afișare, adăugare, eliminare și finalizarea comenzii.
 */
final class CartController extends Controller
{
    public function __construct(
        HttpContext $http,
        private readonly CartService $cartService,
        private readonly CheckoutService $checkoutService,
    ) {
        parent::__construct($http);
    }

    public function add(): Response
    {
        $data = $this->validate(
            ['game_id' => [new Required(), new IntegerRange(1, PHP_INT_MAX)]],
            ['game_id' => 'Jocul'],
        );

        try {
            $game = $this->cartService->add($this->requireUser()->id, (int) $data['game_id']);
            $this->flashSuccess(sprintf('„%s” a fost adăugat în coș.', $game->title));
        } catch (GameAlreadyOwnedException $exception) {
            $this->flashError($exception->getMessage());
        }

        return $this->redirectBack('/cart');
    }
}
```

### 3.3 Exemplu de serviciu

```php
<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\CartRepositoryInterface;
use App\Contracts\GameRepositoryInterface;
use App\Contracts\LibraryRepositoryInterface;
use App\Exceptions\GameAlreadyOwnedException;
use App\Exceptions\NotFoundException;
use App\Models\Game;
use App\Support\Cart;

/**
 * Regulile coșului: ce joc poate intra în coș și cum se calculează conținutul lui.
 */
final class CartService
{
    public function __construct(
        private readonly GameRepositoryInterface $games,
        private readonly CartRepositoryInterface $carts,
        private readonly LibraryRepositoryInterface $library,
    ) {
    }

    /**
     * @throws NotFoundException jocul nu există sau nu este publicat
     * @throws GameAlreadyOwnedException jocul este deja în bibliotecă
     */
    public function add(int $userId, int $gameId): Game
    {
        $game = $this->games->findPublishedById($gameId) ?? throw new NotFoundException();

        if ($this->library->owns($userId, $gameId)) {
            throw new GameAlreadyOwnedException();
        }

        // Adăugarea repetată nu este o eroare: al doilea clic nu dublează jocul.
        if (!$this->carts->contains($userId, $gameId)) {
            $this->carts->add($userId, $gameId);
        }

        return $game;
    }

    public function remove(int $userId, int $gameId): void
    {
        $this->carts->remove($userId, $gameId);
    }

    public function cartFor(int $userId): Cart
    {
        return new Cart($this->carts->gamesInCart($userId));
    }
}
```

### 3.4 Exemplu de depozit

```php
<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Contracts\CartRepositoryInterface;
use App\Models\Game;

/**
 * Accesul la tabela cart_items; fiecare interogare este limitată la utilizatorul dat.
 */
final class PdoCartRepository extends PdoRepository implements CartRepositoryInterface
{
    public function gamesInCart(int $userId): array
    {
        $rows = $this->fetchAll(
            'SELECT ' . self::GAME_COLUMNS . '
               FROM cart_items ci
               JOIN games g ON g.id = ci.game_id
              WHERE ci.user_id = ? AND g.is_published = 1
              ORDER BY ci.added_at, g.id',
            [$userId],
        );

        return array_map(Game::fromRow(...), $rows);
    }

    public function add(int $userId, int $gameId): void
    {
        // ON DUPLICATE KEY: un dublu clic nu produce eroare de cheie primară.
        $this->execute(
            'INSERT INTO cart_items (user_id, game_id) VALUES (?, ?)
             ON DUPLICATE KEY UPDATE user_id = user_id',
            [$userId, $gameId],
        );
    }

    public function contains(int $userId, int $gameId): bool
    {
        return (int) $this->fetchValue(
            'SELECT COUNT(*) FROM cart_items WHERE user_id = ? AND game_id = ?',
            [$userId, $gameId],
        ) > 0;
    }
}
```
(Metodele `remove`, `clear`, `count` urmează același tipar; lista completă este în secțiunea 7.)

### 3.5 Exemplu de vedere

```php
<?php
/**
 * Coșul de cumpărături.
 *
 * @var App\Core\View $this
 * @var string $title
 * @var App\Support\Cart $cart
 * @var int $balanceCents
 * @var bool $canAfford
 */
?>
<div class="container">
  <header class="page-header">
    <h1 class="page-header__title"><?= e($title) ?></h1>
  </header>

  <?php if ($cart->isEmpty()): ?>
    <?= $this->partial('partials/empty-state', [
        'heading' => 'Coșul tău este gol',
        'text' => 'Descoperă jocuri noi în magazin.',
        'actionPath' => '/store',
        'actionLabel' => 'Mergi la magazin',
    ]) ?>
  <?php else: ?>
    <div class="cart-layout">
      <ul class="cart-list">
        <?php foreach ($cart->games() as $game): ?>
          <li class="cart-item">
            <img class="cart-item__image" src="<?= e(asset($game->coverImage)) ?>"
                 alt="Coperta jocului <?= e($game->title) ?>" width="120" height="160">
            <div class="cart-item__info">
              <a class="cart-item__title" href="<?= e(url('/games/' . $game->slug)) ?>"><?= e($game->title) ?></a>
              <?= $this->partial('partials/price', ['game' => $game]) ?>
            </div>
            <form class="cart-item__actions form--inline" method="post" action="<?= e(url('/cart/remove')) ?>">
              <?= csrf_field() ?>
              <input type="hidden" name="game_id" value="<?= e($game->id) ?>">
              <button type="submit" class="btn btn--ghost btn--small">Elimină</button>
            </form>
          </li>
        <?php endforeach; ?>
      </ul>
      <!-- caseta .cart-summary: vezi secțiunea 11 -->
    </div>
  <?php endif; ?>
</div>
```

### 3.6 Exemplu de test

```php
<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Contracts\CartRepositoryInterface;
use App\Contracts\GameRepositoryInterface;
use App\Contracts\LibraryRepositoryInterface;
use App\Exceptions\GameAlreadyOwnedException;
use App\Services\CartService;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use Tests\Support\Fixtures;

final class CartServiceTest extends TestCase
{
    #[TestDox('Un joc deja deținut nu poate fi adăugat în coș')]
    public function testAddRejectsOwnedGame(): void
    {
        // Arrange
        $games = $this->createStub(GameRepositoryInterface::class);
        $games->method('findPublishedById')->willReturn(Fixtures::game(['id' => 7]));
        $library = $this->createStub(LibraryRepositoryInterface::class);
        $library->method('owns')->willReturn(true);
        $carts = $this->createMock(CartRepositoryInterface::class);
        $carts->expects($this->never())->method('add');
        $service = new CartService($games, $carts, $library);

        // Assert: excepția așteptată se declară înaintea acțiunii
        $this->expectException(GameAlreadyOwnedException::class);

        // Act
        $service->add(1, 7);
    }
}
```

---

## 4. Baza de date

Baza `stream`, `utf8mb4` / `utf8mb4_unicode_ci`, InnoDB. Fișierul `database/schema.sql` nu conține `CREATE DATABASE` / `USE` (ca să poată fi importat în baza selectată în phpMyAdmin); baza o creează `bin/install.php` sau cel care instalează, din phpMyAdmin. Schema **șterge și recreează** tabelele: rularea ei resetează datele.

### 4.1 Conținutul complet al `database/schema.sql`

```sql
-- Schema aplicației Stream. Rulează identic pe MariaDB 10.4 și MySQL 8.
-- Atenție: șterge tabelele existente și le recreează.

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS login_attempts;
DROP TABLE IF EXISTS wallet_transactions;
DROP TABLE IF EXISTS reviews;
DROP TABLE IF EXISTS library_items;
DROP TABLE IF EXISTS order_items;
DROP TABLE IF EXISTS orders;
DROP TABLE IF EXISTS wishlist_items;
DROP TABLE IF EXISTS cart_items;
DROP TABLE IF EXISTS game_screenshots;
DROP TABLE IF EXISTS game_genres;
DROP TABLE IF EXISTS games;
DROP TABLE IF EXISTS genres;
DROP TABLE IF EXISTS users;

SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE users (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    username VARCHAR(30) NOT NULL,
    email VARCHAR(190) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('user', 'admin') NOT NULL DEFAULT 'user',
    wallet_balance_cents INT NOT NULL DEFAULT 0,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_users_username (username),
    UNIQUE KEY uq_users_email (email),
    KEY idx_users_role_active (role, is_active),
    CONSTRAINT chk_users_balance CHECK (wallet_balance_cents >= 0),
    CONSTRAINT chk_users_active CHECK (is_active IN (0, 1))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE genres (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(50) NOT NULL,
    slug VARCHAR(60) NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_genres_name (name),
    UNIQUE KEY uq_genres_slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE games (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    title VARCHAR(120) NOT NULL,
    slug VARCHAR(140) NOT NULL,
    short_description VARCHAR(300) NOT NULL,
    description TEXT NOT NULL,
    price_cents INT NOT NULL,
    discount_percent TINYINT UNSIGNED NOT NULL DEFAULT 0,
    developer VARCHAR(100) NOT NULL,
    publisher VARCHAR(100) NOT NULL,
    release_date DATE NOT NULL,
    cover_image VARCHAR(255) NOT NULL,
    banner_image VARCHAR(255) NULL DEFAULT NULL,
    soundtrack_file VARCHAR(255) NULL DEFAULT NULL,
    is_featured TINYINT(1) NOT NULL DEFAULT 0,
    is_published TINYINT(1) NOT NULL DEFAULT 1,
    min_os VARCHAR(100) NOT NULL,
    min_processor VARCHAR(150) NOT NULL,
    min_memory VARCHAR(50) NOT NULL,
    min_graphics VARCHAR(150) NOT NULL,
    min_storage VARCHAR(50) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_games_slug (slug),
    KEY idx_games_published_release (is_published, release_date),
    KEY idx_games_published_featured (is_published, is_featured),
    KEY idx_games_published_discount (is_published, discount_percent),
    KEY idx_games_title (title),
    CONSTRAINT chk_games_price CHECK (price_cents BETWEEN 0 AND 99999),
    CONSTRAINT chk_games_discount CHECK (discount_percent BETWEEN 0 AND 90),
    CONSTRAINT chk_games_featured CHECK (is_featured IN (0, 1)),
    CONSTRAINT chk_games_published CHECK (is_published IN (0, 1))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE game_genres (
    game_id INT UNSIGNED NOT NULL,
    genre_id INT UNSIGNED NOT NULL,
    PRIMARY KEY (game_id, genre_id),
    KEY idx_game_genres_genre (genre_id),
    CONSTRAINT fk_game_genres_game FOREIGN KEY (game_id)
        REFERENCES games (id) ON DELETE CASCADE,
    CONSTRAINT fk_game_genres_genre FOREIGN KEY (genre_id)
        REFERENCES genres (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE game_screenshots (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    game_id INT UNSIGNED NOT NULL,
    image_path VARCHAR(255) NOT NULL,
    sort_order SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (id),
    KEY idx_game_screenshots_game_order (game_id, sort_order),
    CONSTRAINT fk_game_screenshots_game FOREIGN KEY (game_id)
        REFERENCES games (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE cart_items (
    user_id INT UNSIGNED NOT NULL,
    game_id INT UNSIGNED NOT NULL,
    added_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id, game_id),
    KEY idx_cart_items_game (game_id),
    CONSTRAINT fk_cart_items_user FOREIGN KEY (user_id)
        REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT fk_cart_items_game FOREIGN KEY (game_id)
        REFERENCES games (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE wishlist_items (
    user_id INT UNSIGNED NOT NULL,
    game_id INT UNSIGNED NOT NULL,
    added_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id, game_id),
    KEY idx_wishlist_items_game (game_id),
    CONSTRAINT fk_wishlist_items_user FOREIGN KEY (user_id)
        REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT fk_wishlist_items_game FOREIGN KEY (game_id)
        REFERENCES games (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE orders (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id INT UNSIGNED NOT NULL,
    total_cents INT NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_orders_user_created (user_id, created_at),
    KEY idx_orders_created (created_at),
    CONSTRAINT fk_orders_user FOREIGN KEY (user_id)
        REFERENCES users (id) ON DELETE RESTRICT,
    CONSTRAINT chk_orders_total CHECK (total_cents >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE order_items (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    order_id INT UNSIGNED NOT NULL,
    game_id INT UNSIGNED NOT NULL,
    price_cents INT NOT NULL,
    refunded_at DATETIME NULL DEFAULT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_order_items_order_game (order_id, game_id),
    KEY idx_order_items_game (game_id),
    CONSTRAINT fk_order_items_order FOREIGN KEY (order_id)
        REFERENCES orders (id) ON DELETE CASCADE,
    CONSTRAINT fk_order_items_game FOREIGN KEY (game_id)
        REFERENCES games (id) ON DELETE RESTRICT,
    CONSTRAINT chk_order_items_price CHECK (price_cents >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE library_items (
    user_id INT UNSIGNED NOT NULL,
    game_id INT UNSIGNED NOT NULL,
    order_item_id INT UNSIGNED NOT NULL,
    acquired_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    first_downloaded_at DATETIME NULL DEFAULT NULL,
    PRIMARY KEY (user_id, game_id),
    UNIQUE KEY uq_library_items_order_item (order_item_id),
    KEY idx_library_items_game (game_id),
    CONSTRAINT fk_library_items_user FOREIGN KEY (user_id)
        REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT fk_library_items_game FOREIGN KEY (game_id)
        REFERENCES games (id) ON DELETE RESTRICT,
    CONSTRAINT fk_library_items_order_item FOREIGN KEY (order_item_id)
        REFERENCES order_items (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE reviews (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id INT UNSIGNED NOT NULL,
    game_id INT UNSIGNED NOT NULL,
    is_recommended TINYINT(1) NOT NULL,
    body TEXT NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_reviews_user_game (user_id, game_id),
    KEY idx_reviews_game_created (game_id, created_at),
    CONSTRAINT fk_reviews_user FOREIGN KEY (user_id)
        REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT fk_reviews_game FOREIGN KEY (game_id)
        REFERENCES games (id) ON DELETE CASCADE,
    CONSTRAINT chk_reviews_recommended CHECK (is_recommended IN (0, 1))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE wallet_transactions (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id INT UNSIGNED NOT NULL,
    type ENUM('deposit', 'purchase', 'refund') NOT NULL,
    amount_cents INT NOT NULL,
    description VARCHAR(255) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_wallet_transactions_user_created (user_id, created_at),
    CONSTRAINT fk_wallet_transactions_user FOREIGN KEY (user_id)
        REFERENCES users (id) ON DELETE RESTRICT,
    CONSTRAINT chk_wallet_transactions_sign CHECK (
        (type = 'purchase' AND amount_cents < 0)
        OR (type IN ('deposit', 'refund') AND amount_cents > 0)
    )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE login_attempts (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    email VARCHAR(190) NOT NULL,
    ip_address VARCHAR(45) NOT NULL,
    attempted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_login_attempts_lookup (email, ip_address, attempted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

Regulă pentru `bin/install.php`: fiecare instrucțiune din fișierele SQL se termină cu `;` urmat de sfârșit de rând, iar în interiorul șirurilor nu există `;` urmat de sfârșit de rând. Rândurile care încep cu `--` sunt comentarii.

### 4.2 Explicații

**Chei primare.** Tabelele-entitate au `id INT UNSIGNED AUTO_INCREMENT` (baza de date este sursa identificatorilor, L9). Tabelele de legătură (`game_genres`, `cart_items`, `wishlist_items`, `library_items`) au cheie primară compusă `(user_id, game_id)` / `(game_id, genre_id)`: cheia însăși garantează că un joc apare o singură dată în coș, în lista de dorințe sau în bibliotecă.

**Unicitate.** `users.username`, `users.email`, `genres.name`, `genres.slug`, `games.slug` (adresa paginii), `reviews (user_id, game_id)` (o singură recenzie pe joc, regula din `ReviewService` este dublată de bază), `order_items (order_id, game_id)`, `library_items.order_item_id` (o linie de comandă dă un singur joc în bibliotecă). Colația `utf8mb4_unicode_ci` face comparația e-mailurilor insensibilă la majuscule; aplicația oricum le salvează cu litere mici.

**Indexuri pentru căutare și filtre.** Catalogul filtrează mereu `is_published = 1` și sortează după dată, reducere sau titlu: de aici indexurile compuse `(is_published, release_date)`, `(is_published, is_featured)`, `(is_published, discount_percent)` și `idx_games_title`. Căutarea `LIKE '%termen%'` nu poate folosi index (are `%` la început); la 18–100 de jocuri nu contează. Indexurile pe `game_id` din tabelele de legătură servesc cheilor străine și numărării vânzărilor. `login_attempts (email, ip_address, attempted_at)` acoperă exact interogarea de numărare a eșecurilor recente. `orders (user_id, created_at)` servește istoricul comenzilor.

**Reguli ON DELETE.** Utilizatorii nu se șterg niciodată (doar se dezactivează), dar regulile sunt totuși gândite:

| Cheie străină | Regulă | De ce |
|---|---|---|
| `game_genres.game_id`, `game_screenshots.game_id`, `cart_items.game_id`, `wishlist_items.game_id`, `reviews.game_id` | CASCADE | Ștergerea unui joc fără achiziții curăță automat genurile, capturile, coșurile, listele de dorințe și recenziile lui. |
| `order_items.game_id`, `library_items.game_id` | RESTRICT | Un joc cumpărat nu poate fi șters: baza refuză, iar `GameAdminService` verifică înainte și aruncă `GameHasPurchasesException` (se propune retragerea). |
| `game_genres.genre_id` | RESTRICT | Un gen cu jocuri nu poate fi șters (`GenreAdminService` verifică înainte). |
| `order_items.order_id` | CASCADE | Liniile aparțin comenzii (comenzile nu se șterg din aplicație). |
| `library_items.order_item_id` | RESTRICT | Jocul din bibliotecă păstrează legătura cu linia de comandă care l-a adus (rambursare). |
| `orders.user_id`, `wallet_transactions.user_id` | RESTRICT | Datele financiare nu dispar odată cu un cont. |
| `cart_items.user_id`, `wishlist_items.user_id`, `library_items.user_id`, `reviews.user_id` | CASCADE | Datele personale urmează contul. |

**CHECK.** Soldul nu poate fi negativ (`chk_users_balance`) — a doua plasă de siguranță după scăderea atomică `UPDATE ... WHERE wallet_balance_cents >= ?`; prețul este între 0 și 999,99 lei (`Game::MAX_PRICE_CENTS = 99999`); reducerea între 0 și 90 %; semnul sumei din portofel corespunde tipului tranzacției (cumpărare negativă, depunere și rambursare pozitive). Plafonul de 5.000 de lei **nu** este CHECK, pentru că o rambursare îl poate depăși legitim; plafonul se aplică numai depunerilor (`WalletService`). MariaDB 10.4 și MySQL ≥ 8.0.16 aplică CHECK; numele constrângerilor sunt unice în bază (cerință MySQL 8).

**Booleene** `TINYINT(1)` cu 0/1 (L9). **Date calendaristice**: `release_date DATE`; momentele `DATETIME` cu `DEFAULT CURRENT_TIMESTAMP`. Ora MySQL și ora PHP sunt aceleași, pentru că `Database` setează la conectare `time_zone` la decalajul fusului `Europe/Bucharest` folosit de PHP (secțiunea 6.6).

**Căile fișierelor** (`cover_image`, `banner_image`, `soundtrack_file`, `game_screenshots.image_path`) se salvează **relativ la `public/`**: `assets/img/games/<slug>/cover.jpg`, `assets/audio/<slug>.mp3` pentru datele demo, `uploads/<32 de caractere hex>.<ext>` pentru fișierele încărcate. În vederi se afișează mereu cu `asset($cale)`.

---

## 5. Rutele

### 5.1 Tabelul rutelor

Niveluri de acces (`App\Core\AccessLevel`): **public** (oricine), **guest** (doar neautentificați; autentificatul este trimis acasă), **user** (orice cont autentificat și activ, inclusiv admin), **admin** (doar rolul admin). Toate rutele POST trec prin verificarea CSRF. Parametrul `{id}` acceptă numai cifre și ajunge în acțiune ca `int`; `{slug}` acceptă `[a-z0-9-]+` și ajunge ca `string`.

| # | Metodă | Cale | Controller@acțiune | Acces | Pachet |
|---|---|---|---|---|---|
| 1 | GET | `/` | `HomeController@index` | public | P1 |
| 2 | GET | `/store` | `StoreController@index` | public | P1 |
| 3 | GET | `/games/{slug}` | `GameController@show` | public | P1 |
| 4 | GET | `/about` | `PageController@about` | public | P1 |
| 5 | GET | `/health` | `PageController@health` | public | P1 |
| 6 | GET | `/register` | `AuthController@showRegister` | guest | P2 |
| 7 | POST | `/register` | `AuthController@register` | guest | P2 |
| 8 | GET | `/login` | `AuthController@showLogin` | guest | P2 |
| 9 | POST | `/login` | `AuthController@login` | guest | P2 |
| 10 | POST | `/logout` | `AuthController@logout` | user | P2 |
| 11 | GET | `/account` | `AccountController@show` | user | P2 |
| 12 | POST | `/account/password` | `AccountController@changePassword` | user | P2 |
| 13 | GET | `/wallet` | `WalletController@index` | user | P2 |
| 14 | POST | `/wallet/deposit` | `WalletController@deposit` | user | P2 |
| 15 | GET | `/cart` | `CartController@index` | user | P3 |
| 16 | POST | `/cart/add` | `CartController@add` | user | P3 |
| 17 | POST | `/cart/remove` | `CartController@remove` | user | P3 |
| 18 | POST | `/cart/checkout` | `CartController@checkout` | user | P3 |
| 19 | GET | `/library` | `LibraryController@index` | user | P3 |
| 20 | POST | `/library/{slug}/download` | `LibraryController@download` | user | P3 |
| 21 | POST | `/library/{slug}/refund` | `LibraryController@refund` | user | P3 |
| 22 | GET | `/wishlist` | `WishlistController@index` | user | P3 |
| 23 | POST | `/wishlist/add` | `WishlistController@add` | user | P3 |
| 24 | POST | `/wishlist/remove` | `WishlistController@remove` | user | P3 |
| 25 | GET | `/orders` | `OrderController@index` | user | P3 |
| 26 | GET | `/orders/{id}` | `OrderController@show` | user | P3 |
| 27 | POST | `/games/{slug}/reviews` | `ReviewController@save` | user | P1 |
| 28 | POST | `/reviews/{id}/delete` | `ReviewController@delete` | user | P1 |
| 29 | GET | `/admin` | `Admin\DashboardController@index` | admin | P4 |
| 30 | GET | `/admin/games` | `Admin\GameAdminController@index` | admin | P4 |
| 31 | GET | `/admin/games/create` | `Admin\GameAdminController@create` | admin | P4 |
| 32 | POST | `/admin/games` | `Admin\GameAdminController@store` | admin | P4 |
| 33 | GET | `/admin/games/{id}/edit` | `Admin\GameAdminController@edit` | admin | P4 |
| 34 | POST | `/admin/games/{id}` | `Admin\GameAdminController@update` | admin | P4 |
| 35 | POST | `/admin/games/{id}/delete` | `Admin\GameAdminController@delete` | admin | P4 |
| 36 | POST | `/admin/games/{id}/publish` | `Admin\GameAdminController@publish` | admin | P4 |
| 37 | POST | `/admin/screenshots/{id}/delete` | `Admin\GameAdminController@deleteScreenshot` | admin | P4 |
| 38 | GET | `/admin/genres` | `Admin\GenreAdminController@index` | admin | P4 |
| 39 | POST | `/admin/genres` | `Admin\GenreAdminController@store` | admin | P4 |
| 40 | POST | `/admin/genres/{id}` | `Admin\GenreAdminController@update` | admin | P4 |
| 41 | POST | `/admin/genres/{id}/delete` | `Admin\GenreAdminController@delete` | admin | P4 |
| 42 | GET | `/admin/users` | `Admin\UserAdminController@index` | admin | P4 |
| 43 | POST | `/admin/users/{id}/role` | `Admin\UserAdminController@changeRole` | admin | P4 |
| 44 | POST | `/admin/users/{id}/status` | `Admin\UserAdminController@changeStatus` | admin | P4 |
| 45 | GET | `/admin/orders` | `Admin\OrderAdminController@index` | admin | P4 |

Observații:
- Formularele HTML cunosc doar GET și POST; de aceea ștergerile și modificările sunt `POST` pe căi explicite (`/delete`, `/publish`), spre deosebire de API-ul REST din laborator, care folosea `PATCH`/`DELETE` (L8, L12).
- `HEAD` este tratat ca `GET`. O cale existentă cu altă metodă (de exemplu `GET /logout`) dă 404.
- Calea se compară după eliminarea căii de bază și a `/` final (`/store/` ≡ `/store`). Calea de bază se compară fără diferență între litere mari și mici; restul căii este sensibil la majuscule.

### 5.2 Forma exactă a `config/routes.php`

```php
<?php

declare(strict_types=1);

use App\Controllers\AccountController;
use App\Controllers\Admin\DashboardController;
use App\Controllers\Admin\GameAdminController;
use App\Controllers\Admin\GenreAdminController;
use App\Controllers\Admin\OrderAdminController;
use App\Controllers\Admin\UserAdminController;
use App\Controllers\AuthController;
use App\Controllers\CartController;
use App\Controllers\GameController;
use App\Controllers\HomeController;
use App\Controllers\LibraryController;
use App\Controllers\OrderController;
use App\Controllers\PageController;
use App\Controllers\ReviewController;
use App\Controllers\StoreController;
use App\Controllers\WalletController;
use App\Controllers\WishlistController;
use App\Core\AccessLevel;
use App\Core\Router;

// Tabelul complet al rutelor: metodă, cale, [controller, acțiune], nivel de acces.
return static function (Router $router): void {
    $router->get('/', [HomeController::class, 'index'], AccessLevel::Public);
    $router->get('/store', [StoreController::class, 'index'], AccessLevel::Public);
    $router->get('/games/{slug}', [GameController::class, 'show'], AccessLevel::Public);
    $router->get('/about', [PageController::class, 'about'], AccessLevel::Public);
    $router->get('/health', [PageController::class, 'health'], AccessLevel::Public);

    $router->get('/register', [AuthController::class, 'showRegister'], AccessLevel::Guest);
    $router->post('/register', [AuthController::class, 'register'], AccessLevel::Guest);
    $router->get('/login', [AuthController::class, 'showLogin'], AccessLevel::Guest);
    $router->post('/login', [AuthController::class, 'login'], AccessLevel::Guest);

    $router->post('/logout', [AuthController::class, 'logout'], AccessLevel::User);
    $router->get('/account', [AccountController::class, 'show'], AccessLevel::User);
    $router->post('/account/password', [AccountController::class, 'changePassword'], AccessLevel::User);
    $router->get('/wallet', [WalletController::class, 'index'], AccessLevel::User);
    $router->post('/wallet/deposit', [WalletController::class, 'deposit'], AccessLevel::User);
    $router->get('/cart', [CartController::class, 'index'], AccessLevel::User);
    $router->post('/cart/add', [CartController::class, 'add'], AccessLevel::User);
    $router->post('/cart/remove', [CartController::class, 'remove'], AccessLevel::User);
    $router->post('/cart/checkout', [CartController::class, 'checkout'], AccessLevel::User);
    $router->get('/library', [LibraryController::class, 'index'], AccessLevel::User);
    $router->post('/library/{slug}/download', [LibraryController::class, 'download'], AccessLevel::User);
    $router->post('/library/{slug}/refund', [LibraryController::class, 'refund'], AccessLevel::User);
    $router->get('/wishlist', [WishlistController::class, 'index'], AccessLevel::User);
    $router->post('/wishlist/add', [WishlistController::class, 'add'], AccessLevel::User);
    $router->post('/wishlist/remove', [WishlistController::class, 'remove'], AccessLevel::User);
    $router->get('/orders', [OrderController::class, 'index'], AccessLevel::User);
    $router->get('/orders/{id}', [OrderController::class, 'show'], AccessLevel::User);
    $router->post('/games/{slug}/reviews', [ReviewController::class, 'save'], AccessLevel::User);
    $router->post('/reviews/{id}/delete', [ReviewController::class, 'delete'], AccessLevel::User);

    $router->get('/admin', [DashboardController::class, 'index'], AccessLevel::Admin);
    $router->get('/admin/games', [GameAdminController::class, 'index'], AccessLevel::Admin);
    $router->get('/admin/games/create', [GameAdminController::class, 'create'], AccessLevel::Admin);
    $router->post('/admin/games', [GameAdminController::class, 'store'], AccessLevel::Admin);
    $router->get('/admin/games/{id}/edit', [GameAdminController::class, 'edit'], AccessLevel::Admin);
    $router->post('/admin/games/{id}', [GameAdminController::class, 'update'], AccessLevel::Admin);
    $router->post('/admin/games/{id}/delete', [GameAdminController::class, 'delete'], AccessLevel::Admin);
    $router->post('/admin/games/{id}/publish', [GameAdminController::class, 'publish'], AccessLevel::Admin);
    $router->post('/admin/screenshots/{id}/delete', [GameAdminController::class, 'deleteScreenshot'], AccessLevel::Admin);
    $router->get('/admin/genres', [GenreAdminController::class, 'index'], AccessLevel::Admin);
    $router->post('/admin/genres', [GenreAdminController::class, 'store'], AccessLevel::Admin);
    $router->post('/admin/genres/{id}', [GenreAdminController::class, 'update'], AccessLevel::Admin);
    $router->post('/admin/genres/{id}/delete', [GenreAdminController::class, 'delete'], AccessLevel::Admin);
    $router->get('/admin/users', [UserAdminController::class, 'index'], AccessLevel::Admin);
    $router->post('/admin/users/{id}/role', [UserAdminController::class, 'changeRole'], AccessLevel::Admin);
    $router->post('/admin/users/{id}/status', [UserAdminController::class, 'changeStatus'], AccessLevel::Admin);
    $router->get('/admin/orders', [OrderAdminController::class, 'index'], AccessLevel::Admin);
};
```

### 5.3 Forma exactă a `config/services.php`

```php
<?php

declare(strict_types=1);

use App\Contracts\CartRepositoryInterface;
use App\Contracts\GameRepositoryInterface;
use App\Contracts\GenreRepositoryInterface;
use App\Contracts\LibraryRepositoryInterface;
use App\Contracts\LoginAttemptRepositoryInterface;
use App\Contracts\OrderRepositoryInterface;
use App\Contracts\ReviewRepositoryInterface;
use App\Contracts\TransactionManagerInterface;
use App\Contracts\UserRepositoryInterface;
use App\Contracts\WalletTransactionRepositoryInterface;
use App\Contracts\WishlistRepositoryInterface;
use App\Core\Config;
use App\Core\Container;
use App\Core\View;
use App\Repositories\PdoCartRepository;
use App\Repositories\PdoGameRepository;
use App\Repositories\PdoGenreRepository;
use App\Repositories\PdoLibraryRepository;
use App\Repositories\PdoLoginAttemptRepository;
use App\Repositories\PdoOrderRepository;
use App\Repositories\PdoReviewRepository;
use App\Repositories\PdoTransactionManager;
use App\Repositories\PdoUserRepository;
use App\Repositories\PdoWalletTransactionRepository;
use App\Repositories\PdoWishlistRepository;
use App\Services\DownloadService;
use App\Services\FileUploader;

// Legăturile interfață → implementare și fabricile pentru clasele care primesc valori de configurare.
return static function (Container $container): void {
    $container->bind(UserRepositoryInterface::class, PdoUserRepository::class);
    $container->bind(GameRepositoryInterface::class, PdoGameRepository::class);
    $container->bind(GenreRepositoryInterface::class, PdoGenreRepository::class);
    $container->bind(CartRepositoryInterface::class, PdoCartRepository::class);
    $container->bind(WishlistRepositoryInterface::class, PdoWishlistRepository::class);
    $container->bind(LibraryRepositoryInterface::class, PdoLibraryRepository::class);
    $container->bind(OrderRepositoryInterface::class, PdoOrderRepository::class);
    $container->bind(ReviewRepositoryInterface::class, PdoReviewRepository::class);
    $container->bind(WalletTransactionRepositoryInterface::class, PdoWalletTransactionRepository::class);
    $container->bind(LoginAttemptRepositoryInterface::class, PdoLoginAttemptRepository::class);
    $container->bind(TransactionManagerInterface::class, PdoTransactionManager::class);

    $container->bind(View::class, static fn (Container $c): View => new View(
        $c->get(Config::class)->rootPath() . '/app/Views',
    ));
    $container->bind(FileUploader::class, static fn (Container $c): FileUploader => new FileUploader(
        $c->get(Config::class)->publicPath(),
    ));
    $container->bind(DownloadService::class, static fn (Container $c): DownloadService => new DownloadService(
        $c->get(LibraryRepositoryInterface::class),
        $c->get(Config::class)->appKey(),
    ));
};
```

Toate celelalte clase (controllere, servicii, `Database`, `Session`, `Csrf`, `Auth`, `Validator`, `HttpContext`, `ErrorHandler`, `PasswordHasher`, `RefundPolicy`) se construiesc prin autowiring. `Config`, `Router` și `Request` sunt înregistrate ca instanțe de `Application`.

---

## 6. Core (`App\Core`, pachetul F0A)

Toate clasele de aici sunt `final`, cu excepția enum-ului. Semnăturile sunt obligatorii; metodele `private` sunt sugestii.

### 6.1 `AccessLevel`

```php
enum AccessLevel: string
{
    case Public = 'public';
    case Guest = 'guest';
    case User = 'user';
    case Admin = 'admin';
}
```

### 6.2 `Config` (cititorul `.env`)

```php
public function __construct(string $rootPath, array $values)   // array<string, string>
public static function load(string $rootPath): self              // citește "$rootPath/.env" dacă există; altfel valori goale
public static function parse(string $contents): array            // array<string, string>; publică: o folosește și bin/install.php (verifică APP_KEY)
public function get(string $key, string $default = ''): string
public function bool(string $key, bool $default = false): bool
public function int(string $key, int $default): int
public function rootPath(): string                               // fără "/" final
public function publicPath(): string                             // rootPath . '/public'
public function storagePath(): string                            // rootPath . '/storage'
public function isDebug(): bool                                  // bool('APP_DEBUG', false)
public function basePathOverride(): ?string
public function appKey(): string
```

- `parse`: împarte pe rânduri; ignoră rândurile goale și cele care încep cu `#`; împarte la primul `=`; cheia (trim) trebuie să respecte `/^[A-Z][A-Z0-9_]*$/`, altfel rândul se ignoră; valoarea se face trim, iar ghilimelele simple sau duble care o înconjoară se elimină. Fără interpolare de variabile.
- `bool`: `true`, `1`, `yes`, `on` (fără diferență de majuscule) → `true`; `false`, `0`, `no`, `off`, `''` → `false`; cheie lipsă → `$default`.
- `get` citește **numai** valorile din `.env` (nu `getenv`), ca rezultatul să nu depindă de mașină. Implicitele pentru baza de date se dau la apel (secțiunea 6.6).
- `basePathOverride`: `APP_BASE_PATH` gol sau lipsă → `null` (detectare automată); `/` → `''` (rădăcină forțată); altfel se adaugă `/` la început dacă lipsește și se elimină `/` final (`stream/` → `/stream`).
- `appKey`: `APP_KEY` gol → `RuntimeException('APP_KEY lipsește din .env. Rulează: php bin/install.php')`.

### 6.3 `Container` (injectarea dependențelor, cel mult ~70 de linii)

```php
public function bind(string $abstract, string|Closure $concrete): void   // clasă concretă sau fabrică fn (Container $c): object
public function instance(string $abstract, object $object): void
/** @template T of object @param class-string<T> $id @return T */
public function get(string $id): object
```

Comportament:
1. `get($id)`: dacă există în `$instances` → o întoarce (o singură instanță pe cerere).
2. `$concrete = $bindings[$id] ?? $id`. Dacă este `Closure` → `$object = $concrete($this)`; dacă este alt nume de clasă → `$object = $this->get($concrete)`; dacă este chiar `$id` → `$object = $this->build($id)`.
3. Se memorează în `$instances[$id]` și se întoarce.
4. `build($class)` (autowiring prin reflecție): `ReflectionClass`; dacă nu este instanțiabilă (interfață sau abstractă fără legătură) → `LogicException("Nu pot crea {$class}: lipsește legătura în config/services.php.")`. Dacă clasa (sau interfața) nu există deloc → `LogicException("Nu pot crea {$class}: clasa nu există.")`. Fără constructor → `new $class()`. Pentru fiecare parametru al constructorului: tip `ReflectionNamedType` care nu este predefinit → `$this->get($tip)`; altfel, dacă are valoare implicită → valoarea implicită; altfel → `LogicException("Nu pot crea {$class}: parametrul \${$nume} nu are tip de clasă și nici valoare implicită.")`.

### 6.4 `Request`

```php
public function __construct(
    string $method, string $path, string $basePath,
    array $query, array $post, array $files, array $server,
)
public static function fromGlobals(?string $basePathOverride): self
public static function detectBasePath(string $scriptName, string $requestUri): string
public static function stripBasePath(string $requestUri, string $basePath): string
public function method(): string                 // majuscule; HEAD devine GET
public function isPost(): bool
public function path(): string                   // fără calea de bază; începe cu "/"; fără "/" final (în afară de "/")
public function basePath(): string               // "" sau "/stream"
public function pathWithQuery(): string          // path() + ("?" . QUERY_STRING dacă nu e gol)
public function query(string $key, string $default = ''): string     // trim; tablou → $default
public function queryAll(): array                // array<string, string>: doar valorile scalare, cu trim
public function input(string $key, string $default = ''): string     // POST cu trim; tablou → $default
public function rawInput(string $key): string    // POST fără trim (parole); tablou sau lipsă → ''
public function inputArray(string $key): array   // list<string>: valorile scalare din name="key[]", cu trim; altfel []
public function postAll(): array                 // POST brut (pentru valorile vechi)
public function file(string $key): ?UploadedFile // null dacă lipsește sau UPLOAD_ERR_NO_FILE
public function files(string $key): array        // list<UploadedFile> pentru name="key[]" multiple; sare peste UPLOAD_ERR_NO_FILE
public function ip(): string                     // REMOTE_ADDR sau '0.0.0.0'; nu citim X-Forwarded-For (poate fi falsificat)
public function isHttps(): bool                  // HTTPS nevid și diferit de 'off', sau SERVER_PORT 443
public function refererPath(): ?string           // calea internă (fără bază, cu query) din Referer, doar dacă gazda = HTTP_HOST
```

**Algoritmul `detectBasePath(scriptName, requestUri)`** (fără diferență între litere mari și mici):
1. `$dir = rtrim(str_replace('\\', '/', dirname($scriptName)), '/')`; dacă `$dir` este `''` sau `'.'` → `$dir = ''`.
2. `$uriPath = parse_url($requestUri, PHP_URL_PATH)`; dacă nu este șir → `'/'`.
3. Funcția ajutătoare `startsWithSegment($uriPath, $prefix)`: `$prefix !== ''` și (`strtolower($uriPath) === strtolower($prefix)` sau `str_starts_with(strtolower($uriPath), strtolower($prefix) . '/')`).
4. Dacă `startsWithSegment($uriPath, $dir)` → întoarce `substr($uriPath, 0, strlen($dir))` (păstrăm scrierea din URL, ca linkurile generate să arate la fel ca adresa tastată).
5. Dacă `$dir` se termină cu `/public` (proiect copiat întreg în htdocs, rescris de `.htaccess` din rădăcină): `$parent = substr($dir, 0, -strlen('/public'))`; dacă `startsWithSegment($uriPath, $parent)` → întoarce `substr($uriPath, 0, strlen($parent))`.
6. Altfel → `''`.

Exemple care devin teste: `('/stream/index.php', '/stream/store?q=a')` → `/stream`; `('/stream/index.php', '/Stream/')` → `/Stream`; `('/stream/public/index.php', '/stream/games/x')` → `/stream`; `('/index.php', '/store')` → `''` (serverul încorporat); `('/stream/index.php', '/streamer/x')` → `''`.

**`stripBasePath(requestUri, basePath)`**: `$path = rawurldecode(parse_url(...PATH) ?: '/')`; dacă `basePath !== ''` și `startsWithSegment($path, $basePath)` → taie prefixul; `''` → `'/'`; dacă începe cu `/index.php/` → taie `/index.php`; `/index.php` → `/`; adaugă `/` la început dacă lipsește; elimină `/` final dacă `$path !== '/'`.

**`fromGlobals($override)`**: `$basePath = $override ?? detectBasePath($_SERVER['SCRIPT_NAME'] ?? '', $_SERVER['REQUEST_URI'] ?? '/')`; `$path = stripBasePath(REQUEST_URI, $basePath)`; tablourile din `$_GET`, `$_POST`, `$_FILES`, `$_SERVER`.

**`refererPath()`**: din `HTTP_REFERER` se iau `host` (+ `:port`, dacă există) și `path` (+ `query`); dacă gazda nu este egală cu `HTTP_HOST` → `null`; altfel `stripBasePath(path, basePath)` + (`'?' . query` dacă există).

### 6.5 `UploadedFile`

```php
final readonly class UploadedFile
{
    public function __construct(
        public string $field,        // numele câmpului din formular, de ex. "cover" sau "screenshots"
        public string $clientName,   // numele trimis de browser: doar pentru mesaje, niciodată pentru salvare
        public string $tmpPath,
        public int $size,
        public int $error,           // constantele UPLOAD_ERR_*
    ) {
    }

    public function isOk(): bool     // $error === UPLOAD_ERR_OK
}
```

### 6.6 `Database`

```php
public const SQL_MODE = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION';
public function __construct(Config $config)
public function pdo(): PDO                       // conectare leneșă, la primul apel; aceeași instanță apoi
public function isAvailable(): bool              // pdo() + SELECT 1; orice eșec → false (folosit de /health)
```

- DSN: `sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', get('DB_HOST', '127.0.0.1'), int('DB_PORT', 3306), get('DB_NAME', 'stream'))`; utilizator `get('DB_USER', 'root')`, parolă `get('DB_PASS', '')`.
- Opțiuni: `PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION`, `PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC`, `PDO::ATTR_EMULATE_PREPARES => false` (parametrii ajung separat la server, iar `LIMIT ?` primește întregi reali), `PDO::ATTR_TIMEOUT => 3` (pagina 503 apare repede când MySQL este oprit).
- Imediat după conectare, în ordine: (1) `$pdo->exec("SET SESSION sql_mode = '" . self::SQL_MODE . "'")` (instrucțiune constantă, fără date). `SQL_MODE` este valoarea implicită din MySQL 8; MariaDB din XAMPP pornește cu `NO_ZERO_IN_DATE,NO_ZERO_DATE,NO_ENGINE_SUBSTITUTION` (verificat în `C:\xampp\mysql\bin\my.ini`), adică fără `STRICT_TRANS_TABLES` și fără `ONLY_FULL_GROUP_BY`, deci ar trunchia în tăcere un șir prea lung și ar accepta un `GROUP BY` incomplet. Cu modul impus, aceeași greșeală dă eroare pe ambele baze, iar aplicația se comportă identic. (2) `$pdo->prepare('SET time_zone = ?')->execute([(new DateTimeImmutable())->format('P')])` — `NOW()` din MySQL și ora din PHP (`Europe/Bucharest`) coincid.
- `PDOException` la conectare → `throw new DatabaseUnavailableException(previous: $exception)`. Erorile din interogări **nu** se transformă: ajung la `ErrorHandler` ca 500.

### 6.7 `Response`

```php
public const SEE_OTHER = 303;
public function __construct(string $body = '', int $status = 200, array $headers = [])
public static function html(string $body, int $status = 200): self              // Content-Type: text/html; charset=UTF-8
public static function redirect(string $url, int $status = self::SEE_OTHER): self // Location: $url (URL complet, deja construit cu url())
public static function json(array $data, int $status = 200): self                // application/json; charset=UTF-8
public static function download(string $filePath, string $downloadName, string $contentType = 'application/zip', bool $deleteAfterSend = true): self
public function status(): int
public function body(): string
public function headers(): array                 // array<string, string>
public function header(string $name): ?string
public function setHeader(string $name, string $value): void
public function send(): void
```

- `redirect` folosește 303 See Other: după un POST browserul face GET la adresa nouă (tiparul Post/Redirect/Get).
- `json` codifică cu `JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR`.
- `download` pune `Content-Type`, `Content-Length` (dimensiunea fișierului), `Content-Disposition: attachment; filename="<nume>"`, unde numele este curățat la `[A-Za-z0-9._-]`. `send()` trimite antetele, apoi `readfile`, apoi `unlink` dacă `$deleteAfterSend`.
- `send()`: `http_response_code($status)`, câte un `header("Nume: valoare")` pentru fiecare antet, apoi corpul sau fișierul.

### 6.8 `Route`, `RouteMatch`, `Router`

```php
final readonly class Route
{
    public function __construct(
        public string $method,        // 'GET' | 'POST'
        public string $pattern,       // de ex. '/games/{slug}'
        public string $controller,    // class-string
        public string $action,
        public AccessLevel $access,
    ) {
    }

    /** @return array<string, int|string>|null parametrii numiți, sau null dacă nu se potrivește */
    public function match(string $method, string $path): ?array
}

final readonly class RouteMatch
{
    /** @param array<string, int|string> $params */
    public function __construct(public Route $route, public array $params)
    {
    }
}

final class Router
{
    /** @param array{0: class-string, 1: string} $handler */
    public function get(string $path, array $handler, AccessLevel $access): void
    public function post(string $path, array $handler, AccessLevel $access): void
    public function match(string $method, string $path): RouteMatch   // NotFoundException dacă nicio rută nu se potrivește
}
```

- Expresia regulată a rutei: segmentele fixe trec prin `preg_quote`; `{id}` devine `(?P<id>[1-9][0-9]*)`; orice alt `{nume}` devine `(?P<nume>[a-z0-9-]+)`; totul între `#^` și `$#`.
- `match` compară întâi metoda (`HEAD` ≡ `GET`), apoi calea; întoarce doar cheile numite; valoarea lui `id` este convertită cu `(int)`.
- `Router::match` parcurge rutele în ordinea înregistrării; prima potrivire câștigă.
- Acțiunea este apelată cu argumente numite: `$controller->{$route->action}(...$params)`, deci numele parametrilor din semnătura acțiunii sunt exact `$id` sau `$slug`.

### 6.9 `Session`

```php
public const NAME = 'STREAMSESSID';
public const FLASH_SUCCESS = 'success';
public const FLASH_ERROR = 'error';
public const FLASH_INFO = 'info';

public function start(string $cookiePath, bool $secure): void
public function get(string $key, mixed $default = null): mixed
public function set(string $key, mixed $value): void
public function has(string $key): bool
public function remove(string $key): void
public function clear(): void                    // golește toate datele sesiunii
public function regenerate(): void               // session_regenerate_id(true) dacă sesiunea este activă
public function flash(string $type, string $message): void
/** @return list<array{type: string, message: string}> */
public function pullFlashes(): array             // întoarce și șterge mesajele
/** @param array<string, string> $errors */
public function flashErrors(array $errors): void // pentru cererea următoare
/** @param array<string, mixed> $old */
public function flashOld(array $old): void       // pentru cererea următoare
/** @return array<string, string> */
public function errors(): array                  // erorile lăsate de cererea anterioară
/** @return array<string, mixed> */
public function old(): array                     // valorile vechi lăsate de cererea anterioară
```

- Datele stau într-un tablou intern `$data`. `start()` îl leagă prin referință de `$_SESSION` (`$this->data = &$_SESSION;`); în teste sesiunea nu se pornește și lucrează doar în memorie.
- `start()`: dacă sesiunea este deja activă, iese. `ini_set('session.use_strict_mode', '1')` (respinge identificatori inventați de client), `ini_set('session.use_only_cookies', '1')`, `session_name(self::NAME)`, `session_set_cookie_params(['lifetime' => 0, 'path' => $cookiePath, 'httponly' => true, 'samesite' => 'Lax', 'secure' => $secure])` (L10), `session_start()`. Apoi mută `_errors` și `_old` din sesiune în proprietățile `$errors` și `$old` și le șterge din sesiune (trăiesc exact o cerere).
- Cheile interne: `_flashes`, `_errors`, `_old`.

### 6.10 `Csrf`

```php
public const FIELD = '_token';
public function __construct(Session $session)
public function token(): string                  // îl creează la prima cerere: bin2hex(random_bytes(32)), cheia de sesiune '_csrf_token'
public function isValid(string $token): bool     // false dacă tokenul din sesiune lipsește sau $token === ''; altfel hash_equals($stocat, $token)
public function validate(string $token): void    // CsrfTokenException dacă !isValid
public function regenerate(): void               // token nou (la login, inclusiv cel de după schimbarea parolei, și la logout)
```

`hash_equals` compară în timp constant, ca durata comparației să nu dezvăluie cât din token este corect.

### 6.11 `Auth`

```php
public function __construct(Session $session, Csrf $csrf, UserRepositoryInterface $users)
public function user(): ?User
public function check(): bool
public function login(User $user): void
public function logout(): void
```

- Cheia de sesiune: `user_id` (int).
- `user()` se încarcă o singură dată pe cerere: dacă în sesiune există un id, `findById`; dacă utilizatorul nu mai există sau `!isActive` → `session->remove('user_id')`, `session->regenerate()` și `null` (un cont dezactivat de administrator iese la următoarea cerere). Aici **nu** se regenerează tokenul CSRF (tokenul se schimbă doar la login și logout explicite): un POST trimis de un cont dezactivat între timp trece de verificarea CSRF și ajunge la verificarea accesului, care îl redirecționează la autentificare, în loc de 403 „Formular expirat” (regula 21 se comportă la fel la GET și la POST).
- `login()`: `session->regenerate()` (împotriva fixării sesiunii), `set('user_id', $user->id)`, `csrf->regenerate()`.
- `logout()`: `session->clear()`, `session->regenerate()`, `csrf->regenerate()`.

### 6.12 `View` și `ViewState`

```php
final class View
{
    public function __construct(string $viewsPath)
    public function share(string $key, mixed $value): void
    public function render(string $template, array $data = [], ?string $layout = null): string
    public function partial(string $template, array $data = []): string
}

final class ViewState
{
    public static function init(string $basePath, string $currentPath, Session $session, Csrf $csrf): void
    public static function basePath(): string
    public static function currentPath(): string
    public static function session(): Session    // LogicException dacă init() nu a fost apelat
    public static function csrf(): Csrf
}
```

- Numele de șablon respectă `/^[a-z0-9_\/-]+$/` și corespunde fișierului `app/Views/<nume>.php`; altfel `LogicException`.
- Date partajate implicite (există chiar dacă `Application` nu a apucat să le seteze, de exemplu la o eroare 503): `currentUser => null`, `cartCount => 0`, `currentPath => '/'`.
- `render`: `$vars = array_merge($shared, ['title' => 'Stream'], $data)`; corpul = randarea șablonului cu `$vars`; dacă `$layout !== null`, se randează layout-ul cu `$vars + ['content' => $corp]`.
- Randarea unui fișier: `ob_start()`, `extract($vars, EXTR_SKIP)`, `require`, `ob_get_clean()`; la excepție `ob_end_clean()` și se aruncă mai departe. Variabilele interne ale metodei au prefixul `__` ca să nu se ciocnească cu datele.
- În șabloane `$this` este obiectul `View`, deci se scrie `<?= $this->partial('partials/price', ['game' => $game]) ?>`. `partial` primește și datele partajate.
- `ViewState` ține obiectele de care au nevoie funcțiile globale din `helpers.php`; îl inițializează `Application` la începutul fiecărei cereri (și testele, cu o `Session` din memorie).

### 6.13 `HttpContext` și `RedirectGuard`

```php
final readonly class HttpContext
{
    public function __construct(
        public Request $request,
        public Session $session,
        public Auth $auth,
        public View $view,
        public Validator $validator,
    ) {
    }
}

final class RedirectGuard
{
    public static function safePath(?string $candidate, string $fallback = '/'): string
}
```

`safePath` întoarce `$candidate` numai dacă: nu este `null`/gol; începe cu `/`; nu începe cu `//` sau `/\`; nu conține `\`, `\r`, `\n`; respectă `#^/[A-Za-z0-9/_.~%?=&-]*$#`. Altfel întoarce `$fallback`. Astfel `?next=https://site-rau.example` sau `//site-rau.example` nu pot trimite utilizatorul în afara aplicației.

### 6.14 `ErrorHandler` (tratarea centrală a erorilor)

```php
public function __construct(Config $config, View $view, Session $session)
public function handle(Throwable $exception, Request $request): Response
```

| Excepție | Răspuns |
|---|---|
| `ValidationException` | `session->flashErrors($e->errors())`; `session->flashOld(valori vechi)`; `session->flash('error', 'Verifică datele marcate în formular.')`; `Response::redirect(url(RedirectGuard::safePath($request->refererPath(), '/')))` (303). Valorile vechi = `postAll()` fără cheile care conțin `password` și fără `_token`; se păstrează doar șirurile și listele de șiruri. |
| `UnauthorizedException` | `flash('info', $e->getMessage())`; redirect 303 la `url('/login')`. |
| `NotFoundException` | vederea `errors/404`, status 404, titlu „Pagina nu a fost găsită”, mesajul excepției. |
| `ForbiddenException` | vederea `errors/403`, status 403, titlu „Acces interzis”, mesajul excepției. |
| `CsrfTokenException` | vederea `errors/403`, status 403, titlu „Formular expirat”, mesajul excepției. |
| `DatabaseUnavailableException` | se scrie în jurnal; vederea `errors/503`, status 503, titlu „Serviciu indisponibil”, mesajul excepției („Baza de date nu este disponibilă momentan.”); instrucțiunea despre XAMPP este textul fix al vederii 503 (11.4). |
| alt `AppException` (o excepție de domeniu scăpată necapturată — greșeală de programare) | se scrie în jurnal; vederea `errors/500`, status `$e->statusCode()`, titlu „Operația nu a putut fi efectuată”, mesajul excepției (este textul nostru, sigur de afișat). |
| orice alt `Throwable` | se scrie în jurnal; vederea `errors/500`, status 500, titlu „Eroare internă”, mesaj „A apărut o eroare neprevăzută. Încearcă din nou.”; `debug` = `"Clasă: mesaj în fișier:linie\n" . trace` **numai** dacă `APP_DEBUG=true`, altfel `null` (L11, L13: fără detalii tehnice către utilizator). |

- Vederile de eroare se randează cu layout-ul `layouts/main` și primesc `title`, `status` (`int`, codul HTTP trimis), `message`, `debug` (`?string`).
- Dacă randarea paginii de eroare aruncă ea însăși, se întoarce `Response::html('<!DOCTYPE html><title>Eroare</title><h1>Eroare</h1><p>' . e($mesaj) . '</p>', $status)`.
- Jurnalul: `storage/logs/app.log`, un rând `[AAAA-LL-ZZ HH:MM:SS] Clasă: mesaj în fișier:linie`, urmat de `getTraceAsString()` și un rând gol; scris cu `file_put_contents(..., FILE_APPEND | LOCK_EX)`; folderul se creează dacă lipsește. Urma de apel nu conține valorile argumentelor (`zend.exception_ignore_args`, 6.15, pasul 3), deci o parolă trimisă unei metode nu ajunge în jurnal și nici pe pagina de depanare.

### 6.15 `Application`

```php
public const TIMEZONE = 'Europe/Bucharest';
private const SECURITY_HEADERS = [
    'Content-Security-Policy' => "default-src 'self'; img-src 'self' blob:; object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'none'",
    'X-Content-Type-Options' => 'nosniff',
    'Referrer-Policy' => 'same-origin',
    'X-Frame-Options' => 'DENY',
];

public function __construct(Container $container)
public static function boot(string $rootPath): self
public function run(): void
public function handle(Request $request): Response
```

**`boot($rootPath)`**:
1. `date_default_timezone_set(self::TIMEZONE)`; `mb_internal_encoding('UTF-8')`.
2. `$config = Config::load($rootPath)`; `error_reporting(E_ALL)`; `ini_set('display_errors', $config->isDebug() ? '1' : '0')`.
3. `ini_set('zend.exception_ignore_args', '1')`: urmele de apel ale excepțiilor nu mai rețin valorile argumentelor (`php.ini` din XAMPP are `Off`; fără această linie, o excepție aruncată sub `AuthService::attempt` ar scrie parola în jurnal). Apoi, după mod:
   - `APP_DEBUG=true` (dezvoltare): `set_error_handler` transformă avertismentele și notificările în `ErrorException` (respectând `error_reporting()`), ca orice greșeală să oprească pagina și să fie corectată imediat;
   - `APP_DEBUG=false` (utilizare obișnuită): `ini_set('log_errors', '1')` și `ini_set('error_log', $config->storagePath() . '/logs/app.log')`: PHP scrie avertismentul în același jurnal, iar pagina continuă (o variabilă de vedere uitată nu transformă o pagină funcțională într-o eroare 500).
4. `$container = new Container()`; `$container->instance(Config::class, $config)`; `(require "$rootPath/config/services.php")($container)`.
5. `$router = new Router()`; `(require "$rootPath/config/routes.php")($router)`; `$container->instance(Router::class, $router)`.
6. `return new self($container)`.

**`run()`**: `$request = Request::fromGlobals($config->basePathOverride())`; `$this->handle($request)->send()`.

**`handle($request)`** — traseul cererii, în această ordine:
1. `$container->instance(Request::class, $request)`; se iau `Session`, `Csrf` din container; `ViewState::init($request->basePath(), $request->path(), $session, $csrf)`.
2. `try {`
3. `$session->start($request->basePath() === '' ? '/' : $request->basePath(), $request->isHttps())`.
4. Date partajate pentru vederi: `currentUser` = `Auth::user()`; `cartCount` = `CartRepositoryInterface::count($user->id)` sau 0; `currentPath` = `$request->path()`.
5. `$match = $router->match($request->method(), $request->path())` (altfel `NotFoundException`).
6. Dacă `$request->isPost()` → `$csrf->validate($request->input(Csrf::FIELD))` (altfel `CsrfTokenException`).
7. Verificarea accesului (`authorize`), după `$match->route->access`:
   - `Public` → continuă;
   - `Guest` → dacă `auth->check()` → `Response::redirect(url('/'))`;
   - `User` / `Admin` → dacă nu este autentificat: `flash('info', 'Autentifică-te pentru a continua.')` și redirect la `url('/login', ['next' => $request->pathWithQuery()])` pentru GET, respectiv `url('/login')` pentru POST. Aceasta este situația „401” (identitate necunoscută), tratată prin redirect pentru că aplicația este HTML (L10);
   - `Admin` → dacă `!$user->isAdmin()` → `ForbiddenException` (403: identitatea este cunoscută, dar rolul nu permite, L10).
8. `$controller = $container->get($match->route->controller)`; `$response = $controller->{$match->route->action}(...$match->params)`.
9. `} catch (Throwable $e) { $response = $container->get(ErrorHandler::class)->handle($e, $request); }`
10. Se adaugă `SECURITY_HEADERS` pe răspuns (L11) și se întoarce.

### 6.16 Clasa de bază `App\Controllers\Controller` (abstract)

```php
abstract class Controller
{
    public function __construct(protected readonly HttpContext $http)
    {
    }

    protected function request(): Request
    protected function session(): Session
    protected function auth(): Auth
    protected function currentUser(): ?User
    protected function requireUser(): User           // UnauthorizedException dacă nu există utilizator
    protected function layout(): string              // 'layouts/main'
    protected function view(string $template, array $data = [], int $status = 200): Response
    protected function redirect(string $path, array $query = []): Response      // Response::redirect(url($path, $query))
    protected function redirectBack(string $fallbackPath): Response             // înapoi la refererPath() dacă este sigur, altfel $fallbackPath
    protected function flashSuccess(string $message): void
    protected function flashError(string $message): void
    protected function flashInfo(string $message): void
    /**
     * @param array<string, list<RuleInterface>> $rules
     * @param array<string, string> $labels
     * @return array<string, string>
     * @throws ValidationException
     */
    protected function validate(array $rules, array $labels): array            // Validator::validate($this->request()->postAll(), $rules, $labels)
}
```

- `view()` = `Response::html($this->http->view->render($template, $data, $this->layout()), $status)`.
- `redirectBack()` = `$this->redirect(RedirectGuard::safePath($this->request()->refererPath(), $fallbackPath))`.
- Fiecare controller concret are constructorul `public function __construct(HttpContext $http, <dependențele lui>) { parent::__construct($http); }`.

### 6.17 `App\Controllers\Admin\AdminController` (abstract, extinde `Controller`)

```php
abstract class AdminController extends Controller
{
    public function __construct(HttpContext $http)   // aruncă ForbiddenException dacă utilizatorul curent nu este admin
    protected function layout(): string              // 'layouts/admin'
    protected function admin(): User                 // utilizatorul curent, garantat administrator
}
```

Verificarea din constructor dublează nivelul de acces al rutei: chiar dacă o rută admin ar fi declarată greșit, controllerul se apără singur (apărare în adâncime, L11).

### 6.18 Validarea (`App\Validation`, pachetul F0A)

```php
namespace App\Contracts;

interface RuleInterface
{
    public function passes(mixed $value): bool;
    public function message(string $label): string;
}
```

```php
namespace App\Validation;

final class Validator
{
    /**
     * @param array<string, mixed> $data      de obicei Request::postAll()
     * @param array<string, list<RuleInterface>> $rules
     * @param array<string, string> $labels   eticheta din formular, folosită în mesaje
     * @return array<string, string>          doar câmpurile din $rules, ca șiruri; cu trim (în afară de parole); câmp lipsă sau tablou → ''
     * @throws ValidationException            cu prima eroare a fiecărui câmp
     */
    public function validate(array $data, array $rules, array $labels = []): array
}
```

Algoritm: pentru fiecare câmp din `$rules`:
1. valoarea = `$data[$câmp] ?? ''`; o valoare care nu este șir (de exemplu un tablou trimis intenționat ca `amount[]=20` sau `body[]=x`) se tratează ca `''`. Validatorul lucrează numai cu text, deci nicio regulă nu primește un tablou (care ar produce „Array to string conversion” și o eroare 500); listele de bife (`genre_ids[]`) nu trec prin Validator, ci se citesc separat cu `Request::inputArray()`, iar fișierele cu `Request::file()` / `files()`.
2. Șirurile se taie cu `trim`, cu excepția câmpurilor al căror nume conține `password`.
3. Validatorul tratează un singur caz special: dacă valoarea este `''` și lista de reguli nu conține o instanță `Required` (`instanceof`), câmpul este opțional și se sare.
4. În rest aplică regulile în ordine, polimorfic, prin `RuleInterface::passes()`, fără să știe ce regulă este; prima care nu trece produce `$errors[$câmp] = $rule->message($labels[$câmp] ?? $câmp)`.

Dacă `$errors` nu este gol → `throw new ValidationException($errors)`.

Regulile (`App\Validation\Rules`), toate `final` în afară de `LengthRule`:

| Clasă | Constructor | `passes($value)` | `message($label)` |
|---|---|---|---|
| `Required` | — | `is_string($value) && trim($value) !== ''` | `Câmpul „{label}” este obligatoriu.` |
| `Email` | — | `filter_var($value, FILTER_VALIDATE_EMAIL) !== false` | `„{label}” trebuie să fie o adresă de e-mail validă.` |
| `LengthRule` (`abstract class LengthRule implements RuleInterface`) | `__construct(protected readonly int $length)` | — ; oferă `protected function lengthOf(mixed $value): int` = `mb_strlen((string) $value)` | — |
| `MinLength` extends `LengthRule` | `(int $length)` | `lengthOf >= length` | `„{label}” trebuie să aibă cel puțin {length} caractere.` |
| `MaxLength` extends `LengthRule` | `(int $length)` | `lengthOf <= length` | `„{label}” poate avea cel mult {length} caractere.` |
| `IntegerRange` | `(int $min, int $max)` | `filter_var` cu `FILTER_VALIDATE_INT` reușește și valoarea este în `[min, max]` | `„{label}” trebuie să fie un număr întreg între {min} și {max}.` (dacă `$max === PHP_INT_MAX`: `„{label}” nu este valid.`) |
| `InList` | `(array $allowed)` — `list<string>` | `in_array((string) $value, $allowed, true)` | `Valoarea aleasă pentru „{label}” nu este permisă.` |
| `Matches` | `(string $pattern, string $messageTemplate)` — șablonul conține `%s` pentru etichetă | `preg_match($pattern, (string) $value) === 1` | `sprintf($messageTemplate, $label)` |
| `SameAs` | `(string $expected, string $otherLabel)` | `(string) $value === $expected` | `„{label}” nu coincide cu „{otherLabel}”.` |
| `StrongPassword` | — | cel puțin `MIN_LENGTH` caractere (`mb_strlen`), cel mult `MAX_BYTES` octeți (`strlen`), cel puțin o literă (`/\p{L}/u`) și o cifră (`/\d/`) | `„{label}” trebuie să aibă cel puțin 8 caractere (cel mult 72 de octeți), dintre care cel puțin o literă și o cifră.` |
| `DateFormat` | `(string $format = 'Y-m-d')` | `DateTimeImmutable::createFromFormat('!' . $format, $value)` reușește și `->format($format) === $value` | `„{label}” trebuie să fie o dată validă, în formatul AAAA-LL-ZZ.` |
| `PriceFormat` | — | `/^\d{1,3}([.,]\d{1,2})?$/` (0 – 999,99 lei) | `„{label}” trebuie să fie un preț între 0 și 999,99 lei, de exemplu 129,99.` |

`StrongPassword` are constantele `MIN_LENGTH = 8` și `MAX_BYTES = 72`. Limita bcrypt este de 72 de **octeți**, nu de caractere: `password_hash` ignoră în tăcere ce depășește, deci două parole care diferă abia după octetul 72 s-ar verifica amândouă. O literă cu diacritic ocupă 2 octeți în UTF-8, de aceea limita superioară se verifică cu `strlen`, nu cu `MaxLength` (care numără caractere).

---

## 7. Contracts (`App\Contracts`) și implementarea lor PDO

`RuleInterface` este descrisă în 6.18 (F0A). Toate celelalte interfețe sunt ale lui F0B. Fiecare depozit PDO: `final class Pdo<Nume>Repository extends PdoRepository implements <Nume>RepositoryInterface`. Reguli pentru toate:
- **datele unui utilizator se citesc și se modifică numai cu `user_id = ?` în `WHERE`** (excepțiile, cu proprietarul verificat înainte în același flux, sunt enumerate în 3.1, regula 11);
- **fiecare metodă care întoarce un model selectează toate cheile cerute de `fromRow` (8.1), inclusiv aliasurile obligatorii** (`username` și `game_slug` la `Review`, `game_title` și `game_slug` la `OrderItem`, `paid_cents` la `LibraryItem`, `sales_count` și `revenue_cents` la `GameSales`); aliasurile marcate în 8.1 cu „dacă lipsește” (`item_count`, `username` la `Order`, `game_count`) se selectează doar unde sunt documentate. Când mai multe metode întorc același model, lista de coloane este o singură constantă a depozitului (`GAME_COLUMNS`, `REVIEW_SELECT`).

### 7.1 `TransactionManagerInterface`

```php
interface TransactionManagerInterface
{
    /**
     * Rulează $callback într-o tranzacție: commit dacă se termină normal,
     * rollback și aruncarea mai departe a excepției dacă nu.
     *
     * @template T
     * @param callable(): T $callback
     * @return T
     */
    public function run(callable $callback): mixed;
}
```

`PdoTransactionManager` (nu extinde `PdoRepository`): `__construct(Database $database)`; `beginTransaction()`, `$result = $callback()`, `commit()`, `return $result`; în `catch (Throwable $e)`: `rollBack()` dacă `inTransaction()`, apoi `throw $e`. În teste se folosește un stub care doar apelează callback-ul: `$tx->method('run')->willReturnCallback(fn (callable $cb) => $cb());`.

### 7.2 `UserRepositoryInterface`

```php
public function findById(int $id): ?User;
public function findByEmail(string $email): ?User;
public function emailExists(string $email): bool;
public function usernameExists(string $username): bool;
public function create(string $username, string $email, string $passwordHash): int;   // rol user, sold 0, activ; întoarce id-ul
public function updatePasswordHash(int $userId, string $passwordHash): void;
/** @return list<User> */
public function findAll(): array;                                                     // ORDER BY created_at DESC, id DESC
public function updateRole(int $userId, UserRole $role): void;
public function setActive(int $userId, bool $isActive): void;
public function countActiveAdmins(): int;                                             // role = 'admin' AND is_active = 1
public function count(): int;
public function addToBalance(int $userId, int $amountCents): void;
public function addToBalanceWithinLimit(int $userId, int $amountCents, int $maxBalanceCents): bool;
public function deductFromBalance(int $userId, int $amountCents): bool;
public function lockForUpdate(int $userId): void;                                     // SELECT id FROM users WHERE id = ? FOR UPDATE
```

- `findByEmail` / `emailExists` primesc e-mailul deja normalizat (litere mici, fără spații) de serviciu.
- `lockForUpdate` se apelează numai în interiorul unei tranzacții, ca prim pas: blochează rândul utilizatorului până la `commit`/`rollBack`. Astfel finalizările de comandă și rambursările aceluiași utilizator se execută pe rând, chiar dacă vin din două browsere: a doua așteaptă, iar citirile ei (făcute după blocare) văd starea lăsată de prima.
- `addToBalanceWithinLimit`: `UPDATE users SET wallet_balance_cents = wallet_balance_cents + ? WHERE id = ? AND wallet_balance_cents + ? <= ?`; întoarce `rowCount() === 1`. O singură instrucțiune: verificarea și modificarea sunt atomice.
- `deductFromBalance`: `UPDATE users SET wallet_balance_cents = wallet_balance_cents - ? WHERE id = ? AND wallet_balance_cents >= ?`; întoarce `rowCount() === 1`. Două cumpărări simultane nu pot cheltui aceiași bani.

### 7.3 `GameRepositoryInterface`

```php
public function findById(int $id): ?Game;                       // orice stare de publicare
public function findBySlug(string $slug): ?Game;                // orice stare de publicare
public function findPublishedById(int $id): ?Game;              // is_published = 1
/** @return list<Game> */
public function search(GameFilter $filter, int $limit, int $offset): array;   // doar publicate
public function countSearch(GameFilter $filter): int;                         // aceleași condiții ca search
/** @return list<Game> */
public function findFeatured(int $limit): array;                // publicate și is_featured = 1, ORDER BY release_date DESC, id DESC
/** @return list<Game> */
public function findOnSale(int $limit): array;                  // publicate, discount_percent > 0 AND price_cents > 0, ORDER BY discount_percent DESC, title
/** @return list<Game> */
public function findNewest(int $limit): array;                  // publicate, ORDER BY release_date DESC, id DESC
/** @return list<Game> */
public function findForAdmin(string $search): array;            // toate stările; '' → fără condiție; altfel WHERE g.title LIKE ? ESCAPE '!' cu likePattern($search); ORDER BY g.title
public function slugExists(string $slug): bool;
public function create(GameData $data, string $slug, string $coverImage, ?string $bannerImage, ?string $soundtrackFile): int;
public function update(int $id, GameData $data): void;          // toate câmpurile din GameData, fără slug și fișiere
public function updateMedia(int $id, string $coverImage, ?string $bannerImage, ?string $soundtrackFile): void;
public function setPublished(int $id, bool $isPublished): void;
public function delete(int $id): void;
public function hasPurchases(int $id): bool;                    // EXISTS în order_items
public function count(): int;
/** @param list<int> $genreIds */
public function setGenres(int $gameId, array $genreIds): void;  // DELETE vechile legături, INSERT cele noi
/** @return list<Screenshot> */
public function findScreenshots(int $gameId): array;            // ORDER BY sort_order, id
public function findScreenshot(int $screenshotId): ?Screenshot;
public function addScreenshot(int $gameId, string $imagePath): int;   // sort_order = următorul număr; SQL-ul exact mai jos; întoarce lastInsertId
public function deleteScreenshot(int $screenshotId): void;
/** @return list<GameSales> */
public function findTopSelling(int $limit): array;              // după numărul de linii nerambursate
```

**`search` / `countSearch`** construiesc aceeași clauză `WHERE` dintr-o metodă privată comună (fără cod duplicat), întorcând perechea SQL + parametri:
- mereu `g.is_published = 1`;
- `$filter->search !== ''` → `AND g.title LIKE ? ESCAPE '!'` cu `likePattern($filter->search)`;
- `$filter->genreSlug !== null` → `AND EXISTS (SELECT 1 FROM game_genres gg JOIN genres ge ON ge.id = gg.genre_id WHERE gg.game_id = g.id AND ge.slug = ?)`;
- `$filter->onSaleOnly` → `AND g.discount_percent > 0 AND g.price_cents > 0`.

`ORDER BY` vine **numai** dintr-un `match` exhaustiv pe enum (lista albă, L11):

```php
private function orderByClause(GameSort $sort): string
{
    return match ($sort) {
        GameSort::Newest => 'g.release_date DESC, g.id DESC',
        GameSort::PriceAsc => '(g.price_cents * (100 - g.discount_percent)) ASC, g.title ASC',
        GameSort::PriceDesc => '(g.price_cents * (100 - g.discount_percent)) DESC, g.title ASC',
        GameSort::Title => 'g.title ASC',
        GameSort::Discount => 'g.discount_percent DESC, g.title ASC',
    };
}
```

`LIMIT ? OFFSET ?` cu parametri legați ca întregi.

**`addScreenshot`** se scrie exact: `INSERT INTO game_screenshots (game_id, image_path, sort_order) SELECT ?, ?, COALESCE(MAX(sort_order), 0) + 1 FROM game_screenshots WHERE game_id = ?`, cu parametrii `[$gameId, $imagePath, $gameId]`. Forma `INSERT ... VALUES (..., (SELECT MAX(...) FROM game_screenshots ...))` este interzisă: MySQL 8 o refuză (eroarea 1093, subinterogare pe tabela în care se inserează), pe când `INSERT ... SELECT` din aceeași tabelă merge pe MySQL 8 și pe MariaDB 10.4. Fără capturi, `MAX` dă `NULL`, deci prima captură primește 1.

**`findTopSelling`**: `SELECT g.id, g.title, g.slug, COUNT(oi.id) AS sales_count, COALESCE(SUM(oi.price_cents), 0) AS revenue_cents FROM games g JOIN order_items oi ON oi.game_id = g.id AND oi.refunded_at IS NULL GROUP BY g.id, g.title, g.slug ORDER BY sales_count DESC, revenue_cents DESC, g.title LIMIT ?` (toate coloanele neagregate în `GROUP BY`, cerință MySQL 8 `ONLY_FULL_GROUP_BY`).

### 7.4 `GenreRepositoryInterface`

```php
/** @return list<Genre> */
public function findAll(): array;                               // ORDER BY name; gameCount = 0
/** @return list<Genre> */
public function findAllWithGameCounts(): array;                 // LEFT JOIN + COUNT(gg.game_id) AS game_count; GROUP BY id, name, slug
public function findById(int $id): ?Genre;
/** @return list<Genre> */
public function findByGame(int $gameId): array;                 // ORDER BY name
public function nameExists(string $name, ?int $exceptId = null): bool;
public function slugExists(string $slug, ?int $exceptId = null): bool;
public function create(string $name, string $slug): int;
public function rename(int $id, string $name, string $slug): void;
public function delete(int $id): void;
public function hasGames(int $id): bool;
```

`$exceptId` permite redenumirea unui gen fără să se „ciocnească” cu el însuși (`AND id <> ?`).

### 7.5 `CartRepositoryInterface`

```php
/** @return list<Game> */
public function gamesInCart(int $userId): array;     // doar jocurile publicate, ORDER BY ci.added_at, g.id
public function add(int $userId, int $gameId): void; // ON DUPLICATE KEY UPDATE user_id = user_id
public function remove(int $userId, int $gameId): void;
public function contains(int $userId, int $gameId): bool;
public function clear(int $userId): void;
public function count(int $userId): int;             // doar jocurile publicate (aceeași mulțime ca gamesInCart)
```

Un joc retras din magazin rămâne în tabelă, dar nu mai apare în coș și nu intră în total; `clear` la finalizarea comenzii îl șterge.

### 7.6 `WishlistRepositoryInterface`

```php
/** @return list<Game> */
public function gamesInWishlist(int $userId): array; // doar publicate, ORDER BY wi.added_at DESC
public function add(int $userId, int $gameId): void; // ON DUPLICATE KEY UPDATE user_id = user_id
public function remove(int $userId, int $gameId): void;
public function contains(int $userId, int $gameId): bool;
/** @param list<int> $gameIds */
public function removeGames(int $userId, array $gameIds): void;   // listă goală → nu face nimic; altfel IN (?, ?, ...) cu un placeholder pe id
```

### 7.7 `LibraryRepositoryInterface`

```php
/** @return list<LibraryItem> */
public function itemsFor(int $userId): array;        // toate jocurile deținute, inclusiv retrase; ORDER BY li.acquired_at DESC
public function find(int $userId, int $gameId): ?LibraryItem;
public function owns(int $userId, int $gameId): bool;
public function add(int $userId, int $gameId, int $orderItemId): void;
public function removeIfNotDownloaded(int $userId, int $gameId): bool;   // DELETE ... WHERE user_id = ? AND game_id = ? AND first_downloaded_at IS NULL; întoarce rowCount() === 1
public function markDownloaded(int $userId, int $gameId): void;   // SET first_downloaded_at = COALESCE(first_downloaded_at, NOW())
public function countFor(int $userId): int;
```

Interogarea pentru `LibraryItem` selectează `GAME_COLUMNS`, plus `li.order_item_id, li.acquired_at, li.first_downloaded_at, oi.price_cents AS paid_cents` din `library_items li JOIN games g ON g.id = li.game_id JOIN order_items oi ON oi.id = li.order_item_id`.

### 7.8 `OrderRepositoryInterface`

```php
public function create(int $userId, int $totalCents): int;
public function addItem(int $orderId, int $gameId, int $priceCents): int;
/** @return list<Order> */
public function findForUser(int $userId): array;     // cu item_count; ORDER BY o.created_at DESC, o.id DESC
public function findByIdForUser(int $orderId, int $userId): ?Order;   // WHERE o.id = ? AND o.user_id = ? (fără IDOR)
/** @return list<OrderItem> */
public function itemsFor(int $orderId): array;       // cu game_title, game_slug; ORDER BY oi.id
public function markItemRefunded(int $orderItemId): bool;   // UPDATE order_items SET refunded_at = NOW() WHERE id = ? AND refunded_at IS NULL; întoarce rowCount() === 1
/** @return list<Order> */
public function findAll(): array;                    // toate, cu username și item_count; ORDER BY o.created_at DESC, o.id DESC
/** @return list<Order> */
public function findRecent(int $limit): array;       // ca findAll, cu LIMIT
public function count(): int;
public function countFor(int $userId): int;
public function revenueCents(): int;                 // COALESCE(SUM(price_cents), 0) FROM order_items WHERE refunded_at IS NULL
```

`item_count` = `(SELECT COUNT(*) FROM order_items oi WHERE oi.order_id = o.id)`; `username` vine din `JOIN users u ON u.id = o.user_id` numai în `findAll` / `findRecent`.

### 7.9 `ReviewRepositoryInterface`

```php
/** @return list<Review> */
public function findForGame(int $gameId): array;     // REVIEW_SELECT + WHERE r.game_id = ? ORDER BY r.updated_at DESC, r.id DESC
public function findById(int $reviewId): ?Review;     // REVIEW_SELECT + WHERE r.id = ?
public function findByUserAndGame(int $userId, int $gameId): ?Review;   // REVIEW_SELECT + WHERE r.user_id = ? AND r.game_id = ?
public function create(int $userId, int $gameId, bool $isRecommended, string $body): int;
public function update(int $reviewId, int $userId, bool $isRecommended, string $body): void;   // WHERE id = ? AND user_id = ?
public function delete(int $reviewId): void;
public function summaryForGame(int $gameId): ReviewSummary;   // COUNT(*), COALESCE(SUM(is_recommended), 0)
```

Toate metodele care întorc `Review` (`findForGame`, `findById`, `findByUserAndGame`) folosesc aceeași listă de coloane, definită o singură dată în `PdoReviewRepository` ca `private const REVIEW_SELECT = 'SELECT r.id, r.user_id, r.game_id, u.username, g.slug AS game_slug, r.is_recommended, r.body, r.created_at, r.updated_at FROM reviews r JOIN users u ON u.id = r.user_id JOIN games g ON g.id = r.game_id'`, la care fiecare metodă adaugă doar `WHERE` și, după caz, `ORDER BY`. `Review::fromRow` cere `username` și `game_slug` (8.1); `ReviewController::delete` redirecționează după `gameSlug`, iar `GameController` citește `userReview` cu `findByUserAndGame`.

### 7.10 `WalletTransactionRepositoryInterface`

```php
public function record(int $userId, TransactionType $type, int $amountCents, string $description): int;
/** @return list<WalletTransaction> */
public function findForUser(int $userId, int $limit): array;   // ORDER BY created_at DESC, id DESC LIMIT ?
```

### 7.11 `LoginAttemptRepositoryInterface`

```php
public function recordFailure(string $email, string $ipAddress): void;
public function countFailuresSince(string $email, string $ipAddress, DateTimeImmutable $since): int;   // attempted_at >= ?
public function clear(string $email, string $ipAddress): void;
```

### 7.12 Clasa de bază `App\Repositories\PdoRepository` (abstract)

```php
abstract class PdoRepository
{
    /** Coloanele unui joc, aceleași în toate depozitele care întorc Game (alias „g”). */
    protected const GAME_COLUMNS = 'g.id, g.title, g.slug, g.short_description, g.description, '
        . 'g.price_cents, g.discount_percent, g.developer, g.publisher, g.release_date, '
        . 'g.cover_image, g.banner_image, g.soundtrack_file, g.is_featured, g.is_published, '
        . 'g.min_os, g.min_processor, g.min_memory, g.min_graphics, g.min_storage, '
        . 'g.created_at, g.updated_at';

    public function __construct(protected readonly Database $database)
    {
    }

    /** @param list<mixed> $params @return array<string, mixed>|null */
    protected function fetchOne(string $sql, array $params = []): ?array;
    /** @param list<mixed> $params @return list<array<string, mixed>> */
    protected function fetchAll(string $sql, array $params = []): array;
    /** @param list<mixed> $params prima coloană a primului rând sau null */
    protected function fetchValue(string $sql, array $params = []): mixed;
    /** @param list<mixed> $params @return int rânduri afectate */
    protected function execute(string $sql, array $params = []): int;
    /** @param list<mixed> $params @return int id-ul generat */
    protected function insert(string $sql, array $params = []): int;
    /** Termenul pentru LIKE ... ESCAPE '!': '!' → '!!', '%' → '!%', '_' → '!_', apoi încadrat în '%'. */
    protected function likePattern(string $term): string;
}
```

Toate metodele trec printr-o metodă privată `run(string $sql, array $params): PDOStatement` care face `prepare` și leagă fiecare parametru pe poziție (1, 2, ...) cu tipul potrivit: `int` → `PDO::PARAM_INT`; `bool` → `(int)` + `PDO::PARAM_INT`; `null` → `PDO::PARAM_NULL`; `DateTimeInterface` → `format('Y-m-d H:i:s')` + `PDO::PARAM_STR`; restul → `(string)` + `PDO::PARAM_STR`; apoi `execute()`. Depozitele primesc `Database` (nu `PDO`), ca să păstreze conectarea leneșă: o pagină care nu atinge baza nu deschide conexiune.

---

## 8. Models, Enums, Support, Exceptions (pachetul F0B)

### 8.1 Modele (`App\Models`)

Toate sunt `final readonly class`, cu proprietăți publice promovate în constructor și `public static function fromRow(array $row): self`. `fromRow` convertește explicit: `(int)` pentru numere, `(bool) (int)` pentru booleene, `new DateTimeImmutable($row['...'])` pentru date, enum-uri cu `::from()`. Cheile lui `$row` sunt numele coloanelor din secțiunea 4 (sau aliasurile indicate).

| Model | Proprietăți (în ordinea constructorului) | Metode |
|---|---|---|
| `User` | `int $id`, `string $username`, `string $email`, `string $passwordHash`, `UserRole $role`, `int $walletBalanceCents`, `bool $isActive`, `DateTimeImmutable $createdAt` | `isAdmin(): bool` |
| `Genre` | `int $id`, `string $name`, `string $slug`, `int $gameCount` (din aliasul `game_count`; 0 dacă lipsește) | — |
| `Game` | `int $id`, `string $title`, `string $slug`, `string $shortDescription`, `string $description`, `int $priceCents`, `int $discountPercent`, `string $developer`, `string $publisher`, `DateTimeImmutable $releaseDate`, `string $coverImage`, `?string $bannerImage`, `?string $soundtrackFile`, `bool $isFeatured`, `bool $isPublished`, `string $minOs`, `string $minProcessor`, `string $minMemory`, `string $minGraphics`, `string $minStorage`, `DateTimeImmutable $createdAt`, `DateTimeImmutable $updatedAt` | vezi mai jos |
| `Screenshot` | `int $id`, `int $gameId`, `string $imagePath`, `int $sortOrder` | — |
| `Review` | `int $id`, `int $userId`, `int $gameId`, `string $username`, `string $gameSlug`, `bool $isRecommended`, `string $body`, `DateTimeImmutable $createdAt`, `DateTimeImmutable $updatedAt` | `isEdited(): bool` (`updatedAt > createdAt`) |
| `Order` | `int $id`, `int $userId`, `int $totalCents`, `DateTimeImmutable $createdAt`, `int $itemCount` (alias `item_count`, 0 dacă lipsește), `?string $username` (null dacă lipsește) | — |
| `OrderItem` | `int $id`, `int $orderId`, `int $gameId`, `string $gameTitle` (alias `game_title`), `string $gameSlug` (alias `game_slug`), `int $priceCents`, `?DateTimeImmutable $refundedAt` | `isRefunded(): bool` |
| `LibraryItem` | `Game $game` (`Game::fromRow($row)`), `int $orderItemId`, `DateTimeImmutable $acquiredAt`, `?DateTimeImmutable $firstDownloadedAt`, `int $paidCents` (alias `paid_cents`) | `wasDownloaded(): bool` |
| `WalletTransaction` | `int $id`, `int $userId`, `TransactionType $type`, `int $amountCents`, `string $description`, `DateTimeImmutable $createdAt` | `isCredit(): bool` (`amountCents > 0`) |
| `GameSales` | `int $gameId` (din `id`), `string $title`, `string $slug`, `int $salesCount` (`sales_count`), `int $revenueCents` (`revenue_cents`) | — |

**`Game`**:

```php
public const MAX_PRICE_CENTS = 99999;
public const MAX_DISCOUNT_PERCENT = 90;

public static function calculateFinalPriceCents(int $priceCents, int $discountPercent): int;
// (int) round($priceCents * (100 - $discountPercent) / 100) — rotunjire la cel mai apropiat ban
public function finalPriceCents(): int;      // calculateFinalPriceCents($this->priceCents, $this->discountPercent)
public function isOnSale(): bool;            // discountPercent > 0 && priceCents > 0
public function isFree(): bool;              // finalPriceCents() === 0
public function isVisibleTo(bool $owns, bool $isAdmin): bool;   // isPublished || $owns || $isAdmin: un joc retras se vede doar de deținători și administratori
/** @return list<string> */
public function descriptionParagraphs(): array;   // descrierea împărțită la rândurile goale (/\R{2,}/), cu trim, fără paragrafe goale
```

Metoda statică există ca `bin/build-seed.php` să calculeze prețul plătit din datele demo cu **aceeași** formulă (fără cod duplicat).

### 8.2 Enum-uri (`App\Enums`)

```php
enum UserRole: string
{
    case User = 'user';
    case Admin = 'admin';

    public function label(): string;   // 'Utilizator' | 'Administrator'
}

enum TransactionType: string
{
    case Deposit = 'deposit';
    case Purchase = 'purchase';
    case Refund = 'refund';

    public function label(): string;   // 'Depunere' | 'Cumpărare' | 'Rambursare'
}

enum GameSort: string
{
    case Newest = 'newest';
    case PriceAsc = 'price_asc';
    case PriceDesc = 'price_desc';
    case Title = 'title';
    case Discount = 'discount';

    public function label(): string;   // 'Cele mai noi' | 'Preț crescător' | 'Preț descrescător' | 'Titlu (A–Z)' | 'Reducere maximă'
    public static function fromQuery(string $value): self;   // self::tryFrom($value) ?? self::Newest
}
```

### 8.3 Support (`App\Support`)

**`Money`** (`final class`, doar metode statice):

```php
public const CENTS_PER_UNIT = 100;
public static function format(int $cents): string;        // 12999 → "129,99 lei"; 123450 → "1.234,50 lei"; 0 → "0,00 lei"; -12999 → "-129,99 lei"
public static function formatPrice(int $cents): string;   // 0 → "Gratuit"; altfel format()
public static function formatAmount(int $cents): string;  // 12999 → "129,99" (fără monedă, fără separator de mii; pentru câmpuri de formular)
public static function parse(string $input): int;         // "129,99" / "129.99" → 12999; "129" → 12900; "129,9" → 12990
```

`format` lucrează cu întregi, fără `float`, în ordinea: `$sign = $cents < 0 ? '-' : ''`; `$abs = abs($cents)`; partea întreagă `number_format(intdiv($abs, self::CENTS_PER_UNIT), 0, ',', '.')`; zecimalele `str_pad((string) ($abs % self::CENTS_PER_UNIT), 2, '0', STR_PAD_LEFT)`; rezultatul `$sign . întreg . ',' . zecimale . ' lei'`. Semnul se separă înainte de împărțire, altfel o sumă negativă sub 1 leu ar pierde semnul (`intdiv(-10, 100) = 0`) sau ar primi zecimale negative (`-10 % 100 = -10`); exemplu: `-10` → „-0,10 lei” (cumpărarea unui joc de 0,99 lei cu 90 % reducere). `parse` acceptă `/^\d+([.,]\d{1,2})?$/` după `trim`; altfel `InvalidArgumentException('Suma „' . $input . '” nu este validă.')`.

**`Slugger`** (`final class`):

```php
public const MAX_LENGTH = 100;
public static function slugify(string $text): string;
```

Pași: `mb_strtolower`; înlocuiește `ă→a`, `â→a`, `î→i`, `ș→s`, `ş→s`, `ț→t`, `ţ→t`; orice secvență în afara `[a-z0-9]` devine `-`; `trim` de `-`; tăiere la `MAX_LENGTH`; din nou `trim` de `-`. Poate întoarce `''` (de exemplu pentru „!!!”); apelantul decide ce face. Exemplu: „Ținutul Pădurilor: Ediția Specială” → `tinutul-padurilor-editia-speciala`.

**`Paginator`** (`final class`):

```php
public const DEFAULT_PER_PAGE = 12;
public function __construct(int $totalItems, int $requestedPage, int $perPage = self::DEFAULT_PER_PAGE);
public function currentPage(): int;     // requestedPage limitată la [1, totalPages()]
public function totalPages(): int;      // max(1, ceil(totalItems / perPage))
public function totalItems(): int;
public function perPage(): int;
public function offset(): int;          // (currentPage() - 1) * perPage
public function hasPrevious(): bool;
public function hasNext(): bool;
public function previousPage(): int;    // max(1, current - 1)
public function nextPage(): int;        // min(totalPages, current + 1)
/** @return list<int> */
public function pages(): array;         // 1..totalPages()
```

**`GameFilter`** (`final readonly class`):

```php
public const MAX_SEARCH_LENGTH = 100;
public function __construct(
    public string $search = '',
    public ?string $genreSlug = null,
    public bool $onSaleOnly = false,
    public GameSort $sort = GameSort::Newest,
    public int $page = 1,
);
/** @param array<string, string> $query Request::queryAll() */
public static function fromQuery(array $query): self;
/** @param array<string, int|string|null> $overrides @return array<string, int|string> */
public function toQuery(array $overrides = []): array;
```

Parametrii URL: `q` (trim, tăiat la 100 de caractere cu `mb_substr`), `genre` (acceptat doar dacă respectă `/^[a-z0-9-]{1,60}$/`, altfel `null`), `sale` (`'1'` → `true`), `sort` (`GameSort::fromQuery`), `page` (întreg ≥ 1, altfel 1). `toQuery`: (1) pornește de la valorile filtrului (`q`, `genre`, `sale` = `'1'`, `sort` = `$sort->value`, `page`); (2) aplică `$overrides` peste ele; (3) elimină cheile cu valoare `null` și cheile care au valoarea implicită (`q` sau `genre` goale, `sale` diferit de `'1'`, `sort` = `newest`, `page` ≤ 1). Astfel `toQuery(['page' => 1])` nu pune `page` în URL, iar linkul către prima pagină este identic cu adresa fără paginare. Se folosește pentru linkurile de paginare și sortare: `url('/store', $filter->toQuery(['page' => 3]))`.

**`GameData`** (`final readonly class`) — datele validate ale formularului de joc:

```php
public function __construct(
    public string $title,
    public string $shortDescription,
    public string $description,
    public int $priceCents,
    public int $discountPercent,
    public string $developer,
    public string $publisher,
    public string $releaseDate,          // 'AAAA-LL-ZZ'
    public array $genreIds,              // list<int>
    public bool $isFeatured,
    public bool $isPublished,
    public string $minOs,
    public string $minProcessor,
    public string $minMemory,
    public string $minGraphics,
    public string $minStorage,
);
/** @param array<string, mixed> $data rezultatul Validator-ului @param list<int> $genreIds */
public static function fromValidated(array $data, array $genreIds): self;
```

`fromValidated` citește cheile de formular `title`, `short_description`, `description`, `price` (prin `Money::parse`), `discount_percent` (`(int)`), `developer`, `publisher`, `release_date`, `min_os`, `min_processor`, `min_memory`, `min_graphics`, `min_storage`, `is_featured` și `is_published` (`=== '1'`).

**`GameUploads`** (`final readonly class`):

```php
public const MAX_SCREENSHOTS = 6;   // 6 × 4 MB + copertă + banner + MP3 = 38 MB < post_max_size (40M în XAMPP)
public function __construct(
    public ?UploadedFile $cover,
    public ?UploadedFile $banner,
    public ?UploadedFile $soundtrack,
    public array $screenshots,           // list<UploadedFile>
);
```

**`Cart`** (`final readonly class`):

```php
/** @param list<Game> $games */
public function __construct(array $games);
/** @return list<Game> */
public function games(): array;
public function totalCents(): int;      // suma finalPriceCents()
public function isEmpty(): bool;
public function count(): int;
/** @return list<int> */
public function gameIds(): array;
```

**`RefundPolicy`** (`final class`, fără dependențe):

```php
public const REFUND_WINDOW_DAYS = 14;
public function isRefundable(DateTimeImmutable $acquiredAt, ?DateTimeImmutable $firstDownloadedAt, DateTimeImmutable $now): bool;
// $firstDownloadedAt === null && $now < $this->deadline($acquiredAt)
public function deadline(DateTimeImmutable $acquiredAt): DateTimeImmutable;   // $acquiredAt->modify('+14 days')
```

Momentul „acum” este parametru, nu `new DateTimeImmutable()` în interior: așa regula se testează exact (ziua 13 da, ziua 14 nu).

**`ReviewSummary`** (`final readonly class`):

```php
public const VERY_POSITIVE_PERCENT = 80;
public const POSITIVE_PERCENT = 60;
public const MIXED_PERCENT = 40;
public function __construct(public int $total, public int $positive);
public function hasReviews(): bool;
public function percentPositive(): int;   // 0 fără recenzii; altfel (int) round($positive * 100 / $total)
public function label(): string;          // 'Fără recenzii' | 'Excelent primit' (≥80) | 'Bine primit' (≥60) | 'Păreri împărțite' (≥40) | 'Slab primit'
```

**`WalletPolicy`** (`final class`, doar constante și o metodă statică; stă în Support pentru că o folosesc atât `WalletService` (P2), cât și pagina „Despre” (P1), care se scriu în paralel):

```php
public const ALLOWED_DEPOSITS_CENTS = [2000, 5000, 10000, 25000];   // 20, 50, 100, 250 lei
public const MAX_BALANCE_CENTS = 500000;                           // 5.000 lei
public static function isAllowedDeposit(int $amountCents): bool;   // in_array(..., true)
```

### 8.4 Excepții (`App\Exceptions`)

```php
abstract class AppException extends RuntimeException
{
    public function __construct(string $message = '', ?Throwable $previous = null)
    {
        parent::__construct($message !== '' ? $message : $this->defaultMessage(), 0, $previous);
    }

    abstract public function statusCode(): int;

    abstract protected function defaultMessage(): string;
}

final class ValidationException extends AppException
{
    /** @param array<string, string> $errors câmp → mesaj */
    public function __construct(private readonly array $errors)
    {
        parent::__construct();
    }

    /** @return array<string, string> */
    public function errors(): array
    {
        return $this->errors;
    }

    public function statusCode(): int
    {
        return 422;
    }

    protected function defaultMessage(): string
    {
        return 'Datele trimise nu sunt valide.';
    }
}
```

Celelalte sunt `final class X extends AppException` și definesc doar `statusCode()` și `defaultMessage()` (în afară de cele două cu constructor propriu, notate):

| Clasă | HTTP | Mesaj implicit | Cine o aruncă | Cine o prinde |
|---|---|---|---|---|
| `NotFoundException` | 404 | Pagina căutată nu există. | Router, servicii, controllere | ErrorHandler |
| `ForbiddenException` | 403 | Nu ai permisiunea să accesezi această pagină. | Application, AdminController, ReviewService | ErrorHandler |
| `UnauthorizedException` | 401 | Trebuie să te autentifici pentru a continua. | `Controller::requireUser()` | ErrorHandler (redirect la login) |
| `CsrfTokenException` | 403 | Formularul a expirat sau nu este valid. Reîncarcă pagina și încearcă din nou. | Csrf | ErrorHandler |
| `ValidationException` | 422 | Datele trimise nu sunt valide. | Validator, AuthService, GenreAdminService, controllere | ErrorHandler (redirect înapoi) |
| `DatabaseUnavailableException` | 503 | Baza de date nu este disponibilă momentan. | Database | ErrorHandler (pagina 503 adaugă instrucțiunea despre XAMPP) |
| `InsufficientFundsException` | 409 | Fonduri insuficiente în portofel. Adaugă bani pentru a finaliza comanda. | CheckoutService | CartController |
| `GameAlreadyOwnedException` | 409 | Deții deja acest joc. | CartService, CheckoutService, WishlistService | CartController, WishlistController |
| `EmptyCartException` | 409 | Coșul tău este gol. | CheckoutService | CartController |
| `RefundNotAllowedException` | 409 | Rambursarea nu mai este posibilă: au trecut 14 zile de la cumpărare sau jocul a fost descărcat. | RefundService | LibraryController |
| `ReviewNotAllowedException` | 403 | Poți scrie o recenzie doar pentru jocurile din biblioteca ta. | ReviewService | ReviewController |
| `GameHasPurchasesException` | 409 | Jocul a fost cumpărat de utilizatori și nu poate fi șters. Retrage-l din magazin. | GameAdminService | GameAdminController |
| `InvalidUploadException` | 422 | Fișierul încărcat nu este valid. | FileUploader, GameAdminService | GameAdminController |
| `TooManyLoginAttemptsException` | 429 | Prea multe încercări eșuate. Încearcă din nou peste 15 minute. | AuthService | AuthController |
| `AccountDisabledException` | 403 | Contul tău a fost dezactivat. Contactează un administrator. | AuthService | AuthController |
| `WalletLimitExceededException` | 409 | Soldul portofelului nu poate depăși 5.000,00 lei. | WalletService | WalletController |
| `DomainRuleException` | 409 | Operația nu este permisă. (în practică primește mereu un mesaj explicit) | WalletService, GenreAdminService, UserAdminService | controllerul care a pornit operația |

Constructori speciali:
- `InvalidUploadException::__construct(private readonly string $field, string $message = '')` + `public function field(): string` — numele câmpului din formular (`cover`, `banner`, `soundtrack`, `screenshots`), ca eroarea să apară sub câmpul potrivit.
- `DomainRuleException::__construct(string $message)` — mesajul este obligatoriu.

---

## 9. Servicii (`App\Services`)

Toate sunt `final class`. Un serviciu nu cheamă alt serviciu (în afară de `PasswordHasher` și `FileUploader`, care sunt unelte); astfel fiecare se testează cu dubluri ale interfețelor. „Tranzacție” = `TransactionManagerInterface::run`.

### 9.1 `ReviewService` (P1)

```php
public const MIN_BODY_LENGTH = 10;
public const MAX_BODY_LENGTH = 2000;
public function __construct(ReviewRepositoryInterface $reviews, LibraryRepositoryInterface $library)
/** @return bool true = recenzie nouă, false = recenzie actualizată */
public function save(int $userId, int $gameId, bool $isRecommended, string $body): bool
public function delete(User $actor, int $reviewId): Review                 // întoarce recenzia ștearsă (pentru redirect)
```

- `save`: (1) dacă `!library->owns($userId, $gameId)` → `ReviewNotAllowedException`; (2) `$existing = reviews->findByUserAndGame(...)`; (3) dacă există → `reviews->update($existing->id, $userId, ...)`, întoarce `false`; altfel `reviews->create(...)`, întoarce `true`. O singură recenzie pe joc: a doua trimitere o editează pe prima.
- `delete`: (1) `findById` sau `NotFoundException`; (2) dacă `$review->userId !== $actor->id && !$actor->isAdmin()` → `ForbiddenException` (autorul sau un administrator); (3) `reviews->delete($reviewId)`; (4) întoarce recenzia.
- Lungimea textului se validează în controller cu `MinLength(self::MIN_BODY_LENGTH)` / `MaxLength(self::MAX_BODY_LENGTH)`.

### 9.2 `AuthService` și `PasswordHasher` (P2)

```php
final class PasswordHasher
{
    public const DEFAULT_COST = 12;
    public function __construct(int $cost = self::DEFAULT_COST)   // testele folosesc 4, minimul bcrypt, ca să ruleze repede
    public function hash(string $password): string                // password_hash($password, PASSWORD_BCRYPT, ['cost' => $cost])
    public function verify(string $password, string $hash): bool  // password_verify
    public function needsRehash(string $hash): bool               // password_needs_rehash(..., PASSWORD_BCRYPT, ['cost' => $cost])
}

final class AuthService
{
    public const MAX_FAILED_ATTEMPTS = 5;
    public const LOCKOUT_MINUTES = 15;
    public function __construct(UserRepositoryInterface $users, LoginAttemptRepositoryInterface $attempts, PasswordHasher $hasher)
    public static function normalizeEmail(string $email): string  // mb_strtolower(trim($email))
    public function register(string $username, string $email, string $password): User
    public function attempt(string $email, string $password, string $ipAddress, ?DateTimeImmutable $now = null): ?User
    public function changePassword(User $user, string $currentPassword, string $newPassword): void
}
```

- `register`: e-mailul se normalizează; se strâng erorile: `usernameExists` → `['username' => 'Numele de utilizator este deja folosit.']`, `emailExists` → `['email' => 'Există deja un cont cu această adresă de e-mail.']`; dacă există erori → `ValidationException($errors)`; `create($username, $email, $hasher->hash($password))`; întoarce `findById($id)` (sau `NotFoundException`, imposibil în practică). Se stochează doar hash-ul (L10).
- `attempt` (L10, L11):
  1. `$email = normalizeEmail($email)`; `$now ??= new DateTimeImmutable()`;
  2. dacă `attempts->countFailuresSince($email, $ip, $now->modify('-15 minutes')) >= MAX_FAILED_ATTEMPTS` → `TooManyLoginAttemptsException` (verificarea are loc **înainte** de parolă: nici parola corectă nu trece în timpul blocării);
  3. `$user = users->findByEmail($email)`; dacă `null` sau `!hasher->verify($password, $user->passwordHash)` → `attempts->recordFailure($email, $ip)` și `return null` (controllerul afișează mesajul generic, același pentru e-mail sau parolă greșită);
  4. dacă `!$user->isActive` → `AccountDisabledException` (se ajunge aici numai cu parola corectă, deci nu dezvăluim conturi);
  5. `attempts->clear($email, $ip)`;
  6. dacă `hasher->needsRehash($user->passwordHash)` → `users->updatePasswordHash($user->id, $hasher->hash($password))`;
  7. `return $user`.
- `changePassword`: dacă `!verify($currentPassword, $user->passwordHash)` → `ValidationException(['current_password' => 'Parola actuală nu este corectă.'])`; altfel `updatePasswordHash($user->id, hash($newPassword))`.

### 9.3 `WalletService` (P2)

```php
public const HISTORY_LIMIT = 50;
public function __construct(TransactionManagerInterface $transactions, UserRepositoryInterface $users, WalletTransactionRepositoryInterface $walletTransactions)
public function deposit(int $userId, int $amountCents): void
/** @return list<WalletTransaction> */
public function history(int $userId): array                       // walletTransactions->findForUser($userId, HISTORY_LIMIT)
```

Sumele permise și plafonul sunt în `App\Support\WalletPolicy` (8.3). `deposit`: (1) dacă `!WalletPolicy::isAllowedDeposit($amountCents)` → `DomainRuleException('Suma aleasă nu este permisă.')` (a doua verificare după validarea din controller); (2) în tranzacție: `users->addToBalanceWithinLimit($userId, $amountCents, WalletPolicy::MAX_BALANCE_CENTS)`; dacă întoarce `false` → `WalletLimitExceededException`; `walletTransactions->record($userId, TransactionType::Deposit, $amountCents, 'Adăugare de fonduri (simulare)')`. Este o **simulare**: nu există plată reală, iar interfața spune asta explicit.

### 9.4 `CartService` (P3)

Codul complet este exemplul din 3.3: `add(int $userId, int $gameId): Game`, `remove(int $userId, int $gameId): void`, `cartFor(int $userId): Cart`.

### 9.5 `CheckoutService` (P3)

```php
public function __construct(
    TransactionManagerInterface $transactions,
    CartRepositoryInterface $carts,
    LibraryRepositoryInterface $library,
    OrderRepositoryInterface $orders,
    UserRepositoryInterface $users,
    WalletTransactionRepositoryInterface $walletTransactions,
    WishlistRepositoryInterface $wishlist,
)
public function placeOrder(int $userId): int        // întoarce id-ul comenzii
```

Totul într-o singură tranzacție (dacă un pas eșuează, nu rămâne nimic pe jumătate: nici bani scăzuți, nici comandă fără jocuri):
0. `users->lockForUpdate($userId)` (aceeași metodă ca la rambursare, 7.2): finalizările și rambursările aceluiași utilizator se execută pe rând; o a doua finalizare trimisă în paralel dintr-o altă sesiune așteaptă, vede apoi coșul golit de prima și primește `EmptyCartException`, nu o eroare de cheie primară. (Dublul clic din același browser este serializat oricum de blocarea fișierului de sesiune PHP.)
1. `$cart = new Cart($carts->gamesInCart($userId))`; gol → `EmptyCartException`.
2. Pentru fiecare joc: dacă `library->owns` → `GameAlreadyOwnedException(sprintf('Deții deja „%s”. Scoate-l din coș și încearcă din nou.', $game->title))`.
3. `$total = $cart->totalCents()`; dacă `$total > 0` și `!users->deductFromBalance($userId, $total)` → `InsufficientFundsException` (scădere atomică; soldul se verifică din nou în aceeași instrucțiune, nu pe baza valorii afișate în pagină).
4. `$orderId = orders->create($userId, $total)`.
5. Pentru fiecare joc: `$itemId = orders->addItem($orderId, $game->id, $game->finalPriceCents())` (prețul plătit rămâne înregistrat chiar dacă prețul jocului se schimbă ulterior); `library->add($userId, $game->id, $itemId)`.
6. Dacă `$total > 0`: `walletTransactions->record($userId, TransactionType::Purchase, -$total, sprintf('Comanda #%d', $orderId))`. Comenzile gratuite nu mișcă bani, deci nu au tranzacție de portofel.
7. `carts->clear($userId)`; `wishlist->removeGames($userId, $cart->gameIds())`.
8. Întoarce `$orderId`.

### 9.6 `RefundService` (P3)

```php
public function __construct(
    TransactionManagerInterface $transactions,
    LibraryRepositoryInterface $library,
    OrderRepositoryInterface $orders,
    UserRepositoryInterface $users,
    WalletTransactionRepositoryInterface $walletTransactions,
    RefundPolicy $policy,
)
public function refund(int $userId, int $gameId, ?DateTimeImmutable $now = null): int   // suma rambursată, în bani
/** @param list<LibraryItem> $items @return list<int> id-urile jocurilor rambursabile acum */
public function refundableGameIds(array $items, ?DateTimeImmutable $now = null): array
```

`refund`: `$now ??= new DateTimeImmutable()`; apoi **totul într-o singură tranzacție**, în ordinea:
1. `users->lockForUpdate($userId)` (7.2): două cereri de rambursare trimise simultan din două sesiuni ale aceluiași cont nu mai pot trece amândouă de verificări; a doua așteaptă până la `commit`-ul primei;
2. `$item = library->find($userId, $gameId)` sau `NotFoundException` (citirea se face după blocare, deci vede starea confirmată: a doua cerere nu mai găsește jocul în bibliotecă);
3. dacă `!policy->isRefundable($item->acquiredAt, $item->firstDownloadedAt, $now)` → `RefundNotAllowedException`;
4. dacă `!library->removeIfNotDownloaded($userId, $gameId)` sau `!orders->markItemRefunded($item->orderItemId)` → `RefundNotAllowedException` (tranzacția se anulează); acoperă o descărcare confirmată între pașii 2 și 4 și orice linie deja rambursată;
5. abia apoi, dacă `$item->paidCents > 0`: `users->addToBalance($userId, $item->paidCents)` și `walletTransactions->record($userId, TransactionType::Refund, $item->paidCents, sprintf('Rambursare: %s', $item->game->title))`;
6. întoarce `$item->paidCents`.

Banii se adaugă numai după ce ambele modificări au atins exact un rând, deci aceeași linie de comandă nu poate fi plătită de două ori. Rambursarea nu ține cont de plafonul de 5.000 lei (banii erau ai utilizatorului).

### 9.7 `DownloadService` (P3)

```php
private const LICENSE_KEY_LENGTH = 20;
private const LICENSE_GROUP_LENGTH = 5;
public function __construct(LibraryRepositoryInterface $library, string $appKey)
public function createPackage(User $user, Game $game): string     // calea absolută a unui ZIP temporar
public function licenseKey(int $userId, int $gameId): string      // de forma ABCDE-12345-F6789-0ABCD
public function packageName(Game $game): string                   // "<slug>-stream.zip"
```

- `createPackage`: (1) dacă `!library->owns($user->id, $game->id)` → `NotFoundException` (nu dezvăluim că jocul există); (2) calea: `sys_get_temp_dir() . '/stream_' . bin2hex(random_bytes(8)) . '.zip'`, deschisă cu `ZipArchive::CREATE | ZipArchive::EXCL`; (3) `addFromString('README.txt', ...)` cu titlul, dezvoltatorul, editorul și fraza „Stream este un proiect de facultate: jocul este fictiv, iar pachetul conține doar acest fișier și licența.”; (4) `addFromString('licenta.txt', ...)` cu „Licență personală”, jocul, numele utilizatorului, cheia de licență și data emiterii (`d.m.Y H:i`); (5) `close()`; orice eșec al `ZipArchive` → `RuntimeException('Pachetul nu a putut fi creat.')`; (6) `library->markDownloaded($user->id, $game->id)` (de acum rambursarea nu mai este posibilă); (7) întoarce calea.
- `licenseKey`: `strtoupper(hash_hmac('sha256', $userId . ':' . $gameId, $appKey))`, primele 20 de caractere, în grupuri de 5 despărțite prin `-`. Este deterministă (aceeași cheie la fiecare descărcare) și nu poate fi ghicită fără `APP_KEY`.

### 9.8 `WishlistService` (P3)

```php
public function __construct(GameRepositoryInterface $games, WishlistRepositoryInterface $wishlist, LibraryRepositoryInterface $library)
public function add(int $userId, int $gameId): Game     // NotFoundException dacă nu e publicat; GameAlreadyOwnedException dacă e deținut; idempotent
public function remove(int $userId, int $gameId): void
/** @return list<Game> */
public function gamesFor(int $userId): array
```

### 9.9 `GameAdminService` (P4)

```php
public function __construct(TransactionManagerInterface $transactions, GameRepositoryInterface $games, FileUploader $uploader)
public function create(GameData $data, GameUploads $uploads): int
public function update(int $gameId, GameData $data, GameUploads $uploads): void
public function delete(int $gameId): void
public function setPublished(int $gameId, bool $isPublished): Game     // întoarce jocul (pentru mesajul cu titlul)
public function deleteScreenshot(int $screenshotId): int               // întoarce gameId (pentru redirect)
public function uniqueSlug(string $title): string
```

- `create`: (1) `$uploads->cover === null` → `InvalidUploadException('cover', 'Alege o imagine de copertă.')`; (2) mai mult de `GameUploads::MAX_SCREENSHOTS` capturi → `InvalidUploadException('screenshots', 'Poți încărca cel mult 6 capturi odată.')`; (3) într-un `try`: salvează fișierele cu `FileUploader` (copertă, banner opțional, audio opțional, capturi), ținând lista căilor salvate; `$slug = uniqueSlug($data->title)`; în tranzacție: `games->create(...)`, `games->setGenres($id, $data->genreIds)`, `games->addScreenshot` pentru fiecare captură; (4) `catch (Throwable $e)`: șterge fișierele deja salvate și aruncă mai departe; (5) întoarce id-ul.
- `update`: `findById` sau `NotFoundException`; aceeași verificare a numărului de capturi; salvează fișierele noi (același `try`/curățare); în tranzacție: `games->update($id, $data)`, `games->updateMedia($id, $copertaNouă ?? $game->coverImage, $bannerNou ?? $game->bannerImage, $audioNou ?? $game->soundtrackFile)`, `setGenres`, `addScreenshot` pentru capturile noi; după commit șterge fișierele vechi înlocuite. Slug-ul **nu** se schimbă la editare (linkurile existente rămân valide).
- `delete`: `findById` sau `NotFoundException`; `games->hasPurchases($id)` → `GameHasPurchasesException`; reține căile (copertă, banner, audio, capturi); `games->delete($id)` (CASCADE curăță genurile, capturile, coșurile, listele de dorințe, recenziile); apoi `uploader->delete` pentru fiecare cale reținută.
- `setPublished`: `findById` sau `NotFoundException`; `games->setPublished($id, $isPublished)`; întoarce jocul.
- `deleteScreenshot`: `findScreenshot` sau `NotFoundException`; `games->deleteScreenshot`; `uploader->delete($shot->imagePath)`; întoarce `$shot->gameId`.
- `uniqueSlug`: `$base = Slugger::slugify($title)`, `''` → `'joc'`; dacă `slugExists($base)` încearcă `$base-2`, `$base-3`... până la unul liber.

### 9.10 `FileUploader` (P4)

```php
public const MAX_IMAGE_BYTES = 4 * 1024 * 1024;
public const MAX_AUDIO_BYTES = 6 * 1024 * 1024;
public const UPLOAD_DIRECTORY = 'uploads';
private const IMAGE_TYPES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
private const AUDIO_TYPES = ['audio/mpeg' => 'mp3', 'audio/mp3' => 'mp3'];
public function __construct(string $publicPath)
public function validateImage(UploadedFile $file): string     // întoarce extensia; aruncă InvalidUploadException
public function validateAudio(UploadedFile $file): string
public function storeImage(UploadedFile $file): string        // 'uploads/<32 hex>.<ext>'
public function storeAudio(UploadedFile $file): string
public function delete(string $relativePath): void
```

- `validateImage` (L1: datele din browser sunt neîncrezute): (1) `!isOk()` → mesaj „Fișierul „{clientName}” este prea mare.” pentru `UPLOAD_ERR_INI_SIZE` / `UPLOAD_ERR_FORM_SIZE`, altfel „Fișierul „{clientName}” nu a putut fi încărcat.”; (2) `size > MAX_IMAGE_BYTES` → „Imaginea „{clientName}” depășește 4 MB.”; (3) tipul real din conținut: `(new finfo(FILEINFO_MIME_TYPE))->file($tmpPath)` trebuie să fie în `IMAGE_TYPES`, altfel „Fișierul „{clientName}” nu este o imagine JPEG, PNG sau WebP.”; (4) `@getimagesize($tmpPath) !== false` (fișierele corupte pot emite avertismente; contează doar rezultatul), altfel același mesaj; (5) întoarce extensia din `IMAGE_TYPES` (nu extensia trimisă de client). Excepția primește `$file->field`.
- `validateAudio`: aceiași pași cu `MAX_AUDIO_BYTES` („Fișierul audio „{clientName}” depășește 6 MB.”) și `AUDIO_TYPES` („Fișierul „{clientName}” nu este un MP3.”), fără `getimagesize`.
- `store*`: `$ext = validate*()`; numele = `bin2hex(random_bytes(16)) . '.' . $ext` (niciodată numele clientului); `move_uploaded_file($tmpPath, "$publicPath/uploads/$nume")`, eșec → „Fișierul „{clientName}” nu a putut fi salvat.”; întoarce `'uploads/' . $nume`.
- `delete`: acționează numai pe căi care respectă `#^uploads/[a-f0-9]{32}\.(jpg|png|webp|mp3)$#` (nu șterge niciodată imaginile demo din `assets/` și nu poate fi păcălit cu `../`); dacă fișierul există → `unlink`.

### 9.11 `GenreAdminService` (P4)

```php
public function __construct(GenreRepositoryInterface $genres)
public function create(string $name): int
public function rename(int $genreId, string $name): void
public function delete(int $genreId): void
```

- `create` / `rename`: `$slug = Slugger::slugify($name)`; `''` → `ValidationException(['name' => 'Numele genului trebuie să conțină litere sau cifre.'])`; `nameExists` sau `slugExists` (cu `$exceptId` la redenumire) → `ValidationException(['name' => 'Există deja un gen cu acest nume.'])`. `rename` cere întâi `findById` (altfel `NotFoundException`).
- `delete`: `findById` sau `NotFoundException`; `hasGames` → `DomainRuleException('Genul are jocuri asociate și nu poate fi șters.')`; altfel `delete`.

### 9.12 `UserAdminService` (P4)

```php
public function __construct(UserRepositoryInterface $users)
public function changeRole(User $actor, int $userId, UserRole $role): User   // întoarce utilizatorul vizat, citit înainte de modificare
public function setActive(User $actor, int $userId, bool $isActive): User
```

Valoarea întoarsă este starea de **dinainte** de modificare (modelele sunt imutabile); controllerul o folosește numai pentru `username`, iar rolul și starea noi le ia din datele validate (10.4).

Pași comuni: (1) `findById($userId)` sau `NotFoundException`; (2) `$target->id === $actor->id` → `DomainRuleException('Nu îți poți modifica propriul cont.')`; (3) dacă modificarea scoate un administrator activ din rândul administratorilor activi (`$target->isAdmin() && $target->isActive` și rolul nou este `User`, respectiv `$isActive === false`) și `countActiveAdmins() <= 1` → `DomainRuleException('Aplicația trebuie să rămână cu cel puțin un administrator activ.')`; (4) `updateRole` / `setActive`. Un utilizator dezactivat este deconectat automat la următoarea cerere (`Auth::user()`).

---

## 10. Controllere

Convenții pentru toată secțiunea: „user” = `$this->requireUser()`; „validează” = `$this->validate($rules, $labels)` (eșecul aruncă `ValidationException`, tratată central: redirect înapoi cu erori și valori vechi); „redirect X” = `$this->redirect('X')`; „înapoi (X)” = `$this->redirectBack('X')`. Toate textele flash sunt exact cele de mai jos. Constantele de limită stau în controllerul respectiv (`private const ...`).

Reguli de validare refolosite:
- `GAME_ID` = `'game_id' => [new Required(), new IntegerRange(1, PHP_INT_MAX)]`, eticheta „Jocul”.
- `PASSWORD_RULES` = `[new Required(), new StrongPassword()]` (`StrongPassword` verifică și limita bcrypt de 72 de octeți, 6.18).

### 10.1 P1 — catalog și recenzii

**`HomeController`** (`GameRepositoryInterface $games`, `GenreRepositoryInterface $genres`; `FEATURED_LIMIT = 5`, `SECTION_LIMIT = 8`)
- `index()` → vederea `home/index` cu `title` = „Magazinul de jocuri”, `featured` = `findFeatured(5)`, `onSale` = `findOnSale(8)`, `newest` = `findNewest(8)`, `genres` = `genres->findAll()`.

**`StoreController`** (`GameRepositoryInterface`, `GenreRepositoryInterface`)
- `index()`: `$filter = GameFilter::fromQuery($this->request()->queryAll())`; `$paginator = new Paginator($games->countSearch($filter), $filter->page)`; `$list = $games->search($filter, $paginator->perPage(), $paginator->offset())` → vederea `store/index` cu `title` = „Magazin”, `games`, `genres` = `findAll()`, `filter`, `paginator`, `sortOptions` = `GameSort::cases()`.

**`GameController`** (`GameRepositoryInterface`, `GenreRepositoryInterface`, `ReviewRepositoryInterface`, `LibraryRepositoryInterface`, `CartRepositoryInterface`, `WishlistRepositoryInterface`)
- `show(string $slug)`:
  1. `$game = findBySlug($slug)` sau `NotFoundException`;
  2. `$user = currentUser()`; `$owns = $user !== null && library->owns($user->id, $game->id)`;
  3. dacă `!$game->isVisibleTo($owns, $user?->isAdmin() ?? false)` → `NotFoundException` (regula „jocul retras se vede doar de deținători și administratori” stă în model, 8.1);
  4. `purchaseState`: `'guest'` (neautentificat), `'owned'`, `'in_cart'` (`carts->contains`), altfel `'available'`;
  5. vederea `games/show` cu `title` = titlul jocului, `game`, `genres` = `findByGame`, `screenshots` = `findScreenshots`, `reviews` = `findForGame`, `summary` = `summaryForGame`, `purchaseState`, `inWishlist` (`bool`), `userReview` (`?Review`, recenzia utilizatorului curent), `canReview` = `$owns`.

**`ReviewController`** (`GameRepositoryInterface $games`, `ReviewService $reviewService`)
- `save(string $slug)`: `$game = findBySlug` sau `NotFoundException`; validează `is_recommended` [`Required`, `InList(['0', '1'])`] „Părerea ta”, `body` [`Required`, `MinLength(10)`, `MaxLength(2000)`] „Textul recenziei”; `try` `reviewService->save(user->id, $game->id, $data['is_recommended'] === '1', $data['body'])` → flash succes „Recenzia ta a fost publicată.” (nouă) sau „Recenzia ta a fost actualizată.”; `catch (ReviewNotAllowedException)` → flash eroare cu mesajul excepției. Redirect `/games/{slug}#reviews`.
- `delete(int $id)`: `$review = reviewService->delete(user, $id)` (`ForbiddenException` / `NotFoundException` merg la ErrorHandler); flash succes „Recenzia a fost ștearsă.”; redirect `/games/{$review->gameSlug}#reviews`.

**`PageController`** (`Database $database`)
- `about()` → `pages/about` cu `title` = „Despre Stream”, `allowedDepositsCents` = `WalletPolicy::ALLOWED_DEPOSITS_CENTS`, `maxBalanceCents` = `WalletPolicy::MAX_BALANCE_CENTS`, `refundDays` = `RefundPolicy::REFUND_WINDOW_DAYS`.
- `health()` → `Response::json(['status' => 'ok'|'degraded', 'database' => 'ok'|'unavailable', 'time' => (new DateTimeImmutable())->format(DATE_ATOM)], 200|503)` după `database->isAvailable()` (L8, L13: endpoint de verificare).

### 10.2 P2 — cont

**`AuthController`** (`AuthService $authService`; autentificarea în sesiune prin `$this->auth()`)
- `showRegister()` → `auth/register`, `title` = „Creează un cont”.
- `register()`: validează `username` [`Required`, `MinLength(3)`, `MaxLength(30)`, `Matches('/^[A-Za-z0-9_.-]+$/', '„%s” poate conține doar litere fără diacritice, cifre și caracterele _ . -')`] „Nume de utilizator”; `email` [`Required`, `Email`, `MaxLength(190)`] „E-mail”; `password` PASSWORD_RULES „Parola”; `password_confirmation` [`Required`, `SameAs($this->request()->rawInput('password'), 'Parola')`] „Confirmarea parolei”. `$user = authService->register(...)` (duplicatele → `ValidationException`); `auth()->login($user)`; flash succes „Bun venit pe Stream, {username}! Contul tău a fost creat.”; redirect `/`.
- `showLogin()` → `auth/login` cu `title` = „Autentificare”, `next` = `RedirectGuard::safePath($this->request()->query('next'), '/')`.
- `login()`: validează `email` [`Required`, `Email`, `MaxLength(190)`] „E-mail” (aceeași limită ca la înregistrare și ca la coloana `login_attempts.email`: o adresă validă mai lungă ar da „Data too long” în modul strict din 6.6), `password` [`Required`] „Parola”; `$next = RedirectGuard::safePath($this->request()->input('next'), '/')`; `try` `$user = authService->attempt($email, $password, $this->request()->ip())`; `catch (TooManyLoginAttemptsException | AccountDisabledException $e)` → flash eroare cu mesajul, redirect `/login` (cu `['next' => $next]` dacă `$next !== '/'`); dacă `$user === null` → `$this->session()->flashOld(['email' => $data['email']])`, `flashError('E-mail sau parolă incorectă.')` (mesaj generic, L10; un singur mesaj, fără „Verifică datele marcate în formular.”, pentru că niciun câmp nu este greșit în sine), redirect `/login` (cu `['next' => $next]` dacă `$next !== '/'`); altfel `auth()->login($user)`, flash succes „Bine ai revenit, {username}!”, redirect `$next`.
- `logout()`: `auth()->logout()`; flash info „Te-ai deconectat. Pe curând!”; redirect `/`.

**`AccountController`** (`AuthService`, `LibraryRepositoryInterface`, `OrderRepositoryInterface`)
- `show()` → `account/show` cu `title` = „Contul meu”, `user`, `libraryCount` = `library->countFor`, `orderCount` = `orders->countFor`.
- `changePassword()`: validează `current_password` [`Required`] „Parola actuală”, `new_password` PASSWORD_RULES „Parola nouă”, `new_password_confirmation` [`Required`, `SameAs(rawInput('new_password'), 'Parola nouă')`] „Confirmarea parolei noi”; `authService->changePassword(user, ...)` (parola actuală greșită → `ValidationException`); apoi `auth()->login($this->requireUser())`, care regenerează identificatorul de sesiune și tokenul CSRF (cine obținuse cookie-ul de sesiune înainte de schimbare nu mai rămâne autentificat cu el); flash succes „Parola a fost schimbată.”; redirect `/account`.

**`WalletController`** (`WalletService $walletService`)
- `index()` → `wallet/index` cu `title` = „Portofel”, `balanceCents` = `user->walletBalanceCents`, `transactions` = `walletService->history(user->id)`, `allowedDepositsCents` = `WalletPolicy::ALLOWED_DEPOSITS_CENTS`, `maxBalanceCents` = `WalletPolicy::MAX_BALANCE_CENTS`.
- `deposit()`: valorile permise ale câmpului sunt sumele în lei ca șiruri (`'20'`, `'50'`, `'100'`, `'250'`, calculate din `WalletPolicy::ALLOWED_DEPOSITS_CENTS`); validează `amount` [`Required`, `InList($permise)`] „Suma”; `$cents = (int) $data['amount'] * Money::CENTS_PER_UNIT`; `try` `walletService->deposit(user->id, $cents)` → flash succes „Ai adăugat {Money::format($cents)} în portofel (simulare, fără plată reală).”; `catch (WalletLimitExceededException | DomainRuleException $e)` → flash eroare cu mesajul; redirect `/wallet`.

### 10.3 P3 — comerț

**`CartController`** (`CartService`, `CheckoutService`)
- `index()` → `cart/index` cu `title` = „Coșul meu”, `cart` = `cartFor(user->id)`, `balanceCents` = `user->walletBalanceCents`, `canAfford` = `$cart->totalCents() <= $balanceCents`.
- `add()`: exemplul din 3.2 (validează GAME_ID; flash succes „„{titlu}” a fost adăugat în coș.”; `catch (GameAlreadyOwnedException)` → flash eroare; înapoi (`/cart`)). Jocul inexistent sau retras → `NotFoundException` → 404.
- `remove()`: validează GAME_ID; `cartService->remove`; flash info „Jocul a fost scos din coș.”; redirect `/cart`.
- `checkout()`: `try` `$orderId = checkoutService->placeOrder(user->id)` → flash succes „Comanda #{id} a fost plasată. Jocurile te așteaptă în bibliotecă.”, redirect `/library`; `catch (EmptyCartException | InsufficientFundsException | GameAlreadyOwnedException $e)` → flash eroare cu mesajul, redirect `/cart`.

**`LibraryController`** (`LibraryRepositoryInterface`, `GameRepositoryInterface`, `RefundService`, `DownloadService`)
- `index()`: `$items = library->itemsFor(user->id)` → `library/index` cu `title` = „Biblioteca mea”, `items`, `refundableGameIds` = `refundService->refundableGameIds($items)`, `refundDays` = `RefundPolicy::REFUND_WINDOW_DAYS`.
- `download(string $slug)`: `$game = findBySlug` sau `NotFoundException`; `$path = downloadService->createPackage(user, $game)` (nedeținut → 404); întoarce `Response::download($path, downloadService->packageName($game))`. Nu există flash (răspunsul este fișierul).
- `refund(string $slug)`: `$game = findBySlug` sau `NotFoundException`; `try` `$cents = refundService->refund(user->id, $game->id)` → flash succes „Rambursarea pentru „{titlu}” a fost efectuată: {Money::format($cents)} au revenit în portofel.” (sau, pentru un joc gratuit, „„{titlu}” a fost scos din bibliotecă.”); `catch (RefundNotAllowedException $e)` → flash eroare; redirect `/library`.

**`WishlistController`** (`WishlistService`, `CartService`)
- `index()` → `wishlist/index` cu `title` = „Lista de dorințe”, `games` = `wishlistService->gamesFor(user->id)`, `cartGameIds` = `cartService->cartFor(user->id)->gameIds()`.
- `add()`: validează GAME_ID; `try` `$game = wishlistService->add(...)` → flash succes „„{titlu}” a fost adăugat în lista de dorințe.”; `catch (GameAlreadyOwnedException $e)` → flash info cu mesajul; înapoi (`/wishlist`).
- `remove()`: validează GAME_ID; `wishlistService->remove`; flash info „Jocul a fost scos din lista de dorințe.”; înapoi (`/wishlist`).

**`OrderController`** (`OrderRepositoryInterface $orders`)
- `index()` → `orders/index` cu `title` = „Comenzile mele”, `orders` = `findForUser(user->id)`.
- `show(int $id)`: `$order = findByIdForUser($id, user->id)` sau `NotFoundException` (comanda altcuiva dă 404, nu 403: nu confirmăm că există) → `orders/show` cu `title` = „Comanda #{id}”, `order`, `items` = `itemsFor($id)`.

### 10.4 P4 — administrare (toate extind `AdminController`)

**`DashboardController`** (`UserRepositoryInterface`, `GameRepositoryInterface`, `OrderRepositoryInterface`; `RECENT_LIMIT = 5`, `TOP_LIMIT = 5`)
- `index()` → `admin/dashboard` cu `title` = „Panou de administrare”, `userCount`, `gameCount`, `orderCount` (metodele `count()`), `revenueCents` = `orders->revenueCents()`, `recentOrders` = `findRecent(5)`, `topGames` = `findTopSelling(5)`.

**`GameAdminController`** (`GameAdminService $service`, `GameRepositoryInterface $games`, `GenreRepositoryInterface $genres`)

Regulile formularului de joc (metoda privată `gameRules()`), cu etichetele:

| Câmp | Reguli | Etichetă |
|---|---|---|
| `title` | Required, MaxLength(120) | Titlul |
| `short_description` | Required, MaxLength(300) | Descrierea scurtă |
| `description` | Required, MaxLength(10000) | Descrierea |
| `price` | Required, PriceFormat | Prețul |
| `discount_percent` | Required, IntegerRange(0, 90) | Reducerea (%) |
| `developer` | Required, MaxLength(100) | Dezvoltatorul |
| `publisher` | Required, MaxLength(100) | Editorul |
| `release_date` | Required, DateFormat | Data lansării |
| `min_os` | Required, MaxLength(100) | Sistemul de operare |
| `min_processor` | Required, MaxLength(150) | Procesorul |
| `min_memory` | Required, MaxLength(50) | Memoria |
| `min_graphics` | Required, MaxLength(150) | Placa video |
| `min_storage` | Required, MaxLength(50) | Spațiul de stocare |
| `is_featured` | Required, InList(['0', '1']) | Recomandat |
| `is_published` | Required, InList(['0', '1']) | Publicat |

Genurile (`genre_ids[]`, metoda privată `selectedGenreIds(): list<int>`): `inputArray('genre_ids')` → `(int)` → intersecție cu id-urile din `genres->findAll()`; listă goală → `throw new ValidationException(['genre_ids' => 'Alege cel puțin un gen.'])`. Fișierele (metoda privată `uploads(): GameUploads`): `new GameUploads($request->file('cover'), $request->file('banner'), $request->file('soundtrack'), $request->files('screenshots'))`.

- `index()`: `$search = mb_substr(query('q'), 0, GameFilter::MAX_SEARCH_LENGTH)` → `admin/games/index` cu `title` = „Jocuri”, `games` = `findForAdmin($search)`, `search`.
- `create()` → `admin/games/form` cu `title` = „Adaugă un joc”, `game` = `null`, `genres` = `findAll()`, `selectedGenreIds` = `[]`, `screenshots` = `[]`, `formAction` = `'/admin/games'`.
- `store()`: validează `gameRules()`; `$genreIds = selectedGenreIds()`; `try` `$id = service->create(GameData::fromValidated($data, $genreIds), uploads())`; `catch (InvalidUploadException $e)` → `throw new ValidationException([$e->field() => $e->getMessage()])` (transformăm eroarea de fișier în eroare de formular, ca valorile completate să nu se piardă); flash succes „Jocul „{titlu}” a fost adăugat.”; redirect `/admin/games/{id}/edit`.
- `edit(int $id)`: `findById` sau `NotFoundException` → `admin/games/form` cu `title` = „Editează: {titlu}”, `game`, `genres`, `selectedGenreIds` = id-urile din `genres->findByGame($id)`, `screenshots` = `games->findScreenshots($id)`, `formAction` = `'/admin/games/' . $id`.
- `update(int $id)`: ca `store`, cu `service->update($id, ...)`; flash succes „Modificările au fost salvate.”; redirect `/admin/games/{id}/edit`.
- `delete(int $id)`: `try` `service->delete($id)` → flash succes „Jocul a fost șters.”, redirect `/admin/games`; `catch (GameHasPurchasesException $e)` → flash eroare cu mesajul (propune retragerea), redirect `/admin/games/{id}/edit`.
- `publish(int $id)`: validează `is_published` [`Required`, `InList(['0', '1'])`] „Starea”; `$game = service->setPublished($id, $data['is_published'] === '1')`; flash succes „„{titlu}” este din nou în magazin.” sau „„{titlu}” a fost retras din magazin. Rămâne în bibliotecile cumpărătorilor.”; înapoi (`/admin/games`).
- `deleteScreenshot(int $id)`: `$gameId = service->deleteScreenshot($id)`; flash succes „Captura a fost ștearsă.”; redirect `/admin/games/{gameId}/edit`.

**`GenreAdminController`** (`GenreAdminService $service`, `GenreRepositoryInterface $genres`)
- `index()` → `admin/genres/index` cu `title` = „Genuri”, `genres` = `findAllWithGameCounts()`.
- `store()`: validează `name` [`Required`, `MaxLength(50)`] „Numele genului”; `service->create`; flash succes „Genul „{nume}” a fost adăugat.”; redirect `/admin/genres`.
- `update(int $id)`: aceeași validare; `service->rename($id, $name)`; flash succes „Genul a fost redenumit.”; redirect `/admin/genres`.
- `delete(int $id)`: `try` `service->delete($id)` → flash succes „Genul a fost șters.”; `catch (DomainRuleException $e)` → flash eroare; redirect `/admin/genres`.

**`UserAdminController`** (`UserAdminService $service`, `UserRepositoryInterface $users`)
- `index()` → `admin/users/index` cu `title` = „Utilizatori”, `users` = `findAll()`, `roles` = `UserRole::cases()`, `currentAdminId` = `admin()->id`.
- `changeRole(int $id)`: validează `role` [`Required`, `InList(['user', 'admin'])`] „Rolul”; `$role = UserRole::from($data['role'])`; `try` `$target = service->changeRole(admin(), $id, $role)` → flash succes „Rolul lui {$target->username} este acum „{$role->label()}”.” (rolul **nou**, din `$role`, nu `$target->role`, care este cel vechi); `catch (DomainRuleException $e)` → flash eroare; redirect `/admin/users`.
- `changeStatus(int $id)`: validează `is_active` [`Required`, `InList(['0', '1'])`] „Starea”; `$isActive = $data['is_active'] === '1'`; `try` `$target = service->setActive(admin(), $id, $isActive)` → flash succes ales după `$isActive` (nu după `$target->isActive`): „Contul lui {$target->username} a fost activat.” / „Contul lui {$target->username} a fost dezactivat.”; `catch (DomainRuleException $e)` → flash eroare; redirect `/admin/users`.

**`OrderAdminController`** (`OrderRepositoryInterface $orders`)
- `index()` → `admin/orders/index` cu `title` = „Comenzi”, `orders` = `findAll()`.

---

## 11. Vederi și interfață

### 11.1 Șabloanele și variabilele primite

Toate șabloanele primesc și datele partajate: `currentUser` (`?User`), `cartCount` (`int`), `currentPath` (`string`), plus `title` (`string`). Tipurile sunt din `App\Models`, `App\Support`, `App\Enums`. În descrierile din această secțiune, o cale scrisă direct (de exemplu `href="/store"` sau „formular POST `/cart/add`”) este o prescurtare: în cod se scrie mereu `href="<?= e(url('/store')) ?>"`, respectiv `action="<?= e(url('/cart/add')) ?>"`; imaginile și fișierele statice se scriu cu `asset()`. Variabilele marcate „opțional” se citesc în șablon cu valoarea implicită explicită (`$large ?? false`, `$actionPath ?? null`): o variabilă nedefinită produce un avertisment, pe care `set_error_handler` îl transformă în excepție în timpul dezvoltării (`APP_DEBUG=true`, 6.15); în utilizarea obișnuită (`APP_DEBUG=false`) avertismentul doar se scrie în jurnal, dar greșeala trebuie prinsă înainte, la trecerea cu `APP_DEBUG=true` din 15.8.

| Șablon | Pachet | Variabile proprii |
|---|---|---|
| `layouts/main` | F0A | `content` (`string`, HTML deja randat) |
| `layouts/admin` | F0A | `content` |
| `partials/header` | F0A | — (doar partajate) |
| `partials/footer` | F0A | — |
| `partials/flash` | F0A | — (folosește `flash_messages()`) |
| `partials/logo` | F0A | — |
| `partials/price` | F0A | `game` (`Game`), `large` (`bool`, opțional, implicit `false`) |
| `partials/empty-state` | F0A | `heading` (`string`), `text` (`string`), `actionPath` (`?string`, opțional), `actionLabel` (`?string`, opțional) |
| `partials/game-card` | P1 | `game` (`Game`) |
| `partials/pagination` | P1 | `paginator` (`Paginator`), `filter` (`GameFilter`) |
| `errors/403`, `errors/404`, `errors/500`, `errors/503` | F0A | `status` (`int`), `message` (`string`), `debug` (`?string`) |
| `home/index` | P1 | `featured`, `onSale`, `newest` (`list<Game>`), `genres` (`list<Genre>`) |
| `store/index` | P1 | `games` (`list<Game>`), `genres` (`list<Genre>`), `filter` (`GameFilter`), `paginator` (`Paginator`), `sortOptions` (`list<GameSort>`) |
| `games/show` | P1 | `game` (`Game`), `genres` (`list<Genre>`), `screenshots` (`list<Screenshot>`), `reviews` (`list<Review>`), `summary` (`ReviewSummary`), `purchaseState` (`'guest'`\|`'owned'`\|`'in_cart'`\|`'available'`), `inWishlist` (`bool`), `userReview` (`?Review`), `canReview` (`bool`) |
| `pages/about` | P1 | `allowedDepositsCents` (`list<int>`), `maxBalanceCents` (`int`), `refundDays` (`int`) |
| `auth/login` | P2 | `next` (`string`) |
| `auth/register` | P2 | — |
| `account/show` | P2 | `user` (`User`), `libraryCount` (`int`), `orderCount` (`int`) |
| `wallet/index` | P2 | `balanceCents` (`int`), `transactions` (`list<WalletTransaction>`), `allowedDepositsCents` (`list<int>`), `maxBalanceCents` (`int`) |
| `cart/index` | P3 | `cart` (`Cart`), `balanceCents` (`int`), `canAfford` (`bool`) |
| `library/index` | P3 | `items` (`list<LibraryItem>`), `refundableGameIds` (`list<int>`), `refundDays` (`int`) |
| `wishlist/index` | P3 | `games` (`list<Game>`), `cartGameIds` (`list<int>`) |
| `orders/index` | P3 | `orders` (`list<Order>`) |
| `orders/show` | P3 | `order` (`Order`), `items` (`list<OrderItem>`) |
| `admin/dashboard` | P4 | `userCount`, `gameCount`, `orderCount`, `revenueCents` (`int`), `recentOrders` (`list<Order>`), `topGames` (`list<GameSales>`) |
| `admin/games/index` | P4 | `games` (`list<Game>`), `search` (`string`) |
| `admin/games/form` | P4 | `game` (`?Game`), `genres` (`list<Genre>`), `selectedGenreIds` (`list<int>`), `screenshots` (`list<Screenshot>`), `formAction` (`string`, cale fără bază) |
| `admin/genres/index` | P4 | `genres` (`list<Genre>`, cu `gameCount`) |
| `admin/users/index` | P4 | `users` (`list<User>`), `roles` (`list<UserRole>`), `currentAdminId` (`int`) |
| `admin/orders/index` | P4 | `orders` (`list<Order>`, cu `username`) |

### 11.2 Funcțiile globale din `app/helpers.php` (F0A)

```php
function e(mixed $value): string;                                   // htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); null → ''
function url(string $path = '/', array $query = []): string;        // ViewState::basePath() . $path [. '?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986)]
function asset(string $path): string;                               // ViewState::basePath() . '/' . ltrim($path, '/')
function csrf_field(): string;                                      // <input type="hidden" name="_token" value="...">
function old(string $field, string $default = ''): string;          // valoarea veche (șir) sau $default
/** @param list<string> $default @return list<string> */
function old_list(string $field, array $default = []): array;       // pentru grupuri de bife (genre_ids[]); dacă nu există valori vechi → $default
function field_error(string $field): ?string;                      // mesajul de eroare al câmpului sau null
/** @return list<array{type: string, message: string}> */
function flash_messages(): array;                                   // Session::pullFlashes()
function format_price(int $cents): string;                          // Money::formatPrice ("Gratuit" pentru 0)
function format_money(int $cents): string;                          // Money::format (sold, totaluri, tranzacții)
function format_amount(int $cents): string;                         // Money::formatAmount (valoarea câmpului „price”)
function format_date(DateTimeInterface $date, bool $withTime = false): string;   // "16.12.2026" sau "16.12.2026, 14:05"
function is_current(string $prefix): bool;                          // '/' → doar pagina principală; altfel calea curentă = prefix sau începe cu prefix . '/'
```

Reguli de folosire: `url()` și `asset()` întorc text brut; în atribute se scriu `href="<?= e(url('/store', ['genre' => $genre->slug])) ?>"` (`e()` transformă `&` în `&amp;`). `old()` și `field_error()` întorc text brut, se afișează cu `e()`. `url()` cere o cale care începe cu `/` (poate conține `#fragment` la final).

Marcajul standard al unui câmp (toate formularele):

```php
<div class="form__group">
  <label class="form__label" for="email">E-mail</label>
  <input class="form__input" id="email" name="email" type="email" required maxlength="190"
         value="<?= e(old('email')) ?>"
         <?php if (field_error('email') !== null): ?>aria-invalid="true" aria-describedby="email-error"<?php endif; ?>>
  <?php if (field_error('email') !== null): ?>
    <p class="form__error" id="email-error"><?= e(field_error('email')) ?></p>
  <?php endif; ?>
</div>
```

Câmpurile de parolă nu primesc niciodată `value`. Bifele booleene folosesc perechea `<input type="hidden" name="is_featured" value="0">` + `<input type="checkbox" name="is_featured" value="1">`, ca valoarea să existe și când bifa lipsește.

### 11.3 Layout-uri și navigație (F0A)

**`layouts/main.php`**:

```html
<!DOCTYPE html>
<html lang="ro" class="no-js">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($title) ?> · Stream</title>
  <link rel="icon" href="<?= e(asset('assets/img/favicon.svg')) ?>" type="image/svg+xml">
  <!-- în ordine: base, layout, components, carousel, store, account, commerce -->
  <link rel="stylesheet" href="<?= e(asset('assets/css/base.css')) ?>">
  ...
  <script src="<?= e(asset('assets/js/app.js')) ?>" defer></script>
  <script src="<?= e(asset('assets/js/carousel.js')) ?>" defer></script>
</head>
<body>
  <a class="skip-link" href="#main">Sari la conținut</a>
  <?= $this->partial('partials/header') ?>
  <main id="main" class="site-main">
    <div class="container"><?= $this->partial('partials/flash') ?></div>
    <?= $content ?>
  </main>
  <?= $this->partial('partials/footer') ?>
</body>
</html>
```

`$content` nu trece prin `e()`: este HTML produs de șabloane, în care fiecare valoare a fost deja escapată. Fiecare șablon de pagină își pune singur conținutul într-un `<div class="container">` (sau `container container--narrow` pentru formulare de autentificare și cont).

**`layouts/admin.php`**: același `<head>`, dar cu `base.css`, `layout.css`, `components.css`, `admin.css` și scripturile `app.js`, `admin.js`. Corpul:

```html
<body class="admin-body">
  <a class="skip-link" href="#main">Sari la conținut</a>
  <?= $this->partial('partials/header') ?>
  <div class="admin-layout container">
    <aside class="admin-layout__sidebar">
      <nav class="admin-nav" aria-label="Administrare">
        <ul class="admin-nav__list">
          <!-- Panou (/admin, activ doar când currentPath === '/admin'), Jocuri (/admin/games), Genuri (/admin/genres),
               Utilizatori (/admin/users), Comenzi (/admin/orders), „Înapoi la magazin” (/) -->
          <li><a class="admin-nav__link is-active" href="..." aria-current="page">Panou</a></li>
        </ul>
      </nav>
    </aside>
    <main id="main" class="admin-layout__content">
      <?= $this->partial('partials/flash') ?>
      <?= $content ?>
    </main>
  </div>
  <?= $this->partial('partials/footer') ?>
</body>
```

**`partials/header.php`**:

```html
<header class="site-header">
  <div class="site-header__inner container">
    <a class="site-header__brand" href="<?= e(url('/')) ?>" aria-label="Stream, pagina principală"><?= $this->partial('partials/logo') ?></a>
    <button type="button" class="nav-toggle" data-nav-toggle aria-controls="site-nav" aria-expanded="false" aria-label="Deschide meniul">
      <span class="nav-toggle__bar"></span><span class="nav-toggle__bar"></span><span class="nav-toggle__bar"></span>
    </button>
    <nav class="site-nav" id="site-nav" data-nav aria-label="Navigare principală">
      <ul class="site-nav__list">
        <li class="site-nav__item"><a class="site-nav__link" href="/store">Magazin</a></li>
        ...
      </ul>
    </nav>
  </div>
</header>
```

Elementele listei, în ordine (linkul activ primește `is-active` și `aria-current="page"` când `is_current(cale)`):
- toți: „Magazin” (`/store`), „Despre” (`/about`);
- vizitator: „Autentificare” (`/login`), „Creează cont” (`/register`, cu clasele `btn btn--primary btn--small` în loc de `site-nav__link`);
- autentificat: „Biblioteca” (`/library`), „Dorințe” (`/wishlist`), „Coș” (`/cart`) urmat de `<span class="site-nav__badge" aria-label="{n === 1 ? '1 joc în coș' : '{n} jocuri în coș'}">{n}</span>` dacă `cartCount > 0`, „Portofel” (`/wallet`) urmat de `<span class="site-nav__balance">{format_money(sold)}</span>`, „Contul meu” (`/account`), „Administrare” (`/admin`, doar pentru admin), apoi `<li class="site-nav__item"><form class="site-nav__form" method="post" action="/logout"><?= csrf_field() ?><button type="submit" class="site-nav__button">Deconectare</button></form></li>`.

**`partials/footer.php`**: `<footer class="site-footer"><div class="site-footer__inner container">` cu `<nav aria-label="Linkuri din subsol"><ul class="site-footer__links">` („Magazin”, „Despre”, „Comenzile mele” doar pentru autentificați, „Starea aplicației” → `/health`), `<p class="site-footer__note">Stream este un proiect de facultate la disciplina „Dezvoltarea aplicațiilor WEB”. Toate jocurile sunt fictive, iar plățile sunt simulate.</p>` și `<p class="site-footer__copy">© 2026 Stream</p>`.

**`partials/logo.php`** și **`favicon.svg`**: sigla proprie, SVG inline fără atribut `style` (doar atribute de prezentare: `fill`, `stroke`, `stroke-width`): un pătrat cu colțuri rotunjite (`rx="10"`) umplut cu degradeul violet → roz-coral (`<linearGradient id="logo-gradient">` cu `#A78BFA` → `#FB7185`) și trei valuri paralele de culoarea fundalului (`<path d="M8 22c6-6 10 6 16 0s10 6 16 0" .../>` repetat la y = 16, 22, 28; `fill="none" stroke="#0B1020" stroke-width="3" stroke-linecap="round"`), care se văd ca linii decupate în degrade, viewBox `0 0 48 48`. Lângă semn, în `partials/logo.php`: `<span class="logo__text">Stream</span>`. Marcaj: `<span class="logo"><svg class="logo__mark" ... aria-hidden="true" focusable="false">...</svg><span class="logo__text">Stream</span></span>`.

### 11.4 Vederile parțiale comune

**`partials/price.php`** (F0A):

```html
<p class="<?= e(($large ?? false) ? 'price price--large' : 'price') ?>">
  <!-- doar dacă $game->isOnSale(): -->
  <span class="price__discount badge badge--mint">-<?= e($game->discountPercent) ?>%</span>
  <del class="price__original"><span class="visually-hidden">Preț inițial: </span><?= e(format_money($game->priceCents)) ?></del>
  <!-- mereu: -->
  <span class="<?= e($game->isFree() ? 'price__final price__final--free' : 'price__final') ?>"><?= e(format_price($game->finalPriceCents())) ?></span>
</p>
```

**`partials/empty-state.php`** (F0A): `<section class="empty-state"><h2 class="empty-state__title">{heading}</h2><p class="empty-state__text">{text}</p>` + (dacă `actionPath` nu este `null`; `actionLabel` este atunci obligatoriu) `<a class="btn btn--primary" href="{url(actionPath)}">{actionLabel}</a></section>`.

**`partials/flash.php`** (F0A): dacă `flash_messages()` nu este gol: `<div class="alerts">`, apoi pentru fiecare mesaj `<div class="alert alert--{type}" role="{type === 'error' ? 'alert' : 'status'}"><p class="alert__text">{message}</p><button type="button" class="alert__close" data-dismiss="alert" aria-label="Închide mesajul">&times;</button></div>`. Tipurile posibile: `success`, `error`, `info`.

**`errors/*.php`** (F0A): `<div class="container container--narrow"><section class="error-page"><p class="error-page__code">{status}</p><h1 class="error-page__title">{title}</h1><p class="error-page__text">{message}</p><a class="btn btn--primary" href="{url('/')}">Înapoi la pagina principală</a>` + la 500, dacă `debug !== null`, `<pre class="error-page__debug">{debug}</pre>` + `</section></div>`. Pagina 503 adaugă textul „Dacă rulezi aplicația local: deschide XAMPP Control Panel și apasă Start la modulul MySQL.”

**`partials/game-card.php`** (P1):

```html
<article class="game-card">
  <a class="game-card__link" href="<?= e(url('/games/' . $game->slug)) ?>">
    <img class="game-card__image" src="<?= e(asset($game->coverImage)) ?>" alt="Coperta jocului <?= e($game->title) ?>"
         width="600" height="800" loading="lazy">
    <div class="game-card__body">
      <h3 class="game-card__title"><?= e($game->title) ?></h3>
      <p class="game-card__meta"><?= e($game->developer) ?></p>
    </div>
  </a>
  <div class="game-card__price"><?= $this->partial('partials/price', ['game' => $game]) ?></div>
</article>
```

**`partials/pagination.php`** (P1): se randează doar dacă `$paginator->totalPages() > 1`. `<nav class="pagination" aria-label="Paginare"><ul class="pagination__list">`; „‹ Înapoi” (`rel="prev"`) și „Înainte ›” (`rel="next"`) ca `<a class="pagination__link">` sau, la capete, `<span class="pagination__link pagination__link--disabled" aria-disabled="true">`; câte un `<li class="pagination__item">` pentru fiecare pagină, pagina curentă cu `pagination__link is-current` și `aria-current="page"`. Adresele: `url('/store', $filter->toQuery(['page' => $n]))`.

### 11.5 Conținutul fiecărei pagini

Fiecare pagină are un singur `<h1>` (în `.page-header__title`, în afară de pagina principală și pagina jocului, unde `h1` este în carusel, respectiv în `.game-hero__title`). Tabelele au `<caption>` (poate fi `visually-hidden`), `<thead>`, `<th scope="col">` și stau într-un `<div class="table-wrapper">` (L2). Coloanele cu bani au clasa `table__num`.

**P1**
- `home/index`: (1) `<section class="carousel carousel--hero" ...>` cu jocurile din `featured` (h1 vizual ascuns „Stream — magazinul tău de jocuri” înaintea caruselului); fiecare diapozitiv: imaginea `bannerImage ?? coverImage` cu clasa `carousel__image`, apoi `<div class="carousel__caption">` cu `<h2 class="carousel__caption-title">`, `<p class="carousel__caption-text">` (descrierea scurtă), `partials/price` și `<a class="btn btn--primary" href="/games/{slug}">Vezi jocul</a>`; (2) `<section class="section">` „Oferte” cu `.section__header` (`h2.section__title` + `<a class="section__link" href="/store?sale=1">Toate ofertele</a>`) și `<div class="grid grid--games">` de `partials/game-card`; (3) „Noutăți” la fel, cu linkul `/store?sort=newest`; (4) „Genuri”: `<ul class="tag-list">` cu `<li><a class="tag" href="/store?genre={slug}">{nume}</a></li>`. Secțiunile goale se omit.
- `store/index`: `.page-header` cu h1 „Magazin” și `<p class="page-header__subtitle">` „{n} jocuri găsite”; `<div class="store-layout">` cu `<aside class="store-filters">` și `<section class="store-results">`. Formularul de filtre: `<form class="form store-filters__form" method="get" action="/store">` cu `q` (`type="search"`, eticheta „Caută după titlu”), `genre` (`<select>`; prima opțiune `value=""` „Toate genurile”, apoi genurile după slug), `sale` (bifă `value="1"`, „Doar reduceri”), `sort` (`<select>` din `sortOptions`, `value` = `$sort->value`, textul `label()`), butonul „Aplică filtrele” și linkul „Resetează” (`/store`). Rezultatele: `.grid.grid--games` de carduri sau `partials/empty-state` („Niciun joc nu corespunde filtrelor”, acțiune `/store` „Vezi toate jocurile”), apoi `partials/pagination`.
- `games/show`: (1) dacă `!$game->isPublished`: `<p class="alert alert--warning">Acest joc a fost retras din magazin. Îl vezi pentru că îl deții sau ești administrator.</p>`; (2) `<header class="game-hero">` cu `<img class="game-hero__image">` (banner sau copertă) și `<div class="game-hero__content">` (`h1.game-hero__title`, `p.game-hero__developer` „{dezvoltator} · {editor}”, `tag-list` de genuri cu linkuri `/store?genre=`); (3) `<div class="game-layout">` cu `<div class="game-main">` și `<aside class="game-aside">`. În `game-main`: galeria (`carousel carousel--gallery`, doar dacă există capturi; alt „Captură din {titlu} ({i} din {n})”), `<section class="game-description">` cu `h2` „Despre joc” și câte un `<p>` pentru fiecare element din `descriptionParagraphs()`, `<dl class="game-details">` (`dt.game-details__term` / `dd.game-details__value`: Dezvoltator, Editor, Data lansării), tabelul `table` cu `caption` „Cerințe minime de sistem” și coloanele „Componentă” / „Cerință” (rânduri: Sistem de operare, Procesor, Memorie, Placă video, Spațiu de stocare), secțiunea `soundtrack` (dacă `soundtrackFile !== null`: `h2` „Coloana sonoră”, `<audio class="soundtrack__player" controls preload="none" src="...">Browserul tău nu poate reda fișiere audio.</audio>`). În `game-aside`: `<section class="purchase-box">` cu `partials/price` (`large` = true) și starea: `guest` → `<a class="btn btn--primary btn--block" href="/login?next=/games/{slug}">Autentifică-te pentru a cumpăra</a>`; `owned` → `<p class="purchase-box__state badge badge--success">În bibliotecă</p>` + link „Mergi la bibliotecă”; `in_cart` → `<p class="purchase-box__state badge badge--accent">În coș</p>` + link „Vezi coșul”; `available` → formular POST `/cart/add` cu `game_id`, buton `btn btn--primary btn--block` „Adaugă în coș”. Pentru autentificat care nu deține jocul: formular POST `/wishlist/add` („Adaugă în lista de dorințe”) sau `/wishlist/remove` („Scoate din lista de dorințe”), buton `btn btn--secondary btn--block`. (4) `<section class="reviews" id="reviews">`: `h2` „Recenzii”, `<p class="review-summary">` cu `<span class="review-summary__label">{label()}</span>` și `<span class="review-summary__percent">{percent}% dintre jucători au apreciat jocul ({total} recenzii)</span>` (doar dacă `hasReviews()`); dacă `canReview`: `<form class="form review-form" method="post" action="/games/{slug}/reviews">` cu `<fieldset class="form__fieldset"><legend class="form__legend">Ți-a plăcut jocul?</legend>` + două radio `is_recommended` (`1` „Da, mi-a plăcut”, `0` „Nu mi-a plăcut”, bifat după `old()` sau `userReview`), `textarea` `body` (eticheta „Recenzia ta”, `minlength="10"`, `maxlength="2000"`, conținut `old('body', $userReview?->body ?? '')`), buton „Publică recenzia” sau „Actualizează recenzia”; altfel, pentru autentificat: `<p class="text-muted">Poți scrie o recenzie după ce cumperi jocul.</p>`. Lista: `<ul class="review-list">` cu `<li><article class="review">`: `.review__header` (`.review__author`, `.review__verdict review__verdict--positive|--negative` „I-a plăcut” / „Nu i-a plăcut”, `<time class="review__date" datetime="Y-m-d">` + „(editată)” dacă `isEdited()`), `<p class="review__body">{nl2br(e(body))}</p>`, `.review__actions` cu formularul POST `/reviews/{id}/delete` (`data-confirm="Ștergi această recenzie?"`, buton `btn btn--ghost btn--small` „Șterge”) afișat doar autorului sau unui administrator. Fără recenzii: `<p class="text-muted">Nicio recenzie încă.</p>`.
- `pages/about`: `.page-header` „Despre Stream”; `<div class="prose">` cu secțiunile „Ce este Stream” (proiect de facultate, jocuri fictive), „Cum cumperi” (coș → portofel → bibliotecă) și „Reguli de plată și de rambursare” cu tabelul `table` (caption „Reguli de plată și de rambursare”; coloanele „Regulă” / „Detalii”; rândurile: Adăugare de fonduri — „{20, 50, 100 sau 250 lei}, simulare fără plată reală”; Sold maxim — `format_money(maxBalanceCents)`; Plata — „din portofel, la finalizarea comenzii”; Jocuri gratuite — „trec prin coș, cu total 0 lei”; Rambursare — „în {refundDays} zile de la cumpărare, numai dacă jocul nu a fost descărcat”; Recenzii — „doar pentru jocurile din bibliotecă, câte una pe joc”); linkuri către `/store`, `/register`, `/library`.

**P2**
- `auth/login`: `<div class="container container--narrow"><section class="auth-card">` cu `h1.auth-card__title` „Autentificare” (mesajul „E-mail sau parolă incorectă.” vine ca flash, afișat de layout, 10.2); formular POST `/login`: `email`, `password`, `<input type="hidden" name="next" value="{next}">`, buton `btn btn--primary btn--block` „Intră în cont”; `<p class="auth-card__footer">Nu ai cont? <a href="/register">Creează unul</a>.</p>`; nota „Cont demo: jucator@stream.test / parola1234” în `p.form__hint`.
- `auth/register`: aceeași structură; câmpurile `username`, `email`, `password` (cu `p.form__hint` „Cel puțin 8 caractere, cu cel puțin o literă și o cifră.”), `password_confirmation`; buton „Creează contul”; link spre `/login`.
- `account/show`: `.page-header` „Contul meu”; `<div class="account-grid">` cu două `<section class="account-card">`: (1) `h2.account-card__title` „Datele contului” + `<dl class="account-summary">` (Nume de utilizator, E-mail, Rol `role->label()`, Membru din `format_date(createdAt)`, Jocuri în bibliotecă `libraryCount`, Comenzi `orderCount`) + linkuri „Biblioteca”, „Comenzile mele”, „Portofelul”; (2) „Schimbă parola”: formular POST `/account/password` cu `current_password`, `new_password`, `new_password_confirmation`, buton „Schimbă parola”.
- `wallet/index`: `.page-header` „Portofel”; `<section class="wallet-balance">` cu `<p class="wallet-balance__label">Sold disponibil</p><p class="wallet-balance__amount">{format_money}</p>`; `<p class="alert alert--info simulation-note">Plățile sunt simulate: nu se folosește niciun card și nu se transferă bani reali.</p>`; formular POST `/wallet/deposit`: `<fieldset class="form__fieldset deposit-options"><legend class="form__legend">Alege suma</legend>` cu câte un `<label class="deposit-option"><input class="deposit-option__input" type="radio" name="amount" value="20" required><span class="deposit-option__label">20,00 lei</span></label>` pentru fiecare sumă; `p.form__hint` „Soldul maxim este {format_money(max)}.”; buton „Adaugă fonduri”. Apoi tabelul `table` „Istoricul tranzacțiilor” (Data, Tip `type->label()`, Descriere, Sumă cu `amount--positive` / `amount--negative` și semn explicit) sau `empty-state` „Nicio tranzacție încă”.

**P3**
- `cart/index`: exemplul din 3.5, plus `<aside class="cart-summary">` cu `h2` „Sumar”, rândurile `<p class="cart-summary__row">` „Jocuri: {count}”, „Sold disponibil: {format_money}”, `<p class="cart-summary__total">Total: {format_price(total)}</p>` (`total` = `$cart->totalCents()`); dacă `!canAfford`: `<p class="alert alert--warning">Sold insuficient. <a href="/wallet">Adaugă fonduri</a>.</p>`; formular POST `/cart/checkout` cu `data-confirm` = (dacă `total > 0`) „Confirmi plata de {format_money(total)} din portofel?”, altfel „Confirmi comanda? Jocurile din coș sunt gratuite.”, și butonul `btn btn--primary btn--block` „Finalizează comanda”.
- `library/index`: `.page-header` „Biblioteca mea” + subtitlul „Poți cere rambursarea în {refundDays} zile de la cumpărare, dacă nu ai descărcat jocul.”; `<ul class="library-grid">` cu `<li class="library-item">`: `img.library-item__image`, `.library-item__body` (`h2.library-item__title` cu link la pagina jocului, `p.library-item__meta` „Adăugat pe {data} · Plătit {format_price(paidCents)}”, insignele `badge--muted` „Retras din magazin” dacă `!isPublished`, `badge--success` „Descărcat” dacă `wasDownloaded()`, `badge--accent` „Rambursabil” dacă id-ul este în `refundableGameIds`), `.library-item__actions` cu formularul POST `/library/{slug}/download` (buton `btn btn--primary btn--small` „Descarcă”, `p.library-item__refund-note` „Descărcarea anulează dreptul de rambursare.” când jocul este rambursabil) și, dacă e rambursabil, formularul POST `/library/{slug}/refund` cu `data-confirm="Rambursezi „{titlu}”? Jocul va ieși din bibliotecă."` și butonul `btn btn--danger btn--small` „Cere rambursarea”. Bibliotecă goală: `empty-state` („Biblioteca ta este goală”, `/store`, „Descoperă jocuri”).
- `wishlist/index`: `.page-header` „Lista de dorințe”; `<ul class="wishlist-list">` cu `<li class="wishlist-item">`: `img.wishlist-item__image`, `.wishlist-item__info` (link `wishlist-item__title`, `partials/price`), `.wishlist-item__actions`: dacă id-ul este în `cartGameIds` → `<a class="btn btn--secondary btn--small" href="/cart">În coș</a>`, altfel formular POST `/cart/add` („Adaugă în coș”); formular POST `/wishlist/remove` („Elimină”, `btn btn--ghost btn--small`). Listă goală: `empty-state`.
- `orders/index`: tabelul „Comenzile mele” (Comanda — link `#{id}` la `/orders/{id}`; Data; Jocuri `itemCount`; Total `format_price`) sau `empty-state`.
- `orders/show`: `<dl class="order-summary">` (Data, Total) și tabelul „Jocurile din comandă” (Joc — link la pagina jocului; Preț plătit; Stare: `badge--warning` „Rambursat pe {data}” sau `badge--success` „Activ”); link „Înapoi la comenzi”.

**P4** (toate în `layouts/admin`)
- `admin/dashboard`: `<div class="admin-stats">` cu patru `<section class="stat-card"><h2 class="stat-card__label">Utilizatori</h2><p class="stat-card__value">{n}</p></section>` (Utilizatori, Jocuri, Comenzi, Încasări fără rambursări cu `format_money`); tabelul „Ultimele comenzi” (#, Utilizator, Data, Jocuri, Total); tabelul „Cele mai vândute jocuri” (Joc, Vânzări, Încasări).
- `admin/games/index`: `<div class="admin-toolbar">` cu formularul GET `/admin/games` (`q`, „Caută”) și `<a class="btn btn--primary" href="/admin/games/create">Adaugă un joc</a>`; tabelul „Jocuri” (Copertă `img.admin-thumb`, Titlu, Preț final, Reducere, Stare `badge--success` „Publicat” / `badge--muted` „Retras”, Recomandat „Da/Nu”, Acțiuni: „Editează”, „Vezi”, formularul POST `/admin/games/{id}/publish` cu `is_published` = `0` „Retrage” sau `1` „Publică”).
- `admin/games/form`: `<form class="form admin-form" method="post" action="{formAction}" enctype="multipart/form-data">` cu `<fieldset class="form__fieldset admin-form__section">`: „Date generale” (`title`, `short_description` textarea, `description` textarea cu `p.form__hint` „Paragrafele se despart printr-un rând liber.”, `price` text cu `inputmode="decimal"` și `value` = `old('price', $game ? format_amount($game->priceCents) : '')`, `discount_percent` number 0–90, `developer`, `publisher`, `release_date` date) în `<div class="admin-form__grid">`; „Genuri” (`<div class="form__checks">` de `<label class="form__check"><input type="checkbox" name="genre_ids[]" value="{id}">{nume}</label>`, bifate după `old_list('genre_ids', $selectedGenreIds ca șiruri)`; eroarea `field_error('genre_ids')`); „Cerințe minime de sistem” (`min_os`, `min_processor`, `min_memory`, `min_graphics`, `min_storage`); „Imagini și sunet” (`cover` cu `accept="image/jpeg,image/png,image/webp"`, `data-preview-input`, `data-preview-target="cover-preview"` și `<img class="media-preview__image" id="cover-preview" alt="Previzualizarea copertei" ...>` — `hidden` dacă nu există copertă; `banner` la fel cu `banner-preview`; `soundtrack` cu `accept="audio/mpeg"`; `screenshots[]` cu `multiple`; `p.form__hint` „JPEG, PNG sau WebP de cel mult 4 MB; MP3 de cel mult 6 MB; cel mult 6 capturi odată.”; la editare `required` lipsește de pe `cover`); „Publicare” (perechile ascuns + bifă pentru `is_featured` „Recomandat pe pagina principală” și `is_published` „Publicat în magazin”, implicit bifat la creare); butonul „Salvează”. **În afara** formularului principal (formularele nu se pot imbrica): la editare, `<section class="admin-form__section">` „Capturi existente” cu `<ul class="screenshot-grid">` de `<li class="screenshot-grid__item"><img class="screenshot-grid__image">` + formular POST `/admin/screenshots/{id}/delete` (`data-confirm`), și `<section class="danger-zone">` cu formularul POST `/admin/games/{id}/delete` (`data-confirm="Ștergi definitiv „{titlu}”?"`, `btn btn--danger`).
- `admin/genres/index`: dacă `field_error('name')`: `p.alert.alert--error` deasupra tabelului (singurul loc în care apare eroarea câmpului `name`, oricare formular a greșit); formular POST `/admin/genres` (`name` cu `id="genre-name-new"` și `value` = `old('name')`, „Adaugă genul”); tabelul „Genuri” (Nume — formular inline POST `/admin/genres/{id}` cu `input name="name"`, `id="genre-name-{id}"`, eticheta `visually-hidden` „Numele genului {nume}”, `value` = mereu `$genre->name` (fără `old()`), și buton „Redenumește”; Slug; Jocuri `gameCount`; Acțiuni: formular POST `/admin/genres/{id}/delete` cu `data-confirm`, doar dacă `gameCount === 0`, altfel `span.text-muted` „Are jocuri”).
- `admin/users/index`: tabelul „Utilizatori” (Utilizator, E-mail, Rol, Stare `badge--success` „Activ” / `badge--danger` „Dezactivat”, Sold, Înregistrat, Acțiuni). Pe rândul `currentAdminId` acțiunile sunt înlocuite cu `span.text-muted` „Contul tău”. Altfel: formular POST `/admin/users/{id}/role` cu `<select name="role" id="user-role-{id}">` (eticheta `visually-hidden` „Rolul lui {username}”; opțiunile din `roles`, `value` / `label()`) și buton „Schimbă rolul”; formular POST `/admin/users/{id}/status` cu `is_active` ascuns = `0` „Dezactivează” (`btn--danger`, `data-confirm`) sau `1` „Activează”. Pe rândurile de tabel, id-urile câmpurilor au mereu sufixul id-ului înregistrării, ca să rămână unice în pagină.
- `admin/orders/index`: tabelul „Toate comenzile” (#, Utilizator, Data, Jocuri, Total) sau `empty-state`.

### 11.6 Variabilele CSS (`base.css`, `:root`)

| Variabilă | Valoare | Folosire |
|---|---|---|
| `--color-bg` | `#0B1020` | fundal bleumarin-cerneală |
| `--color-bg-elevated` | `#111833` | antet, subsol, bara laterală admin |
| `--color-surface` | `#172042` | carduri, casete, câmpuri |
| `--color-surface-hover` | `#1E2A55` | hover pe carduri și rânduri |
| `--color-border` | `#2A3766` | chenare |
| `--color-text` | `#E8ECF8` | text principal |
| `--color-text-muted` | `#A3ACC9` | text secundar |
| `--color-accent-start` | `#A78BFA` | violet (începutul degradeului) |
| `--color-accent-end` | `#FB7185` | roz-coral (sfârșitul degradeului) |
| `--gradient-accent` | `linear-gradient(135deg, var(--color-accent-start), var(--color-accent-end))` | butonul principal, sigla, insigne de accent |
| `--color-on-accent` | `#0B1020` | text pe degrade (contrast ≥ 7:1) |
| `--color-mint` | `#2DD4BF` | turcoaz-mentă: prețuri, reduceri, sume pozitive |
| `--color-success` | `#34D399` | |
| `--color-danger` | `#F87171` | |
| `--color-warning` | `#FBBF24` | |
| `--color-info` | `#60A5FA` | |
| `--color-focus` | `#FDE68A` | conturul de focus (vizibil pe orice fundal) |
| `--font-sans` | `system-ui, -apple-system, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif` | fonturile sistemului |
| `--font-mono` | `ui-monospace, "Cascadia Mono", Consolas, monospace` | cheia de licență, depanare |
| `--font-size-sm` / `--font-size-base` / `--font-size-lg` / `--font-size-xl` / `--font-size-2xl` / `--font-size-3xl` | `0.875rem` / `1rem` / `1.125rem` / `1.5rem` / `2rem` / `2.5rem` | |
| `--space-1` … `--space-8` | `0.25rem`, `0.5rem`, `0.75rem`, `1rem`, `1.5rem`, `2rem`, `3rem`, `4rem` | spațieri |
| `--radius-sm` / `--radius-md` / `--radius-lg` / `--radius-pill` | `6px` / `10px` / `16px` / `999px` | |
| `--shadow-card` | `0 8px 24px rgb(0 0 0 / 0.35)` | |
| `--container-max` | `1200px` | lățimea maximă a conținutului |
| `--header-height` | `64px` | |
| `--transition-fast` | `150ms ease` | |

Nicio altă culoare literală în afara lui `base.css` (excepții: sigla SVG și umbra din `--shadow-card`). Nu se calculează variante de culoare (`color-mix`, `filter`): se folosesc doar variabilele de mai sus.

### 11.7 Puncte de rupere (mobile first, L3)

Stilurile de bază sunt pentru telefon; se adaugă reguli cu `@media (min-width: 600px)` (telefon mare / tabletă îngustă), `@media (min-width: 900px)` (tabletă / laptop mic: meniul complet în antet, coloane laterale) și `@media (min-width: 1200px)` (ecran lat). Variabilele CSS nu pot fi folosite în media queries, de aceea valorile se scriu literal și sunt doar acestea trei. Plus `@media (prefers-reduced-motion: reduce)` în `base.css` și `carousel.css`.

Comportamente obligatorii: sub 900 px meniul este ascuns după butonul hamburger (doar dacă JavaScript rulează: `.js .site-nav`); fără JavaScript, navigația rămâne vizibilă, pe rânduri; grilele de jocuri folosesc `repeat(auto-fill, minmax(min(100%, 200px), 1fr))`; `.store-layout`, `.game-layout`, `.cart-layout`, `.admin-layout` sunt o coloană sub 900 px și două coloane de la 900 px; tabelele late stau în `.table-wrapper` (`overflow-x: auto`); imaginile au `max-width: 100%`, `height: auto`, iar cele cu raport fix folosesc `aspect-ratio` + `object-fit: cover`.

### 11.8 Vocabularul de clase CSS, pe fișiere

Clasele de stare comune: `is-active` (link de navigație curent), `is-open` (meniu deschis), `is-current` (pagina curentă în paginare). Clasa `js` / `no-js` pe `<html>`. Un pachet folosește liber clasele din `base.css`, `layout.css`, `components.css` și le definește pe ale lui numai în fișierul lui.

**`base.css` (F0A)**: variabilele din 11.6; reset (`*, *::before, *::after { box-sizing: border-box; }`, marginile elementelor); `html`, `body` (fundal, font, `line-height: 1.6`), `h1`–`h4`, `p`, `a` (culoare `--color-accent-start`, subliniere la hover), `img`, `svg`, `table`, `code`, `pre`, `del`, `:focus-visible` (`outline: 3px solid var(--color-focus); outline-offset: 2px`), `::selection`, `[hidden] { display: none !important; }` (singura excepție permisă de la interdicția `!important`, 3.1 regula 15: atributul `hidden` este mecanismul prin care JavaScript-ul exprimă starea fără stiluri inline — controalele caruselului, butonul toggle, previzualizarea imaginii, 11.9, 11.10 —, iar regula implicită a browserului ar pierde în fața oricărei clase care setează `display`, de exemplu `.carousel__controls { display: flex; }`); utilitare: `.visually-hidden`, `.skip-link` (vizibil doar la focus), `.text-muted`, `.text-small`, `.stack` (grilă verticală cu `gap: var(--space-4)`), `.cluster` (flex cu `flex-wrap: wrap` și `gap`), `.prose` (lățime de citire `max-width: 70ch`).

**`layout.css` (F0A)**: `.container`, `.container--narrow` (`max-width: 32rem`), `.site-header`, `.site-header__inner`, `.site-header__brand`, `.logo`, `.logo__mark`, `.logo__text`, `.nav-toggle`, `.nav-toggle__bar`, `.site-nav`, `.site-nav.is-open`, `.site-nav__list`, `.site-nav__item`, `.site-nav__link`, `.site-nav__link.is-active`, `.site-nav__badge`, `.site-nav__balance`, `.site-nav__form`, `.site-nav__button`, `.site-main`, `.page-header`, `.page-header__title`, `.page-header__subtitle`, `.page-header__actions`, `.section`, `.section__header`, `.section__title`, `.section__link`, `.grid`, `.grid--games`, `.site-footer`, `.site-footer__inner`, `.site-footer__links`, `.site-footer__note`, `.site-footer__copy`, `.admin-body`, `.admin-layout`, `.admin-layout__sidebar`, `.admin-layout__content`, `.admin-nav`, `.admin-nav__list`, `.admin-nav__link`, `.admin-nav__link.is-active`, `.error-page`, `.error-page__code`, `.error-page__title`, `.error-page__text`, `.error-page__debug`. Antetul este `position: sticky; top: 0`.

**`components.css` (F0A)**: butoane `.btn`, `.btn--primary` (degrade, text `--color-on-accent`), `.btn--secondary` (chenar accent), `.btn--ghost`, `.btn--danger`, `.btn--small`, `.btn--block`, `.btn:disabled`; formulare `.form`, `.form--inline`, `.form__group`, `.form__label`, `.form__input` (pentru `input`, `select`, `textarea`), `.form__textarea`, `.form__select`, `.form__hint`, `.form__error`, `.form__input[aria-invalid="true"]`, `.form__check`, `.form__checks` (grilă `auto-fill`), `.form__fieldset`, `.form__legend`, `.form__actions` (rândul cu butoanele de trimitere ale oricărui formular cu mai multe câmpuri); tabele `.table-wrapper`, `.table`, `.table__num` (aliniere la dreapta, `font-variant-numeric: tabular-nums`), `.table__actions` (celula cu formularele de acțiune din tabelele admin); mesaje `.alerts`, `.alert`, `.alert--success`, `.alert--error`, `.alert--info`, `.alert--warning`, `.alert__text`, `.alert__close`; insigne `.badge`, `.badge--accent`, `.badge--mint`, `.badge--muted`, `.badge--success`, `.badge--danger`, `.badge--warning`; etichete `.tag-list`, `.tag`; prețuri `.price`, `.price--large`, `.price__original`, `.price__final`, `.price__final--free`, `.price__discount`; sume `.amount--positive` (mentă), `.amount--negative` (roșu); paginare `.pagination`, `.pagination__list`, `.pagination__item`, `.pagination__link`, `.pagination__link.is-current`, `.pagination__link--disabled`; stări goale `.empty-state`, `.empty-state__title`, `.empty-state__text`.

**`carousel.css` (P1)**: `.carousel`, `.carousel--hero`, `.carousel--gallery`, `.carousel__viewport`, `.carousel__track` (`display: flex; overflow-x: auto; scroll-snap-type: x mandatory; scroll-behavior: smooth; position: relative; list-style: none; margin: 0; padding: 0; scrollbar-width: none`), `.carousel__slide` (`flex: 0 0 100%; scroll-snap-align: start`), `.carousel__image` (`aspect-ratio: 16 / 9; object-fit: cover; width: 100%`), `.carousel__caption`, `.carousel__caption-title`, `.carousel__caption-text`, `.carousel__controls`, `.carousel__button`, `.carousel__button--prev`, `.carousel__button--next`, `.carousel__dots`, `.carousel__dot`, `.carousel__dot[aria-current="true"]`, `.carousel__toggle`.

**`store.css` (P1)**: `.game-card`, `.game-card__link`, `.game-card__image` (`aspect-ratio: 3 / 4; object-fit: cover`), `.game-card__body`, `.game-card__title`, `.game-card__meta`, `.game-card__price`; `.store-layout`, `.store-filters`, `.store-filters__form`, `.store-results`; `.game-hero`, `.game-hero__image`, `.game-hero__content`, `.game-hero__title`, `.game-hero__developer`; `.game-layout`, `.game-main`, `.game-aside` (`position: sticky` de la 900 px), `.purchase-box`, `.purchase-box__state`; `.game-description`, `.game-details`, `.game-details__term`, `.game-details__value`; `.soundtrack`, `.soundtrack__player`; `.reviews`, `.review-summary`, `.review-summary__label`, `.review-summary__percent`, `.review-form`, `.review-list`, `.review`, `.review__header`, `.review__author`, `.review__verdict`, `.review__verdict--positive`, `.review__verdict--negative`, `.review__date`, `.review__body`, `.review__actions`.

**`account.css` (P2)**: `.auth-card`, `.auth-card__title`, `.auth-card__footer`, `.account-grid`, `.account-card`, `.account-card__title`, `.account-summary`, `.wallet-balance`, `.wallet-balance__label`, `.wallet-balance__amount`, `.simulation-note`, `.deposit-options` (grilă), `.deposit-option`, `.deposit-option__input` (vizual ascuns, dar focusabil), `.deposit-option__label` (stilul „bifat” prin `.deposit-option__input:checked + .deposit-option__label` și `:focus-visible + ...`).

**`commerce.css` (P3)**: `.cart-layout`, `.cart-list`, `.cart-item`, `.cart-item__image`, `.cart-item__info`, `.cart-item__title`, `.cart-item__actions`, `.cart-summary`, `.cart-summary__row`, `.cart-summary__total`; `.library-grid`, `.library-item`, `.library-item__image`, `.library-item__body`, `.library-item__title`, `.library-item__meta`, `.library-item__actions`, `.library-item__refund-note`; `.wishlist-list`, `.wishlist-item`, `.wishlist-item__image`, `.wishlist-item__info`, `.wishlist-item__title`, `.wishlist-item__actions`; `.order-summary`.

**`admin.css` (P4)**: `.admin-stats`, `.stat-card`, `.stat-card__label`, `.stat-card__value`, `.admin-toolbar`, `.admin-thumb`, `.admin-form`, `.admin-form__section`, `.admin-form__grid`, `.media-preview__image`, `.screenshot-grid`, `.screenshot-grid__item`, `.screenshot-grid__image`, `.danger-zone`.

### 11.9 Contractul caruselului (P1: `carousel.js` + `carousel.css`)

Marcaj obligatoriu (folosit identic pe pagina principală și în galerie):

```html
<section class="carousel carousel--hero" data-carousel data-carousel-autoplay="6000"
         aria-roledescription="carusel" aria-label="Jocuri recomandate">
  <div class="carousel__viewport">
    <ul class="carousel__track" data-carousel-track tabindex="0">
      <li class="carousel__slide" data-carousel-slide role="group" aria-roledescription="diapozitiv" aria-label="1 din 5">
        ... imagine + conținut ...
      </li>
    </ul>
  </div>
  <div class="carousel__controls" data-carousel-controls hidden>
    <button type="button" class="carousel__button carousel__button--prev" data-carousel-prev aria-label="Diapozitivul anterior">‹</button>
    <div class="carousel__dots" data-carousel-dots></div>
    <button type="button" class="carousel__button carousel__button--next" data-carousel-next aria-label="Diapozitivul următor">›</button>
    <button type="button" class="carousel__toggle" data-carousel-toggle aria-label="Oprește derularea automată">❚❚</button>
  </div>
</section>
```

- Galeria jocului: `class="carousel carousel--gallery"`, `aria-label="Capturi din {titlu}"`, **fără** `data-carousel-autoplay` și fără butonul `data-carousel-toggle`.
- Fără JavaScript: controalele rămân `hidden`, iar pista se derulează orizontal cu scroll-snap (mouse, tastatură, glisare).
- `carousel.js` (IIFE, `defer`), pentru fiecare `[data-carousel]`:
  1. citește diapozitivele; dacă sunt mai puțin de 2, nu face nimic;
  2. scoate `hidden` de pe `[data-carousel-controls]`; creează în `[data-carousel-dots]` câte un `<button type="button" class="carousel__dot" aria-label="Diapozitivul {i} din {n}">`; punctul activ are `aria-current="true"`;
  3. `goTo(i)`: indice circular (`(i + n) % n`), `track.scrollTo({ left: slide.offsetLeft, behavior: reduceMotion ? 'auto' : 'smooth' })`, actualizează punctele;
  4. ascultă `scroll` pe pistă (cu o întârziere scurtă, ~100 ms) și recalculează indicele cu `Math.round(track.scrollLeft / track.clientWidth)` — astfel glisarea pe ecrane tactile (derulare nativă cu snap) actualizează punctele;
  5. `keydown` pe rădăcină: `ArrowLeft` → anterior, `ArrowRight` → următor (`preventDefault`);
  6. redare automată doar dacă `data-carousel-autoplay` > 0 și `matchMedia('(prefers-reduced-motion: reduce)')` nu se potrivește (altfel butonul toggle se ascunde): `setInterval(next, ms)`; pauză la `mouseenter` și `focusin`, reluare la `mouseleave` și `focusout` (dacă utilizatorul nu a oprit-o); pauză când `document.hidden`; butonul toggle oprește/pornește definitiv și își schimbă `aria-label` („Oprește derularea automată” / „Pornește derularea automată”) și textul (`❚❚` / `▶`).
- Nicio variabilă globală, niciun stil scris din JavaScript (CSP): starea se exprimă doar prin atribute (`aria-current`, `hidden`).

### 11.10 Atributele `data-*` și scripturile

| Atribut | Pe ce element | Script | Comportament |
|---|---|---|---|
| `data-nav-toggle` | butonul hamburger (`aria-controls="site-nav"`) | `app.js` | comută `is-open` pe `[data-nav]`, `aria-expanded` și `aria-label` („Deschide meniul” / „Închide meniul”); `Escape` închide meniul |
| `data-nav` | `<nav class="site-nav">` | `app.js` | ținta butonului |
| `data-dismiss="alert"` | butonul `.alert__close` | `app.js` | elimină `.alert` cel mai apropiat (`closest`) |
| `data-confirm="Mesaj"` | un `<form>` | `app.js` | la `submit`: dacă `!window.confirm(mesaj)` → `preventDefault()` (ascultător delegat pe `document`) |
| `data-carousel`, `data-carousel-autoplay`, `data-carousel-track`, `data-carousel-slide`, `data-carousel-controls`, `data-carousel-prev`, `data-carousel-next`, `data-carousel-dots`, `data-carousel-toggle` | vezi 11.9 | `carousel.js` | vezi 11.9 |
| `data-preview-input` + `data-preview-target="{id}"` | `<input type="file">` (copertă, banner) | `admin.js` | la `change`: dacă există un fișier, `img.src = URL.createObjectURL(fișier)` (URL-ul anterior se eliberează cu `revokeObjectURL`) și `img.hidden = false`; CSP permite `img-src blob:` exact pentru asta |

În plus, prima instrucțiune din `app.js` înlocuiește clasa `no-js` cu `js` pe `<html>` (CSS-ul ascunde meniul mobil doar când JavaScript rulează).

---

## 12. Securitate: reguli verificabile

Fiecare regulă se poate verifica fie prin cod (grep, test), fie în browser. Comenzile de verificare sunt în secțiunea 15.

**CSRF (L10, L11)**
1. Fiecare `<form method="post">` din `app/Views` are `<?= csrf_field() ?>` ca prim copil.
2. `Application::handle` apelează `Csrf::validate($request->input('_token'))` pentru **orice** POST, înaintea verificării accesului și a controllerului; niciun controller nu verifică singur tokenul.
3. Tokenul are 32 de octeți din `random_bytes`, se compară cu `hash_equals` și se regenerează la login și logout.
4. Nicio acțiune care modifică starea nu este pe GET (deconectarea și descărcarea sunt POST).
5. Cookie-ul de sesiune are `SameSite=Lax`.

**XSS (L4, L11)**
6. Orice `<?= ... ?>` din vederi trece prin `e()`, cu excepțiile permise: `$content` în layout-uri, `$this->partial(...)`, `csrf_field()`, `nl2br(e(...))`.
7. Textele lungi ale utilizatorilor (recenzii) se afișează cu `nl2br(e(...))`; descrierile jocurilor, paragraf cu paragraf, cu `e()`.
8. Nu există atribute `style`, `on*=` și nici `<script>` fără `src` în vederi.
9. Fiecare răspuns generat de aplicație are antetul `Content-Security-Policy: default-src 'self'; img-src 'self' blob:; object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'none'`, plus `X-Content-Type-Options: nosniff`, `Referrer-Policy: same-origin`, `X-Frame-Options: DENY`. Fișierele din `public/uploads`, servite direct de Apache, primesc din `public/uploads/.htaccess` (13.8) `X-Content-Type-Options: nosniff` și `Content-Security-Policy: default-src 'none'; sandbox` (un fișier încărcat nu poate fi interpretat ca pagină cu scripturi).
10. JavaScript-ul nu folosește `innerHTML`, `outerHTML`, `insertAdjacentHTML` sau `eval`.

**SQL Injection (L9, L11)**
11. SQL apare numai în `app/Repositories` (și în `database/*.sql`, `bin/install.php`, `bin/build-seed.php`; în `app/Core/Database.php` doar `SET SESSION sql_mode = ...` cu constanta `SQL_MODE`, `SET time_zone = ?` și `SELECT 1`).
12. Orice interogare cu date variabile folosește `prepare` + parametri `?` legați; singurele fragmente concatenate în SQL sunt constante private ale depozitelor (de exemplu `GAME_COLUMNS`, `REVIEW_SELECT`, `LIBRARY_SELECT`, `USER_COLUMNS`), `Database::SQL_MODE`, clauza `WHERE` construită din fragmente fixe de `search`/`countSearch`, rezultatul lui `orderByClause()` (listă albă prin `match` pe `GameSort`) și șirul de `?` generat pentru `IN (...)`; niciodată o valoare venită din cerere.
13. `LIMIT` și `OFFSET` se leagă ca `PDO::PARAM_INT`; `PDO::ATTR_EMULATE_PREPARES` este `false`.
14. Termenul din `LIKE` trece prin `likePattern()` (`ESCAPE '!'`).
15. `bin/install.php` validează numele bazei cu `/^[A-Za-z0-9_]+$/` înainte de `CREATE DATABASE` (un identificator nu poate fi parametru legat).

**Parole și autentificare (L10, L11)**
16. Parolele se salvează doar ca hash bcrypt cu cost 12 (`PasswordHasher::DEFAULT_COST`); verificarea cu `password_verify`; rehash automat la login dacă `password_needs_rehash`.
17. Parola are între 8 caractere și 72 de octeți (limita bcrypt), cel puțin o literă și o cifră; nu se face `trim` pe parole; parolele nu ajung în valorile vechi, în URL sau în jurnal (`zend.exception_ignore_args = 1` setat în `Application::boot`, deci urmele de apel nu conțin argumentele metodelor).
18. La autentificare eșuată mesajul este același pentru e-mail inexistent și pentru parolă greșită: „E-mail sau parolă incorectă.” (Pagina de înregistrare spune însă, prin natura ei, că un e-mail este deja folosit; de aceea nu încercăm să ascundem existența conturilor și prin durata răspunsului, vezi 16.)
19. După 5 eșecuri în 15 minute pentru aceeași pereche e-mail + IP, autentificarea este refuzată (chiar și cu parola corectă) până expiră fereastra. Numărarea urmată de înregistrarea eșecului nu este atomică: cereri trimise în paralel pot depăși pragul cu câteva încercări (acceptat).
20. `session_regenerate_id(true)` la login, la logout și la schimbarea parolei; sesiunea folosește `use_strict_mode`, `use_only_cookies`, cookie `HttpOnly`, `Secure` sub HTTPS, nume propriu `STREAMSESSID`.
21. Un cont dezactivat nu se poate autentifica, iar o sesiune deja deschisă se închide la următoarea cerere.

**Autorizare (L10, L11, L14)**
22. Fiecare rută declară nivelul de acces în `config/routes.php`; nu există rute fără nivel.
23. Vizitator pe rută `user`/`admin` → redirect la `/login?next=...` (cazul 401); utilizator fără rol pe rută `admin` → 403; `AdminController` repetă verificarea în constructor.
24. Datele personale se citesc și se modifică doar cu `user_id = ?` legat la utilizatorul din sesiune (coș, dorințe, bibliotecă, comenzi, portofel, editarea recenziei), cu excepțiile din 3.1, regula 11, unde proprietarul este verificat înainte în același flux; id-ul utilizatorului nu vine niciodată din formular.
25. Comanda altui utilizator și descărcarea unui joc nedeținut dau 404 (nu confirmăm existența resursei).
26. Ștergerea unei recenzii: doar autorul sau un administrator (altfel 403).
27. Un administrator nu își poate schimba propriul rol sau starea; aplicația păstrează cel puțin un administrator activ.

**Fișiere încărcate (L1, L11)**
28. Tipul se verifică pe conținut (`finfo` + `getimagesize` pentru imagini), nu după extensie sau după `Content-Type` trimis de browser.
29. Limite: imagini ≤ 4 MB, MP3 ≤ 6 MB, cel mult `GameUploads::MAX_SCREENSHOTS` capturi pe trimitere.
30. Numele salvat este aleator (32 de caractere hex) cu extensia dedusă din tipul real; numele clientului nu se folosește la salvare.
31. `public/uploads/.htaccess` interzice executarea fișierelor `.php`, `.phtml`, `.phar` și listarea folderului și trimite `nosniff` + `Content-Security-Policy: default-src 'none'; sandbox` (regula 9); `FileUploader::delete` acceptă doar căi `uploads/<hex>.<ext>`.

**Redirecturi, configurare, erori (L10, L11, L13)**
32. Parametrul `next` și `Referer` trec prin `RedirectGuard::safePath` (doar căi relative interne).
33. Secretele (`APP_KEY`, datele de conectare) stau în `.env`, care este în `.gitignore`; `.env.example` nu conține valori secrete; `APP_KEY` este generat aleator la instalare (`bin2hex(random_bytes(32))`).
34. Cu `APP_DEBUG=false`, utilizatorul nu vede mesaje tehnice, trasee de apel sau SQL; detaliile ajung în `storage/logs/app.log`.
35. `.htaccess` din rădăcină trimite tot traficul în `public/`, deci `app/`, `config/`, `storage/`, `vendor/`, `.env` nu sunt accesibile prin HTTP; listarea folderelor este dezactivată (`Options -Indexes`).
36. Operațiile cu bani sunt atomice: depunerea și scăderea soldului sunt câte o singură instrucțiune `UPDATE ... WHERE` cu condiția în ea; checkout-ul și rambursarea rulează în tranzacții care încep cu `UserRepositoryInterface::lockForUpdate` (operațiile aceluiași utilizator se execută pe rând), iar rambursarea adaugă bani numai dacă `removeIfNotDownloaded` și `markItemRefunded` au modificat exact un rând (aceeași linie nu poate fi rambursată de două ori).
37. Validarea se face pe server pentru fiecare câmp; atributele HTML `required`, `maxlength` etc. sunt doar ajutoare de interfață (L2, L8).
38. Numele de șablon și căile fișierelor nu vin niciodată din intrarea utilizatorului.
39. `/health` nu expune versiuni, căi sau date de configurare.

---

## 13. Date demo și instalare

### 13.1 Conturile demo

| id | username | e-mail | parolă | rol | stare | ce are |
|---|---|---|---|---|---|---|
| 1 | `admin` | `admin@stream.test` | `admin1234` | admin | activ | sold 0 |
| 2 | `jucator` | `jucator@stream.test` | `parola1234` | user | activ | 4 jocuri (unul retras din magazin, unul rambursabil), 2 recenzii, 2 jocuri în lista de dorințe, 1 joc în coș, sold suficient pentru coș |
| 3 | `andreea` | `andreea@stream.test` | `parola1234` | user | activ | 3 jocuri, 3 recenzii |
| 4 | `mihai` | `mihai@stream.test` | `parola1234` | user | activ | 3 jocuri, 3 recenzii |
| 5 | `ioana` | `ioana@stream.test` | `parola1234` | user | activ | 3 jocuri, 3 recenzii |
| 6 | `radu` | `radu@stream.test` | `parola1234` | user | activ | 3 jocuri, 3 recenzii |
| 7 | `elena` | `elena@stream.test` | `parola1234` | user | **dezactivat** | 3 jocuri, 3 recenzii (demonstrează contul dezactivat) |

Hash-urile din `seed.sql` sunt generate o dată de `build-seed` cu `password_hash(..., PASSWORD_BCRYPT, ['cost' => 12])` și scrise static în fișier (se poate importa și din phpMyAdmin).

### 13.2 Maparea `jocuri.json` → `seed.sql`

Sursa: `resources/jocuri.json`, dat ca argument în linia de comandă (`php bin/build-seed.php resources/jocuri.json`). Id-urile sunt explicite, în ordinea din fișier, începând de la 1.

| JSON | Tabelă.coloană | Transformare |
|---|---|---|
| `genres[i].name`, `genres[i].slug` | `genres.name`, `genres.slug` | `id = i + 1` |
| `games[j].slug` | `games.slug` | `id = j + 1`; trebuie să respecte `/^[a-z0-9-]+$/` și să fie unic |
| `title`, `shortDescription`, `description` | `title`, `short_description`, `description` | fără modificări (limitele 120 / 300 de caractere se verifică) |
| `priceCents`, `discountPercent` | `price_cents`, `discount_percent` | întregi; 0–99999, respectiv 0–90 |
| `developer`, `publisher` | `developer`, `publisher` | |
| `releaseDate` | `release_date` | `AAAA-LL-ZZ` valid |
| `isFeatured` | `is_featured` | `true` → 1 |
| — | `is_published` | 1, cu excepția jocului `games[17]` (vezi 13.3) |
| `requirements.os`, `.processor`, `.memory`, `.graphics`, `.storage` | `min_os`, `min_processor`, `min_memory`, `min_graphics`, `min_storage` | |
| `images.cover` (`"<slug>/cover.jpg"`) | `cover_image` | `'assets/img/games/' . cover` |
| `images.banner` (sau `null`) | `banner_image` | `'assets/img/games/' . banner` sau `NULL` |
| `images.screenshots[k]` | `game_screenshots (game_id, image_path, sort_order)` | `image_path = 'assets/img/games/' . shot`, `sort_order = k + 1`, `id` consecutiv |
| `soundtrack` (`"<slug>.mp3"` sau `null`) | `soundtrack_file` | `'assets/audio/' . soundtrack` sau `NULL` |
| `genres` (sluguri) | `game_genres (game_id, genre_id)` | slugul trebuie să existe în `genres` |

Cheile suplimentare din fiecare joc (`soundtrackMood`, `sceneStyle`, `palette`, `artPrompts`) au servit doar la generarea conținutului și se ignoră.

Fișierele, din folderul catalogului: `img/<slug>/*` → `public/assets/img/games/<slug>/`; `audio/<fișier>` → `public/assets/audio/<fișier>` (copiere, cu suprascriere).

### 13.3 Scenariul demo generat (determinist)

Notăm `G[k]` jocul cu indicele `k` din `jocuri.json` (de la 0). Toate datele relative folosesc expresii SQL (`NOW() - INTERVAL 20 DAY`), deci termenele de rambursare sunt corecte în ziua importului. Prețul plătit = `Game::calculateFinalPriceCents(priceCents, discountPercent)`.

- `G[17]`: `is_published = 0` (joc retras, deținut de `jucator`).
- `jucator`: comanda A acum 40 de zile cu `G[17]` (descărcat acum 39 de zile); comanda B acum 20 de zile cu `G[0]`, `G[1]` (`G[0]` descărcat acum 19 zile; `G[1]` nedescărcat, dar în afara termenului); comanda C acum 3 zile cu `G[2]` (nedescărcat → **rambursabil**); recenzii la `G[0]` (i-a plăcut) și `G[1]` (nu i-a plăcut); listă de dorințe: `G[3]`, `G[4]`; coș: `G[5]`.
- Utilizatorii 3–7 (`i = 0..4`): o comandă acum `10 + i` zile cu jocurile `G[(3 + 3i + j) mod 17]`, `j = 0..2`, toate descărcate la o oră după cumpărare; câte o recenzie la fiecare, cu textul `REVIEW_TEXTS[(3i + j) mod 8]` și `is_recommended = ((i + j) mod 4 !== 3)`.
- Depuneri: fiecare cumpărător primește depuneri de câte 250 de lei (tranzacții `deposit` cu descrierea „Adăugare de fonduri (simulare)”), datate înaintea primei comenzi (acum `45 − m` zile pentru a `m`-a depunere), în număr minim `n` astfel încât soldul final `n × 25000 − cheltuieli` să fie ≥ 0; pentru `jucator`, soldul final trebuie să fie ≥ `max(20000, preț G[5] + 5000)`.
- Id-urile comenzilor sunt explicite: 1 = A, 2 = B, 3 = C (ale lui `jucator`), apoi 4–8 pentru utilizatorii 3–7, în ordine (4 = `andreea`). Liniile din `order_items` și elementele din `library_items` primesc id-uri consecutive în aceeași ordine.
- Pentru fiecare comandă cu total > 0 există o tranzacție `purchase` cu suma negativă și descrierea „Comanda #{id}”. `wallet_balance_cents` = suma tranzacțiilor utilizatorului.
- `REVIEW_TEXTS` (constantă în `build-seed.php`, exact aceste 8 texte):
  1. „Atmosfera m-a prins din primele minute, iar coloana sonoră se potrivește perfect cu ritmul jocului.”
  2. „Mecanicile sunt simple la început, dar devin surprinzător de profunde după câteva ore de joc.”
  3. „Grafica arată foarte bine chiar și pe un laptop mai vechi. Recomand cu încredere.”
  4. „Povestea are câteva momente memorabile, dar finalul mi s-a părut grăbit.”
  5. „Am jucat în cooperare cu prietenii și ne-am distrat de minune. Merită fiecare leu.”
  6. „Nivelul de dificultate crește prea brusc în a doua jumătate, ceea ce m-a descurajat.”
  7. „Controalele răspund bine, iar meniurile sunt clare. Se vede atenția la detalii.”
  8. „Un joc relaxant, perfect pentru serile în care vrei doar să explorezi fără grabă.”

Cerințe minime pentru fișierul de conținut: cel puțin 18 jocuri și 10 genuri; altfel `build-seed` se oprește cu un mesaj clar.

### 13.4 Scenariul demonstrației (verifică și integrarea)

Pornire: verificările din 13.9 sunt făcute; în browser, o fereastră nouă fără sesiune, cu filele magazinului (`http://localhost/stream/`) și phpMyAdmin; editorul deschis cu fișierele din etapa 6; Git Bash deschis în folderul proiectului. Valorile de mai jos sunt cele din `jocuri.json` și 13.3 (verificate pe fișierul real): 17 jocuri publicate, sold inițial `jucator` 343,04 lei, coșul lui are „Serpentine Carpatine” (79,99 lei).

| Etapa | Pași | Criterii |
|---|---|---|
| 1 | Ce este Stream; traseul unei cereri și containerul (§0), pe arborele `app/`. | N5, N7 |
| 2 | Ca vizitator: caruselul (butoane, puncte, săgeți, pauză la hover); clic pe un gen → catalog filtrat; caut „noapte” → 1 rezultat (Noaptea Strigoilor); „Resetează”, bifez „Doar reduceri” → 6 jocuri, sortez „Reducere maximă” (primul: Sub Cetatea Uitată); „Resetează” și pagina 2 (5 jocuri); pagina „Străjerii Bucegilor” (galerie, tabelul de cerințe, audio, recenzii); pagina „Despre” (tabel, linkuri). | N4, N6, N8 |
| 3 | Autentificare `jucator`: adaug „Coroana de Cenușă” și „Dâmbovița 2089” (total 519,97 lei > sold 343,04 lei) → „Finalizează comanda” → „Fonduri insuficiente…”; le scot → „Finalizează comanda” → biblioteca; portofel: tabelul tranzacțiilor, „Adaugă fonduri” 50 lei; biblioteca: rambursarea „Cetatea de Lut”; descarc „Serpentine Carpatine” (ZIP cu `licenta.txt`), apoi, fără reîncărcare, „Cere rambursarea” → mesajul de refuz; pe pagina „Serpentine Carpatine” scriu recenzia `<script>alert(1)</script>` → apare ca text; o editez, apoi o șterg; `/orders` și `/orders/1` (tabele); `/admin` → 403; `/orders/4` → 404. | N4, N6, N7, N8, N10 |
| 4 | Deconectare; autentificare `admin`: panoul; „Adaugă un joc” cu valorile din kit (copertă cu previzualizare) → jocul apare primul în `/store`; îl retrag din magazin (dispare din catalog); încerc să șterg „Străjerii Bucegilor” (cumpărat) → mesajul care propune retragerea; în `/admin/orders`, rândul #4 al lui `andreea` (comanda există, deci 404-ul de mai devreme vine din verificarea proprietarului); dezactivez `mihai`. | N4, N7, N8 |
| 5 | Securitate și responsive: DevTools → șterg valoarea `_token` dintr-un formular → 403 „Formular expirat”; caut `' OR 1=1 -- ` → 0 rezultate; `/store?sort=id;DROP` → sortarea implicită; modul dispozitiv la 375, 768 și 1280 px (meniul hamburger, grilele, tabelul cu derulare orizontală). | N9, N10 |
| 6 | Codul: `CartController::add` → `CartService::add` → `PdoCartRepository::add`; `PdoOrderRepository::findByIdForUser` (`AND o.user_id = ?`); `Validator` + `RuleInterface`; `AdminController::layout()` și `PdoRepository::fetchAll()`; în Git Bash `php vendor/bin/phpunit --testdox` (115 teste); `git log --oneline`. | N5, N7, N8, N10 |

Pași opționali: înregistrarea unui cont nou; blocarea autentificării pe `radu` (§1, nota 7); `elena` nu se poate autentifica (cont dezactivat); **după deconectare**, MySQL oprit din XAMPP → pagina 503 și `/health` → JSON 503, apoi MySQL pornit la loc; phpMyAdmin (tabelele, cheile străine).

Scenariul consumă datele demo (rambursare, descărcare, joc nou, cont dezactivat); după fiecare parcurgere, `php bin/install.php` le readuce (13.9).

**Kitul de demonstrație** (în `resources/demo`; pregătit la integrare, 15.8; aplicația nu îl folosește): `coperta-demo.jpg` (JPEG 600×800, sub 4 MB) și `joc-demo.txt` cu valorile tuturor câmpurilor formularului de joc (un titlu fictiv nou, descrieri, preț, reducere, dezvoltator, editor, cerințele de sistem, genurile de bifat), de copiat în formular; data lansării = data demonstrației, ca jocul să apară primul la sortarea implicită „Cele mai noi”.

### 13.5 `bin/build-seed.php` (F0B)

1. `require` autoload-ul Composer (folosește `App\Models\Game::calculateFinalPriceCents`).
2. Citește și decodează JSON-ul (`JSON_THROW_ON_ERROR`); validează fiecare gen și joc după tabelul din 13.2 și existența tuturor fișierelor; la prima problemă afișează „Eroare în jocuri.json: {slug}: {problema}” și iese cu codul 1.
3. Copiază imaginile și sunetele (creează folderele lipsă).
4. Generează `database/seed.sql`: antet-comentariu („Generat de bin/build-seed.php — nu edita manual”), `SET NAMES utf8mb4;`, apoi `INSERT` multi-rând pe tabele, în ordinea: `users`, `genres`, `games`, `game_genres`, `game_screenshots`, `orders`, `order_items`, `library_items`, `reviews`, `wallet_transactions`, `wishlist_items`, `cart_items`. Fiecare instrucțiune se termină cu `;` + rând nou. Șirurile se scriu cu o funcție `sqlString()` care dublează `\`, escapează `'` ca `\'`, înlocuiește rândurile noi cu `\n` și elimină `\r` (deci niciun șir nu conține rânduri noi reale). Coloanele sunt enumerate explicit.
5. Afișează un rezumat: numărul de genuri, jocuri, capturi, utilizatori, comenzi, recenzii.

### 13.6 `bin/install.php` (F0B)

1. Verifică PHP ≥ 8.2 și extensiile `pdo_mysql`, `mbstring`, `fileinfo`, `zip`; lipsă → mesaj și cod 1.
2. Dacă `.env` lipsește, îl copiază din `.env.example`; dacă `APP_KEY` este gol, scrie `APP_KEY=` + `bin2hex(random_bytes(32))`. Dacă `.env.example` lipsește → „Nu pot crea .env: lipsește .env.example.” și cod 1; dacă copierea eșuează → „Nu pot crea .env din .env.example.” și cod 1.
3. Încarcă `Config`; se conectează la server **fără** nume de bază (`mysql:host;port;charset=utf8mb4`); eșec → „Nu mă pot conecta la MySQL. Pornește modulul MySQL din XAMPP Control Panel și rulează din nou.” și cod 1. Imediat după conectare: `SET SESSION sql_mode = '` + `Database::SQL_MODE` + `'` (aceeași constantă ca în 6.6), ca importul datelor demo să eșueze vizibil la orice valoare prea lungă, în loc să o trunchieze.
4. Validează `DB_NAME` (`/^[A-Za-z0-9_]+$/`); `CREATE DATABASE IF NOT EXISTS \`{nume}\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci`; `USE`.
5. Rulează `database/schema.sql`, apoi `database/seed.sql` (lipsă → „Rulează întâi php bin/build-seed.php”): elimină rândurile-comentariu `--`, împarte după `/;\s*(\r?\n|$)/`, execută fiecare instrucțiune nevidă cu `exec`.
6. Creează `storage/logs` și `public/uploads` dacă lipsesc.
7. Afișează adresa (`http://localhost/stream/`) și conturile demo. Avertizează la început: „Instalarea recreează tabelele: datele existente se pierd.”

### 13.7 `.env.example` (F0A)

```
# Copiază acest fișier ca .env (o face automat: php bin/install.php)
APP_ENV=local
# true doar în timpul dezvoltării: afișează detaliile erorilor
APP_DEBUG=false
# Secret aleator, generat de bin/install.php. Nu îl publica.
APP_KEY=
# Gol = detectare automată (de ex. /stream). "/" = rădăcina site-ului.
APP_BASE_PATH=
DB_HOST=127.0.0.1
DB_PORT=3306
DB_NAME=stream
DB_USER=root
DB_PASS=
```

### 13.8 `composer.json`, `phpunit.xml`, `.gitignore`, `.htaccess` (F0A)

```json
{
    "name": "fmi-brasov/stream",
    "description": "Stream – platformă de distribuție digitală de jocuri (proiect DAW)",
    "type": "project",
    "license": "proprietary",
    "require": {
        "php": "^8.2",
        "ext-fileinfo": "*",
        "ext-mbstring": "*",
        "ext-pdo": "*",
        "ext-pdo_mysql": "*",
        "ext-zip": "*"
    },
    "require-dev": {
        "phpunit/phpunit": "^11.5"
    },
    "autoload": {
        "psr-4": { "App\\": "app/" },
        "files": ["app/helpers.php"]
    },
    "autoload-dev": {
        "psr-4": { "Tests\\": "tests/" }
    },
    "scripts": {
        "test": "phpunit --testdox"
    },
    "config": {
        "platform": { "php": "8.2.12" },
        "sort-packages": true
    }
}
```

```xml
<?xml version="1.0" encoding="UTF-8"?>
<phpunit xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance"
         xsi:noNamespaceSchemaLocation="vendor/phpunit/phpunit/phpunit.xsd"
         bootstrap="vendor/autoload.php"
         cacheDirectory=".phpunit.cache"
         colors="true"
         failOnRisky="true"
         failOnWarning="true"
         beStrictAboutOutputDuringTests="true">
    <testsuites>
        <testsuite name="Unit">
            <directory>tests/Unit</directory>
        </testsuite>
    </testsuites>
    <source>
        <include>
            <directory>app</directory>
        </include>
    </source>
</phpunit>
```

`.gitignore`: `/vendor/`, `/.env`, `/.phpunit.cache/`, `/storage/logs/*.log`, `/public/uploads/*`, `!/public/uploads/.htaccess`, `!/public/uploads/.gitkeep`, `.idea/`, `.vscode/`, `Thumbs.db`, `desktop.ini`.

`.htaccess` din rădăcină:

```apache
Options -Indexes
RewriteEngine On
RewriteRule ^(.*)$ public/$1 [L]
```

`public/.htaccess`:

```apache
Options -Indexes
DirectoryIndex index.php
RewriteEngine On
RewriteCond %{REQUEST_FILENAME} !-f
RewriteCond %{REQUEST_FILENAME} !-d
RewriteRule ^ index.php [QSA,L]
```

`public/uploads/.htaccess`:

```apache
Options -Indexes -ExecCGI
<FilesMatch "\.(php|phtml|phar)$">
    Require all denied
</FilesMatch>
<IfModule mod_headers.c>
    Header set X-Content-Type-Options "nosniff"
    Header set Content-Security-Policy "default-src 'none'; sandbox"
</IfModule>
```

Fișierele încărcate sunt servite direct de Apache, fără să treacă prin `Application`, deci antetele de securitate se pun aici (12, regula 9); `mod_headers` este activ în XAMPP (`httpd.conf`, verificat).

`public/index.php`:

```php
<?php

declare(strict_types=1);

// Serverul încorporat (php -S) servește direct fișierele statice existente.
if (PHP_SAPI === 'cli-server') {
    $file = __DIR__ . parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    if (is_file($file)) {
        return false;
    }
}

$autoload = dirname(__DIR__) . '/vendor/autoload.php';
if (!is_file($autoload)) {
    http_response_code(500);
    echo 'Lipsește folderul vendor. Rulează: composer install';
    exit(1);
}

require $autoload;

App\Core\Application::boot(dirname(__DIR__))->run();
```

### 13.9 Verificări înainte de pornire

Lista se parcurge în ordine; orice punct care nu trece se rezolvă înainte de pornire.
1. XAMPP Control Panel: **Start** la Apache și la MySQL; amândouă verzi.
2. `dir C:\xampp\htdocs` arată `<JUNCTION> stream`; altfel, în cmd: `mklink /J C:\xampp\htdocs\stream "<calea-proiectului>\public"`.
3. Folderul `vendor/` există în proiect (altfel `composer install`, care cere internet).
4. `.env` are `APP_DEBUG=false`.
5. `php bin/install.php` readuce datele demo: `G[2]` din nou rambursabil pentru `jucator`, `elena` singurul cont dezactivat, nicio încercare de autentificare înregistrată, niciun joc adăugat la o demonstrație anterioară. Fișierele rămase de atunci în `public/uploads` (în afară de `.htaccess` și `.gitkeep`) se pot șterge.
6. `http://localhost/stream/health` → `{"status":"ok"}`.
7. În Git Bash, din folderul proiectului: `php vendor/bin/phpunit --testdox` → 115 teste trecute, cu diacriticele afișate corect.
8. `git status` → nimic de comis; `git log --oneline` arată istoricul din 15.9.
9. Browserul: o fereastră nouă, fără sesiune, cu filele din 13.4; kitul de demonstrație din 13.4 este în `resources/demo`.

---

## 14. Teste (PHPUnit ^11.5)

Numai teste unitare, fără bază de date și fără rețea, în `tests/Unit`, după tiparul Arrange–Act–Assert (L13), cu `#[TestDox('...')]` exact ca mai jos. Comanda: `composer test` (rulează `phpunit --testdox`); în Git Bash, unde `composer.bat` nu este găsit, echivalentul direct este `php vendor/bin/phpunit --testdox` (15, regulile comune). Dublurile se fac doar pentru interfețe; `PasswordHasher` se folosește real, cu cost 4; `FileUploader` se construiește real cu `sys_get_temp_dir()` (testele care nu încarcă fișiere nu ating discul). `TransactionManagerInterface` se dublează cu un stub care rulează callback-ul (7.1).

### 14.1 `tests/Support/Fixtures.php` (F0B)

```php
namespace Tests\Support;

final class Fixtures
{
    /** @param array<string, mixed> $overrides chei = nume de coloane (snake_case) */
    public static function game(array $overrides = []): Game;
    public static function user(array $overrides = []): User;
    public static function libraryItem(array $overrides = []): LibraryItem;   // coloanele jocului + order_item_id, acquired_at, first_downloaded_at, paid_cents
    public static function review(array $overrides = []): Review;
}
```

Valori implicite: jocul `id` 1, `title` „Ecouri din Adânc”, `slug` `ecouri-din-adanc`, `price_cents` 5999, `discount_percent` 0, `description` „Primul paragraf.\n\nAl doilea paragraf.”, `release_date` 2026-01-15, `cover_image` `assets/img/games/ecouri-din-adanc/cover.jpg`, `is_published` 1, `is_featured` 0, `banner_image`/`soundtrack_file` `null`, cerințe text oarecare, datele `2026-01-01 00:00:00`; utilizatorul `id` 1, `jucator`, `jucator@stream.test`, `role` `user`, sold 10000, activ, `password_hash` = hash bcrypt cost 4 pentru `parola1234` (calculat o singură dată, memorat static); elementul de bibliotecă `order_item_id` 1, `acquired_at` `2026-12-01 10:00:00`, nedescărcat, `paid_cents` 5999; recenzia `id` 1, `user_id` 1, `game_id` 1, `username` `jucator`, `game_slug` `ecouri-din-adanc`, `is_recommended` 1, text de 20 de caractere.

### 14.2 Cazurile de test (115)

**F0A — `Tests\Unit\Core`, `Tests\Unit\Validation`, `Tests\Unit`**

| Clasă | `#[TestDox]` |
|---|---|
| `RouterTest` | 1. Potrivește o rută fixă și întoarce controllerul și acțiunea · 2. Extrage parametrul slug din cale · 3. Convertește parametrul id în întreg · 4. Nu potrivește un id care nu este numeric · 5. Aruncă NotFoundException pentru o cale necunoscută · 6. Nu potrivește o rută GET pentru o cerere POST · 7. Tratează HEAD ca GET |
| `RequestTest` | 8. Detectează calea de bază sub joncțiunea /stream · 9. Detectează calea de bază fără diferență de majuscule · 10. Detectează calea de bază când proiectul este copiat întreg în htdocs · 11. Calea de bază este goală pentru serverul încorporat PHP · 12. Nu confundă /streamer cu calea de bază /stream · 13. Elimină calea de bază și bara finală din cale · 14. input() curăță spațiile de la capete, iar rawInput() păstrează valoarea exactă |
| `CsrfTest` | 15. Generează un token de 64 de caractere hexazecimale și îl păstrează în sesiune · 16. Acceptă tokenul corect · 17. Respinge un token greșit sau gol cu CsrfTokenException · 18. Regenerarea invalidează tokenul vechi |
| `ContainerTest` | 19. Construiește automat o clasă din dependențele constructorului · 20. Întoarce aceeași instanță la cereri repetate · 21. Folosește legătura interfață → clasă · 22. Aruncă LogicException pentru o interfață fără legătură |
| `RedirectGuardTest` | 23. Acceptă o cale internă cu parametri · 24. Respinge adresele absolute, căile care încep cu // și textul fără bară inițială |
| `ResponseTest` | 25. Redirectul folosește codul 303 și antetul Location · 26. Răspunsul JSON are tipul corect și păstrează diacriticele |
| `ValidatorTest` | 27. Întoarce valorile validate, fără spațiile de la capete · 28. Aruncă ValidationException cu prima eroare a fiecărui câmp · 29. Sare peste regulile unui câmp opțional gol · 30. Nu modifică valorile câmpurilor de parolă |
| `RulesTest` | 31. StrongPassword cere între 8 caractere și 72 de octeți, o literă și o cifră · 32. Email acceptă doar adrese valide · 33. MinLength și MaxLength numără o literă cu diacritic ca un singur caracter · 34. IntegerRange respinge textul și valorile din afara intervalului · 35. PriceFormat acceptă 129,99 și 129.99 și respinge 1000 și 12,345 · 36. DateFormat respinge 2026-02-30 · 37. SameAs compară cu valoarea așteptată · 38. InList acceptă doar valorile din listă |
| `HelpersTest` | 39. e() neutralizează caracterele HTML · 40. url() adaugă calea de bază și parametrii · 41. asset() construiește calea fișierelor statice · 42. csrf_field() conține tokenul sesiunii · 43. is_current() recunoaște secțiunea curentă |

`ContainerTest` folosește clase mici definite în același fișier de test (permis doar în teste). `HelpersTest` pregătește în `setUp()`: `$session = new Session(); ViewState::init('/stream', '/store/x', $session, new Csrf($session));` (sesiune din memorie, nepornită).

**F0B — `Tests\Unit\Models`, `Tests\Unit\Support`**

| Clasă | `#[TestDox]` |
|---|---|
| `GameTest` | 44. Prețul final aplică reducerea și rotunjește la ban (12999 cu 15% → 11049) · 45. Un joc fără reducere nu este la ofertă · 46. Un joc gratuit nu este la ofertă, chiar dacă are reducere · 47. fromRow convertește tipurile coloanelor · 48. Descrierea se împarte în paragrafe la rândurile goale |
| `UserTest` | 49. isAdmin() este adevărat doar pentru rolul admin |
| `MoneyTest` | 50. Formatează sumele cu virgulă zecimală și punct pentru mii · 51. Afișează „Gratuit” pentru prețul zero · 52. Formatează sumele negative · 53. Transformă „129,99” în 12999 de bani · 54. Respinge sumele invalide |
| `SluggerTest` | 55. Transformă diacriticele românești · 56. Înlocuiește semnele de punctuație cu o singură cratimă · 57. Întoarce șir gol pentru un text fără litere sau cifre |
| `PaginatorTest` | 58. Calculează numărul de pagini și deplasamentul · 59. Limitează pagina cerută la intervalul valid · 60. Are o singură pagină când nu există elemente |
| `CartTest` | 61. Totalul coșului adună prețurile finale · 62. Un coș fără jocuri este gol și are total 0 |
| `RefundPolicyTest` | 63. Permite rambursarea în a 13-a zi dacă jocul nu a fost descărcat · 64. Refuză rambursarea după 14 zile · 65. Refuză rambursarea unui joc descărcat |
| `GameFilterTest` | 66. Citește filtrele din URL și ignoră valorile invalide · 67. toQuery() păstrează doar filtrele diferite de cele implicite, inclusiv după înlocuiri |
| `ReviewSummaryTest` | 68. Calculează procentul de aprecieri și eticheta |

**P1 — `Tests\Unit\Services\ReviewServiceTest`**: 69. Refuză recenzia unui joc care nu este în bibliotecă · 70. Creează o recenzie nouă pentru un joc deținut · 71. Actualizează recenzia existentă în loc să creeze a doua · 72. Un utilizator nu poate șterge recenzia altcuiva · 73. Administratorul poate șterge orice recenzie.

**P2**

| Clasă | `#[TestDox]` |
|---|---|
| `AuthServiceTest` | 74. Înregistrarea refuză un e-mail deja folosit · 75. Înregistrarea salvează doar hash-ul parolei · 76. Autentificarea reușește cu parola corectă și șterge eșecurile · 77. Autentificarea eșuată întoarce null și înregistrează încercarea · 78. Blochează autentificarea după 5 eșecuri în 15 minute · 79. Refuză un cont dezactivat · 80. Schimbarea parolei cere parola actuală corectă |
| `PasswordHasherTest` | 81. Hash-ul bcrypt se verifică doar cu parola corectă · 82. Un hash cu alt cost trebuie refăcut |
| `WalletServiceTest` | 83. Depunerea unei sume permise înregistrează tranzacția · 84. Refuză o sumă care nu este în listă · 85. Refuză depunerea care ar depăși plafonul |

**P3**

| Clasă | `#[TestDox]` |
|---|---|
| `CartServiceTest` | 86. Un joc deja deținut nu poate fi adăugat în coș · 87. Un joc inexistent sau retras dă NotFoundException · 88. Adăugarea repetată nu dublează jocul · 89. cartFor() întoarce coșul cu jocurile din depozit |
| `CheckoutServiceTest` | 90. Refuză comanda cu coșul gol · 91. Refuză comanda când soldul nu ajunge · 92. Creează comanda, adaugă jocurile în bibliotecă și golește coșul · 93. O comandă gratuită nu scade soldul și nu înregistrează tranzacție · 94. Refuză comanda dacă un joc din coș este deja deținut |
| `RefundServiceTest` | 95. Rambursarea întoarce banii și scoate jocul din bibliotecă · 96. Refuză rambursarea după termen · 97. Refuză a doua rambursare când linia de comandă este deja rambursată |
| `DownloadServiceTest` | 98. Cheia de licență este deterministă și are formatul XXXXX-XXXXX-XXXXX-XXXXX · 99. Cheia diferă pentru alt utilizator · 100. Refuză pachetul pentru un joc nedeținut |
| `WishlistServiceTest` | 101. Nu adaugă în lista de dorințe un joc deținut · 102. Adăugarea repetată nu dublează jocul |

**P4**

| Clasă | `#[TestDox]` |
|---|---|
| `GameAdminServiceTest` | 103. Generează un slug unic adăugând un sufix numeric · 104. Refuză ștergerea unui joc cu achiziții · 105. Șterge un joc fără achiziții · 106. Crearea fără copertă aruncă InvalidUploadException pe câmpul cover · 107. Retragerea din magazin apelează setPublished cu false |
| `GenreAdminServiceTest` | 108. Refuză un gen cu nume existent · 109. Refuză ștergerea unui gen care are jocuri |
| `UserAdminServiceTest` | 110. Administratorul nu își poate modifica propriul cont · 111. Nu permite retrogradarea ultimului administrator activ · 112. Dezactivează un utilizator obișnuit |
| `FileUploaderTest` | 113. Respinge o imagine mai mare de 4 MB · 114. Respinge un fișier text deghizat ca imagine · 115. Acceptă o imagine PNG validă și întoarce extensia png |

Note de implementare: `RefundPolicyTest` și `RefundServiceTest` dau `$now` explicit. `ValidatorTest` 28 verifică în plus că un câmp trimis ca tablou (`['x']`) cu regula `Required` primește eroarea „obligatoriu” (nu „Array to string conversion”). `RulesTest` 31 verifică în plus că o parolă de 40 de „ș” urmate de „1” (41 de caractere, 81 de octeți) este respinsă. `MoneyTest` 52 verifică și `-10` → „-0,10 lei”. `GameFilterTest` 67 verifică și că `toQuery(['page' => 1])` nu conține cheia `page`. `AuthServiceTest` 78 folosește `$attempts->method('countFailuresSince')->willReturn(5)` și verifică faptul că `findByEmail` nu este apelat. `CheckoutServiceTest` 92 verifică cu `createMock` că `addItem` primește prețul final, că `library->add` primește id-ul liniei, că `clear` este apelat o dată și că `users->lockForUpdate` este apelat o dată (fără verificarea ordinii apelurilor). `RefundServiceTest` 95 configurează stuburile cu `removeIfNotDownloaded` → `true` și `markItemRefunded` → `true` (un stub PHPUnit întoarce implicit `false` pentru `bool`, ceea ce ar face rambursarea să eșueze); 97 configurează `markItemRefunded` → `false` și verifică, cu `createMock`, că `addToBalance` și `record` nu sunt apelate și că se aruncă `RefundNotAllowedException`. `FileUploaderTest` creează fișiere temporare cu `tempnam` (PNG-ul de 1×1 pixeli este o constantă base64 în test) și le șterge în `tearDown`; construiește `UploadedFile` direct (fără `move_uploaded_file`, deci testează doar `validateImage`). `DownloadServiceTest` 100 nu creează niciun fișier.

---

## 15. Pachete de lucru

Reguli comune:
- Fiecare pachet scrie **numai** fișierele marcate cu numele lui în secțiunea 2; ce îi lipsește din fișierele altui pachet (o metodă, o clasă CSS din fișierele comune, o variabilă) se semnalează la predare, cu propunerea exactă.
- Fiecare pachet respectă secțiunea 3 și semnăturile din secțiunile 6–11 literă cu literă (nume, ordinea parametrilor, tipuri, excepții, texte).
- Comenzile se rulează din folderul proiectului. Cu `C:\xampp\php` (unde stau și `composer.bat` + `composer.phar`) și `C:\xampp\mysql\bin` în `PATH`-ul Windows, `php` (8.2.12) și `composer` merg în cmd și PowerShell dintr-o fereastră nouă. Git Bash nu rulează fișiere `.bat` fără extensie, deci acolo se scrie `php /c/xampp/php/composer.phar <comandă>` sau se definește o dată, în sesiune, `composer() { php /c/xampp/php/composer.phar "$@"; }`. Un terminal deschis înainte de modificarea `PATH`-ului nu vede `php`: se deschide unul nou (altfel `C:\xampp\php\php.exe` cu cale completă).
- Consola unui Windows în română folosește implicit pagina de cod 852: în cmd și PowerShell, diacriticele din `--testdox` apar corect doar după `chcp 65001`. Git Bash afișează UTF-8 direct, de aceea verificările se fac în Git Bash.
- În timpul dezvoltării `.env` are `APP_DEBUG=true` (avertismentele PHP devin excepții și se văd imediat, 6.15): `.env.example` rămâne cu `APP_DEBUG=false` (valoarea sigură), iar în `.env`-ul local, creat de `install.php`, valoarea se schimbă manual în `true`; `APP_DEBUG=false` se pune la loc la a doua trecere din 15.8 și rămâne așa în utilizarea obișnuită.
- La predarea fiecărui pachet se consemnează: lista fișierelor scrise, rezultatul comenzilor de verificare, clasele CSS noi (dacă există) și abaterile sau lipsurile găsite.

### 15.1 Comenzi de verificare comune (Git Bash)

```bash
composer() { php /c/xampp/php/composer.phar "$@"; }   # o dată pe sesiune (15, regulile comune)
composer validate --strict
composer install
composer dump-autoload
# sintaxa fiecărui fișier PHP
find app config bin public tests -name '*.php' -print0 | xargs -0 -n1 php -l | grep -v '^No syntax errors'
# declare(strict_types=1) lipsă (vederile sunt excepție)
grep -rL 'declare(strict_types=1)' app config bin public/index.php tests --include='*.php' | grep -v '^app/Views/'
# SQL în afara depozitelor (singura excepție: SET SESSION sql_mode, SET time_zone și SELECT 1 din app/Core/Database.php)
grep -rnE '\b(SELECT|INSERT INTO|UPDATE [a-z_]+ SET|DELETE FROM)\b' app --include='*.php' | grep -v -e '^app/Repositories/' -e '^app/Core/Database.php'
# SELECT *
grep -rn 'SELECT \*' app database bin
# stiluri și scripturi inline
grep -rnE ' style=| on[a-z]+=|<script>' app/Views
# afișări fără e() (excepțiile permise din regula 12.6 se verifică manual în rezultat)
grep -rnP '<\?= (?!e\(|\$this->partial\(|csrf_field\(\)|nl2br\(e\(|\$content)' app/Views
# formulare POST și câmpuri CSRF (cele două numere trebuie să fie egale, pe fiecare fișier)
grep -rc 'method="post"' app/Views; grep -rc 'csrf_field()' app/Views
# innerHTML și înrudite în JavaScript
grep -rnE 'innerHTML|outerHTML|insertAdjacentHTML|eval\(' public/assets/js
# teste
composer test
```

Toate comenzile `grep` de mai sus trebuie să nu afișeze nimic (în afară de numărătorile CSRF). Pornirea pentru verificări manuale: `php -S 127.0.0.1:8000 -t public` și browserul la `http://127.0.0.1:8000/`; verificarea finală se face și la `http://localhost/stream/` (Apache din XAMPP).

### 15.2 F0A — „Nucleu și schelet de interfață”

**Livrează**: `app/Core/*`, `app/Controllers/Controller.php`, `app/Controllers/Admin/AdminController.php`, `app/Contracts/RuleInterface.php`, `app/Validation/*`, `app/helpers.php`, `config/routes.php` (tabelul complet din 5.2), `config/services.php` (5.3), `public/index.php`, cele trei `.htaccess`, `public/uploads/.gitkeep`, `storage/logs/.gitkeep`, `app/Views/layouts/*`, `app/Views/partials/{header,footer,flash,logo,price,empty-state}.php`, `app/Views/errors/*`, `public/assets/css/{base,layout,components}.css`, `public/assets/js/app.js`, `public/assets/img/favicon.svg`, `composer.json`, `phpunit.xml`, `.env.example`, `.gitignore`, `README.md`, testele 1–43.

**Domeniu**: doar fișierele de mai sus. Se scrie în paralel cu F0B, din care folosește numai semnăturile din secțiunile 7 și 8 (de exemplu `UserRepositoryInterface`, `User`, `ValidationException`, `NotFoundException`).

**Livrare în două etape** (F0A și F0B depind unul de altul, deci își predau întâi fișierele de care celălalt are nevoie ca să ruleze testele):
- **Etapa 1 F0A** (prima): `composer.json`, `phpunit.xml`, `app/Core/Config.php`, `app/Core/Database.php`, `app/Core/UploadedFile.php`; se rulează `composer install`, ca `vendor/` să existe pentru amândouă.
- **Etapa 1 F0B** (cât mai devreme): `app/Exceptions/*`, `app/Enums/*`, `app/Models/*`, `app/Contracts/*` (în afară de `RuleInterface`).
- **Etapa 2**: restul fișierelor fiecăruia. F0A rulează testele 1–43 după ce are etapa 1 a lui F0B (de exemplu `ValidationException`, `NotFoundException`); F0B rulează testele 44–68, `bin/install.php` și verificarea depozitelor după ce are etapa 1 a lui F0A (`Config`, `Database`, `composer.json`). Niciun pachet nu copiază fișierele celuilalt.

**Criterii de acceptare**:
1. Comenzile din 15.1 trec; testele 1–43 trec.
2. Cu F0B integrat și baza instalată, la `php -S`: `/nu-exista` → 404 cu layout și CSS; `/admin` ca vizitator → 303 la `/login?next=%2Fadmin`; un POST fără `_token` la `/cart/add` → 403 „Formular expirat”; un POST cu token valid trimis de o sesiune al cărei cont a fost între timp dezactivat (în phpMyAdmin) → 303 la `/login` (6.11); fiecare răspuns are cele 4 antete de securitate (`curl -sI http://127.0.0.1:8000/nu-exista`); cu MySQL oprit, ca vizitator, `/nu-exista` → tot 404, iar o pagină care atinge baza → 503. Rutele ale căror controllere nu există încă dau 500 (așteptat până la P1–P4).
3. Detectarea căii de bază funcționează în cele trei moduri (joncțiune, proiect copiat în htdocs, `php -S`).
4. Pagina de eroare arată corect la 375 px și la 1280 px (meniul hamburger se deschide și se închide, cu tastatura și cu `Escape`).
5. `README.md` conține: descrierea, cerințele (XAMPP 8.2.12, Composer 2), instalarea (`composer install`, `php bin/build-seed.php` doar dacă se schimbă conținutul, `php bin/install.php`, joncțiunea `mklink /J`, adresa), instalarea alternativă din phpMyAdmin (baza `stream` cu `utf8mb4_unicode_ci`, import `schema.sql` apoi `seed.sql`, copierea `.env.example` în `.env` și completarea `APP_KEY`), rularea cu `php -S`, rularea testelor în ambele variante (Git Bash: `php vendor/bin/phpunit --testdox`; cmd/PowerShell: `chcp 65001`, apoi `composer test`), conturile demo, structura folderelor și harta „criteriu → fișiere” din secțiunea 1 (pe scurt).

### 15.3 F0B — „Domeniu și date”

**Livrează**: `app/Models/*`, `app/Enums/*`, `app/Exceptions/*`, `app/Support/*`, `app/Contracts/*` (în afară de `RuleInterface`), `app/Repositories/*`, `database/schema.sql`, `database/seed.sql` (generat), `bin/install.php`, `bin/build-seed.php`, `tests/Support/Fixtures.php`, testele 44–68, imaginile și sunetele copiate în `public/assets/img/games` și `public/assets/audio`.

**Domeniu**: doar fișierele de mai sus. Folosește din F0A numai semnăturile `Database`, `Config`, `UploadedFile` (secțiunea 6). Fișierele se predau în cele două etape din 15.2.

**Criterii de acceptare**:
1. Comenzile din 15.1 trec; testele 44–68 trec.
2. `php bin/build-seed.php` rulează fără erori pe `jocuri.json` real și produce `seed.sql`; `php bin/install.php` creează baza pe MariaDB 10.4 din XAMPP fără nicio eroare sau avertisment; în phpMyAdmin: 7 utilizatori, genurile și jocurile din `jocuri.json`, comenzile 1–8, recenziile și tranzacțiile din 13.3; soldul fiecărui utilizator = suma tranzacțiilor lui.
3. `schema.sql` este verificat cu atenție și pentru MySQL 8 (fără sintaxă specifică MariaDB; `GROUP BY` complet în interogări).
4. Fiecare metodă de depozit a fost apelată cel puțin o dată pe baza instalată, dintr-un script de verificare ținut **în afara proiectului** (în folderul temporar), care nu se comite.
5. Nicio metodă de depozit nu folosește `SELECT *`, concatenare de valori sau `user_id` luat din altă parte decât parametrul metodei.

### 15.4 P1 — „Catalog și recenzii” (după F0A + F0B)

**Livrează**: `HomeController`, `StoreController`, `GameController`, `ReviewController`, `PageController`, `ReviewService`, vederile `home/index`, `store/index`, `games/show`, `pages/about`, `partials/game-card`, `partials/pagination`, `carousel.css`, `store.css`, `carousel.js`, testele 69–73.

**Criterii de acceptare**: testele trec; rutele 1–5, 27, 28 răspund conform secțiunii 10, cu numerele verificate pe datele demo: `/`; `/store` (12 jocuri pe pagină); `/store?q=noapte` → 1 rezultat (Noaptea Strigoilor); `/store?sale=1&sort=discount` → 6 jocuri, primul Sub Cetatea Uitată; `/store?page=2` → 5 jocuri; `/store?sort=x;DROP` → sortarea implicită; `/games/{slug}` existent → 200, inexistent → 404, joc retras ca vizitator → 404 și ca `jucator` → 200 cu nota; `/about`; `/health` → JSON 200, iar cu MySQL oprit → JSON 503 (se verifică **fără sesiune autentificată**: pentru un utilizator autentificat, citirea lui din bază eșuează deja în `Application`, înainte de controller, și răspunsul este pagina HTML 503); recenzia se adaugă, se editează, se șterge; `<script>alert(1)</script>` într-o recenzie apare ca text; caruselul respectă toate punctele din 11.9 (inclusiv fără JavaScript și cu `prefers-reduced-motion`); paginile arată corect la 375, 768 și 1280 px; consola browserului nu are erori (nici încălcări CSP).

### 15.5 P2 — „Cont” (după F0A + F0B)

**Livrează**: `AuthService`, `PasswordHasher`, `WalletService`, `AuthController`, `AccountController`, `WalletController`, vederile `auth/login`, `auth/register`, `account/show`, `wallet/index`, `account.css`, testele 74–85.

**Criterii de acceptare**: testele trec; rutele 6–14 funcționează: înregistrare (inclusiv erorile: e-mail folosit, parole diferite, parolă slabă, cu valorile vechi păstrate și fără parolă în ele), autentificare cu `next`, mesaj generic, blocare după 5 eșecuri, cont dezactivat (`elena`), deconectare prin POST, schimbarea parolei, depunerile de 20/50/100/250 lei și refuzul peste 5.000 lei; un utilizator deja autentificat care deschide `/login` sau `/register` este trimis acasă.

### 15.6 P3 — „Comerț” (după F0A + F0B)

**Livrează**: `CartService`, `CheckoutService`, `RefundService`, `DownloadService`, `WishlistService`, `CartController`, `LibraryController`, `WishlistController`, `OrderController`, vederile `cart/index`, `library/index`, `wishlist/index`, `orders/index`, `orders/show`, `commerce.css`, testele 86–102.

**Criterii de acceptare**: testele trec; rutele 15–26 funcționează: coșul (adăugare idempotentă, eliminare, total, joc gratuit cu total 0), checkout-ul (succes, fonduri insuficiente, coș gol), biblioteca (descărcarea unui ZIP care conține `README.txt` și `licenta.txt`; după reîncărcare (F5) butonul de rambursare dispare, iar un clic pe „Cere rambursarea” în pagina rămasă deschisă după descărcare afișează mesajul `RefundNotAllowedException`, prins în `LibraryController::refund`; rambursarea lui `G[2]` pentru `jucator` cu banii înapoi în portofel; refuzul după termen), lista de dorințe, comenzile; `/orders/{id}` al altui utilizator → 404.

### 15.7 P4 — „Administrare” (după F0A + F0B)

**Livrează**: `GameAdminService`, `GenreAdminService`, `UserAdminService`, `FileUploader`, controllerele din `app/Controllers/Admin` (în afară de `AdminController`), vederile `admin/*`, `admin.css`, `admin.js`, testele 103–115.

**Criterii de acceptare**: testele trec; rutele 29–45 funcționează: panoul cu cifre corecte (comparate cu phpMyAdmin), adăugarea unui joc cu copertă, banner, MP3 și capturi (previzualizarea copertei apare înainte de trimitere), editarea fără reîncărcarea fișierelor, refuzul unui fișier `.txt` redenumit `.jpg`, retragerea și republicarea, ștergerea unui joc nou (fără achiziții) și refuzul pentru unul cumpărat, ștergerea unei capturi, genurile (adăugare, redenumire, duplicat refuzat, ștergere refuzată când are jocuri), utilizatorii (schimbarea rolului, dezactivare; refuzul pe propriul cont), lista comenzilor; un fișier `.php` pus manual în `public/uploads` nu se execută (403 la Apache; serverul încorporat `php -S` ignoră `.htaccess` și se folosește doar pentru dezvoltare).

### 15.8 Integrarea (după P1–P4)

Se face la `http://localhost/stream/` (Apache din XAMPP, prin joncțiune):
1. 15.1 pe tot proiectul.
2. **Prima trecere, cu `APP_DEBUG=true`**: `php bin/install.php`, apoi scenariul din 13.4 cap-coadă, inclusiv pașii opționali; orice avertisment PHP apare ca excepție și se corectează de proprietarul fișierului.
3. **Lista de linkuri** (fiecare → 200 ca utilizatorul potrivit, sau 303 la `/login` ca vizitator; cu un script ținut în afara proiectului sau manual): `/`, `/store`, `/games/strajerii-bucegilor`, `/about`, `/cart`, `/library`, `/wishlist`, `/orders`, `/orders/1` (ca `jucator`), `/wallet`, `/account`, `/admin`, `/admin/games`, `/admin/genres`, `/admin/users`, `/admin/orders` (ca `admin`); plus linkurile din antet, subsol și meniul de administrare, care trebuie să fie aceleași.
4. **A doua trecere, cu `APP_DEBUG=false`**: `php bin/install.php`, apoi scenariul din 13.4 încă o dată; paginile de eroare nu arată detalii tehnice, iar `storage/logs/app.log` nu conține parole sau valori ale argumentelor.
5. Kitul de demonstrație din 13.4, pregătit și încercat o dată.
6. Commit-urile din 15.9.

Lipsurile găsite în pachete se rezolvă de proprietarul fișierului.

### 15.9 Istoricul Git

Istoricul se face la integrare, nu în pachete (3.1, regula 18), în folderul proiectului:
- `git init` înaintea pachetelor F0A și F0B; nimic nu se comite până nu există `.gitignore` (F0A, 13.8), care intră în primul commit; identitatea este cea globală a autorului proiectului (`git config --global user.name` / `user.email`, verificate înainte; nu se schimbă).
- Câte un commit pentru fiecare funcționalitate, imediat după ce pachetul care o conține este verificat; fișierele se adaugă cu căi explicite (`git add app/Core config/routes.php ...`), niciodată `git add -A` (nu intră `.env`, `vendor/`, `storage/logs/*.log`, fișierele încărcate la probe).
- Testele intră în același commit cu funcționalitatea pe care o verifică; corecturile de după integrare sunt commit-uri separate („Corectează ...”). Niciodată un singur commit cu tot proiectul.
- Cel puțin 15 commit-uri, cu mesaje în română, la imperativ. Lista orientativă, în ordinea lucrului: Scheletul proiectului (Composer, PHPUnit, configurare); Nucleul cerere–răspuns, rutarea și containerul; Sesiunea, protecția CSRF și autentificarea; Validarea formularelor; Layout-urile, stilurile de bază și paginile de eroare; Schema bazei de date; Modelele, enumerările și excepțiile; Depozitele PDO; Datele demo și instalarea; Catalogul, căutarea și pagina jocului; Caruselul de pe prima pagină; Recenziile; Înregistrarea și autentificarea cu limitarea încercărilor; Portofelul și pagina contului; Coșul și finalizarea comenzii; Biblioteca, descărcarea și rambursarea; Lista de dorințe și istoricul comenzilor; Administrarea jocurilor și încărcarea fișierelor; Administrarea genurilor, utilizatorilor și comenzilor.
- La final `git status` nu arată nimic de comis, iar `git log --oneline` intră în scenariul din 13.4.

---

## 16. Întrebări deschise și riscuri

Hotărârile inițiale nu au fost schimbate; mai jos sunt locurile în care specificația le precizează sau le completează, cu motivul.

**Completări și precizări ale hotărârilor**
1. **`PdoRepository` primește `Database`, nu `PDO`.** Hotărârile inițiale spun „pe un PDO primit în constructor”, dar cer și conectare leneșă. Dacă depozitele ar primi `PDO`, containerul ar deschide conexiunea la crearea oricărui controller care are un depozit, iar paginile 404 ar da 503 cu MySQL oprit. `Database::pdo()` păstrează conectarea la primul SQL real.
2. **Clase adăugate față de hotărârile inițiale**, fiecare cu un motiv concret: `WishlistService`, `GenreAdminService`, `UserAdminService` (regulile listei de dorințe, ale genurilor și ale utilizatorilor nu au loc în controllere subțiri); `WalletPolicy` (constantele portofelului sunt citite de P1 și de P2, care lucrează în paralel); `HttpContext` (un singur parametru pentru dependențele comune ale controllerelor, în loc de cinci repetate în fiecare constructor); `RouteMatch`, `UploadedFile`, `RedirectGuard`, `ViewState`, `GameUploads`, `ReviewSummary`, `GameSales`; excepțiile `UnauthorizedException`, `AccountDisabledException`, `WalletLimitExceededException`, `DomainRuleException`.
3. **„Env/Config” este o singură clasă, `Config`** (citește `.env` și oferă valorile). Două clase ar fi fost cod în plus fără responsabilitate distinctă.
4. **`ViewState` este stare statică.** Funcțiile globale `url()`, `csrf_field()`, `old()` cerute de hotărârile inițiale nu primesc parametri, deci au nevoie de un loc comun de unde să citească calea de bază și sesiunea. Este singura stare globală din aplicație și se inițializează explicit la fiecare cerere.
5. **CSRF invalid → 403**, nu 419 (419 nu este un cod HTTP standard).
6. **Neautentificat pe rută protejată → redirect la login, nu pagină 401.** Distincția 401/403 din laborator se păstrează semantic (vezi 6.15, pasul 7); o aplicație HTML redirecționează în loc să afișeze 401. `UnauthorizedException` (401) există pentru `requireUser()`.
7. **Resursa altui utilizator → 404, nu 403**, ca să nu se confirme existența ei (comenzi, descărcări).
8. **Căi POST explicite (`/delete`, `/publish`)** în loc de `PATCH`/`DELETE` din laborator: formularele HTML cunosc doar GET și POST.
9. **`GameUploads::MAX_SCREENSHOTS`**: valoarea este 6 (6 × 4 MB + 4 + 4 + 6 = 38 MB), sub `post_max_size` = 40M din XAMPP. Dacă o trimitere depășește totuși `post_max_size`, PHP golește `$_POST`, tokenul CSRF lipsește și utilizatorul vede „Formularul a expirat” — mesaj înșelător, dar sigur. Se poate documenta în README.
10. **Slug-ul unui joc nu se schimbă la editare**, ca linkurile existente să rămână valide.
11. **Contul `elena` este dezactivat în datele demo** (pentru demonstrarea regulii), deși hotărârile inițiale spun doar „4–5 utilizatori fictivi cu recenzii”; recenziile ei rămân vizibile.
12. **Plafonul de 5.000 lei se aplică doar depunerilor**; o rambursare îl poate depăși (banii erau deja ai utilizatorului).

**Riscuri tehnice**
13. `seed.sql` folosește secvențe `\n` și `\'` în șiruri; dacă serverul MySQL ar avea `NO_BACKSLASH_ESCAPES` în `sql_mode` (nu este cazul în XAMPP), importul s-ar strica.
14. CHECK este aplicat de MariaDB 10.4 și de MySQL ≥ 8.0.16; pe versiuni mai vechi de MySQL este ignorat (regulile rămân în servicii). MySQL 8.0.17+ afișează avertismente de depreciere pentru `TINYINT(1)`; sunt inofensive.
15. `LIKE '%termen%'` nu folosește index; la volumul proiectului nu contează.
16. Catalogul `resources/jocuri.json` are 10 genuri și 18 jocuri, cu exact cheile din 13.2 (prețuri între 0 și 249,99 lei, două jocuri gratuite: `G[9]` și `G[11]`); imaginile lui stau în 18 foldere (cover, banner, shot-N), iar sunetele sunt 3 fișiere MP3. `build-seed` verifică totuși existența fiecărui fișier și se oprește la prima diferență față de 13.2.
17. Comenzile presupun `C:\xampp\php` și `C:\xampp\mysql\bin` în `PATH`; rămân două capcane: un terminal deschis înainte de modificarea `PATH`-ului nu vede `php`, iar Git Bash nu rulează `composer.bat` (soluțiile în 15, regulile comune).
18. Cu `php -S 127.0.0.1:8000 -t public` (fără script de rutare), serverul încorporat trimite la `public/index.php` doar căile fără punct în ultimul segment; slugurile și rutele aplicației nu conțin puncte, deci funcționează. Varianta `php -S 127.0.0.1:8000 -t public public/index.php` folosește explicit ramura `cli-server` din `index.php` și este echivalentă.
19. Joncțiunea funcționează doar dacă Apache are `FollowSymLinks` (implicit în XAMPP) și `AllowOverride All` pentru `htdocs` (tot implicit); altfel `.htaccess` este ignorat și rutele dau 404 Apache.
20. Descărcarea marchează jocul ca descărcat înainte de transferul efectiv; dacă transferul eșuează, rambursarea nu mai este posibilă. Acceptabil pentru un pachet demonstrativ.
21. Două finalizări de comandă sau rambursări simultane ale aceluiași utilizator (din două sesiuni) sunt serializate de `lockForUpdate` (9.5, 9.6): a doua așteaptă câteva milisecunde și vede starea lăsată de prima (coș gol → „Coșul tău este gol.”; joc deja rambursat → 404). Blocarea este pe rândul utilizatorului, deci utilizatorii diferiți nu se așteaptă între ei.
22. `@getimagesize` folosește operatorul de suprimare; este singura utilizare și este justificată în comentariu (fișierele corupte pot emite avertismente care, altfel, ar deveni excepții prin `set_error_handler`).
23. Laboratoarele nu acoperă PHP, MVC, interfețe, moștenire, PHPUnit, carusel și implementarea tokenului CSRF; pentru acestea, proiectul aplică principiile din laboratoare (straturi, validare pe server, interogări parametrizate, Arrange–Act–Assert).
24. Nota „Cont demo: jucator@stream.test / parola1234” de pe pagina de autentificare este utilă la demonstrație; într-o aplicație reală ar fi eliminată.
25. Alte curse rare, neacoperite intenționat: două cereri simultane care adaugă același joc în coș sau în lista de dorințe, care creează același gen ori același slug, sau care modifică un utilizator șters între timp. Constrângerile bazei de date (chei primare, `UNIQUE`, chei străine) păstrează datele corecte, iar cererea pierzătoare primește pagina 500 cu mesaj generic. Tratarea fiecărui caz în contracte (`?int` / `bool` în loc de `void`) ar adăuga complexitate nejustificată pentru situații pe care un singur browser nu le poate produce.
26. Durata răspunsului la autentificare diferă puțin între un e-mail inexistent (fără `password_verify`) și o parolă greșită; un atacator ar putea afla astfel dacă un cont există. Nu se compensează: pagina de înregistrare spune oricum, prin mesajul „Există deja un cont cu această adresă de e-mail.” (9.2), dacă o adresă este folosită (12, regula 18).
27. Limitarea încercărilor este pe perechea e-mail + IP (hotărâre inițială); nu există și o limită doar pe IP, deci cineva poate încerca câte o parolă pe multe conturi. Pentru un proiect local este acceptat; o limită pe IP ar fi o funcționalitate nouă.
28. Cu `APP_DEBUG=false`, un avertisment PHP (de exemplu o variabilă nedefinită într-o vedere) nu oprește pagina, ci doar se scrie în `storage/logs/app.log` (6.15). De aceea trecerea cu `APP_DEBUG=true` din 15.8 este obligatorie înainte de cea finală.


---

## Anexă — abateri acceptate față de specificație (2026-12-16, după audit și finisaje)

Codul din depozit este sursa de adevăr; lista de mai jos spune unde diferă, cu bună știință, de secțiunile de mai sus.

- **11.1 / 10:** `purchaseState` are și valoarea `unavailable` (insigna „Retras din magazin”, fără formularul de coș); `ReviewController` primește `LibraryRepositoryInterface` și refuză recenzia la un joc retras nedeținut (404); `Review::canBeDeletedBy(User)` ține regula „autorul sau un administrator”.
- **9:** `DownloadService::createPackage` face owns → markDownloaded → owns → arhivă; `GenreAdminService` respinge numele al cărui slug trece de 60 de octeți („Numele genului este prea lung.”); `GameAdminService::MISSING_COVER_MESSAGE` este public, iar `GameAdminController::validatedGameData(bool $isCoverMissing)` adună lipsa copertei și a genului cu celelalte erori.
- **6 / 10:** `Response::OK` și `Response::SERVICE_UNAVAILABLE`; antetul `X-Powered-By` este eliminat; `ErrorHandler::LOG_FILE` este public; `Controller` (de bază) are `validatedGameId()` și `BOOLEAN_VALUES`; proprietățile controllerelor de administrare se numesc `$gameAdminService`, `$genreAdminService`, `$userAdminService`.
- **Bani:** `Money::formatWholeUnits(int $cents)` și helperul `format_whole_amount()`; vederile și `WalletController::allowedAmounts` nu mai fac `intdiv`.
- **Validare:** `Validator::textValue` tratează textul care nu este UTF-8 valid ca pe un câmp gol; mesajul `StrongPassword` nu mai pomenește octeți; mesajele excepțiilor își iau valorile din constante.
- **11.7 / 11.8 / 11.9 (CSS, JS):** grila de jocuri are trei trepte (150 px sub 600 px, 200 px de la 600 px, 240 px de la 1200 px); clase noi: `wallet-grid`, `wallet-history`, `table__actions--row`; `/admin/users` are 6 coloane (rolul cu butonul „Salvează” pe un rând, starea separat); meniul din antet are spațieri mai mici între 900 și 1199 px; mesajul flash are lățimea cardului pe paginile cu `container--narrow` (`:has()`); punctele caruselului folosesc `--color-text-muted`; diapozitivele inactive primesc `inert`.
- **13 (date demo):** `bin/build-seed.php` cere calea catalogului ca argument; textele recenziilor sunt 17, câte unul pentru fiecare recenzie (11 pozitive, 4 negative și 2 pentru jocurile cu multiplayer); verdictele, utilizatorii, comenzile și soldurile sunt neschimbate.
- **Depozit:** `.gitignore` acoperă `/storage/logs/*` (cu `.gitkeep` păstrat), `/*.sql`, `*.zip`, `.DS_Store`; README-ul final are tabelul „Cerințele din barem → unde se văd”.
- **Lăsate așa, cu bună știință:** `maxlength` scris de mână în vederi; celelalte sesiuni rămân active după schimbarea parolei; antetul `Server` al Apache ține de `httpd.conf`.

Schimbările făcute după lista de mai sus:

- **8.3 / 8.4 / 9.6 / 10.3 / 11.5 (rambursare):** un joc primit gratuit nu se rambursează. `RefundPolicy::isRefundable` primește întâi suma plătită (`int $paidCents`), care trebuie să fie mai mare decât 0; ramurile pentru suma 0 au dispărut din `RefundService` și `LibraryController`. Mesajul `RefundNotAllowedException` este „Rambursarea nu este posibilă: se rambursează numai jocurile plătite și nedescărcate, în 14 zile de la cumpărare.”; biblioteca și pagina „Despre” spun aceeași regulă.
- **14 (teste):** sunt 116 cazuri, nu 115: `RefundPolicyTest` are în plus „Refuză rambursarea unui joc primit gratuit”.
- **8.4 / 10.2 / 10.4 / 11.5 (texte):** mesajul pentru fonduri insuficiente se încheie cu „Adaugă fonduri pentru a finaliza comanda.”; regula numelui de utilizator scrie caracterele permise între ghilimele („_”, „.” și „-”); administrarea utilizatorilor spune „Rolul utilizatorului …” și „Contul utilizatorului …”; coloana „Slug” din administrarea genurilor se numește „Adresa (slug)”; biblioteca scrie „Gratuit” la un joc primit gratuit; pagina jocului scrie numele o singură dată când dezvoltatorul este și editor.
- **11.3 / 11.5 (subsolul, „Despre”):** subsolul nu mai are linkul către `/health` (ruta rămâne); pagina „Despre” are și secțiunea „Autori și resurse”, iar îndemnul de a crea un cont apare numai vizitatorilor.
- **11.10 (`app.js`):** o pagină readusă de butonul Înapoi din memoria browserului (`pageshow` cu `event.persisted`) se cere din nou de la server, ca să nu arate coșul și soldul de dinainte de plată.
- **13.8 (`composer.json`):** pachetul se numește `niuninmatei/stream`, are altă descriere și câmpul `authors`.
- **2 (arbore):** în plus sunt `.gitattributes`, `docs/` (documentația, inclusiv această specificație, și programul care verifică ghidul) și `resources/` (catalogul `jocuri.json`, programele Python care au desenat imaginile și au sintetizat muzica, kitul de demonstrație din `resources/demo` și programul de captură pentru verificare din `resources/e2e`); `.gitignore` are în plus rândurile pentru ce produc aceste programe și pentru mediul Python (`.venv`).
- **15.9 (istoricul Git):** commit-urile au fost înregistrate la sfârșitul fiecărei etape de lucru, împărțite pe subiecte; pachetele P1–P4 sunt pe ramurile `catalog`, `cont`, `comert` și `administrare`, unite în `main`.
