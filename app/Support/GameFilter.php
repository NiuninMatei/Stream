<?php

declare(strict_types=1);

namespace App\Support;

use App\Enums\GameSort;

/**
 * Filtrele catalogului citite din URL (căutare, gen, reduceri, sortare, pagină)
 * și scrise înapoi în linkurile de paginare și sortare.
 */
final readonly class GameFilter
{
    public const MAX_SEARCH_LENGTH = 100;

    private const GENRE_SLUG_PATTERN = '/^[a-z0-9-]{1,60}$/';

    public function __construct(
        public string $search = '',
        public ?string $genreSlug = null,
        public bool $onSaleOnly = false,
        public GameSort $sort = GameSort::Newest,
        public int $page = 1,
    ) {
    }

    /**
     * Valorile invalide din URL nu sunt erori: se înlocuiesc cu cele implicite.
     *
     * @param array<string, string> $query Request::queryAll()
     */
    public static function fromQuery(array $query): self
    {
        $genre = $query['genre'] ?? '';
        $page = filter_var($query['page'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        return new self(
            mb_substr(trim($query['q'] ?? ''), 0, self::MAX_SEARCH_LENGTH),
            preg_match(self::GENRE_SLUG_PATTERN, $genre) === 1 ? $genre : null,
            ($query['sale'] ?? '') === '1',
            GameSort::fromQuery($query['sort'] ?? ''),
            $page === false ? 1 : $page,
        );
    }

    /**
     * Parametrii URL ai filtrului, cu înlocuirile date, fără valorile implicite:
     * astfel linkul către prima pagină este identic cu adresa fără paginare.
     *
     * @param array<string, int|string|null> $overrides
     * @return array<string, int|string>
     */
    public function toQuery(array $overrides = []): array
    {
        $query = array_merge([
            'q' => $this->search,
            'genre' => $this->genreSlug,
            'sale' => $this->onSaleOnly ? '1' : '',
            'sort' => $this->sort->value,
            'page' => $this->page,
        ], $overrides);

        return array_filter(
            $query,
            static fn (int|string|null $value, string $key): bool => !self::isDefaultValue($key, $value),
            ARRAY_FILTER_USE_BOTH,
        );
    }

    private static function isDefaultValue(string $key, int|string|null $value): bool
    {
        if ($value === null) {
            return true;
        }

        return match ($key) {
            'q', 'genre' => $value === '',
            'sale' => $value !== '1',
            'sort' => $value === GameSort::Newest->value,
            'page' => (int) $value <= 1,
            default => false,
        };
    }
}
