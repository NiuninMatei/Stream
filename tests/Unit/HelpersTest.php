<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Core\Csrf;
use App\Core\Session;
use App\Core\ViewState;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

final class HelpersTest extends TestCase
{
    protected function setUp(): void
    {
        // Sesiune din memorie, nepornită; aplicația ar rula sub /stream, pe pagina /store/x.
        $session = new Session();
        ViewState::init('/stream', '/store/x', $session, new Csrf($session));
    }

    #[TestDox('e() neutralizează caracterele HTML')]
    public function testEscapesHtml(): void
    {
        // Act
        $escaped = e('<script>alert("x")</script> & \'');

        // Assert
        $this->assertSame('&lt;script&gt;alert(&quot;x&quot;)&lt;/script&gt; &amp; &#039;', $escaped);
        $this->assertSame('', e(null));
    }

    #[TestDox('url() adaugă calea de bază și parametrii')]
    public function testUrlAddsBasePathAndQuery(): void
    {
        // Act
        $url = url('/store', ['q' => 'joc nou', 'page' => 2]);

        // Assert
        $this->assertSame('/stream/store?q=joc%20nou&page=2', $url);
        $this->assertSame('/stream/', url());
    }

    #[TestDox('asset() construiește calea fișierelor statice')]
    public function testAssetBuildsStaticPath(): void
    {
        // Act
        $path = asset('assets/css/base.css');

        // Assert
        $this->assertSame('/stream/assets/css/base.css', $path);
        $this->assertSame('/stream/assets/img/favicon.svg', asset('/assets/img/favicon.svg'));
    }

    #[TestDox('csrf_field() conține tokenul sesiunii')]
    public function testCsrfFieldContainsToken(): void
    {
        // Act
        $html = csrf_field();

        // Assert
        $token = ViewState::csrf()->token();
        $this->assertSame('<input type="hidden" name="_token" value="' . $token . '">', $html);
    }

    #[TestDox('is_current() recunoaște secțiunea curentă')]
    public function testIsCurrentRecognisesSection(): void
    {
        // Act & Assert: calea curentă este /store/x
        $this->assertTrue(is_current('/store'));
        $this->assertTrue(is_current('/store/x'));
        $this->assertFalse(is_current('/stor'));
        $this->assertFalse(is_current('/'));
        $this->assertFalse(is_current('/cart'));
    }
}
