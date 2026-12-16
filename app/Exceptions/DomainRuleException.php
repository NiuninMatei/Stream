<?php

declare(strict_types=1);

namespace App\Exceptions;

/**
 * O regulă de afaceri fără excepție dedicată a fost încălcată;
 * mesajul explicit este obligatoriu, pentru că el spune ce regulă.
 */
final class DomainRuleException extends AppException
{
    public function __construct(string $message)
    {
        parent::__construct($message);
    }

    public function statusCode(): int
    {
        return 409;
    }

    protected function defaultMessage(): string
    {
        return 'Operația nu este permisă.';
    }
}
