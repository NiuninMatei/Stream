<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Database;
use App\Core\HttpContext;
use App\Core\Response;
use App\Support\RefundPolicy;
use App\Support\WalletPolicy;
use DateTimeImmutable;

/**
 * Paginile fixe: „Despre Stream” și punctul de verificare a stării aplicației (/health).
 */
final class PageController extends Controller
{
    private const HTTP_OK = 200;
    private const HTTP_SERVICE_UNAVAILABLE = 503;

    public function __construct(
        HttpContext $http,
        private readonly Database $database,
    ) {
        parent::__construct($http);
    }

    public function about(): Response
    {
        // Regulile vin din aceleași constante pe care le aplică serviciile, deci pagina nu poate rămâne în urmă.
        return $this->view('pages/about', [
            'title' => 'Despre Stream',
            'allowedDepositsCents' => WalletPolicy::ALLOWED_DEPOSITS_CENTS,
            'maxBalanceCents' => WalletPolicy::MAX_BALANCE_CENTS,
            'refundDays' => RefundPolicy::REFUND_WINDOW_DAYS,
        ]);
    }

    public function health(): Response
    {
        // Răspunsul nu conține versiuni, căi sau configurare (12, regula 39).
        $isDatabaseAvailable = $this->database->isAvailable();

        return Response::json(
            [
                'status' => $isDatabaseAvailable ? 'ok' : 'degraded',
                'database' => $isDatabaseAvailable ? 'ok' : 'unavailable',
                'time' => (new DateTimeImmutable())->format(DATE_ATOM),
            ],
            $isDatabaseAvailable ? self::HTTP_OK : self::HTTP_SERVICE_UNAVAILABLE,
        );
    }
}
