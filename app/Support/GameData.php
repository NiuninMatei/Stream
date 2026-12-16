<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Datele validate ale formularului de joc, gata de salvat (prețul deja în bani).
 */
final readonly class GameData
{
    /** @param list<int> $genreIds */
    public function __construct(
        public string $title,
        public string $shortDescription,
        public string $description,
        public int $priceCents,
        public int $discountPercent,
        public string $developer,
        public string $publisher,
        public string $releaseDate,
        public array $genreIds,
        public bool $isFeatured,
        public bool $isPublished,
        public string $minOs,
        public string $minProcessor,
        public string $minMemory,
        public string $minGraphics,
        public string $minStorage,
    ) {
    }

    /**
     * Bifele nebifate nu sunt trimise de browser, de aceea lipsa lor înseamnă „nu”.
     *
     * @param array<string, mixed> $data rezultatul Validator-ului
     * @param list<int> $genreIds
     */
    public static function fromValidated(array $data, array $genreIds): self
    {
        return new self(
            (string) $data['title'],
            (string) $data['short_description'],
            (string) $data['description'],
            Money::parse((string) $data['price']),
            (int) $data['discount_percent'],
            (string) $data['developer'],
            (string) $data['publisher'],
            (string) $data['release_date'],
            $genreIds,
            ($data['is_featured'] ?? '') === '1',
            ($data['is_published'] ?? '') === '1',
            (string) $data['min_os'],
            (string) $data['min_processor'],
            (string) $data['min_memory'],
            (string) $data['min_graphics'],
            (string) $data['min_storage'],
        );
    }
}
