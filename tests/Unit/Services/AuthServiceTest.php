<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Contracts\LoginAttemptRepositoryInterface;
use App\Contracts\UserRepositoryInterface;
use App\Exceptions\AccountDisabledException;
use App\Exceptions\TooManyLoginAttemptsException;
use App\Exceptions\ValidationException;
use App\Services\AuthService;
use App\Services\PasswordHasher;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use Tests\Support\Fixtures;

final class AuthServiceTest extends TestCase
{
    // Costul minim bcrypt, ca testele să ruleze repede.
    private const TEST_COST = 4;
    private const EMAIL = 'jucator@stream.test';
    private const PASSWORD = 'parola1234';
    private const IP = '127.0.0.1';

    #[TestDox('Înregistrarea refuză un e-mail deja folosit')]
    public function testRegisterRejectsUsedEmail(): void
    {
        // Arrange
        $users = $this->createMock(UserRepositoryInterface::class);
        $users->method('usernameExists')->willReturn(false);
        $users->method('emailExists')->willReturn(true);
        $users->expects($this->never())->method('create');
        $service = new AuthService($users, $this->createStub(LoginAttemptRepositoryInterface::class), $this->hasher());

        try {
            // Act
            $service->register('nou', self::EMAIL, self::PASSWORD);
            $this->fail('Era așteptată o ValidationException.');
        } catch (ValidationException $exception) {
            // Assert: eroarea este pe câmpul e-mail, cu textul din 9.2
            $this->assertSame(
                ['email' => 'Există deja un cont cu această adresă de e-mail.'],
                $exception->errors(),
            );
        }
    }

    #[TestDox('Înregistrarea salvează doar hash-ul parolei')]
    public function testRegisterStoresOnlyPasswordHash(): void
    {
        // Arrange
        $users = $this->createMock(UserRepositoryInterface::class);
        $users->method('usernameExists')->willReturn(false);
        $users->method('emailExists')->willReturn(false);
        $users->method('findById')->willReturn(Fixtures::user(['id' => 8, 'username' => 'nou']));
        $users->expects($this->once())
            ->method('create')
            ->with(
                'nou',
                'nou@stream.test',
                $this->callback(
                    static fn (string $hash): bool => $hash !== self::PASSWORD && password_verify(self::PASSWORD, $hash),
                ),
            )
            ->willReturn(8);
        $service = new AuthService($users, $this->createStub(LoginAttemptRepositoryInterface::class), $this->hasher());

        // Act: e-mailul se salvează normalizat (litere mici, fără spații)
        $user = $service->register('nou', '  Nou@Stream.TEST ', self::PASSWORD);

        // Assert
        $this->assertSame(8, $user->id);
    }

    #[TestDox('Autentificarea reușește cu parola corectă și șterge eșecurile')]
    public function testAttemptSucceedsAndClearsFailures(): void
    {
        // Arrange
        $users = $this->createStub(UserRepositoryInterface::class);
        $users->method('findByEmail')->willReturn(Fixtures::user());
        $attempts = $this->createMock(LoginAttemptRepositoryInterface::class);
        $attempts->method('countFailuresSince')->willReturn(2);
        $attempts->expects($this->never())->method('recordFailure');
        $attempts->expects($this->once())->method('clear')->with(self::EMAIL, self::IP);
        $service = new AuthService($users, $attempts, $this->hasher());

        // Act
        $user = $service->attempt(' Jucator@Stream.test', self::PASSWORD, self::IP);

        // Assert
        $this->assertNotNull($user);
        $this->assertSame(1, $user->id);
    }

    #[TestDox('Autentificarea eșuată întoarce null și înregistrează încercarea')]
    public function testFailedAttemptReturnsNullAndRecordsFailure(): void
    {
        // Arrange
        $users = $this->createStub(UserRepositoryInterface::class);
        $users->method('findByEmail')->willReturn(Fixtures::user());
        $attempts = $this->createMock(LoginAttemptRepositoryInterface::class);
        $attempts->method('countFailuresSince')->willReturn(0);
        $attempts->expects($this->once())->method('recordFailure')->with(self::EMAIL, self::IP);
        $attempts->expects($this->never())->method('clear');
        $service = new AuthService($users, $attempts, $this->hasher());

        // Act
        $user = $service->attempt(self::EMAIL, 'parolagresita1', self::IP);

        // Assert
        $this->assertNull($user);
    }

    #[TestDox('Blochează autentificarea după 5 eșecuri în 15 minute')]
    public function testAttemptIsBlockedAfterFiveFailures(): void
    {
        // Arrange: blocarea se verifică înaintea parolei, deci contul nici nu se mai caută
        $users = $this->createMock(UserRepositoryInterface::class);
        $users->expects($this->never())->method('findByEmail');
        $attempts = $this->createStub(LoginAttemptRepositoryInterface::class);
        $attempts->method('countFailuresSince')->willReturn(5);
        $service = new AuthService($users, $attempts, $this->hasher());

        // Assert
        $this->expectException(TooManyLoginAttemptsException::class);

        // Act: chiar și cu parola corectă
        $service->attempt(self::EMAIL, self::PASSWORD, self::IP);
    }

    #[TestDox('Refuză un cont dezactivat')]
    public function testAttemptRejectsDisabledAccount(): void
    {
        // Arrange
        $users = $this->createStub(UserRepositoryInterface::class);
        $users->method('findByEmail')->willReturn(Fixtures::user(['is_active' => 0]));
        $attempts = $this->createStub(LoginAttemptRepositoryInterface::class);
        $attempts->method('countFailuresSince')->willReturn(0);
        $service = new AuthService($users, $attempts, $this->hasher());

        // Assert
        $this->expectException(AccountDisabledException::class);

        // Act
        $service->attempt(self::EMAIL, self::PASSWORD, self::IP);
    }

    #[TestDox('Schimbarea parolei cere parola actuală corectă')]
    public function testChangePasswordRequiresCorrectCurrentPassword(): void
    {
        // Arrange
        $users = $this->createMock(UserRepositoryInterface::class);
        $users->expects($this->never())->method('updatePasswordHash');
        $service = new AuthService($users, $this->createStub(LoginAttemptRepositoryInterface::class), $this->hasher());

        // Assert
        $this->expectException(ValidationException::class);

        // Act
        $service->changePassword(Fixtures::user(), 'parolagresita1', 'parolanoua123');
    }

    private function hasher(): PasswordHasher
    {
        return new PasswordHasher(self::TEST_COST);
    }
}
