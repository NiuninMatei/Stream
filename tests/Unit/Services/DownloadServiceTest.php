<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Contracts\LibraryRepositoryInterface;
use App\Exceptions\NotFoundException;
use App\Services\DownloadService;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use Tests\Support\Fixtures;

final class DownloadServiceTest extends TestCase
{
    private const APP_KEY = 'cheie-de-test';

    #[TestDox('Cheia de licență este deterministă și are formatul XXXXX-XXXXX-XXXXX-XXXXX')]
    public function testLicenseKeyIsDeterministicAndFormatted(): void
    {
        // Arrange
        $service = new DownloadService($this->createStub(LibraryRepositoryInterface::class), self::APP_KEY);

        // Act
        $firstKey = $service->licenseKey(1, 7);
        $secondKey = $service->licenseKey(1, 7);

        // Assert: patru grupuri de câte cinci cifre hexazecimale, cu majuscule
        $this->assertSame($firstKey, $secondKey);
        $this->assertMatchesRegularExpression('/^[0-9A-F]{5}(-[0-9A-F]{5}){3}$/', $firstKey);
    }

    #[TestDox('Cheia diferă pentru alt utilizator')]
    public function testLicenseKeyDiffersForAnotherUser(): void
    {
        // Arrange
        $service = new DownloadService($this->createStub(LibraryRepositoryInterface::class), self::APP_KEY);

        // Act
        $firstUserKey = $service->licenseKey(1, 7);
        $secondUserKey = $service->licenseKey(2, 7);

        // Assert
        $this->assertNotSame($firstUserKey, $secondUserKey);
    }

    #[TestDox('Refuză pachetul pentru un joc nedeținut')]
    public function testCreatePackageRejectsGameNotOwned(): void
    {
        // Arrange: refuzul vine înaintea oricărei scrieri pe disc
        $library = $this->createMock(LibraryRepositoryInterface::class);
        $library->method('owns')->willReturn(false);
        $library->expects($this->never())->method('markDownloaded');
        $service = new DownloadService($library, self::APP_KEY);

        // Assert: excepția așteptată se declară înaintea acțiunii
        $this->expectException(NotFoundException::class);

        // Act
        $service->createPackage(Fixtures::user(), Fixtures::game());
    }
}
