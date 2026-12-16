<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Contracts\TransactionManagerInterface;
use App\Core\Database;
use Throwable;

/**
 * Rulează un grup de operații într-o tranzacție MySQL: totul sau nimic.
 */
final class PdoTransactionManager implements TransactionManagerInterface
{
    public function __construct(private readonly Database $database)
    {
    }

    public function run(callable $callback): mixed
    {
        $pdo = $this->database->pdo();
        $pdo->beginTransaction();

        try {
            $result = $callback();
            $pdo->commit();

            return $result;
        } catch (Throwable $exception) {
            // Orice eșec anulează toate modificările făcute în callback.
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            throw $exception;
        }
    }
}
