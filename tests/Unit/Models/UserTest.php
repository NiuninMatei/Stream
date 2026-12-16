<?php

declare(strict_types=1);

namespace Tests\Unit\Models;

use App\Enums\UserRole;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use Tests\Support\Fixtures;

final class UserTest extends TestCase
{
    #[TestDox('isAdmin() este adevărat doar pentru rolul admin')]
    public function testIsAdminOnlyForAdminRole(): void
    {
        // Arrange
        $admin = Fixtures::user(['role' => 'admin']);
        $player = Fixtures::user(['role' => 'user']);

        // Act
        $adminIsAdmin = $admin->isAdmin();
        $playerIsAdmin = $player->isAdmin();

        // Assert
        $this->assertTrue($adminIsAdmin);
        $this->assertFalse($playerIsAdmin);
        $this->assertSame(UserRole::Admin, $admin->role);
    }
}
