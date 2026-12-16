<?php

declare(strict_types=1);

/*
 * Generează database/seed.sql din jocuri.json și copiază imaginile și sunetele în public/assets.
 * Rulare: php bin/build-seed.php <cale/către/jocuri.json>
 * Pasul e opțional: seed.sql, imaginile și sunetele generate sunt deja în depozit.
 * Se poate rula oricând din nou: fișierele copiate se suprascriu, iar seed.sql se regenerează.
 */

use App\Models\Game;

$root = dirname(__DIR__);
require $root . '/vendor/autoload.php';

const MIN_GENRES = 10;
const MIN_GAMES = 18;
const RETIRED_GAME_INDEX = 17;              // G[17]: joc retras din magazin, deținut de „jucator”
const CATALOG_SIZE_FOR_BUYERS = 17;         // utilizatorii 3–7 cumpără numai din G[0]..G[16]
const GAMES_PER_BUYER = 3;
const DEPOSIT_CENTS = 25000;                // fiecare depunere demo are 250 de lei
const DEPOSIT_DESCRIPTION = 'Adăugare de fonduri (simulare)';
const FIRST_DEPOSIT_DAYS_AGO = 45;          // a m-a depunere are loc acum 45 − m zile, înaintea oricărei comenzi
const JUCATOR_MIN_BALANCE_CENTS = 20000;    // „jucator” trebuie să își permită coșul și încă o cumpărare
const JUCATOR_CART_MARGIN_CENTS = 5000;
const USER_ID_JUCATOR = 2;
const FIRST_BUYER_ID = 3;                   // andreea; apoi mihai, ioana, radu, elena
const BUYER_COUNT = 5;                      // utilizatorii 3–7
const JUCATOR_WISHLIST = [3, 4];            // indicii jocurilor din lista de dorințe a lui „jucator”
const JUCATOR_CART = 5;                     // indicele jocului din coșul lui „jucator”
const IMAGE_PATH_PREFIX = 'assets/img/games/';
const AUDIO_PATH_PREFIX = 'assets/audio/';
const SLUG_PATTERN = '/^[a-z0-9-]+$/';
const MEDIA_FILE_PATTERN = '/^[A-Za-z0-9_.-]+$/';
const MAX_TEXT_BYTES = 65535;               // limita unei coloane TEXT
const PASSWORD_COST = 12;                   // bcrypt, același cost ca PasswordHasher::DEFAULT_COST

/** Conturile demo (vezi README, „Conturi demo”): id, username, e-mail, parolă, rol, activ. */
const DEMO_USERS = [
    [1, 'admin', 'admin@stream.test', 'admin1234', 'admin', true],
    [2, 'jucator', 'jucator@stream.test', 'parola1234', 'user', true],
    [3, 'andreea', 'andreea@stream.test', 'parola1234', 'user', true],
    [4, 'mihai', 'mihai@stream.test', 'parola1234', 'user', true],
    [5, 'ioana', 'ioana@stream.test', 'parola1234', 'user', true],
    [6, 'radu', 'radu@stream.test', 'parola1234', 'user', true],
    [7, 'elena', 'elena@stream.test', 'parola1234', 'user', false],
];

/**
 * Textele recenziilor pozitive ale utilizatorilor 3–7, folosite pe rând, în ordinea recenziilor,
 * fiecare o singură dată, ca să nu apară același text la jocuri diferite; ultimul este al lui „jucator”.
 * Fiecare text se potrivește jocului la care ajunge (descrierea și cerințele lui de sistem).
 */
const POSITIVE_REVIEW_TEXTS = [
    'Sunetul face aproape toată tensiunea: am jucat cu căștile și nu am mai stins lumina până la final.',
    'Mecanicile sunt simple la început, dar devin surprinzător de profunde după câteva ore de joc.',
    'Ceața și asfaltul ud schimbă complet fiecare etapă, iar notele copilotului chiar ajută la viraje.',
    'Controalele răspund bine, iar meniurile sunt clare. Se vede atenția la detalii.',
    'Am revenit la el în fiecare seară din ultima săptămână: fiecare sesiune aduce ceva nou.',
    'Enigmele încep ușor și devin tot mai ingenioase, iar editorul de niveluri îi dă jocului viață lungă.',
    'Fiecare coborâre arată altfel, iar combinațiile de relicve te fac să mai încerci o dată.',
    'Bătăliile tactice cer gândire, iar alegerile din dialoguri chiar schimbă povestea.',
    'Liniștea și ecourile sonarului creează o tensiune rară; ultimele ore m-au ținut cu sufletul la gură.',
    'Lumea deschisă e plină de legende românești, iar luptele cu parade și eschive sunt foarte bine făcute.',
    'Atmosfera m-a prins din primele minute, iar coloana sonoră se potrivește perfect cu ritmul jocului.',
];

/** Textele recenziilor negative, folosite pe rând, fiecare o singură dată; ultimul este al lui „jucator”. */
const NEGATIVE_REVIEW_TEXTS = [
    'Nivelul de dificultate crește prea brusc în a doua jumătate, ceea ce m-a descurajat.',
    'Primele ore sunt relaxante, dar după o vreme recoltele și drumurile la negustori se repetă prea des.',
    'Controalele sunt greoaie, iar tutorialul explică prea puțin. M-am plictisit repede.',
    'Ideea de la început e bună, dar după câteva ore totul devine repetitiv.',
];

/** Textele pozitive pentru jocurile care se pot juca împreună cu alții, folosite pe rând. */
const MULTIPLAYER_REVIEW_TEXTS = [
    'Am jucat împreună cu prietenii și ne-am distrat de minune.',
    'Navigarea cu busola prin dune e solicitantă, iar modul cu opt jucători e foarte distractiv.',
];

/** Indicii jocurilor cu mod cooperativ sau multiplayer (Grădina de pe Nor, Liga de Cartier, Raliul Dunelor). */
const MULTIPLAYER_GAME_INDICES = [10, 11, 13];

/** Recenziile lui „jucator” din scenariul demo: indicele jocului, i-a plăcut, indicele textului din lista potrivită. */
const JUCATOR_REVIEWS = [[0, true, 10], [1, false, 3]];

/** Limitele coloanelor din schema.sql, verificate înainte de generare. */
const GAME_TEXT_LIMITS = ['title' => 120, 'shortDescription' => 300, 'developer' => 100, 'publisher' => 100];
const REQUIREMENT_LIMITS = ['os' => 100, 'processor' => 150, 'memory' => 50, 'graphics' => 150, 'storage' => 50];
const GENRE_NAME_MAX = 50;
const GENRE_SLUG_MAX = 60;
const GAME_SLUG_MAX = 140;

/**
 * Oprește scriptul cu un mesaj care spune ce e greșit în catalogul JSON.
 */
function fail(string $subject, string $problem): never
{
    fwrite(STDERR, "Eroare în jocuri.json: {$subject}: {$problem}" . PHP_EOL);
    exit(1);
}

/**
 * Un șir SQL între apostrofuri. Rândurile noi devin secvența \n, deci niciun șir nu conține
 * un sfârșit de rând real (bin/install.php împarte fișierul după „;” + sfârșit de rând).
 */
function sqlString(string $value): string
{
    $escaped = str_replace(['\\', "'", "\r", "\n"], ['\\\\', "\\'", '', '\\n'], $value);

    return "'" . $escaped . "'";
}

function sqlNullableString(?string $value): string
{
    return $value === null ? 'NULL' : sqlString($value);
}

function sqlBool(bool $value): string
{
    return $value ? '1' : '0';
}

/**
 * Momentul relativ la data importului, ca termenele de rambursare să fie corecte în ziua instalării.
 */
function daysAgo(int $days, int $plusHours = 0): string
{
    $expression = "NOW() - INTERVAL {$days} DAY";

    return $plusHours === 0 ? $expression : "{$expression} + INTERVAL {$plusHours} HOUR";
}

/**
 * Un INSERT cu mai multe rânduri; valorile sunt deja scrise ca literali SQL.
 *
 * @param list<string> $columns
 * @param list<list<string>> $rows
 */
function insertStatement(string $table, array $columns, array $rows): string
{
    $values = array_map(fn (array $row): string => '(' . implode(', ', $row) . ')', $rows);

    return "INSERT INTO {$table} (" . implode(', ', $columns) . ") VALUES\n"
        . implode(",\n", $values) . ";\n";
}

/**
 * @return array{genres: list<array<string, mixed>>, games: list<array<string, mixed>>}
 */
function loadContent(string $jsonPath): array
{
    if (!is_file($jsonPath)) {
        fail($jsonPath, 'fișierul nu există');
    }

    try {
        $content = json_decode((string) file_get_contents($jsonPath), true, 512, JSON_THROW_ON_ERROR);
    } catch (JsonException $exception) {
        fail(basename($jsonPath), 'JSON invalid (' . $exception->getMessage() . ')');
    }

    if (!is_array($content['genres'] ?? null) || !is_array($content['games'] ?? null)) {
        fail(basename($jsonPath), 'lipsesc listele „genres” și „games”');
    }

    if (count($content['genres']) < MIN_GENRES || count($content['games']) < MIN_GAMES) {
        fail(basename($jsonPath), sprintf('sunt necesare cel puțin %d jocuri și %d genuri', MIN_GAMES, MIN_GENRES));
    }

    return ['genres' => array_values($content['genres']), 'games' => array_values($content['games'])];
}

function isTextWithin(mixed $value, int $maxLength): bool
{
    return is_string($value) && trim($value) !== '' && mb_strlen($value) <= $maxLength;
}

function isValidDate(mixed $value): bool
{
    if (!is_string($value)) {
        return false;
    }

    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);

    return $date !== false && $date->format('Y-m-d') === $value;
}

/**
 * @param list<array<string, mixed>> $genres
 */
function validateGenres(array $genres): void
{
    $names = [];
    $slugs = [];

    foreach ($genres as $index => $genre) {
        $slug = is_string($genre['slug'] ?? null) ? $genre['slug'] : "genul #{$index}";

        if (!isTextWithin($genre['name'] ?? null, GENRE_NAME_MAX)) {
            fail($slug, 'numele genului lipsește sau are peste ' . GENRE_NAME_MAX . ' de caractere');
        }
        if (!isTextWithin($genre['slug'] ?? null, GENRE_SLUG_MAX) || preg_match(SLUG_PATTERN, $slug) !== 1) {
            fail($slug, 'slugul genului trebuie să conțină doar a–z, 0–9 și „-” (cel mult ' . GENRE_SLUG_MAX . ')');
        }
        if (isset($names[$genre['name']]) || isset($slugs[$slug])) {
            fail($slug, 'genul apare de două ori');
        }

        $names[$genre['name']] = true;
        $slugs[$slug] = true;
    }
}

/**
 * Prima problemă a unui joc sau null dacă jocul este valid.
 *
 * @param array<string, mixed> $game
 * @param array<string, true> $genreSlugs
 */
function gameProblem(array $game, array $genreSlugs, string $contentDir): ?string
{
    foreach (GAME_TEXT_LIMITS as $key => $maxLength) {
        if (!isTextWithin($game[$key] ?? null, $maxLength)) {
            return "„{$key}” lipsește sau are peste {$maxLength} de caractere";
        }
    }

    $description = $game['description'] ?? null;
    if (!is_string($description) || trim($description) === '' || strlen($description) > MAX_TEXT_BYTES) {
        return '„description” lipsește sau este prea lungă';
    }

    $price = $game['priceCents'] ?? null;
    if (!is_int($price) || $price < 0 || $price > Game::MAX_PRICE_CENTS) {
        return '„priceCents” trebuie să fie un întreg între 0 și ' . Game::MAX_PRICE_CENTS;
    }

    $discount = $game['discountPercent'] ?? null;
    if (!is_int($discount) || $discount < 0 || $discount > Game::MAX_DISCOUNT_PERCENT) {
        return '„discountPercent” trebuie să fie un întreg între 0 și ' . Game::MAX_DISCOUNT_PERCENT;
    }

    if (!isValidDate($game['releaseDate'] ?? null)) {
        return '„releaseDate” trebuie să fie o dată validă AAAA-LL-ZZ';
    }

    if (!is_bool($game['isFeatured'] ?? null)) {
        return '„isFeatured” trebuie să fie true sau false';
    }

    return requirementsProblem($game['requirements'] ?? null)
        ?? genresProblem($game['genres'] ?? null, $genreSlugs)
        ?? mediaProblem($game, $contentDir);
}

function requirementsProblem(mixed $requirements): ?string
{
    if (!is_array($requirements)) {
        return '„requirements” lipsește';
    }

    foreach (REQUIREMENT_LIMITS as $key => $maxLength) {
        if (!isTextWithin($requirements[$key] ?? null, $maxLength)) {
            return "„requirements.{$key}” lipsește sau are peste {$maxLength} de caractere";
        }
    }

    return null;
}

/**
 * @param array<string, true> $genreSlugs
 */
function genresProblem(mixed $gameGenres, array $genreSlugs): ?string
{
    if (!is_array($gameGenres) || $gameGenres === []) {
        return '„genres” trebuie să fie o listă nevidă de sluguri';
    }

    foreach ($gameGenres as $slug) {
        if (!is_string($slug) || !isset($genreSlugs[$slug])) {
            return 'genul „' . (is_string($slug) ? $slug : '?') . '” nu există în lista de genuri';
        }
    }

    if (count(array_unique($gameGenres)) !== count($gameGenres)) {
        return 'un gen apare de două ori';
    }

    return null;
}

/**
 * Imaginile trebuie să fie în folderul jocului („<slug>/fișier”), iar sunetul în folderul audio.
 *
 * @param array<string, mixed> $game
 */
function mediaProblem(array $game, string $contentDir): ?string
{
    $images = $game['images'] ?? null;
    if (!is_array($images) || !is_array($images['screenshots'] ?? null)) {
        return '„images” trebuie să aibă „cover”, „banner” și lista „screenshots”';
    }

    $imageFiles = [$images['cover'] ?? null, ...array_values($images['screenshots'])];
    if (($images['banner'] ?? null) !== null) {
        $imageFiles[] = $images['banner'];
    }

    foreach ($imageFiles as $imageFile) {
        if (!isGameImage($imageFile, $game['slug'], $contentDir)) {
            return 'imaginea „' . (is_string($imageFile) ? $imageFile : '?') . '” lipsește din img/' . $game['slug'];
        }
    }

    $soundtrack = $game['soundtrack'] ?? null;
    if ($soundtrack !== null && !isMediaFile($soundtrack, $contentDir . '/audio')) {
        return 'sunetul „' . (is_string($soundtrack) ? $soundtrack : '?') . '” lipsește din audio';
    }

    return null;
}

function isGameImage(mixed $path, string $slug, string $contentDir): bool
{
    if (!is_string($path) || !str_starts_with($path, $slug . '/')) {
        return false;
    }

    return isMediaFile(substr($path, strlen($slug) + 1), $contentDir . '/img/' . $slug);
}

/**
 * Numele trebuie să fie un fișier simplu (fără „/” sau „..”) care există în folderul dat.
 */
function isMediaFile(mixed $fileName, string $directory): bool
{
    return is_string($fileName)
        && preg_match(MEDIA_FILE_PATTERN, $fileName) === 1
        && !str_contains($fileName, '..')
        && is_file($directory . '/' . $fileName);
}

/**
 * @param list<array<string, mixed>> $games
 * @param list<array<string, mixed>> $genres
 */
function validateGames(array $games, array $genres, string $contentDir): void
{
    $genreSlugs = array_fill_keys(array_column($genres, 'slug'), true);
    $seenSlugs = [];

    foreach ($games as $index => $game) {
        $slug = $game['slug'] ?? null;
        if (!is_string($slug) || preg_match(SLUG_PATTERN, $slug) !== 1 || strlen($slug) > GAME_SLUG_MAX) {
            fail("jocul #{$index}", 'slugul trebuie să conțină doar a–z, 0–9 și „-”');
        }
        if (isset($seenSlugs[$slug])) {
            fail($slug, 'slugul apare de două ori');
        }

        $problem = gameProblem($game, $genreSlugs, $contentDir);
        if ($problem !== null) {
            fail($slug, $problem);
        }

        $seenSlugs[$slug] = true;
    }
}

function copyFile(string $source, string $destination): void
{
    $directory = dirname($destination);
    if (!is_dir($directory) && !mkdir($directory, 0777, true) && !is_dir($directory)) {
        throw new RuntimeException("Nu pot crea folderul {$directory}.");
    }

    if (!copy($source, $destination)) {
        throw new RuntimeException("Nu pot copia {$source} în {$destination}.");
    }
}

/**
 * Copiază (cu suprascriere) imaginile fiecărui joc și sunetele în public/assets.
 *
 * @param list<array<string, mixed>> $games
 * @return int numărul de fișiere copiate
 */
function copyMedia(array $games, string $contentDir, string $publicDir): int
{
    $copied = 0;

    foreach ($games as $game) {
        $sourceDir = $contentDir . '/img/' . $game['slug'];
        $targetDir = $publicDir . '/' . IMAGE_PATH_PREFIX . $game['slug'];
        foreach (scandir($sourceDir) ?: [] as $fileName) {
            if (is_file($sourceDir . '/' . $fileName)) {
                copyFile($sourceDir . '/' . $fileName, $targetDir . '/' . $fileName);
                $copied++;
            }
        }

        $soundtrack = $game['soundtrack'] ?? null;
        if ($soundtrack !== null) {
            copyFile($contentDir . '/audio/' . $soundtrack, $publicDir . '/' . AUDIO_PATH_PREFIX . $soundtrack);
            $copied++;
        }
    }

    return $copied;
}

/**
 * Comenzile scenariului demo, în ordinea id-urilor: 1–3 ale lui „jucator”, apoi 4–8.
 * Fiecare linie are indicele jocului și momentul primei descărcări (null = nedescărcat).
 *
 * @return list<array{userId: int, daysAgo: int, items: list<array{gameIndex: int, downloadedAt: ?string}>}>
 */
function demoOrders(): array
{
    $orders = [
        ['userId' => USER_ID_JUCATOR, 'daysAgo' => 40, 'items' => [
            ['gameIndex' => RETIRED_GAME_INDEX, 'downloadedAt' => daysAgo(39)],
        ]],
        ['userId' => USER_ID_JUCATOR, 'daysAgo' => 20, 'items' => [
            ['gameIndex' => 0, 'downloadedAt' => daysAgo(19)],
            ['gameIndex' => 1, 'downloadedAt' => null],          // nedescărcat, dar în afara termenului
        ]],
        ['userId' => USER_ID_JUCATOR, 'daysAgo' => 3, 'items' => [
            ['gameIndex' => 2, 'downloadedAt' => null],          // rambursabil
        ]],
    ];

    for ($i = 0; $i < BUYER_COUNT; $i++) {
        $items = [];
        for ($j = 0; $j < GAMES_PER_BUYER; $j++) {
            $items[] = [
                'gameIndex' => (3 + 3 * $i + $j) % CATALOG_SIZE_FOR_BUYERS,
                'downloadedAt' => daysAgo(10 + $i, 1),          // descărcat la o oră după cumpărare
            ];
        }
        $orders[] = ['userId' => FIRST_BUYER_ID + $i, 'daysAgo' => 10 + $i, 'items' => $items];
    }

    return $orders;
}

/**
 * Prețul plătit pentru jocul cu indicele dat, cu aceeași formulă ca aplicația.
 *
 * @param list<array<string, mixed>> $games
 */
function paidCents(array $games, int $gameIndex): int
{
    return Game::calculateFinalPriceCents($games[$gameIndex]['priceCents'], $games[$gameIndex]['discountPercent']);
}

/**
 * @param list<array<string, mixed>> $games
 * @param array{userId: int, daysAgo: int, items: list<array{gameIndex: int, downloadedAt: ?string}>} $order
 */
function orderTotal(array $games, array $order): int
{
    return array_sum(array_map(fn (array $item): int => paidCents($games, $item['gameIndex']), $order['items']));
}

/**
 * Numărul minim de depuneri de 250 de lei care acoperă cheltuielile și soldul minim cerut.
 */
function depositCount(int $spentCents, int $minBalanceCents): int
{
    return max(0, (int) ceil(($spentCents + $minBalanceCents) / DEPOSIT_CENTS));
}

/**
 * Soldul cu care trebuie să rămână utilizatorul după comenzile demo.
 *
 * @param list<array<string, mixed>> $games
 */
function minimumBalance(array $games, int $userId): int
{
    if ($userId !== USER_ID_JUCATOR) {
        return 0;
    }

    return max(JUCATOR_MIN_BALANCE_CENTS, paidCents($games, JUCATOR_CART) + JUCATOR_CART_MARGIN_CENTS);
}

/**
 * @return list<list<string>>
 */
function depositRows(int $userId, int $count): array
{
    $rows = [];
    for ($m = 1; $m <= $count; $m++) {
        $rows[] = [
            (string) $userId,
            sqlString('deposit'),
            (string) DEPOSIT_CENTS,
            sqlString(DEPOSIT_DESCRIPTION),
            daysAgo(FIRST_DEPOSIT_DAYS_AGO - $m),
        ];
    }

    return $rows;
}

/**
 * Comenzile gratuite nu mișcă bani, deci nu au tranzacție (ca în CheckoutService).
 *
 * @param list<array<string, mixed>> $games
 * @param array<int, array{userId: int, daysAgo: int, items: list<array<string, mixed>>}> $userOrders
 * @return list<list<string>>
 */
function purchaseRows(array $games, array $userOrders): array
{
    $rows = [];
    foreach ($userOrders as $orderIndex => $order) {
        $total = orderTotal($games, $order);
        if ($total > 0) {
            $rows[] = [
                (string) $order['userId'],
                sqlString('purchase'),
                (string) -$total,
                sqlString(sprintf('Comanda #%d', $orderIndex + 1)),
                daysAgo($order['daysAgo']),
            ];
        }
    }

    return $rows;
}

/**
 * Tranzacțiile din portofel ale fiecărui utilizator (depuneri, apoi cumpărări) și soldul rezultat,
 * care este exact suma tranzacțiilor lui.
 *
 * @param list<array<string, mixed>> $games
 * @param list<array{userId: int, daysAgo: int, items: list<array{gameIndex: int, downloadedAt: ?string}>}> $orders
 * @return array{transactions: list<list<string>>, balances: array<int, int>}
 */
function walletScenario(array $games, array $orders): array
{
    $transactions = [];
    $balances = [];

    foreach (array_column(DEMO_USERS, 0) as $userId) {
        // array_filter păstrează cheile: cheia + 1 este id-ul comenzii.
        $userOrders = array_filter($orders, fn (array $order): bool => $order['userId'] === $userId);
        $spent = array_sum(array_map(fn (array $order): int => orderTotal($games, $order), $userOrders));
        $deposits = depositCount($spent, minimumBalance($games, $userId));

        $transactions = [...$transactions, ...depositRows($userId, $deposits), ...purchaseRows($games, $userOrders)];
        $balances[$userId] = $deposits * DEPOSIT_CENTS - $spent;
    }

    return ['transactions' => $transactions, 'balances' => $balances];
}

/**
 * Hash-urile deja scrise în seed.sql, după e-mail. Se refolosesc cât timp parola se potrivește,
 * ca o rulare repetată (de exemplu doar pentru recopierea imaginilor) să nu schimbe seed.sql.
 *
 * @return array<string, string>
 */
function existingPasswordHashes(string $seedPath): array
{
    if (!is_file($seedPath)) {
        return [];
    }

    // Pe fiecare rând din INSERT INTO users: 'e-mail', '$2y$...' (e-mailul urmat de hash-ul lui).
    preg_match_all('/\'([^\']+@stream\.test)\', \'(\$2y\$[^\']+)\'/', (string) file_get_contents($seedPath), $matches);

    return array_combine($matches[1], $matches[2]);
}

function passwordHash(string $password, ?string $existingHash): string
{
    if ($existingHash !== null && password_verify($password, $existingHash)) {
        return $existingHash;
    }

    return password_hash($password, PASSWORD_BCRYPT, ['cost' => PASSWORD_COST]);
}

/**
 * @param array<int, int> $balances
 * @param array<string, string> $existingHashes
 */
function usersSql(array $balances, array $existingHashes): string
{
    $rows = [];
    foreach (DEMO_USERS as [$id, $username, $email, $password, $role, $isActive]) {
        $rows[] = [
            (string) $id,
            sqlString($username),
            sqlString($email),
            sqlString(passwordHash($password, $existingHashes[$email] ?? null)),
            sqlString($role),
            (string) $balances[$id],
            sqlBool($isActive),
            daysAgo(60),
        ];
    }

    return insertStatement(
        'users',
        ['id', 'username', 'email', 'password_hash', 'role', 'wallet_balance_cents', 'is_active', 'created_at'],
        $rows,
    );
}

/**
 * @param list<array<string, mixed>> $genres
 */
function genresSql(array $genres): string
{
    $rows = [];
    foreach ($genres as $index => $genre) {
        $rows[] = [(string) ($index + 1), sqlString($genre['name']), sqlString($genre['slug'])];
    }

    return insertStatement('genres', ['id', 'name', 'slug'], $rows);
}

/**
 * @param list<array<string, mixed>> $games
 */
function gamesSql(array $games): string
{
    $rows = [];
    foreach ($games as $index => $game) {
        $requirements = $game['requirements'];
        $banner = $game['images']['banner'] ?? null;
        $soundtrack = $game['soundtrack'] ?? null;
        $rows[] = [
            gameId($index),
            sqlString($game['title']),
            sqlString($game['slug']),
            sqlString($game['shortDescription']),
            sqlString($game['description']),
            (string) $game['priceCents'],
            (string) $game['discountPercent'],
            sqlString($game['developer']),
            sqlString($game['publisher']),
            sqlString($game['releaseDate']),
            sqlString(IMAGE_PATH_PREFIX . $game['images']['cover']),
            sqlNullableString($banner === null ? null : IMAGE_PATH_PREFIX . $banner),
            sqlNullableString($soundtrack === null ? null : AUDIO_PATH_PREFIX . $soundtrack),
            sqlBool($game['isFeatured']),
            sqlBool($index !== RETIRED_GAME_INDEX),
            sqlString($requirements['os']),
            sqlString($requirements['processor']),
            sqlString($requirements['memory']),
            sqlString($requirements['graphics']),
            sqlString($requirements['storage']),
        ];
    }

    return insertStatement('games', [
        'id', 'title', 'slug', 'short_description', 'description', 'price_cents', 'discount_percent',
        'developer', 'publisher', 'release_date', 'cover_image', 'banner_image', 'soundtrack_file',
        'is_featured', 'is_published', 'min_os', 'min_processor', 'min_memory', 'min_graphics', 'min_storage',
    ], $rows);
}

/**
 * @param list<array<string, mixed>> $games
 * @param list<array<string, mixed>> $genres
 */
function gameGenresSql(array $games, array $genres): string
{
    $genreIds = array_flip(array_column($genres, 'slug'));
    $rows = [];
    foreach ($games as $index => $game) {
        foreach ($game['genres'] as $slug) {
            $rows[] = [gameId($index), (string) ($genreIds[$slug] + 1)];
        }
    }

    return insertStatement('game_genres', ['game_id', 'genre_id'], $rows);
}

/**
 * @param list<array<string, mixed>> $games
 * @return array{sql: string, count: int}
 */
function screenshotsSql(array $games): array
{
    $rows = [];
    foreach ($games as $index => $game) {
        foreach (array_values($game['images']['screenshots']) as $position => $shot) {
            $rows[] = [
                (string) (count($rows) + 1),
                gameId($index),
                sqlString(IMAGE_PATH_PREFIX . $shot),
                (string) ($position + 1),
            ];
        }
    }

    return [
        'sql' => insertStatement('game_screenshots', ['id', 'game_id', 'image_path', 'sort_order'], $rows),
        'count' => count($rows),
    ];
}

/**
 * Comenzile, liniile lor și jocurile din bibliotecă; id-urile sunt consecutive, în aceeași ordine.
 *
 * @param list<array<string, mixed>> $games
 * @param list<array{userId: int, daysAgo: int, items: list<array{gameIndex: int, downloadedAt: ?string}>}> $orders
 */
function ordersSql(array $games, array $orders): string
{
    $orderRows = [];
    $itemRows = [];
    $libraryRows = [];

    foreach ($orders as $orderIndex => $order) {
        $orderId = (string) ($orderIndex + 1);
        $createdAt = daysAgo($order['daysAgo']);
        $orderRows[] = [$orderId, (string) $order['userId'], (string) orderTotal($games, $order), $createdAt];

        foreach ($order['items'] as $item) {
            $itemId = (string) (count($itemRows) + 1);
            $gameId = gameId($item['gameIndex']);
            $itemRows[] = [$itemId, $orderId, $gameId, (string) paidCents($games, $item['gameIndex'])];
            $libraryRows[] = [(string) $order['userId'], $gameId, $itemId, $createdAt, $item['downloadedAt'] ?? 'NULL'];
        }
    }

    return insertStatement('orders', ['id', 'user_id', 'total_cents', 'created_at'], $orderRows)
        . insertStatement('order_items', ['id', 'order_id', 'game_id', 'price_cents'], $itemRows)
        . insertStatement(
            'library_items',
            ['user_id', 'game_id', 'order_item_id', 'acquired_at', 'first_downloaded_at'],
            $libraryRows,
        );
}

/**
 * Recenziile lui „jucator”, apoi câte una pentru fiecare joc cumpărat de utilizatorii 3–7.
 * Verdictul se alternează după o regulă fixă, iar textul se alege din lista care se potrivește verdictului.
 *
 * @param list<array{userId: int, daysAgo: int, items: list<array{gameIndex: int, downloadedAt: ?string}>}> $orders
 * @return array{sql: string, count: int}
 */
function reviewsSql(array $orders): array
{
    $rows = [];
    foreach (JUCATOR_REVIEWS as [$gameIndex, $isRecommended, $textIndex]) {
        $texts = $isRecommended ? POSITIVE_REVIEW_TEXTS : NEGATIVE_REVIEW_TEXTS;
        $rows[] = reviewRow(USER_ID_JUCATOR, $gameIndex, $isRecommended, $texts[$textIndex], daysAgo(18));
    }

    $positiveCount = 0;
    $negativeCount = 0;
    $multiplayerCount = 0;

    $buyerOrders = array_values(array_filter($orders, fn (array $order): bool => $order['userId'] >= FIRST_BUYER_ID));
    foreach ($buyerOrders as $i => $order) {
        foreach ($order['items'] as $j => $item) {
            $isRecommended = ($i + $j) % 4 !== 3;
            $isMultiplayer = in_array($item['gameIndex'], MULTIPLAYER_GAME_INDICES, true);
            $body = match (true) {
                !$isRecommended => NEGATIVE_REVIEW_TEXTS[$negativeCount++ % count(NEGATIVE_REVIEW_TEXTS)],
                $isMultiplayer => MULTIPLAYER_REVIEW_TEXTS[$multiplayerCount++ % count(MULTIPLAYER_REVIEW_TEXTS)],
                default => POSITIVE_REVIEW_TEXTS[$positiveCount++ % count(POSITIVE_REVIEW_TEXTS)],
            };
            $rows[] = reviewRow($order['userId'], $item['gameIndex'], $isRecommended, $body, daysAgo($order['daysAgo'], 2));
        }
    }

    $columns = ['user_id', 'game_id', 'is_recommended', 'body', 'created_at', 'updated_at'];

    return ['sql' => insertStatement('reviews', ['id', ...$columns], addIds($rows)), 'count' => count($rows)];
}

/**
 * created_at și updated_at sunt egale: recenziile demo nu apar ca „editate”.
 *
 * @return list<string>
 */
function reviewRow(int $userId, int $gameIndex, bool $isRecommended, string $body, string $createdAt): array
{
    return [(string) $userId, gameId($gameIndex), sqlBool($isRecommended), sqlString($body), $createdAt, $createdAt];
}

/**
 * @param list<list<string>> $rows
 * @return list<list<string>>
 */
function addIds(array $rows): array
{
    return array_map(fn (array $row, int $index): array => [(string) ($index + 1), ...$row], $rows, array_keys($rows));
}

/**
 * Id-ul din baza de date al jocului G[index]: id-urile urmează ordinea din jocuri.json, de la 1.
 */
function gameId(int $gameIndex): string
{
    return (string) ($gameIndex + 1);
}

/**
 * Lista de dorințe (G[3], G[4]) și coșul (G[5]) lui „jucator”.
 */
function wishlistAndCartSql(): string
{
    $jucator = (string) USER_ID_JUCATOR;

    return insertStatement('wishlist_items', ['user_id', 'game_id', 'added_at'], [
        [$jucator, gameId(JUCATOR_WISHLIST[0]), daysAgo(5)],
        [$jucator, gameId(JUCATOR_WISHLIST[1]), daysAgo(4)],
    ]) . insertStatement('cart_items', ['user_id', 'game_id', 'added_at'], [
        [$jucator, gameId(JUCATOR_CART), daysAgo(1)],
    ]);
}

// ---------------------------------------------------------------------------
// Pașii scriptului
// ---------------------------------------------------------------------------

if (!isset($argv[1])) {
    fwrite(STDERR, 'Utilizare: php bin/build-seed.php <cale/către/jocuri.json>' . PHP_EOL);
    exit(1);
}

$jsonPath = $argv[1];
$contentDir = dirname($jsonPath);

$content = loadContent($jsonPath);
$genres = $content['genres'];
$games = $content['games'];
validateGenres($genres);
validateGames($games, $genres, $contentDir);

$copiedFiles = copyMedia($games, $contentDir, $root . '/public');

$seedPath = $root . '/database/seed.sql';
$orders = demoOrders();
$wallet = walletScenario($games, $orders);
$screenshots = screenshotsSql($games);
$reviews = reviewsSql($orders);

$sql = "-- Generat de bin/build-seed.php — nu edita manual.\n"
    . "-- Sursa: jocuri.json; datele relative (NOW() - INTERVAL ...) se calculează la import.\n\n"
    . "SET NAMES utf8mb4;\n\n"
    . usersSql($wallet['balances'], existingPasswordHashes($seedPath)) . "\n"
    . genresSql($genres) . "\n"
    . gamesSql($games) . "\n"
    . gameGenresSql($games, $genres) . "\n"
    . $screenshots['sql'] . "\n"
    . ordersSql($games, $orders) . "\n"
    . $reviews['sql'] . "\n"
    . insertStatement(
        'wallet_transactions',
        ['id', 'user_id', 'type', 'amount_cents', 'description', 'created_at'],
        addIds($wallet['transactions']),
    ) . "\n"
    . wishlistAndCartSql();

file_put_contents($seedPath, $sql);

fwrite(STDOUT, sprintf(
    "seed.sql generat: %d genuri, %d jocuri, %d capturi, %d utilizatori, %d comenzi, %d recenzii.\n"
    . "Fișiere copiate în public/assets: %d. Sold inițial „jucator”: %s bani.\n",
    count($genres),
    count($games),
    $screenshots['count'],
    count(DEMO_USERS),
    count($orders),
    $reviews['count'],
    $copiedFiles,
    $wallet['balances'][USER_ID_JUCATOR],
));
