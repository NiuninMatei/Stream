<?php

declare(strict_types=1);

namespace App\Core;

use App\Exceptions\DatabaseUnavailableException;
use DateTimeImmutable;
use PDO;
use PDOException;
use Throwable;

/**
 * Conexiunea PDO la MySQL, deschisă abia la prima interogare și apoi refolosită.
 */
final class Database
{
    public const SQL_MODE = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION';

    private const CONNECT_TIMEOUT_SECONDS = 3;

    private ?PDO $pdo = null;

    public function __construct(private readonly Config $config)
    {
    }

    /**
     * @throws DatabaseUnavailableException serverul MySQL nu răspunde
     */
    public function pdo(): PDO
    {
        if ($this->pdo === null) {
            $this->pdo = $this->connect();
        }

        return $this->pdo;
    }

    public function isAvailable(): bool
    {
        try {
            $this->pdo()->query('SELECT 1');

            return true;
        } catch (Throwable) {
            return false;
        }
    }

    private function connect(): PDO
    {
        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
            $this->config->get('DB_HOST', '127.0.0.1'),
            $this->config->int('DB_PORT', 3306),
            $this->config->get('DB_NAME', 'stream'),
        );

        try {
            $pdo = new PDO($dsn, $this->config->get('DB_USER', 'root'), $this->config->get('DB_PASS', ''), [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                // Parametrii ajung separat la server, iar LIMIT ? primește întregi reali.
                PDO::ATTR_EMULATE_PREPARES => false,
                // Pagina 503 apare repede când MySQL este oprit.
                PDO::ATTR_TIMEOUT => self::CONNECT_TIMEOUT_SECONDS,
            ]);
        } catch (PDOException $exception) {
            throw new DatabaseUnavailableException(previous: $exception);
        }

        // MariaDB din XAMPP pornește fără modul strict și ar trunchia în tăcere un șir prea lung.
        $pdo->exec("SET SESSION sql_mode = '" . self::SQL_MODE . "'");
        // NOW() din MySQL și ora din PHP (Europe/Bucharest) trebuie să coincidă.
        $pdo->prepare('SET time_zone = ?')->execute([(new DateTimeImmutable())->format('P')]);

        return $pdo;
    }
}
