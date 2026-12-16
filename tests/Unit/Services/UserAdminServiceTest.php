<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Contracts\UserRepositoryInterface;
use App\Enums\UserRole;
use App\Exceptions\DomainRuleException;
use App\Services\UserAdminService;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use Tests\Support\Fixtures;

final class UserAdminServiceTest extends TestCase
{
    #[TestDox('Administratorul nu își poate modifica propriul cont')]
    public function testAdminCannotChangeOwnAccount(): void
    {
        // Arrange
        $admin = Fixtures::user(['id' => 1, 'username' => 'admin', 'role' => 'admin']);
        $users = $this->createMock(UserRepositoryInterface::class);
        $users->method('findById')->willReturn($admin);
        $users->expects($this->never())->method('setActive');
        $service = new UserAdminService($users);

        // Assert: excepția așteptată se declară înaintea acțiunii
        $this->expectException(DomainRuleException::class);
        $this->expectExceptionMessage('Nu îți poți modifica propriul cont.');

        // Act
        $service->setActive($admin, 1, false);
    }

    #[TestDox('Nu permite retrogradarea ultimului administrator activ')]
    public function testCannotDemoteLastActiveAdmin(): void
    {
        // Arrange: actorul este administrator, dar ținta este singurul administrator activ rămas
        $actor = Fixtures::user(['id' => 1, 'username' => 'admin', 'role' => 'admin']);
        $target = Fixtures::user(['id' => 2, 'username' => 'sefa', 'role' => 'admin']);
        $users = $this->createMock(UserRepositoryInterface::class);
        $users->method('findById')->willReturn($target);
        $users->method('countActiveAdmins')->willReturn(1);
        $users->expects($this->never())->method('updateRole');
        $service = new UserAdminService($users);

        // Assert: excepția așteptată se declară înaintea acțiunii
        $this->expectException(DomainRuleException::class);
        $this->expectExceptionMessage('Aplicația trebuie să rămână cu cel puțin un administrator activ.');

        // Act
        $service->changeRole($actor, 2, UserRole::User);
    }

    #[TestDox('Dezactivează un utilizator obișnuit')]
    public function testDeactivatesRegularUser(): void
    {
        // Arrange
        $actor = Fixtures::user(['id' => 1, 'username' => 'admin', 'role' => 'admin']);
        $target = Fixtures::user(['id' => 2, 'username' => 'mihai']);
        $users = $this->createMock(UserRepositoryInterface::class);
        $users->method('findById')->willReturn($target);
        $users->expects($this->once())->method('setActive')->with(2, false);
        $service = new UserAdminService($users);

        // Act
        $result = $service->setActive($actor, 2, false);

        // Assert
        $this->assertSame('mihai', $result->username);
    }
}
