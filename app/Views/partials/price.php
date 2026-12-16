<?php
/**
 * Prețul unui joc: reducerea și prețul inițial (doar la ofertă), apoi prețul final.
 *
 * @var App\Models\Game $game
 * @var bool $large opțional, implicit false: varianta mare din caseta de cumpărare
 */
?>
<p class="<?= e(($large ?? false) ? 'price price--large' : 'price') ?>">
  <?php if ($game->isOnSale()): ?>
    <span class="price__discount badge badge--mint">-<?= e($game->discountPercent) ?>%</span>
    <del class="price__original"><span class="visually-hidden">Preț inițial: </span><?= e(format_money($game->priceCents)) ?></del>
  <?php endif; ?>
  <span class="<?= e($game->isFree() ? 'price__final price__final--free' : 'price__final') ?>"><?= e(format_price($game->finalPriceCents())) ?></span>
</p>
