<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Contracts\GameRepositoryInterface;
use App\Enums\GameSort;
use App\Models\Game;
use App\Models\GameSales;
use App\Models\Screenshot;
use App\Support\GameData;
use App\Support\GameFilter;

/**
 * Accesul la tabelele games, game_genres și game_screenshots: catalogul, căutarea și administrarea jocurilor.
 */
final class PdoGameRepository extends PdoRepository implements GameRepositoryInterface
{
    private const SCREENSHOT_COLUMNS = 'id, game_id, image_path, sort_order';

    public function findById(int $id): ?Game
    {
        $row = $this->fetchOne('SELECT ' . self::GAME_COLUMNS . ' FROM games g WHERE g.id = ?', [$id]);

        return $row === null ? null : Game::fromRow($row);
    }

    public function findBySlug(string $slug): ?Game
    {
        $row = $this->fetchOne('SELECT ' . self::GAME_COLUMNS . ' FROM games g WHERE g.slug = ?', [$slug]);

        return $row === null ? null : Game::fromRow($row);
    }

    public function findPublishedById(int $id): ?Game
    {
        $row = $this->fetchOne(
            'SELECT ' . self::GAME_COLUMNS . ' FROM games g WHERE g.id = ? AND g.is_published = 1',
            [$id],
        );

        return $row === null ? null : Game::fromRow($row);
    }

    public function search(GameFilter $filter, int $limit, int $offset): array
    {
        [$where, $params] = $this->searchConditions($filter);

        // ORDER BY vine numai din lista albă a lui orderByClause(), niciodată din URL.
        $rows = $this->fetchAll(
            'SELECT ' . self::GAME_COLUMNS . '
               FROM games g
              WHERE ' . $where . '
              ORDER BY ' . $this->orderByClause($filter->sort) . '
              LIMIT ? OFFSET ?',
            [...$params, $limit, $offset],
        );

        return array_map(Game::fromRow(...), $rows);
    }

    public function countSearch(GameFilter $filter): int
    {
        [$where, $params] = $this->searchConditions($filter);

        return (int) $this->fetchValue('SELECT COUNT(*) FROM games g WHERE ' . $where, $params);
    }

    public function findFeatured(int $limit): array
    {
        $rows = $this->fetchAll(
            'SELECT ' . self::GAME_COLUMNS . '
               FROM games g
              WHERE g.is_published = 1 AND g.is_featured = 1
              ORDER BY g.release_date DESC, g.id DESC
              LIMIT ?',
            [$limit],
        );

        return array_map(Game::fromRow(...), $rows);
    }

    public function findOnSale(int $limit): array
    {
        $rows = $this->fetchAll(
            'SELECT ' . self::GAME_COLUMNS . '
               FROM games g
              WHERE g.is_published = 1 AND g.discount_percent > 0 AND g.price_cents > 0
              ORDER BY g.discount_percent DESC, g.title
              LIMIT ?',
            [$limit],
        );

        return array_map(Game::fromRow(...), $rows);
    }

    public function findNewest(int $limit): array
    {
        $rows = $this->fetchAll(
            'SELECT ' . self::GAME_COLUMNS . '
               FROM games g
              WHERE g.is_published = 1
              ORDER BY g.release_date DESC, g.id DESC
              LIMIT ?',
            [$limit],
        );

        return array_map(Game::fromRow(...), $rows);
    }

    public function findForAdmin(string $search): array
    {
        if ($search === '') {
            $rows = $this->fetchAll('SELECT ' . self::GAME_COLUMNS . ' FROM games g ORDER BY g.title');

            return array_map(Game::fromRow(...), $rows);
        }

        $rows = $this->fetchAll(
            'SELECT ' . self::GAME_COLUMNS . " FROM games g WHERE g.title LIKE ? ESCAPE '!' ORDER BY g.title",
            [$this->likePattern($search)],
        );

        return array_map(Game::fromRow(...), $rows);
    }

    public function slugExists(string $slug): bool
    {
        return (int) $this->fetchValue('SELECT COUNT(*) FROM games WHERE slug = ?', [$slug]) > 0;
    }

    public function create(
        GameData $data,
        string $slug,
        string $coverImage,
        ?string $bannerImage,
        ?string $soundtrackFile,
    ): int {
        return $this->insert(
            'INSERT INTO games (title, slug, short_description, description, price_cents, discount_percent,
                                developer, publisher, release_date, cover_image, banner_image, soundtrack_file,
                                is_featured, is_published, min_os, min_processor, min_memory, min_graphics, min_storage)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [
                $data->title,
                $slug,
                $data->shortDescription,
                $data->description,
                $data->priceCents,
                $data->discountPercent,
                $data->developer,
                $data->publisher,
                $data->releaseDate,
                $coverImage,
                $bannerImage,
                $soundtrackFile,
                $data->isFeatured,
                $data->isPublished,
                $data->minOs,
                $data->minProcessor,
                $data->minMemory,
                $data->minGraphics,
                $data->minStorage,
            ],
        );
    }

    public function update(int $id, GameData $data): void
    {
        // Slug-ul și fișierele nu se schimbă aici: linkurile existente rămân valide.
        $this->execute(
            'UPDATE games
                SET title = ?, short_description = ?, description = ?, price_cents = ?, discount_percent = ?,
                    developer = ?, publisher = ?, release_date = ?, is_featured = ?, is_published = ?,
                    min_os = ?, min_processor = ?, min_memory = ?, min_graphics = ?, min_storage = ?
              WHERE id = ?',
            [
                $data->title,
                $data->shortDescription,
                $data->description,
                $data->priceCents,
                $data->discountPercent,
                $data->developer,
                $data->publisher,
                $data->releaseDate,
                $data->isFeatured,
                $data->isPublished,
                $data->minOs,
                $data->minProcessor,
                $data->minMemory,
                $data->minGraphics,
                $data->minStorage,
                $id,
            ],
        );
    }

    public function updateMedia(int $id, string $coverImage, ?string $bannerImage, ?string $soundtrackFile): void
    {
        $this->execute(
            'UPDATE games SET cover_image = ?, banner_image = ?, soundtrack_file = ? WHERE id = ?',
            [$coverImage, $bannerImage, $soundtrackFile, $id],
        );
    }

    public function setPublished(int $id, bool $isPublished): void
    {
        $this->execute('UPDATE games SET is_published = ? WHERE id = ?', [$isPublished, $id]);
    }

    public function delete(int $id): void
    {
        $this->execute('DELETE FROM games WHERE id = ?', [$id]);
    }

    public function hasPurchases(int $id): bool
    {
        // EXISTS se oprește la primul rând: un joc poate avea multe vânzări. Celelalte verificări de
        // existență caută după o cheie unică, deci COUNT(*) numără acolo cel mult un rând.
        return (int) $this->fetchValue(
            'SELECT EXISTS (SELECT 1 FROM order_items WHERE game_id = ?)',
            [$id],
        ) === 1;
    }

    public function count(): int
    {
        return (int) $this->fetchValue('SELECT COUNT(*) FROM games');
    }

    public function setGenres(int $gameId, array $genreIds): void
    {
        $this->execute('DELETE FROM game_genres WHERE game_id = ?', [$gameId]);

        foreach ($genreIds as $genreId) {
            $this->execute('INSERT INTO game_genres (game_id, genre_id) VALUES (?, ?)', [$gameId, $genreId]);
        }
    }

    public function findScreenshots(int $gameId): array
    {
        $rows = $this->fetchAll(
            'SELECT ' . self::SCREENSHOT_COLUMNS . ' FROM game_screenshots WHERE game_id = ? ORDER BY sort_order, id',
            [$gameId],
        );

        return array_map(Screenshot::fromRow(...), $rows);
    }

    public function findScreenshot(int $screenshotId): ?Screenshot
    {
        $row = $this->fetchOne(
            'SELECT ' . self::SCREENSHOT_COLUMNS . ' FROM game_screenshots WHERE id = ?',
            [$screenshotId],
        );

        return $row === null ? null : Screenshot::fromRow($row);
    }

    public function addScreenshot(int $gameId, string $imagePath): int
    {
        // INSERT ... SELECT, nu VALUES cu subinterogare: MySQL 8 refuză subinterogarea
        // pe tabela în care inserăm (eroarea 1093).
        return $this->insert(
            'INSERT INTO game_screenshots (game_id, image_path, sort_order)
             SELECT ?, ?, COALESCE(MAX(sort_order), 0) + 1 FROM game_screenshots WHERE game_id = ?',
            [$gameId, $imagePath, $gameId],
        );
    }

    public function deleteScreenshot(int $screenshotId): void
    {
        $this->execute('DELETE FROM game_screenshots WHERE id = ?', [$screenshotId]);
    }

    public function findTopSelling(int $limit): array
    {
        // Toate coloanele neagregate sunt în GROUP BY (ONLY_FULL_GROUP_BY din MySQL 8).
        $rows = $this->fetchAll(
            'SELECT g.id, g.title, g.slug,
                    COUNT(oi.id) AS sales_count, COALESCE(SUM(oi.price_cents), 0) AS revenue_cents
               FROM games g
               JOIN order_items oi ON oi.game_id = g.id AND oi.refunded_at IS NULL
              GROUP BY g.id, g.title, g.slug
              ORDER BY sales_count DESC, revenue_cents DESC, g.title
              LIMIT ?',
            [$limit],
        );

        return array_map(GameSales::fromRow(...), $rows);
    }

    /**
     * Clauza WHERE comună pentru search și countSearch, ca lista de jocuri și numărul lor să nu difere.
     *
     * @return array{0: string, 1: list<mixed>}
     */
    private function searchConditions(GameFilter $filter): array
    {
        $conditions = ['g.is_published = 1'];
        $params = [];

        if ($filter->search !== '') {
            $conditions[] = "g.title LIKE ? ESCAPE '!'";
            $params[] = $this->likePattern($filter->search);
        }

        if ($filter->genreSlug !== null) {
            $conditions[] = 'EXISTS (SELECT 1 FROM game_genres gg JOIN genres ge ON ge.id = gg.genre_id
                                     WHERE gg.game_id = g.id AND ge.slug = ?)';
            $params[] = $filter->genreSlug;
        }

        if ($filter->onSaleOnly) {
            $conditions[] = 'g.discount_percent > 0 AND g.price_cents > 0';
        }

        return [implode(' AND ', $conditions), $params];
    }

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
}
