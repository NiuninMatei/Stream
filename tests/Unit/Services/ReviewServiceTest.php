<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Contracts\LibraryRepositoryInterface;
use App\Contracts\ReviewRepositoryInterface;
use App\Exceptions\ForbiddenException;
use App\Exceptions\ReviewNotAllowedException;
use App\Services\ReviewService;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use Tests\Support\Fixtures;

final class ReviewServiceTest extends TestCase
{
    #[TestDox('Refuză recenzia unui joc care nu este în bibliotecă')]
    public function testSaveRejectsGameNotInLibrary(): void
    {
        // Arrange
        $library = $this->createStub(LibraryRepositoryInterface::class);
        $library->method('owns')->willReturn(false);
        $reviews = $this->createMock(ReviewRepositoryInterface::class);
        $reviews->expects($this->never())->method('create');
        $reviews->expects($this->never())->method('update');
        $service = new ReviewService($reviews, $library);

        // Assert: excepția așteptată se declară înaintea acțiunii
        $this->expectException(ReviewNotAllowedException::class);

        // Act
        $service->save(1, 7, true, 'Un joc foarte reușit');
    }

    #[TestDox('Creează o recenzie nouă pentru un joc deținut')]
    public function testSaveCreatesNewReviewForOwnedGame(): void
    {
        // Arrange
        $library = $this->createStub(LibraryRepositoryInterface::class);
        $library->method('owns')->willReturn(true);
        $reviews = $this->createMock(ReviewRepositoryInterface::class);
        $reviews->method('findByUserAndGame')->willReturn(null);
        $reviews->expects($this->once())->method('create')->with(1, 7, true, 'Un joc foarte reușit')->willReturn(10);
        $reviews->expects($this->never())->method('update');
        $service = new ReviewService($reviews, $library);

        // Act
        $isNew = $service->save(1, 7, true, 'Un joc foarte reușit');

        // Assert
        $this->assertTrue($isNew);
    }

    #[TestDox('Actualizează recenzia existentă în loc să creeze a doua')]
    public function testSaveUpdatesExistingReview(): void
    {
        // Arrange
        $library = $this->createStub(LibraryRepositoryInterface::class);
        $library->method('owns')->willReturn(true);
        $reviews = $this->createMock(ReviewRepositoryInterface::class);
        $reviews->method('findByUserAndGame')->willReturn(Fixtures::review(['id' => 5, 'user_id' => 1, 'game_id' => 7]));
        $reviews->expects($this->once())->method('update')->with(5, 1, false, 'M-am răzgândit după final.');
        $reviews->expects($this->never())->method('create');
        $service = new ReviewService($reviews, $library);

        // Act
        $isNew = $service->save(1, 7, false, 'M-am răzgândit după final.');

        // Assert
        $this->assertFalse($isNew);
    }

    #[TestDox('Un utilizator nu poate șterge recenzia altcuiva')]
    public function testDeleteRejectsOtherUsersReview(): void
    {
        // Arrange: recenzia aparține utilizatorului 2, iar cel care șterge este utilizatorul 1 (rol user)
        $reviews = $this->createMock(ReviewRepositoryInterface::class);
        $reviews->method('findById')->willReturn(Fixtures::review(['id' => 3, 'user_id' => 2]));
        $reviews->expects($this->never())->method('delete');
        $service = new ReviewService($reviews, $this->createStub(LibraryRepositoryInterface::class));

        // Assert
        $this->expectException(ForbiddenException::class);

        // Act
        $service->delete(Fixtures::user(['id' => 1]), 3);
    }

    #[TestDox('Administratorul poate șterge orice recenzie')]
    public function testAdminCanDeleteAnyReview(): void
    {
        // Arrange: recenzia aparține utilizatorului 2, iar cel care șterge este administratorul
        $review = Fixtures::review(['id' => 3, 'user_id' => 2]);
        $reviews = $this->createMock(ReviewRepositoryInterface::class);
        $reviews->method('findById')->willReturn($review);
        $reviews->expects($this->once())->method('delete')->with(3);
        $service = new ReviewService($reviews, $this->createStub(LibraryRepositoryInterface::class));
        $admin = Fixtures::user(['id' => 9, 'username' => 'admin', 'role' => 'admin']);

        // Act
        $deleted = $service->delete($admin, 3);

        // Assert
        $this->assertSame($review, $deleted);
    }
}
