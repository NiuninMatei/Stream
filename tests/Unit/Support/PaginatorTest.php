<?php

declare(strict_types=1);

namespace Tests\Unit\Support;

use App\Support\Paginator;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

final class PaginatorTest extends TestCase
{
    #[TestDox('Calculează numărul de pagini și deplasamentul')]
    public function testCalculatesPagesAndOffset(): void
    {
        // Arrange: 17 jocuri, câte 12 pe pagină
        $paginator = new Paginator(17, 2);

        // Act
        $totalPages = $paginator->totalPages();
        $offset = $paginator->offset();

        // Assert
        $this->assertSame(2, $totalPages);
        $this->assertSame(12, $offset);
        $this->assertSame([1, 2], $paginator->pages());
        $this->assertTrue($paginator->hasPrevious());
        $this->assertFalse($paginator->hasNext());
        $this->assertSame(1, $paginator->previousPage());
        $this->assertSame(2, $paginator->nextPage());
    }

    #[TestDox('Limitează pagina cerută la intervalul valid')]
    public function testClampsRequestedPageToValidRange(): void
    {
        // Arrange
        $tooHigh = new Paginator(25, 99, 10);
        $tooLow = new Paginator(25, -3, 10);

        // Act
        $highPage = $tooHigh->currentPage();
        $lowPage = $tooLow->currentPage();

        // Assert
        $this->assertSame(3, $highPage);
        $this->assertSame(20, $tooHigh->offset());
        $this->assertSame(1, $lowPage);
        $this->assertSame(0, $tooLow->offset());
    }

    #[TestDox('Are o singură pagină când nu există elemente')]
    public function testHasSinglePageWhenEmpty(): void
    {
        // Arrange
        $paginator = new Paginator(0, 1);

        // Act
        $totalPages = $paginator->totalPages();

        // Assert
        $this->assertSame(1, $totalPages);
        $this->assertSame(1, $paginator->currentPage());
        $this->assertSame(0, $paginator->offset());
        $this->assertFalse($paginator->hasPrevious());
        $this->assertFalse($paginator->hasNext());
    }
}
