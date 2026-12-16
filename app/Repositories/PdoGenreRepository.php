<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Contracts\GenreRepositoryInterface;
use App\Models\Genre;

/**
 * Accesul la tabela genres și la legăturile ei cu jocurile.
 */
final class PdoGenreRepository extends PdoRepository implements GenreRepositoryInterface
{
    /**
     * Id-urile încep de la 1, deci „id <> 0” nu exclude niciun gen. $exceptId exclude genul
     * care se redenumește, ca să nu se „ciocnească” cu el însuși.
     */
    private const NO_GENRE_ID = 0;

    /** Coloanele unui gen (tabela genres cu aliasul „ge”), comune tuturor metodelor care întorc Genre. */
    private const GENRE_COLUMNS = 'ge.id, ge.name, ge.slug';

    public function findAll(): array
    {
        $rows = $this->fetchAll('SELECT ' . self::GENRE_COLUMNS . ' FROM genres ge ORDER BY ge.name');

        return array_map(Genre::fromRow(...), $rows);
    }

    public function findAllWithGameCounts(): array
    {
        $rows = $this->fetchAll(
            'SELECT ' . self::GENRE_COLUMNS . ', COUNT(gg.game_id) AS game_count
               FROM genres ge
               LEFT JOIN game_genres gg ON gg.genre_id = ge.id
              GROUP BY ' . self::GENRE_COLUMNS . '
              ORDER BY ge.name',
        );

        return array_map(Genre::fromRow(...), $rows);
    }

    public function findById(int $id): ?Genre
    {
        $row = $this->fetchOne('SELECT ' . self::GENRE_COLUMNS . ' FROM genres ge WHERE ge.id = ?', [$id]);

        return $row === null ? null : Genre::fromRow($row);
    }

    public function findByGame(int $gameId): array
    {
        $rows = $this->fetchAll(
            'SELECT ' . self::GENRE_COLUMNS . '
               FROM genres ge
               JOIN game_genres gg ON gg.genre_id = ge.id
              WHERE gg.game_id = ?
              ORDER BY ge.name',
            [$gameId],
        );

        return array_map(Genre::fromRow(...), $rows);
    }

    public function nameExists(string $name, ?int $exceptId = null): bool
    {
        return (int) $this->fetchValue(
            'SELECT COUNT(*) FROM genres WHERE name = ? AND id <> ?',
            [$name, $exceptId ?? self::NO_GENRE_ID],
        ) > 0;
    }

    public function slugExists(string $slug, ?int $exceptId = null): bool
    {
        return (int) $this->fetchValue(
            'SELECT COUNT(*) FROM genres WHERE slug = ? AND id <> ?',
            [$slug, $exceptId ?? self::NO_GENRE_ID],
        ) > 0;
    }

    public function create(string $name, string $slug): int
    {
        return $this->insert('INSERT INTO genres (name, slug) VALUES (?, ?)', [$name, $slug]);
    }

    public function rename(int $id, string $name, string $slug): void
    {
        $this->execute('UPDATE genres SET name = ?, slug = ? WHERE id = ?', [$name, $slug, $id]);
    }

    public function delete(int $id): void
    {
        $this->execute('DELETE FROM genres WHERE id = ?', [$id]);
    }

    public function hasGames(int $id): bool
    {
        // EXISTS se oprește la primul rând: un gen poate avea multe jocuri (vezi și hasPurchases).
        return (int) $this->fetchValue(
            'SELECT EXISTS (SELECT 1 FROM game_genres WHERE genre_id = ?)',
            [$id],
        ) === 1;
    }
}
