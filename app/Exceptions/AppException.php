<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;
use Throwable;

/**
 * Baza tuturor excepțiilor aplicației: fiecare își definește codul HTTP
 * și mesajul implicit, afișat utilizatorului când nu primește altul.
 */
abstract class AppException extends RuntimeException
{
    public function __construct(string $message = '', ?Throwable $previous = null)
    {
        parent::__construct($message !== '' ? $message : $this->defaultMessage(), 0, $previous);
    }

    abstract public function statusCode(): int;

    abstract protected function defaultMessage(): string;
}
