<?php
/**
 * Coșul de cumpărături.
 *
 * @var App\Core\View $this
 * @var string $title
 * @var App\Support\Cart $cart
 * @var int $balanceCents
 * @var bool $canAfford
 */
$totalCents = $cart->totalCents();
$confirmMessage = $totalCents > 0
    ? sprintf('Confirmi plata de %s din portofel?', format_money($totalCents))
    : 'Confirmi comanda? Jocurile din coș sunt gratuite.';
?>
<div class="container">
  <header class="page-header">
    <h1 class="page-header__title"><?= e($title) ?></h1>
  </header>

  <?php if ($cart->isEmpty()): ?>
    <?= $this->partial('partials/empty-state', [
        'heading' => 'Coșul tău este gol',
        'text' => 'Descoperă jocuri noi în magazin.',
        'actionPath' => '/store',
        'actionLabel' => 'Mergi la magazin',
    ]) ?>
  <?php else: ?>
    <div class="cart-layout">
      <ul class="cart-list">
        <?php foreach ($cart->games() as $game): ?>
          <li class="cart-item">
            <img class="cart-item__image" src="<?= e(asset($game->coverImage)) ?>"
                 alt="Coperta jocului <?= e($game->title) ?>" width="120" height="160">
            <div class="cart-item__info">
              <a class="cart-item__title" href="<?= e(url('/games/' . $game->slug)) ?>"><?= e($game->title) ?></a>
              <?= $this->partial('partials/price', ['game' => $game]) ?>
            </div>
            <form class="cart-item__actions form--inline" method="post" action="<?= e(url('/cart/remove')) ?>">
              <?= csrf_field() ?>
              <input type="hidden" name="game_id" value="<?= e($game->id) ?>">
              <button type="submit" class="btn btn--ghost btn--small">Elimină</button>
            </form>
          </li>
        <?php endforeach; ?>
      </ul>
      <aside class="cart-summary" aria-labelledby="cart-summary-title">
        <h2 id="cart-summary-title">Sumar</h2>
        <p class="cart-summary__row">Jocuri: <strong><?= e($cart->count()) ?></strong></p>
        <p class="cart-summary__row">Sold disponibil: <strong><?= e(format_money($balanceCents)) ?></strong></p>
        <p class="cart-summary__total">Total: <strong><?= e(format_price($totalCents)) ?></strong></p>
        <?php if (!$canAfford): ?>
          <p class="alert alert--warning">Sold insuficient. <a href="<?= e(url('/wallet')) ?>">Adaugă fonduri</a>.</p>
        <?php endif; ?>
        <form method="post" action="<?= e(url('/cart/checkout')) ?>" data-confirm="<?= e($confirmMessage) ?>">
          <?= csrf_field() ?>
          <button type="submit" class="btn btn--primary btn--block">Finalizează comanda</button>
        </form>
      </aside>
    </div>
  <?php endif; ?>
</div>
