<?php

declare(strict_types=1);

namespace Tests\Unit\Support;

use App\Support\Cart;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use Tests\Support\Fixtures;

final class CartTest extends TestCase
{
    #[TestDox('Totalul coșului adună prețurile finale')]
    public function testTotalAddsFinalPrices(): void
    {
        // Arrange: 12999 cu 15% → 11049; 5999 fără reducere; un joc gratuit
        $cart = new Cart([
            Fixtures::game(['id' => 1, 'price_cents' => 12999, 'discount_percent' => 15]),
            Fixtures::game(['id' => 2, 'price_cents' => 5999]),
            Fixtures::game(['id' => 3, 'price_cents' => 0]),
        ]);

        // Act
        $total = $cart->totalCents();

        // Assert
        $this->assertSame(17048, $total);
        $this->assertSame(3, $cart->count());
        $this->assertSame([1, 2, 3], $cart->gameIds());
        $this->assertFalse($cart->isEmpty());
    }

    #[TestDox('Un coș fără jocuri este gol și are total 0')]
    public function testEmptyCartHasZeroTotal(): void
    {
        // Arrange
        $cart = new Cart([]);

        // Act
        $total = $cart->totalCents();

        // Assert
        $this->assertSame(0, $total);
        $this->assertTrue($cart->isEmpty());
        $this->assertSame(0, $cart->count());
        $this->assertSame([], $cart->games());
    }
}
