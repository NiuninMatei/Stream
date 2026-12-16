<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\HttpContext;
use App\Core\Response;
use App\Exceptions\DomainRuleException;
use App\Exceptions\WalletLimitExceededException;
use App\Services\WalletService;
use App\Support\Money;
use App\Support\WalletPolicy;
use App\Validation\Rules\InList;
use App\Validation\Rules\Required;

/**
 * Portofelul: soldul, istoricul tranzacțiilor și adăugarea de fonduri (simulare).
 */
final class WalletController extends Controller
{
    public function __construct(
        HttpContext $http,
        private readonly WalletService $walletService,
    ) {
        parent::__construct($http);
    }

    public function index(): Response
    {
        $user = $this->requireUser();

        return $this->view('wallet/index', [
            'title' => 'Portofel',
            'balanceCents' => $user->walletBalanceCents,
            'transactions' => $this->walletService->history($user->id),
            'allowedDepositsCents' => WalletPolicy::ALLOWED_DEPOSITS_CENTS,
            'maxBalanceCents' => WalletPolicy::MAX_BALANCE_CENTS,
        ]);
    }

    public function deposit(): Response
    {
        $data = $this->validate(
            ['amount' => [new Required(), new InList($this->allowedAmounts())]],
            ['amount' => 'Suma'],
        );
        $cents = (int) $data['amount'] * Money::CENTS_PER_UNIT;

        try {
            $this->walletService->deposit($this->requireUser()->id, $cents);
            $this->flashSuccess(sprintf(
                'Ai adăugat %s în portofel (simulare, fără plată reală).',
                Money::format($cents),
            ));
        } catch (WalletLimitExceededException | DomainRuleException $exception) {
            $this->flashError($exception->getMessage());
        }

        return $this->redirect('/wallet');
    }

    /**
     * Sumele permise în lei, ca șiruri, exact cum vin din formular: '20', '50', '100', '250'.
     *
     * @return list<string>
     */
    private function allowedAmounts(): array
    {
        return array_map(
            static fn (int $cents): string => (string) intdiv($cents, Money::CENTS_PER_UNIT),
            WalletPolicy::ALLOWED_DEPOSITS_CENTS,
        );
    }
}
