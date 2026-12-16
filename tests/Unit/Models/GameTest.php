<?php

declare(strict_types=1);

namespace Tests\Unit\Models;

use App\Models\Game;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use Tests\Support\Fixtures;

final class GameTest extends TestCase
{
    #[TestDox('Prețul final aplică reducerea și rotunjește la ban (12999 cu 15% → 11049)')]
    public function testFinalPriceAppliesDiscountAndRounds(): void
    {
        // Arrange
        $game = Fixtures::game(['price_cents' => 12999, 'discount_percent' => 15]);

        // Act
        $finalPrice = $game->finalPriceCents();

        // Assert
        $this->assertSame(11049, $finalPrice);
        $this->assertSame(11049, Game::calculateFinalPriceCents(12999, 15));
    }

    #[TestDox('Un joc fără reducere nu este la ofertă')]
    public function testGameWithoutDiscountIsNotOnSale(): void
    {
        // Arrange
        $game = Fixtures::game(['price_cents' => 5999, 'discount_percent' => 0]);

        // Act
        $isOnSale = $game->isOnSale();

        // Assert
        $this->assertFalse($isOnSale);
        $this->assertSame(5999, $game->finalPriceCents());
    }

    #[TestDox('Un joc gratuit nu este la ofertă, chiar dacă are reducere')]
    public function testFreeGameIsNotOnSaleEvenWithDiscount(): void
    {
        // Arrange
        $game = Fixtures::game(['price_cents' => 0, 'discount_percent' => 50]);

        // Act
        $isOnSale = $game->isOnSale();

        // Assert
        $this->assertFalse($isOnSale);
        $this->assertTrue($game->isFree());
    }

    #[TestDox('fromRow convertește tipurile coloanelor')]
    public function testFromRowConvertsColumnTypes(): void
    {
        // Arrange: PDO poate întoarce numerele ca text
        $row = [
            'id' => '7',
            'title' => 'Ecouri din Adânc',
            'slug' => 'ecouri-din-adanc',
            'short_description' => 'Scurt.',
            'description' => 'Lung.',
            'price_cents' => '12999',
            'discount_percent' => '15',
            'developer' => 'Studioul Adânc',
            'publisher' => 'Editura Ecou',
            'release_date' => '2026-01-15',
            'cover_image' => 'assets/img/games/ecouri-din-adanc/cover.jpg',
            'banner_image' => null,
            'soundtrack_file' => 'assets/audio/ecouri-din-adanc.mp3',
            'is_featured' => '1',
            'is_published' => '0',
            'min_os' => 'Windows 10',
            'min_processor' => 'Procesor dual-core',
            'min_memory' => '4 GB RAM',
            'min_graphics' => 'Placă video integrată',
            'min_storage' => '10 GB',
            'created_at' => '2026-01-01 00:00:00',
            'updated_at' => '2026-01-02 12:30:00',
        ];

        // Act
        $game = Game::fromRow($row);

        // Assert
        $this->assertSame(7, $game->id);
        $this->assertSame(12999, $game->priceCents);
        $this->assertSame(15, $game->discountPercent);
        $this->assertTrue($game->isFeatured);
        $this->assertFalse($game->isPublished);
        $this->assertNull($game->bannerImage);
        $this->assertSame('assets/audio/ecouri-din-adanc.mp3', $game->soundtrackFile);
        $this->assertEquals(new DateTimeImmutable('2026-01-15'), $game->releaseDate);
        $this->assertEquals(new DateTimeImmutable('2026-01-02 12:30:00'), $game->updatedAt);
    }

    #[TestDox('Descrierea se împarte în paragrafe la rândurile goale')]
    public function testDescriptionIsSplitIntoParagraphs(): void
    {
        // Arrange: rândurile goale multiple și cele Windows (\r\n) separă tot paragrafe
        $game = Fixtures::game(['description' => "  Primul paragraf.\n\n\n\nAl doilea\nrând lung.\r\n\r\nAl treilea.\n\n"]);

        // Act
        $paragraphs = $game->descriptionParagraphs();

        // Assert
        $this->assertSame(['Primul paragraf.', "Al doilea\nrând lung.", 'Al treilea.'], $paragraphs);
    }
}
