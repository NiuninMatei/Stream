<?php

declare(strict_types=1);

namespace Tests\Unit\Core;

use App\Controllers\GameController;
use App\Controllers\OrderController;
use App\Controllers\StoreController;
use App\Core\AccessLevel;
use App\Core\Router;
use App\Exceptions\NotFoundException;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

final class RouterTest extends TestCase
{
    private Router $router;

    protected function setUp(): void
    {
        $this->router = new Router();
        $this->router->get('/store', [StoreController::class, 'index'], AccessLevel::Public);
        $this->router->get('/games/{slug}', [GameController::class, 'show'], AccessLevel::Public);
        $this->router->get('/orders/{id}', [OrderController::class, 'show'], AccessLevel::User);
    }

    #[TestDox('Potrivește o rută fixă și întoarce controllerul și acțiunea')]
    public function testMatchesFixedRoute(): void
    {
        // Act
        $match = $this->router->match('GET', '/store');

        // Assert
        $this->assertSame(StoreController::class, $match->route->controller);
        $this->assertSame('index', $match->route->action);
        $this->assertSame([], $match->params);
    }

    #[TestDox('Extrage parametrul slug din cale')]
    public function testExtractsSlugParameter(): void
    {
        // Act
        $match = $this->router->match('GET', '/games/strajerii-bucegilor');

        // Assert
        $this->assertSame(['slug' => 'strajerii-bucegilor'], $match->params);
    }

    #[TestDox('Convertește parametrul id în întreg')]
    public function testConvertsIdParameterToInteger(): void
    {
        // Act
        $match = $this->router->match('GET', '/orders/42');

        // Assert
        $this->assertSame(['id' => 42], $match->params);
    }

    #[TestDox('Nu potrivește un id care nu este numeric')]
    public function testDoesNotMatchNonNumericId(): void
    {
        // Assert: excepția așteptată se declară înaintea acțiunii
        $this->expectException(NotFoundException::class);

        // Act
        $this->router->match('GET', '/orders/abc');
    }

    #[TestDox('Aruncă NotFoundException pentru o cale necunoscută')]
    public function testThrowsNotFoundForUnknownPath(): void
    {
        // Assert
        $this->expectException(NotFoundException::class);

        // Act
        $this->router->match('GET', '/nu-exista');
    }

    #[TestDox('Nu potrivește o rută GET pentru o cerere POST')]
    public function testDoesNotMatchGetRouteForPostRequest(): void
    {
        // Assert
        $this->expectException(NotFoundException::class);

        // Act
        $this->router->match('POST', '/store');
    }

    #[TestDox('Tratează HEAD ca GET')]
    public function testTreatsHeadAsGet(): void
    {
        // Act
        $match = $this->router->match('HEAD', '/store');

        // Assert
        $this->assertSame(StoreController::class, $match->route->controller);
    }
}
