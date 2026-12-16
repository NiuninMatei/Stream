<?php

declare(strict_types=1);

namespace Tests\Unit\Support;

use App\Support\Money;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

final class MoneyTest extends TestCase
{
    #[TestDox('Formatează sumele cu virgulă zecimală și punct pentru mii')]
    public function testFormatUsesDecimalCommaAndThousandsDot(): void
    {
        // Arrange
        $amounts = [12999, 123450, 0, 5];

        // Act
        $formatted = array_map(Money::format(...), $amounts);

        // Assert
        $this->assertSame(['129,99 lei', '1.234,50 lei', '0,00 lei', '0,05 lei'], $formatted);
        $this->assertSame('129,99', Money::formatAmount(12999));
    }

    #[TestDox('Afișează „Gratuit” pentru prețul zero')]
    public function testFormatPriceShowsFreeForZero(): void
    {
        // Arrange
        $free = 0;
        $paid = 7999;

        // Act
        $freeLabel = Money::formatPrice($free);
        $paidLabel = Money::formatPrice($paid);

        // Assert
        $this->assertSame('Gratuit', $freeLabel);
        $this->assertSame('79,99 lei', $paidLabel);
    }

    #[TestDox('Formatează sumele negative')]
    public function testFormatHandlesNegativeAmounts(): void
    {
        // Arrange
        $purchase = -12999;
        $smallPurchase = -10;

        // Act
        $formatted = Money::format($purchase);
        $formattedSmall = Money::format($smallPurchase);

        // Assert
        $this->assertSame('-129,99 lei', $formatted);
        $this->assertSame('-0,10 lei', $formattedSmall);
    }

    #[TestDox('Transformă „129,99” în 12999 de bani')]
    public function testParseConvertsTextToCents(): void
    {
        // Arrange
        $inputs = ['129,99', '129.99', '129', '129,9', ' 0,05 '];

        // Act
        $cents = array_map(Money::parse(...), $inputs);

        // Assert
        $this->assertSame([12999, 12999, 12900, 12990, 5], $cents);
    }

    #[TestDox('Respinge sumele invalide')]
    public function testParseRejectsInvalidAmounts(): void
    {
        // Arrange
        $invalid = '12,345';

        // Assert: excepția așteptată se declară înaintea acțiunii
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Suma „12,345” nu este validă.');

        // Act
        Money::parse($invalid);
    }
}
