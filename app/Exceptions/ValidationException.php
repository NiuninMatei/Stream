<?php

declare(strict_types=1);

namespace App\Exceptions;

/**
 * Datele trimise nu respectă regulile; poartă erorile pe câmpuri, ca formularul
 * să fie afișat din nou cu mesajul sub fiecare câmp.
 */
final class ValidationException extends AppException
{
    /** @param array<string, string> $errors câmp → mesaj */
    public function __construct(private readonly array $errors)
    {
        parent::__construct();
    }

    /** @return array<string, string> */
    public function errors(): array
    {
        return $this->errors;
    }

    public function statusCode(): int
    {
        return 422;
    }

    protected function defaultMessage(): string
    {
        return 'Datele trimise nu sunt valide.';
    }
}
