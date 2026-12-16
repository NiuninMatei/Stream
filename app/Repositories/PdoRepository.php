<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use DateTimeInterface;
use PDO;
use PDOStatement;

/**
 * Baza tuturor depozitelor: pregătește interogările și leagă parametrii.
 * Este singurul loc care trimite interogări SQL prin PDO.
 */
abstract class PdoRepository
{
    /** Coloanele unui joc, aceleași în toate depozitele care întorc Game (alias „g”). */
    protected const GAME_COLUMNS = 'g.id, g.title, g.slug, g.short_description, g.description, '
        . 'g.price_cents, g.discount_percent, g.developer, g.publisher, g.release_date, '
        . 'g.cover_image, g.banner_image, g.soundtrack_file, g.is_featured, g.is_published, '
        . 'g.min_os, g.min_processor, g.min_memory, g.min_graphics, g.min_storage, '
        . 'g.created_at, g.updated_at';

    private const LIKE_ESCAPE_CHARACTER = '!';

    public function __construct(protected readonly Database $database)
    {
    }

    /**
     * @param list<mixed> $params
     * @return array<string, mixed>|null
     */
    protected function fetchOne(string $sql, array $params = []): ?array
    {
        $row = $this->run($sql, $params)->fetch();

        return $row === false ? null : $row;
    }

    /**
     * @param list<mixed> $params
     * @return list<array<string, mixed>>
     */
    protected function fetchAll(string $sql, array $params = []): array
    {
        return $this->run($sql, $params)->fetchAll();
    }

    /**
     * @param list<mixed> $params
     * @return mixed prima coloană a primului rând sau null
     */
    protected function fetchValue(string $sql, array $params = []): mixed
    {
        $value = $this->run($sql, $params)->fetchColumn();

        return $value === false ? null : $value;
    }

    /**
     * @param list<mixed> $params
     * @return int rânduri afectate
     */
    protected function execute(string $sql, array $params = []): int
    {
        return $this->run($sql, $params)->rowCount();
    }

    /**
     * @param list<mixed> $params
     * @return int id-ul generat
     */
    protected function insert(string $sql, array $params = []): int
    {
        $this->run($sql, $params);

        return (int) $this->database->pdo()->lastInsertId();
    }

    /**
     * Termenul pentru LIKE ... ESCAPE '!': '!' → '!!', '%' → '!%', '_' → '!_', apoi încadrat în '%'.
     * Astfel caracterele speciale tastate de utilizator se caută ca text obișnuit.
     */
    protected function likePattern(string $term): string
    {
        $escape = self::LIKE_ESCAPE_CHARACTER;
        $escaped = str_replace(
            [$escape, '%', '_'],
            [$escape . $escape, $escape . '%', $escape . '_'],
            $term,
        );

        return '%' . $escaped . '%';
    }

    /**
     * Pregătește interogarea și leagă fiecare parametru pe poziție, cu tipul potrivit
     * (LIMIT și OFFSET au nevoie de întregi reali).
     *
     * @param list<mixed> $params
     */
    private function run(string $sql, array $params): PDOStatement
    {
        $statement = $this->database->pdo()->prepare($sql);

        foreach (array_values($params) as $index => $value) {
            [$boundValue, $type] = $this->bindingFor($value);
            $statement->bindValue($index + 1, $boundValue, $type);
        }

        $statement->execute();

        return $statement;
    }

    /**
     * @return array{0: int|string|null, 1: int}
     */
    private function bindingFor(mixed $value): array
    {
        // Numerele se leagă ca INT: altfel LIMIT ? ar primi un șir și MySQL ar refuza interogarea;
        // booleenii devin 0/1 pentru coloanele TINYINT.
        return match (true) {
            is_int($value) => [$value, PDO::PARAM_INT],
            is_bool($value) => [(int) $value, PDO::PARAM_INT],
            $value === null => [null, PDO::PARAM_NULL],
            $value instanceof DateTimeInterface => [$value->format('Y-m-d H:i:s'), PDO::PARAM_STR],
            default => [(string) $value, PDO::PARAM_STR],
        };
    }
}
