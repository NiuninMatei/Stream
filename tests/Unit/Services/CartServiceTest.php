<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Contracts\CartRepositoryInterface;
use App\Contracts\GameRepositoryInterface;
use App\Contracts\LibraryRepositoryInterface;
use App\Exceptions\GameAlreadyOwnedException;
use App\Exceptions\NotFoundException;
use App\Services\CartService;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use Tests\Support\Fixtures;

final class CartServiceTest extends TestCase
{
    #[TestDox('Un joc deja deținut nu poate fi adăugat în coș')]
    public function testAddRejectsOwnedGame(): void
    {
        // Arrange
        $games = $this->createStub(GameRepositoryInterface::class);
        $games->method('findPublishedById')->willReturn(Fixtures::game(['id' => 7]));
        $library = $this->createStub(LibraryRepositoryInterface::class);
        $library->method('owns')->willReturn(true);
        $carts = $this->createMock(CartRepositoryInterface::class);
        $carts->expects($this->never())->method('add');
        $service = new CartService($games, $carts, $library);

        // Assert: excepția așteptată se declară înaintea acțiunii
        $this->expectException(GameAlreadyOwnedException::class);

        // Act
        $service->add(1, 7);
    }

    #[TestDox('Un joc inexistent sau retras dă NotFoundException')]
    public function testAddRejectsMissingOrUnpublishedGame(): void
    {
        // Arrange: depozitul nu găsește niciun joc publicat cu acest id
        $games = $this->createStub(GameRepositoryInterface::class);
        $games->method('findPublishedById')->willReturn(null);
        $library = $this->createStub(LibraryRepositoryInterface::class);
        $carts = $this->createMock(CartRepositoryInterface::class);
        $carts->expects($this->never())->method('add');
        $service = new CartService($games, $carts, $library);

        // Assert: excepția așteptată se declară înaintea acțiunii
        $this->expectException(NotFoundException::class);

        // Act
        $service->add(1, 99);
    }

    #[TestDox('Adăugarea repetată nu dublează jocul')]
    public function testAddIsIdempotent(): void
    {
        // Arrange: jocul este deja în coș
        $games = $this->createStub(GameRepositoryInterface::class);
        $games->method('findPublishedById')->willReturn(Fixtures::game(['id' => 7]));
        $library = $this->createStub(LibraryRepositoryInterface::class);
        $library->method('owns')->willReturn(false);
        $carts = $this->createMock(CartRepositoryInterface::class);
        $carts->method('contains')->willReturn(true);
        $carts->expects($this->never())->method('add');
        $service = new CartService($games, $carts, $library);

        // Act
        $game = $service->add(1, 7);

        // Assert: jocul este întors fără eroare, iar depozitul nu primește a doua adăugare
        $this->assertSame(7, $game->id);
    }

    #[TestDox('cartFor() întoarce coșul cu jocurile din depozit')]
    public function testCartForReturnsCartWithRepositoryGames(): void
    {
        // Arrange: al doilea joc are reducere (2000 cu 50% → 1000)
        $games = $this->createStub(GameRepositoryInterface::class);
        $library = $this->createStub(LibraryRepositoryInterface::class);
        $carts = $this->createStub(CartRepositoryInterface::class);
        $carts->method('gamesInCart')->willReturn([
            Fixtures::game(['id' => 1, 'price_cents' => 5999]),
            Fixtures::game(['id' => 2, 'price_cents' => 2000, 'discount_percent' => 50]),
        ]);
        $service = new CartService($games, $carts, $library);

        // Act
        $cart = $service->cartFor(1);

        // Assert
        $this->assertSame([1, 2], $cart->gameIds());
        $this->assertSame(6999, $cart->totalCents());
    }
}
