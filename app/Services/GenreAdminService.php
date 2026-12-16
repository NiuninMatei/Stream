<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\GenreRepositoryInterface;
use App\Exceptions\DomainRuleException;
use App\Exceptions\NotFoundException;
use App\Exceptions\ValidationException;
use App\Support\Slugger;

/**
 * Regulile administrării genurilor: nume unice (și ca slug) și ștergere doar fără jocuri.
 */
final class GenreAdminService
{
    /** Lungimea coloanei genres.slug, aceeași limită ca în GameFilter. */
    private const SLUG_MAX_LENGTH = 60;

    public function __construct(private readonly GenreRepositoryInterface $genres)
    {
    }

    /**
     * @return int id-ul genului nou
     * @throws ValidationException numele nu are litere sau cifre ori există deja
     */
    public function create(string $name): int
    {
        $slug = $this->availableSlug($name, null);

        return $this->genres->create($name, $slug);
    }

    /**
     * @throws NotFoundException genul nu există
     * @throws ValidationException numele nu are litere sau cifre ori există deja
     */
    public function rename(int $genreId, string $name): void
    {
        $this->genres->findById($genreId) ?? throw new NotFoundException();
        $slug = $this->availableSlug($name, $genreId);

        $this->genres->rename($genreId, $name, $slug);
    }

    /**
     * @throws NotFoundException genul nu există
     * @throws DomainRuleException genul are jocuri asociate
     */
    public function delete(int $genreId): void
    {
        $this->genres->findById($genreId) ?? throw new NotFoundException();

        if ($this->genres->hasGames($genreId)) {
            throw new DomainRuleException('Genul are jocuri asociate și nu poate fi șters.');
        }

        $this->genres->delete($genreId);
    }

    /**
     * Slug-ul numelui, dacă nici numele, nici slug-ul nu sunt folosite de alt gen.
     *
     * @throws ValidationException
     */
    private function availableSlug(string $name, ?int $exceptId): string
    {
        $slug = Slugger::slugify($name);
        if ($slug === '') {
            throw new ValidationException(['name' => 'Numele genului trebuie să conțină litere sau cifre.']);
        }

        // Unele litere se extind la transformare („İ” devine „i-”), deci slug-ul poate depăși coloana.
        if (strlen($slug) > self::SLUG_MAX_LENGTH) {
            throw new ValidationException(['name' => 'Numele genului este prea lung.']);
        }

        // Și slug-ul trebuie să fie unic: „Acțiune” și „Actiune” ar avea aceeași adresă în catalog.
        if ($this->genres->nameExists($name, $exceptId) || $this->genres->slugExists($slug, $exceptId)) {
            throw new ValidationException(['name' => 'Există deja un gen cu acest nume.']);
        }

        return $slug;
    }
}
