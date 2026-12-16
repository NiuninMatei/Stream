<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Calculele paginării: pagina curentă (adusă în intervalul valid), numărul de pagini
 * și deplasamentul pentru LIMIT/OFFSET.
 */
final class Paginator
{
    public const DEFAULT_PER_PAGE = 12;

    public function __construct(
        private readonly int $totalItems,
        private readonly int $requestedPage,
        private readonly int $perPage = self::DEFAULT_PER_PAGE,
    ) {
    }

    public function currentPage(): int
    {
        return min(max($this->requestedPage, 1), $this->totalPages());
    }

    public function totalPages(): int
    {
        // Și fără elemente există o pagină: cea care spune că nu s-a găsit nimic.
        return max(1, (int) ceil($this->totalItems / $this->perPage));
    }

    public function totalItems(): int
    {
        return $this->totalItems;
    }

    public function perPage(): int
    {
        return $this->perPage;
    }

    public function offset(): int
    {
        return ($this->currentPage() - 1) * $this->perPage;
    }

    public function hasPrevious(): bool
    {
        return $this->currentPage() > 1;
    }

    public function hasNext(): bool
    {
        return $this->currentPage() < $this->totalPages();
    }

    public function previousPage(): int
    {
        return max(1, $this->currentPage() - 1);
    }

    public function nextPage(): int
    {
        return min($this->totalPages(), $this->currentPage() + 1);
    }

    /** @return list<int> */
    public function pages(): array
    {
        return range(1, $this->totalPages());
    }
}
