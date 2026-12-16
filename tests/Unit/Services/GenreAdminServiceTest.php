<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Contracts\GenreRepositoryInterface;
use App\Exceptions\DomainRuleException;
use App\Exceptions\ValidationException;
use App\Models\Genre;
use App\Services\GenreAdminService;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

final class GenreAdminServiceTest extends TestCase
{
    #[TestDox('Refuză un gen cu nume existent')]
    public function testCreateRejectsExistingName(): void
    {
        // Arrange
        $genres = $this->createMock(GenreRepositoryInterface::class);
        $genres->method('nameExists')->willReturn(true);
        $genres->expects($this->never())->method('create');
        $service = new GenreAdminService($genres);
        $exception = null;

        // Act
        try {
            $service->create('Aventură');
        } catch (ValidationException $caught) {
            $exception = $caught;
        }

        // Assert
        $this->assertInstanceOf(ValidationException::class, $exception);
        $this->assertSame(['name' => 'Există deja un gen cu acest nume.'], $exception->errors());
    }

    #[TestDox('Refuză ștergerea unui gen care are jocuri')]
    public function testDeleteRejectsGenreWithGames(): void
    {
        // Arrange
        $genres = $this->createMock(GenreRepositoryInterface::class);
        $genres->method('findById')->willReturn(Genre::fromRow(['id' => 3, 'name' => 'Aventură', 'slug' => 'aventura']));
        $genres->method('hasGames')->willReturn(true);
        $genres->expects($this->never())->method('delete');
        $service = new GenreAdminService($genres);

        // Assert: excepția așteptată se declară înaintea acțiunii
        $this->expectException(DomainRuleException::class);
        $this->expectExceptionMessage('Genul are jocuri asociate și nu poate fi șters.');

        // Act
        $service->delete(3);
    }
}
