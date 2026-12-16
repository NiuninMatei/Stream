<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Contracts\GameRepositoryInterface;
use App\Contracts\TransactionManagerInterface;
use App\Exceptions\GameHasPurchasesException;
use App\Exceptions\InvalidUploadException;
use App\Services\FileUploader;
use App\Services\GameAdminService;
use App\Support\GameData;
use App\Support\GameUploads;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use Tests\Support\Fixtures;

final class GameAdminServiceTest extends TestCase
{
    #[TestDox('Generează un slug unic adăugând un sufix numeric')]
    public function testUniqueSlugAddsNumericSuffix(): void
    {
        // Arrange: slug-ul de bază și varianta „-2” sunt deja folosite
        $games = $this->createStub(GameRepositoryInterface::class);
        $games->method('slugExists')->willReturnCallback(
            static fn (string $slug): bool => in_array($slug, ['ecouri-din-adanc', 'ecouri-din-adanc-2'], true),
        );
        $service = $this->service($games);

        // Act
        $slug = $service->uniqueSlug('Ecouri din Adânc');

        // Assert
        $this->assertSame('ecouri-din-adanc-3', $slug);
    }

    #[TestDox('Refuză ștergerea unui joc cu achiziții')]
    public function testDeleteRejectsGameWithPurchases(): void
    {
        // Arrange
        $games = $this->createMock(GameRepositoryInterface::class);
        $games->method('findById')->willReturn(Fixtures::game(['id' => 7]));
        $games->method('hasPurchases')->willReturn(true);
        $games->expects($this->never())->method('delete');
        $service = $this->service($games);

        // Assert: excepția așteptată se declară înaintea acțiunii
        $this->expectException(GameHasPurchasesException::class);

        // Act
        $service->delete(7);
    }

    #[TestDox('Șterge un joc fără achiziții')]
    public function testDeleteRemovesGameWithoutPurchases(): void
    {
        // Arrange
        $games = $this->createMock(GameRepositoryInterface::class);
        $games->method('findById')->willReturn(Fixtures::game(['id' => 7]));
        $games->method('hasPurchases')->willReturn(false);
        $games->method('findScreenshots')->willReturn([]);
        $games->expects($this->once())->method('delete')->with(7);
        $service = $this->service($games);

        // Act
        $service->delete(7);

        // Assert: verificat de așteptarea mock-ului (delete apelat o dată, cu id-ul 7)
    }

    #[TestDox('Crearea fără copertă aruncă InvalidUploadException pe câmpul cover')]
    public function testCreateWithoutCoverThrowsOnCoverField(): void
    {
        // Arrange
        $games = $this->createMock(GameRepositoryInterface::class);
        $games->expects($this->never())->method('create');
        $service = $this->service($games);
        $exception = null;

        // Act
        try {
            $service->create(self::gameData(), new GameUploads(null, null, null, []));
        } catch (InvalidUploadException $caught) {
            $exception = $caught;
        }

        // Assert
        $this->assertInstanceOf(InvalidUploadException::class, $exception);
        $this->assertSame('cover', $exception->field());
    }

    #[TestDox('Retragerea din magazin apelează setPublished cu false')]
    public function testUnpublishCallsSetPublishedWithFalse(): void
    {
        // Arrange
        $games = $this->createMock(GameRepositoryInterface::class);
        $games->method('findById')->willReturn(Fixtures::game(['id' => 7]));
        $games->expects($this->once())->method('setPublished')->with(7, false);
        $service = $this->service($games);

        // Act
        $game = $service->setPublished(7, false);

        // Assert
        $this->assertSame(7, $game->id);
    }

    private function service(GameRepositoryInterface $games): GameAdminService
    {
        $transactions = $this->createStub(TransactionManagerInterface::class);
        $transactions->method('run')->willReturnCallback(static fn (callable $callback): mixed => $callback());

        // FileUploader este real; testele care nu încarcă fișiere nu ating discul.
        return new GameAdminService($transactions, $games, new FileUploader(sys_get_temp_dir()));
    }

    private static function gameData(): GameData
    {
        return new GameData(
            'Ecouri din Adânc',
            'O explorare subterană plină de mistere.',
            "Primul paragraf.\n\nAl doilea paragraf.",
            5999,
            0,
            'Studioul Adânc',
            'Editura Ecou',
            '2026-01-15',
            [1],
            false,
            true,
            'Windows 10 (64 de biți)',
            'Procesor cu 4 nuclee la 2,5 GHz',
            '8 GB RAM',
            'Placă video cu 2 GB',
            '20 GB',
        );
    }
}
