<?php

declare(strict_types=1);

namespace Tests\Unit\Core;

use App\Core\Csrf;
use App\Core\Session;
use App\Exceptions\CsrfTokenException;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

final class CsrfTest extends TestCase
{
    private Session $session;
    private Csrf $csrf;

    protected function setUp(): void
    {
        // Sesiune din memorie, nepornită.
        $this->session = new Session();
        $this->csrf = new Csrf($this->session);
    }

    #[TestDox('Generează un token de 64 de caractere hexazecimale și îl păstrează în sesiune')]
    public function testGeneratesHexTokenAndKeepsItInSession(): void
    {
        // Act
        $token = $this->csrf->token();

        // Assert
        $this->assertMatchesRegularExpression('/^[0-9a-f]{64}$/', $token);
        $this->assertSame($token, $this->session->get('_csrf_token'));
        $this->assertSame($token, $this->csrf->token());
    }

    #[TestDox('Acceptă tokenul corect')]
    public function testAcceptsCorrectToken(): void
    {
        // Arrange
        $token = $this->csrf->token();

        // Act
        $isValid = $this->csrf->isValid($token);

        // Assert
        $this->assertTrue($isValid);
    }

    #[TestDox('Respinge un token greșit sau gol cu CsrfTokenException')]
    public function testRejectsWrongOrEmptyToken(): void
    {
        // Arrange
        $this->csrf->token();

        // Assert
        $this->assertFalse($this->csrf->isValid(''));
        $this->assertFalse($this->csrf->isValid(str_repeat('0', 64)));
        $this->expectException(CsrfTokenException::class);

        // Act
        $this->csrf->validate('token-gresit');
    }

    #[TestDox('Regenerarea invalidează tokenul vechi')]
    public function testRegenerationInvalidatesOldToken(): void
    {
        // Arrange
        $oldToken = $this->csrf->token();

        // Act
        $this->csrf->regenerate();

        // Assert
        $this->assertFalse($this->csrf->isValid($oldToken));
        $this->assertNotSame($oldToken, $this->csrf->token());
    }
}
