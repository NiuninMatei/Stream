<?php

declare(strict_types=1);

namespace App\Contracts;

/**
 * Rularea mai multor operații pe bază ca un tot: ori reușesc toate, ori niciuna.
 */
interface TransactionManagerInterface
{
    /**
     * Rulează $callback într-o tranzacție: commit dacă se termină normal,
     * rollback și aruncarea mai departe a excepției dacă nu.
     *
     * @template T
     * @param callable(): T $callback
     * @return T
     */
    public function run(callable $callback): mixed;
}
