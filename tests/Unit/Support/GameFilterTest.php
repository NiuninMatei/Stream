<?php

declare(strict_types=1);

namespace Tests\Unit\Support;

use App\Enums\GameSort;
use App\Support\GameFilter;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

final class GameFilterTest extends TestCase
{
    #[TestDox('Citește filtrele din URL și ignoră valorile invalide')]
    public function testFromQueryReadsFiltersAndIgnoresInvalidValues(): void
    {
        // Arrange
        $valid = ['q' => '  noapte  ', 'genre' => 'aventura', 'sale' => '1', 'sort' => 'price_asc', 'page' => '2'];
        $invalid = [
            'q' => str_repeat('ș', 150),
            'genre' => 'Aventură; DROP',
            'sale' => 'da',
            'sort' => 'id;DROP',
            'page' => '-4',
        ];

        // Act
        $filter = GameFilter::fromQuery($valid);
        $fallback = GameFilter::fromQuery($invalid);

        // Assert
        $this->assertSame('noapte', $filter->search);
        $this->assertSame('aventura', $filter->genreSlug);
        $this->assertTrue($filter->onSaleOnly);
        $this->assertSame(GameSort::PriceAsc, $filter->sort);
        $this->assertSame(2, $filter->page);
        $this->assertSame(GameFilter::MAX_SEARCH_LENGTH, mb_strlen($fallback->search));
        $this->assertNull($fallback->genreSlug);
        $this->assertFalse($fallback->onSaleOnly);
        $this->assertSame(GameSort::Newest, $fallback->sort);
        $this->assertSame(1, $fallback->page);
    }

    #[TestDox('toQuery() păstrează doar filtrele diferite de cele implicite, inclusiv după înlocuiri')]
    public function testToQueryKeepsOnlyNonDefaultFilters(): void
    {
        // Arrange
        $filter = new GameFilter('noapte', null, true, GameSort::Newest, 3);

        // Act
        $current = $filter->toQuery();
        $firstPage = $filter->toQuery(['page' => 1]);
        $sorted = $filter->toQuery(['sort' => GameSort::Discount->value, 'q' => null]);

        // Assert
        $this->assertSame(['q' => 'noapte', 'sale' => '1', 'page' => 3], $current);
        $this->assertSame(['q' => 'noapte', 'sale' => '1'], $firstPage);
        $this->assertArrayNotHasKey('page', $firstPage);
        $this->assertSame(['sale' => '1', 'sort' => 'discount', 'page' => 3], $sorted);
        $this->assertSame([], (new GameFilter())->toQuery());
    }
}
