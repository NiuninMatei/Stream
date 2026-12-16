<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Contracts\GameRepositoryInterface;
use App\Contracts\LibraryRepositoryInterface;
use App\Contracts\WishlistRepositoryInterface;
use App\Exceptions\GameAlreadyOwnedException;
use App\Services\WishlistService;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use Tests\Support\Fixtures;

final class WishlistServiceTest extends TestCase
{
    #[TestDox('Nu adaugă în lista de dorințe un joc deținut')]
    public function testAddRejectsOwnedGame(): void
    {
        // Arrange
        $games = $this->createStub(GameRepositoryInterface::class);
        $games->method('findPublishedById')->willReturn(Fixtures::game(['id' => 7]));
        $library = $this->createStub(LibraryRepositoryInterface::class);
        $library->method('owns')->willReturn(true);
        $wishlist = $this->createMock(WishlistRepositoryInterface::class);
        $wishlist->expects($this->never())->method('add');
        $service = new WishlistService($games, $wishlist, $library);

        // Assert: excepția așteptată se declară înaintea acțiunii
        $this->expectException(GameAlreadyOwnedException::class);

        // Act
        $service->add(1, 7);
    }

    #[TestDox('Adăugarea repetată nu dublează jocul')]
    public function testAddIsIdempotent(): void
    {
        // Arrange: jocul este deja în listă
        $games = $this->createStub(GameRepositoryInterface::class);
        $games->method('findPublishedById')->willReturn(Fixtures::game(['id' => 7]));
        $library = $this->createStub(LibraryRepositoryInterface::class);
        $library->method('owns')->willReturn(false);
        $wishlist = $this->createMock(WishlistRepositoryInterface::class);
        $wishlist->method('contains')->willReturn(true);
        $wishlist->expects($this->never())->method('add');
        $service = new WishlistService($games, $wishlist, $library);

        // Act
        $game = $service->add(1, 7);

        // Assert: jocul este întors fără eroare, iar depozitul nu primește a doua adăugare
        $this->assertSame(7, $game->id);
    }
}
