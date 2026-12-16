<?php

declare(strict_types=1);

namespace Tests\Unit\Validation;

use App\Exceptions\ValidationException;
use App\Validation\Rules\Email;
use App\Validation\Rules\MinLength;
use App\Validation\Rules\Required;
use App\Validation\Validator;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

final class ValidatorTest extends TestCase
{
    #[TestDox('Întoarce valorile validate, fără spațiile de la capete')]
    public function testReturnsTrimmedValidatedValues(): void
    {
        // Arrange
        $validator = new Validator();
        $data = ['username' => '  ana  ', 'email' => ' ana@stream.test ', 'role' => 'admin'];

        // Act
        $values = $validator->validate($data, [
            'username' => [new Required()],
            'email' => [new Required(), new Email()],
        ]);

        // Assert: câmpurile fără reguli (role) nu sunt întoarse
        $this->assertSame(['username' => 'ana', 'email' => 'ana@stream.test'], $values);
    }

    #[TestDox('Aruncă ValidationException cu prima eroare a fiecărui câmp')]
    public function testThrowsWithFirstErrorOfEachField(): void
    {
        // Arrange
        $validator = new Validator();
        $data = ['username' => 'ab', 'email' => '', 'body' => ['x']];
        $rules = [
            'username' => [new Required(), new MinLength(3)],
            'email' => [new Required(), new Email()],
            'body' => [new Required(), new MinLength(10)],
        ];
        $labels = ['username' => 'Nume de utilizator', 'email' => 'E-mail', 'body' => 'Recenzia'];

        // Act
        try {
            $validator->validate($data, $rules, $labels);
            $this->fail('Era așteptată o ValidationException.');
        } catch (ValidationException $exception) {
            $errors = $exception->errors();
        }

        // Assert: un tablou trimis în locul textului primește eroarea „obligatoriu”
        $this->assertSame([
            'username' => '„Nume de utilizator” trebuie să aibă cel puțin 3 caractere.',
            'email' => 'Câmpul „E-mail” este obligatoriu.',
            'body' => 'Câmpul „Recenzia” este obligatoriu.',
        ], $errors);
    }

    #[TestDox('Sare peste regulile unui câmp opțional gol')]
    public function testSkipsRulesOfEmptyOptionalField(): void
    {
        // Arrange
        $validator = new Validator();

        // Act
        $values = $validator->validate(['website' => '   '], ['website' => [new MinLength(5)]]);

        // Assert
        $this->assertSame(['website' => ''], $values);
    }

    #[TestDox('Nu modifică valorile câmpurilor de parolă')]
    public function testKeepsPasswordValuesUntouched(): void
    {
        // Arrange
        $validator = new Validator();

        // Act
        $values = $validator->validate(
            ['password' => ' parola12 ', 'new_password' => 'parola34  '],
            ['password' => [new Required()], 'new_password' => [new Required()]],
        );

        // Assert
        $this->assertSame(['password' => ' parola12 ', 'new_password' => 'parola34  '], $values);
    }
}
