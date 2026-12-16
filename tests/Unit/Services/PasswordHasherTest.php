<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Services\PasswordHasher;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

final class PasswordHasherTest extends TestCase
{
    // Costul minim bcrypt, ca testele să ruleze repede.
    private const TEST_COST = 4;

    #[TestDox('Hash-ul bcrypt se verifică doar cu parola corectă')]
    public function testHashVerifiesOnlyWithCorrectPassword(): void
    {
        // Arrange
        $hasher = new PasswordHasher(self::TEST_COST);

        // Act
        $hash = $hasher->hash('parola1234');

        // Assert: prefixul $2y$04$ înseamnă bcrypt cu costul 4
        $this->assertStringStartsWith('$2y$04$', $hash);
        $this->assertTrue($hasher->verify('parola1234', $hash));
        $this->assertFalse($hasher->verify('parola1235', $hash));
    }

    #[TestDox('Un hash cu alt cost trebuie refăcut')]
    public function testHashWithDifferentCostNeedsRehash(): void
    {
        // Arrange
        $hash = (new PasswordHasher(self::TEST_COST))->hash('parola1234');

        // Act
        $needsRehashWithOtherCost = (new PasswordHasher(self::TEST_COST + 1))->needsRehash($hash);
        $needsRehashWithSameCost = (new PasswordHasher(self::TEST_COST))->needsRehash($hash);

        // Assert
        $this->assertTrue($needsRehashWithOtherCost);
        $this->assertFalse($needsRehashWithSameCost);
    }
}
