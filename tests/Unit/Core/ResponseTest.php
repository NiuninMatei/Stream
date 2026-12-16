<?php

declare(strict_types=1);

namespace Tests\Unit\Core;

use App\Core\Response;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

final class ResponseTest extends TestCase
{
    #[TestDox('Redirectul folosește codul 303 și antetul Location')]
    public function testRedirectUsesSeeOther(): void
    {
        // Act
        $response = Response::redirect('/stream/login');

        // Assert
        $this->assertSame(303, $response->status());
        $this->assertSame('/stream/login', $response->header('Location'));
    }

    #[TestDox('Răspunsul JSON are tipul corect și păstrează diacriticele')]
    public function testJsonKeepsDiacritics(): void
    {
        // Act
        $response = Response::json(['status' => 'ok', 'mesaj' => 'Diacritice: ăâîșț ĂÂÎȘȚ; cale: a/b']);

        // Assert
        $this->assertSame('application/json; charset=UTF-8', $response->header('Content-Type'));
        $this->assertSame('{"status":"ok","mesaj":"Diacritice: ăâîșț ĂÂÎȘȚ; cale: a/b"}', $response->body());
    }
}
