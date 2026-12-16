<?php

declare(strict_types=1);

namespace Tests\Unit\Support;

use App\Support\RefundPolicy;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

final class RefundPolicyTest extends TestCase
{
    private const ACQUIRED_AT = '2026-12-01 10:00:00';
    private const PAID_CENTS = 5999;

    #[TestDox('Permite rambursarea în a 13-a zi dacă jocul nu a fost descărcat')]
    public function testAllowsRefundOnDay13WhenNotDownloaded(): void
    {
        // Arrange
        $policy = new RefundPolicy();
        $acquiredAt = new DateTimeImmutable(self::ACQUIRED_AT);
        $now = new DateTimeImmutable('2026-12-14 10:00:00');

        // Act
        $isRefundable = $policy->isRefundable(self::PAID_CENTS, $acquiredAt, null, $now);

        // Assert
        $this->assertTrue($isRefundable);
    }

    #[TestDox('Refuză rambursarea după 14 zile')]
    public function testRejectsRefundAfter14Days(): void
    {
        // Arrange: termenul se încheie exact la 14 zile de la cumpărare
        $policy = new RefundPolicy();
        $acquiredAt = new DateTimeImmutable(self::ACQUIRED_AT);
        $now = new DateTimeImmutable('2026-12-15 10:00:00');

        // Act
        $isRefundable = $policy->isRefundable(self::PAID_CENTS, $acquiredAt, null, $now);

        // Assert
        $this->assertFalse($isRefundable);
        $this->assertEquals($now, $policy->deadline($acquiredAt));
    }

    #[TestDox('Refuză rambursarea unui joc descărcat')]
    public function testRejectsRefundOfDownloadedGame(): void
    {
        // Arrange
        $policy = new RefundPolicy();
        $acquiredAt = new DateTimeImmutable(self::ACQUIRED_AT);
        $downloadedAt = new DateTimeImmutable('2026-12-01 11:00:00');
        $now = new DateTimeImmutable('2026-12-02 10:00:00');

        // Act
        $isRefundable = $policy->isRefundable(self::PAID_CENTS, $acquiredAt, $downloadedAt, $now);

        // Assert
        $this->assertFalse($isRefundable);
    }

    #[TestDox('Refuză rambursarea unui joc primit gratuit')]
    public function testRejectsRefundOfFreeGame(): void
    {
        // Arrange: jocul gratuit este nedescărcat și în termen, dar nu are nicio sumă de întors
        $policy = new RefundPolicy();
        $acquiredAt = new DateTimeImmutable(self::ACQUIRED_AT);
        $now = new DateTimeImmutable('2026-12-02 10:00:00');

        // Act
        $isRefundable = $policy->isRefundable(0, $acquiredAt, null, $now);

        // Assert
        $this->assertFalse($isRefundable);
    }
}
