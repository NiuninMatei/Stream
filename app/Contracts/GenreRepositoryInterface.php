<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Models\Genre;

/**
 * Accesul la genuri; $exceptId permite redenumirea unui gen fără să se ciocnească cu el însuși.
 */
interface GenreRepositoryInterface
{
    /** @return list<Genre> */
    public function findAll(): array;

    /** @return list<Genre> cu gameCount completat */
    public function findAllWithGameCounts(): array;

    public function findById(int $id): ?Genre;

    /** @return list<Genre> */
    public function findByGame(int $gameId): array;

    public function nameExists(string $name, ?int $exceptId = null): bool;

    public function slugExists(string $slug, ?int $exceptId = null): bool;

    public function create(string $name, string $slug): int;

    public function rename(int $id, string $name, string $slug): void;

    public function delete(int $id): void;

    public function hasGames(int $id): bool;
}
