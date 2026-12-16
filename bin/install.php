<?php

declare(strict_types=1);

/*
 * Instalează aplicația: .env cu APP_KEY, baza de date, tabelele și datele demo.
 * Rulare: php bin/install.php (se poate repeta oricând; readuce datele demo la starea inițială).
 */

use App\Core\Application;
use App\Core\Config;
use App\Core\Database;

const MIN_PHP_VERSION = '8.2.0';
const REQUIRED_EXTENSIONS = ['pdo_mysql', 'mbstring', 'fileinfo', 'zip'];
const APP_KEY_BYTES = 32;
const CONNECT_TIMEOUT_SECONDS = 3;
const DATABASE_NAME_PATTERN = '/^[A-Za-z0-9_]+$/';
const APP_URL = 'http://localhost/stream/';

/** Conturile demo afișate la final (vezi README, „Conturi demo”). */
const DEMO_ACCOUNTS = [
    'admin@stream.test / admin1234 (administrator)',
    'jucator@stream.test / parola1234',
    'andreea, mihai, ioana, radu @stream.test / parola1234 (elena@stream.test este dezactivat)',
];

function say(string $message): void
{
    fwrite(STDOUT, $message . PHP_EOL);
}

function stop(string $message): never
{
    fwrite(STDERR, $message . PHP_EOL);
    exit(1);
}

function checkRequirements(): void
{
    if (version_compare(PHP_VERSION, MIN_PHP_VERSION, '<')) {
        stop('Este nevoie de PHP ' . MIN_PHP_VERSION . ' sau mai nou (acum: ' . PHP_VERSION . ').');
    }

    $missing = array_filter(REQUIRED_EXTENSIONS, fn (string $extension): bool => !extension_loaded($extension));
    if ($missing !== []) {
        stop('Lipsesc extensiile PHP: ' . implode(', ', $missing) . '. Activează-le în php.ini.');
    }
}

/**
 * Creează .env din .env.example (dacă lipsește) și generează APP_KEY dacă este gol.
 */
function prepareEnvFile(string $root): void
{
    $envPath = $root . '/.env';

    if (!is_file($envPath)) {
        // Verificăm întâi sursa, ca lipsa ei să dea doar mesajul nostru, fără avertismentul lui copy().
        if (!is_file($root . '/.env.example')) {
            stop('Nu pot crea .env: lipsește .env.example.');
        }
        if (!copy($root . '/.env.example', $envPath)) {
            stop('Nu pot crea .env din .env.example.');
        }
        say('Am creat .env din .env.example.');
    }

    $contents = (string) file_get_contents($envPath);
    if ((Config::parse($contents)['APP_KEY'] ?? '') !== '') {
        return;
    }

    $line = 'APP_KEY=' . bin2hex(random_bytes(APP_KEY_BYTES));
    $updated = preg_match('/^APP_KEY=.*$/m', $contents) === 1
        ? (string) preg_replace('/^APP_KEY=.*$/m', $line, $contents, 1)
        : rtrim($contents) . "\n" . $line . "\n";

    file_put_contents($envPath, $updated);
    say('Am generat APP_KEY în .env.');
}

/**
 * Conexiunea la server fără nume de bază: baza poate să nu existe încă.
 */
function connectToServer(Config $config): PDO
{
    $dsn = sprintf(
        'mysql:host=%s;port=%d;charset=utf8mb4',
        $config->get('DB_HOST', '127.0.0.1'),
        $config->int('DB_PORT', 3306),
    );

    try {
        $pdo = new PDO($dsn, $config->get('DB_USER', 'root'), $config->get('DB_PASS', ''), [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_TIMEOUT => CONNECT_TIMEOUT_SECONDS,
        ]);
    } catch (PDOException) {
        stop('Nu mă pot conecta la MySQL. Pornește modulul MySQL din XAMPP Control Panel și rulează din nou.');
    }

    // Modul strict, ca în aplicație: o valoare prea lungă din datele demo dă eroare, nu este trunchiată.
    $pdo->exec("SET SESSION sql_mode = '" . Database::SQL_MODE . "'");
    // NOW() din datele demo folosește aceeași oră ca aplicația.
    $pdo->prepare('SET time_zone = ?')->execute([(new DateTimeImmutable())->format('P')]);

    return $pdo;
}

function createDatabase(PDO $pdo, string $name): void
{
    // Un nume de bază nu poate fi parametru legat, de aceea se validează înainte.
    if (preg_match(DATABASE_NAME_PATTERN, $name) !== 1) {
        stop("DB_NAME „{$name}” nu este valid: sunt permise doar litere, cifre și „_”.");
    }

    $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$name}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $pdo->exec("USE `{$name}`");
}

/**
 * Instrucțiunile unui fișier SQL: fără rândurile-comentariu, despărțite la „;” urmat de sfârșit de rând.
 *
 * @return list<string>
 */
function sqlStatements(string $contents): array
{
    $lines = preg_split('/\R/', $contents) ?: [];
    $code = implode("\n", array_filter($lines, fn (string $line): bool => !str_starts_with(ltrim($line), '--')));
    $statements = array_map('trim', preg_split('/;\s*(\r?\n|$)/', $code) ?: []);

    return array_values(array_filter($statements, fn (string $statement): bool => $statement !== ''));
}

function runSqlFile(PDO $pdo, string $path): int
{
    $statements = sqlStatements((string) file_get_contents($path));
    foreach ($statements as $statement) {
        $pdo->exec($statement);
    }

    return count($statements);
}

function ensureDirectory(string $path): void
{
    if (!is_dir($path) && !mkdir($path, 0777, true) && !is_dir($path)) {
        stop("Nu pot crea folderul {$path}.");
    }
}

// ---------------------------------------------------------------------------
// Pașii scriptului
// ---------------------------------------------------------------------------

$root = dirname(__DIR__);

say('Instalarea recreează tabelele: datele existente se pierd.');
checkRequirements();

if (!is_file($root . '/vendor/autoload.php')) {
    stop('Lipsește folderul vendor. Rulează: composer install');
}
require $root . '/vendor/autoload.php';
date_default_timezone_set(Application::TIMEZONE);

$seedPath = $root . '/database/seed.sql';
if (!is_file($seedPath)) {
    stop('Lipsește database/seed.sql. Rulează întâi php bin/build-seed.php');
}

prepareEnvFile($root);
$config = Config::load($root);
$pdo = connectToServer($config);
$databaseName = $config->get('DB_NAME', 'stream');
createDatabase($pdo, $databaseName);

$schemaCount = runSqlFile($pdo, $root . '/database/schema.sql');
$seedCount = runSqlFile($pdo, $seedPath);
say("Baza „{$databaseName}”: {$schemaCount} instrucțiuni din schema.sql și {$seedCount} din seed.sql, importate.");

ensureDirectory($root . '/storage/logs');
ensureDirectory($root . '/public/uploads');

say('Gata. Adresa implicită, după pașii 5 și 6 din README: ' . APP_URL);
say('Conturi demo:');
foreach (DEMO_ACCOUNTS as $account) {
    say('  ' . $account);
}
