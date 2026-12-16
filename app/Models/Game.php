<?php

declare(strict_types=1);

namespace App\Models;

use DateTimeImmutable;

/**
 * Un joc din catalog, cu prețul, reducerea, fișierele și cerințele de sistem;
 * regulile care țin doar de joc (prețul final, vizibilitatea) stau aici.
 */
final readonly class Game
{
    public const MAX_PRICE_CENTS = 99999;
    public const MAX_DISCOUNT_PERCENT = 90;

    public function __construct(
        public int $id,
        public string $title,
        public string $slug,
        public string $shortDescription,
        public string $description,
        public int $priceCents,
        public int $discountPercent,
        public string $developer,
        public string $publisher,
        public DateTimeImmutable $releaseDate,
        public string $coverImage,
        public ?string $bannerImage,
        public ?string $soundtrackFile,
        public bool $isFeatured,
        public bool $isPublished,
        public string $minOs,
        public string $minProcessor,
        public string $minMemory,
        public string $minGraphics,
        public string $minStorage,
        public DateTimeImmutable $createdAt,
        public DateTimeImmutable $updatedAt,
    ) {
    }

    /** @param array<string, mixed> $row */
    public static function fromRow(array $row): self
    {
        return new self(
            (int) $row['id'],
            (string) $row['title'],
            (string) $row['slug'],
            (string) $row['short_description'],
            (string) $row['description'],
            (int) $row['price_cents'],
            (int) $row['discount_percent'],
            (string) $row['developer'],
            (string) $row['publisher'],
            new DateTimeImmutable((string) $row['release_date']),
            (string) $row['cover_image'],
            $row['banner_image'] === null ? null : (string) $row['banner_image'],
            $row['soundtrack_file'] === null ? null : (string) $row['soundtrack_file'],
            (bool) (int) $row['is_featured'],
            (bool) (int) $row['is_published'],
            (string) $row['min_os'],
            (string) $row['min_processor'],
            (string) $row['min_memory'],
            (string) $row['min_graphics'],
            (string) $row['min_storage'],
            new DateTimeImmutable((string) $row['created_at']),
            new DateTimeImmutable((string) $row['updated_at']),
        );
    }

    /**
     * Formula unică a prețului final; o folosește și bin/build-seed.php pentru datele demo.
     * Rotunjirea se face la cel mai apropiat ban.
     */
    public static function calculateFinalPriceCents(int $priceCents, int $discountPercent): int
    {
        return (int) round($priceCents * (100 - $discountPercent) / 100);
    }

    public function finalPriceCents(): int
    {
        return self::calculateFinalPriceCents($this->priceCents, $this->discountPercent);
    }

    public function isOnSale(): bool
    {
        // Un joc gratuit nu este „la ofertă”, chiar dacă are o reducere salvată.
        return $this->discountPercent > 0 && $this->priceCents > 0;
    }

    public function isFree(): bool
    {
        return $this->finalPriceCents() === 0;
    }

    /** Un joc retras din magazin se vede doar de cei care îl dețin și de administratori. */
    public function isVisibleTo(bool $owns, bool $isAdmin): bool
    {
        return $this->isPublished || $owns || $isAdmin;
    }

    /** @return list<string> */
    public function descriptionParagraphs(): array
    {
        $paragraphs = array_map('trim', preg_split('/\R{2,}/', $this->description));

        return array_values(array_filter($paragraphs, static fn (string $paragraph): bool => $paragraph !== ''));
    }
}
