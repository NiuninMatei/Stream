<?php

declare(strict_types=1);

namespace App\Exceptions;

/**
 * Un fișier încărcat nu este acceptat; reține câmpul din formular,
 * ca eroarea să apară sub câmpul potrivit.
 */
final class InvalidUploadException extends AppException
{
    public function __construct(private readonly string $field, string $message = '')
    {
        parent::__construct($message);
    }

    /** Numele câmpului din formular: cover, banner, soundtrack sau screenshots. */
    public function field(): string
    {
        return $this->field;
    }

    public function statusCode(): int
    {
        return 422;
    }

    protected function defaultMessage(): string
    {
        return 'Fișierul încărcat nu este valid.';
    }
}
