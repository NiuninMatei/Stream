<?php
/**
 * Portofelul: soldul, adăugarea de fonduri (simulare) și istoricul tranzacțiilor.
 *
 * @var App\Core\View $this
 * @var string $title
 * @var int $balanceCents
 * @var list<App\Models\WalletTransaction> $transactions
 * @var list<int> $allowedDepositsCents
 * @var int $maxBalanceCents
 */
?>
<div class="container">
  <header class="page-header">
    <h1 class="page-header__title"><?= e($title) ?></h1>
  </header>

  <div class="wallet-grid">
    <div class="stack">
      <section class="wallet-balance">
        <p class="wallet-balance__label">Sold disponibil</p>
        <p class="wallet-balance__amount"><?= e(format_money($balanceCents)) ?></p>
      </section>
      <p class="alert alert--info simulation-note">Plățile sunt simulate: nu se folosește niciun card și nu se transferă bani reali.</p>
    </div>

    <section class="account-card">
      <h2 class="account-card__title">Adaugă fonduri</h2>
      <form class="form" method="post" action="<?= e(url('/wallet/deposit')) ?>">
        <?= csrf_field() ?>
        <fieldset class="form__fieldset deposit-options"
                  <?php if (field_error('amount') !== null): ?>aria-describedby="amount-error"<?php endif; ?>>
          <legend class="form__legend">Alege suma</legend>
          <?php foreach ($allowedDepositsCents as $amountCents): ?>
            <label class="deposit-option">
              <input class="deposit-option__input" type="radio" name="amount"
                     value="<?= e(intdiv($amountCents, App\Support\Money::CENTS_PER_UNIT)) ?>" required>
              <span class="deposit-option__label"><?= e(format_money($amountCents)) ?></span>
            </label>
          <?php endforeach; ?>
        </fieldset>
        <?php if (field_error('amount') !== null): ?>
          <p class="form__error" id="amount-error"><?= e(field_error('amount')) ?></p>
        <?php endif; ?>
        <p class="form__hint">Soldul maxim este <?= e(format_money($maxBalanceCents)) ?>.</p>
        <div class="form__actions">
          <button type="submit" class="btn btn--primary">Adaugă fonduri</button>
        </div>
      </form>
    </section>
  </div>

  <?php if ($transactions === []): ?>
    <?= $this->partial('partials/empty-state', [
        'heading' => 'Nicio tranzacție încă',
        'text' => 'Depunerile, cumpărările și rambursările vor apărea aici.',
    ]) ?>
  <?php else: ?>
    <div class="table-wrapper">
      <table class="table wallet-history">
        <caption>Istoricul tranzacțiilor</caption>
        <thead>
          <tr>
            <th scope="col">Data</th>
            <th scope="col">Tip</th>
            <th scope="col">Descriere</th>
            <th scope="col" class="table__num">Sumă</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($transactions as $transaction): ?>
            <tr>
              <td><?= e(format_date($transaction->createdAt, true)) ?></td>
              <td><?= e($transaction->type->label()) ?></td>
              <td><?= e($transaction->description) ?></td>
              <?php if ($transaction->isCredit()): ?>
                <td class="table__num amount--positive">+<?= e(format_money($transaction->amountCents)) ?></td>
              <?php else: ?>
                <td class="table__num amount--negative"><?= e(format_money($transaction->amountCents)) ?></td>
              <?php endif; ?>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>
