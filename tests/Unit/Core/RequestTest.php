<?php

declare(strict_types=1);

namespace Tests\Unit\Core;

use App\Core\Request;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

final class RequestTest extends TestCase
{
    #[TestDox('Detectează calea de bază sub joncțiunea /stream')]
    public function testDetectsBasePathUnderJunction(): void
    {
        // Act
        $basePath = Request::detectBasePath('/stream/index.php', '/stream/store?q=a');

        // Assert
        $this->assertSame('/stream', $basePath);
    }

    #[TestDox('Detectează calea de bază fără diferență de majuscule')]
    public function testDetectsBasePathCaseInsensitively(): void
    {
        // Act
        $basePath = Request::detectBasePath('/stream/index.php', '/Stream/');

        // Assert: se păstrează scrierea din adresa tastată
        $this->assertSame('/Stream', $basePath);
    }

    #[TestDox('Detectează calea de bază când proiectul este copiat întreg în htdocs')]
    public function testDetectsBasePathForProjectCopiedIntoHtdocs(): void
    {
        // Act
        $basePath = Request::detectBasePath('/stream/public/index.php', '/stream/games/x');

        // Assert
        $this->assertSame('/stream', $basePath);
    }

    #[TestDox('Calea de bază este goală pentru serverul încorporat PHP')]
    public function testBasePathIsEmptyForBuiltInServer(): void
    {
        // Act
        $basePath = Request::detectBasePath('/index.php', '/store');

        // Assert
        $this->assertSame('', $basePath);
    }

    #[TestDox('Nu confundă /streamer cu calea de bază /stream')]
    public function testDoesNotConfuseStreamerWithStream(): void
    {
        // Act
        $basePath = Request::detectBasePath('/stream/index.php', '/streamer/x');

        // Assert
        $this->assertSame('', $basePath);
    }

    #[TestDox('Elimină calea de bază și bara finală din cale')]
    public function testStripsBasePathAndTrailingSlash(): void
    {
        // Act
        $path = Request::stripBasePath('/stream/store/?page=2', '/stream');
        $root = Request::stripBasePath('/stream/', '/stream');

        // Assert
        $this->assertSame('/store', $path);
        $this->assertSame('/', $root);
    }

    #[TestDox('input() curăță spațiile de la capete, iar rawInput() păstrează valoarea exactă')]
    public function testInputTrimsAndRawInputKeepsExactValue(): void
    {
        // Arrange
        $post = ['email' => '  ana@stream.test ', 'password' => ' parola 1 '];
        $request = new Request('POST', '/login', '', [], $post, [], []);

        // Act
        $email = $request->input('email');
        $password = $request->rawInput('password');

        // Assert
        $this->assertSame('ana@stream.test', $email);
        $this->assertSame(' parola 1 ', $password);
    }
}
