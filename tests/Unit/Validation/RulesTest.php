<?php

declare(strict_types=1);

namespace Tests\Unit\Validation;

use App\Validation\Rules\DateFormat;
use App\Validation\Rules\Email;
use App\Validation\Rules\InList;
use App\Validation\Rules\IntegerRange;
use App\Validation\Rules\MaxLength;
use App\Validation\Rules\MinLength;
use App\Validation\Rules\PriceFormat;
use App\Validation\Rules\SameAs;
use App\Validation\Rules\StrongPassword;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

final class RulesTest extends TestCase
{
    #[TestDox('StrongPassword cere între 8 caractere și 72 de octeți, o literă și o cifră')]
    public function testStrongPassword(): void
    {
        // Arrange
        $rule = new StrongPassword();
        // 40 de „ș” (câte 2 octeți) + „1”: 41 de caractere, dar 81 de octeți.
        $tooManyBytes = str_repeat('ș', 40) . '1';

        // Act & Assert
        $this->assertTrue($rule->passes('parola12'));
        $this->assertTrue($rule->passes(str_repeat('a', 71) . '1'));
        $this->assertFalse($rule->passes('parol12'));
        $this->assertFalse($rule->passes('doarlitere'));
        $this->assertFalse($rule->passes('12345678'));
        $this->assertFalse($rule->passes(str_repeat('a', 72) . '1'));
        $this->assertFalse($rule->passes($tooManyBytes));
    }

    #[TestDox('Email acceptă doar adrese valide')]
    public function testEmail(): void
    {
        // Arrange
        $rule = new Email();

        // Act & Assert
        $this->assertTrue($rule->passes('jucator@stream.test'));
        $this->assertFalse($rule->passes('jucator@'));
        $this->assertFalse($rule->passes('fara-arond.ro'));
        $this->assertSame('„E-mail” trebuie să fie o adresă de e-mail validă.', $rule->message('E-mail'));
    }

    #[TestDox('MinLength și MaxLength numără o literă cu diacritic ca un singur caracter')]
    public function testLengthRulesCountCharacters(): void
    {
        // Arrange: 5 caractere, 10 octeți
        $word = 'ăîșțâ';

        // Act & Assert
        $this->assertTrue((new MinLength(5))->passes($word));
        $this->assertTrue((new MaxLength(5))->passes($word));
        $this->assertFalse((new MaxLength(4))->passes($word));
        $this->assertFalse((new MinLength(6))->passes($word));
    }

    #[TestDox('IntegerRange respinge textul și valorile din afara intervalului')]
    public function testIntegerRange(): void
    {
        // Arrange
        $rule = new IntegerRange(1, 10);

        // Act & Assert
        $this->assertTrue($rule->passes('5'));
        $this->assertTrue($rule->passes('10'));
        $this->assertFalse($rule->passes('abc'));
        $this->assertFalse($rule->passes('5.5'));
        $this->assertFalse($rule->passes('0'));
        $this->assertFalse($rule->passes('11'));
        $this->assertSame('„Cantitatea” trebuie să fie un număr întreg între 1 și 10.', $rule->message('Cantitatea'));
        $this->assertSame('„Jocul” nu este valid.', (new IntegerRange(1, PHP_INT_MAX))->message('Jocul'));
    }

    #[TestDox('PriceFormat acceptă 129,99 și 129.99 și respinge 1000 și 12,345')]
    public function testPriceFormat(): void
    {
        // Arrange
        $rule = new PriceFormat();

        // Act & Assert
        $this->assertTrue($rule->passes('129,99'));
        $this->assertTrue($rule->passes('129.99'));
        $this->assertTrue($rule->passes('0'));
        $this->assertFalse($rule->passes('1000'));
        $this->assertFalse($rule->passes('12,345'));
    }

    #[TestDox('DateFormat respinge 2026-02-30')]
    public function testDateFormat(): void
    {
        // Arrange
        $rule = new DateFormat();

        // Act & Assert
        $this->assertTrue($rule->passes('2026-02-28'));
        $this->assertFalse($rule->passes('2026-02-30'));
        $this->assertFalse($rule->passes('16.12.2026'));
    }

    #[TestDox('SameAs compară cu valoarea așteptată')]
    public function testSameAs(): void
    {
        // Arrange
        $rule = new SameAs('parola12', 'Parola');

        // Act & Assert
        $this->assertTrue($rule->passes('parola12'));
        $this->assertFalse($rule->passes('parola13'));
        $this->assertSame('„Confirmarea parolei” nu coincide cu „Parola”.', $rule->message('Confirmarea parolei'));
    }

    #[TestDox('InList acceptă doar valorile din listă')]
    public function testInList(): void
    {
        // Arrange
        $rule = new InList(['user', 'admin']);

        // Act & Assert
        $this->assertTrue($rule->passes('admin'));
        $this->assertFalse($rule->passes('root'));
        $this->assertFalse($rule->passes(''));
    }
}
