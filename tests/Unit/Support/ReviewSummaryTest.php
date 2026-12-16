<?php

declare(strict_types=1);

namespace Tests\Unit\Support;

use App\Support\ReviewSummary;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

final class ReviewSummaryTest extends TestCase
{
    #[TestDox('Calculează procentul de recomandări și eticheta')]
    public function testCalculatesPercentAndLabel(): void
    {
        // Arrange: câte un rezumat pentru fiecare prag al etichetei
        $summaries = [
            new ReviewSummary(0, 0),
            new ReviewSummary(5, 4),
            new ReviewSummary(3, 2),
            new ReviewSummary(5, 2),
            new ReviewSummary(4, 1),
        ];

        // Act
        $percents = array_map(static fn (ReviewSummary $summary): int => $summary->percentPositive(), $summaries);
        $labels = array_map(static fn (ReviewSummary $summary): string => $summary->label(), $summaries);

        // Assert
        $this->assertSame([0, 80, 67, 40, 25], $percents);
        $this->assertSame(
            ['Fără recenzii', 'Foarte pozitive', 'Majoritar pozitive', 'Mixte', 'Majoritar negative'],
            $labels,
        );
        $this->assertFalse($summaries[0]->hasReviews());
        $this->assertTrue($summaries[1]->hasReviews());
    }
}
