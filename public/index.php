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
