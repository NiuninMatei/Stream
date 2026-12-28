# Verificările aplicației

Autor: Claude (asistent AI, Anthropic), la cererea și sub îndrumarea autorului proiectului. Nota spune ce s-a verificat pe aplicație pe 16 și 17 decembrie 2026, cu ce rezultat, și ce nu s-a verificat. Verificările au fost făcute de asistent, în treceri separate de scrierea codului, pe Windows 11 cu XAMPP 8.2.12 (PHP 8.2.12, Apache 2.4.58, MariaDB 10.4.32): prin citirea codului, din linia de comandă, cu cereri HTTP și cu scripturi temporare, care nu s-au păstrat, pentru Chrome fără interfață (puppeteer-core). Cifrele sunt cele din rapoartele de lucru de atunci, care nu sunt publicate; numai secțiunea 2 a fost refăcută, pe 2026-12-28. Verificările despre originea resurselor și despre licențe sunt în [docs/licente](licente).

## 1. Rundele

| Runda | Versiunea | Ce a cuprins | Rezultatul |
|---|---|---|---|
| Auditul, 16 decembrie | `e409378` | aplicația pornită, securitatea, aspectul, conformitatea cu [specificația](specificatie.md), Clean Code, README | 45 de constatări: niciuna blocantă, 6 importante, 39 minore. După corecturi (`15dda0f`–`0caea8a`), reverificarea a confirmat 36 reparate și 4 respinse cu motiv. Din cele 5 amânate, două au fost reparate la finisaje, două priveau configurarea locală și documentația, iar una (limitele `maxlength` scrise direct în vederi) a rămas |
| Finisajele, 16 decembrie | `d9a652f`–`c4f59a4` | textele interfeței, utilizatorii și formularul de joc din administrare, o copie curată instalată după README | confirmate; două inexactități mici din README, corectate |
| Verificarea dinaintea predării, 16–17 decembrie | `b846131` | instalarea, parcursul vizitatorului și al utilizatorului, administrarea și securitatea, codul, textele, istoricul Git, datele | nimic blocant în aplicație; o greșeală blocantă în README (extensia `zip`, secțiunea 7). Corecturile sunt commit-urile `8efb471`–`73162b8` |
| Confirmarea, 17 decembrie | `73162b8` | reinstalarea după README, corecturile, parcursul complet, datele demo | confirmată; singura constatare despre aplicație, minoră: un joc gratuit putea fi „rambursat” |
| Ultima corectură, 17 decembrie | `e5a6e6c`, versiunea predată | regula de rambursare, la un joc gratuit și la jocuri plătite | confirmată |

## 2. Testele și codul (refăcute pe 2026-12-28, pe `e5a6e6c`)

- PHPUnit 11.5.58: 116 teste, 338 de aserțiuni, toate trecute, atât în ordinea obișnuită, cât și în ordine aleatoare (semințele 1, 42, 2026 și 777). La audit treceau toate cele 115 teste de atunci (337 de aserțiuni), în ordinea obișnuită.
- `php -l` pe cele 200 de fișiere PHP: nicio eroare. `composer validate --strict`: valid.
- Căutările din specificație (15.1): `strict_types` în toate fișierele PHP, în afară de vederi; SQL numai în `app/Repositories` și în `app/Core/Database.php`; niciun `SELECT *`; niciun stil ori script inline; nicio afișare fără `e()` în afara excepțiilor permise; niciun `innerHTML` ori `eval` în JavaScript; 25 de formulare POST și 25 de apeluri `csrf_field()`.

## 3. Funcționarea

- Scenariul demonstrației (specificația, 13.4), parcurs automat prin interfața reală, cu formulare completate și trimise prin clic, cu fișiere încărcate și cu ferestrele de confirmare acceptate. La audit, trei treceri (cu `APP_DEBUG=true`, cu `APP_DEBUG=false` și cu aplicația deschisă prin rădăcina proiectului în loc de `public`) au avut fiecare 40 de pași reușiți din 41. Pasul rămas, reluarea derulării automate a caruselului, eșua din cauza testului, care lăsase focusul în carusel; verificat separat, funcționa. După corecturi: 42 de pași din 42, cu ambele valori ale lui `APP_DEBUG`.
- Toate linkurile interne, parcurse automat: la audit, 165 de pagini (54 ca vizitator, 45 ca utilizator, 66 ca administrator) și 275 de încărcări de resurse; pe `73162b8`, 158 de pagini (53, 41 și 64). Toate au răspuns cu 200, fără imagini stricate, fără erori JavaScript și fără încălcări ale politicii Content-Security-Policy.
- Înainte de predare s-au mai încercat: înregistrarea, schimbarea parolei, blocarea după 5 parole greșite, contul dezactivat; depunerile, plafonul portofelului, plata refuzată și cea reușită, comanda gratuită; descărcarea, rambursarea, recenziile, lista de dorințe; în administrare, un joc nou cu copertă, banner, sunet și capturi, editarea, retragerea și republicarea lui, refuzul ștergerii unui joc cumpărat, genurile, rolurile și conturile.
- După încercările din administrare, în baza lor de probă soldul fiecăruia dintre cele 8 conturi (cele 7 demo și unul creat la probe) era egal cu suma mișcărilor lui, iar totalul fiecăreia dintre cele 10 comenzi (cele 8 demo și două făcute la probe) era egal cu suma liniilor ei.

## 4. Securitatea

- Accesul: toate cele 45 de rute, cerute ca vizitator, ca utilizator și ca administrator, au răspuns după nivelul lor (pagina, trimiterea la autentificare ori 403). Comanda altui utilizator dă 404, la fel descărcarea și rambursarea unui joc nedeținut; ștergerea recenziei altcuiva dă 403.
- CSRF: toate cele 24 de rute POST refuză cererile fără token ori cu un token greșit, inclusiv cu tokenul altei sesiuni și cu cel de dinainte de autentificare.
- XSS: cod HTML și JavaScript în cele 13 câmpuri de text ale unui joc, într-un gen, într-o recenzie și în parametrii adreselor. Pe cele 32 de pagini parcurse nu s-a executat nimic.
- SQL Injection: căutarea `' OR 1=1 -- ` dă 0 rezultate, iar textul străin din sortare, gen și pagină este ignorat.
- Cererile modificate de mână: rolul, soldul, prețul ori totalul adăugate într-un formular sunt ignorate, iar redirecționarea de după autentificare nu poate duce pe alt site.
- Încărcarea fișierelor: sunt respinse fișierele PHP ori text redenumite `.jpg`, SVG, GIF, JPEG și MP3 false și fișierele prea mari. Fișierele PHP puse de mână în `public/uploads` nu se execută.
- Fișierele care nu trebuie servite (`.env`, `.git`, `app/`, `config/`, `database/`, `vendor/`, `tests/`, `storage/logs/app.log`) dau 404 prin Apache.
- Cu `APP_DEBUG=false`, paginile 403, 404, 500 și 503 nu arată detalii tehnice. Jurnalul nu conținea parole ori tokenuri.

## 5. Cererile simultane

Cu procese PHP pornite în același timp, direct pe servicii:

- 6 finalizări ale aceleiași comenzi: una reușește, celelalte 5 găsesc coșul gol;
- 6 rambursări ale aceluiași joc: una reușește;
- 6 depuneri de 100 de lei, de la un sold de 4.800 de lei: două reușesc, iar soldul se oprește la plafonul de 5.000 de lei;
- descărcarea și rambursarea aceluiași joc: la audit au reușit amândouă într-una din 8 încercări; după corectură (`cf76aec`), niciodată în 20, apoi în alte 12 încercări.

Două cereri de plată trimise simultan aplicației pornite au produs o singură comandă și o singură debitare.

## 6. Aspectul și accesibilitatea

- 221 de capturi la 375, 768 și 1280 px (paginile, stările de eroare, texte foarte lungi), dintre care circa 40 privite, iar restul controlate prin măsurători: nicio derulare orizontală a paginii, niciun element ieșit din ecran, nicio imagine deformată, niciun câmp fără etichetă; contrastul textului respectă nivelul AA.
- 18 pagini parcurse cu tasta Tab: focusul se vede la fiecare oprire, iar primul este linkul care sare la conținut. Meniul de telefon se închide cu Escape.
- Caruselul: butoanele, punctele, săgețile de la tastatură, pauza cât timp mouse-ul ori focusul este pe el, butonul de oprire. Cu `prefers-reduced-motion` nu derulează singur, iar fără JavaScript rămâne derulabil.

## 7. Instalarea

- `b846131`, instalată întocmai după README, a mers în toate cele trei feluri: prin joncțiune, cu proiectul copiat în `htdocs` și cu serverul încorporat al PHP. Importul direct al fișierelor `schema.sql` și `seed.sql` într-o bază nouă dă aceleași 18 jocuri. `73162b8` a fost instalată din nou, prin joncțiune.
- README-ul spunea că extensia `zip` este activă implicit. În fișierul `php.ini` livrat de XAMPP 8.2.12 rândul ei este comentat, așa că `composer install` s-ar fi oprit pe un calculator nou; pasul de activare a fost adăugat în README.

## 8. Principalele defecte găsite și corectate

| Defectul | Corectura |
|---|---|
| un text care nu era UTF-8 valid ajungea la baza de date și dădea eroarea 500 | `15dda0f` |
| descărcarea și rambursarea aceluiași joc, trimise în același timp, puteau reuși amândouă | `cf76aec` |
| un gen al cărui nume dădea o adresă prea lungă producea eroarea 500 | `7eeadf4` |
| la un joc retras, administratorul vedea „Adaugă în coș”, care ducea la 404 | `b2cab52` |
| pe telefon, grila de jocuri avea o singură coloană | `2df728e` |
| după plată, butonul Înapoi arăta coșul și soldul de dinainte | `171d10b` |
| README-ul nu spunea că extensia `zip` trebuie activată | `73162b8` |
| un joc primit gratuit putea fi „rambursat” | `e5a6e6c` |

## 9. Ce nu s-a verificat

- alte browsere decât Chrome, cititoarele de ecran și glisarea pe un ecran tactil real;
- atributul `Secure` al cookie-ului de sesiune sub HTTPS: mediul local servea numai HTTP, deci a fost citit doar codul;
- instalarea pe un calculator pe care XAMPP abia a fost instalat: starea inițială a extensiilor PHP a fost citită din copia fișierului `php.ini` făcută la instalare;
- contrastul textului așezat peste imagini, apreciat numai din capturi;
- cum sună fragmentele muzicale: s-a verificat numai că redarea pornește, iar nivelul sonor a fost măsurat.
