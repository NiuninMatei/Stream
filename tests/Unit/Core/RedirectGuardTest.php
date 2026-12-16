<?php

declare(strict_types=1);

namespace Tests\Unit\Core;

use App\Core\RedirectGuard;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

final class RedirectGuardTest extends TestCase
{
    #[TestDox('Acceptă o cale internă cu parametri')]
    public function testAcceptsInternalPathWithQuery(): void
    {
        // Act
        $path = RedirectGuard::safePath('/store?q=noapte&page=2', '/');

        // Assert
        $this->assertSame('/store?q=noapte&page=2', $path);
    }

    #[TestDox('Respinge adresele absolute, căile care încep cu // și textul fără bară inițială')]
    public function testRejectsUnsafeCandidates(): void
    {
        // Arrange
        $candidates = ['https://site-rau.example', '//site-rau.example', '/\\site-rau.example', 'store', '', null];

        foreach ($candidates as $candidate) {
            // Act
            $path = RedirectGuard::safePath($candidate, '/cart');

            // Assert
            $this->assertSame('/cart', $path, 'Candidat acceptat greșit: ' . var_export($candidate, true));
        }
    }
}
