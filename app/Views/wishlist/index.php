<?php
/**
 * Lista de dorințe: jocurile urmărite, cu mutarea în coș și eliminarea din listă.
 *
 * @var App\Core\View $this
 * @var string $title
 * @var list<App\Models\Game> $games
 * @var list<int> $cartGameIds
 */
?>
<div class="container">
  <header class="page-header">
    <h1 class="page-header__title"><?= e($title) ?></h1>
  </header>

  <?php if ($games === []): ?>
    <?= $this->partial('partials/empty-state', [
        'heading' => 'Lista ta de dorințe este goală',
        'text' => 'Adaugă jocuri din pagina lor și le găsești aici când vrei să le cumperi.',
        'actionPath' => '/store',
        'actionLabel' => 'Mergi la magazin',
    ]) ?>
  <?php else: ?>
    <ul class="wishlist-list">
      <?php foreach ($games as $game): ?>
        <li class="wishlist-item">
          <img class="wishlist-item__image" src="<?= e(asset($game->coverImage)) ?>"
               alt="Coperta jocului <?= e($game->title) ?>" width="120" height="160" loading="lazy">
          <div class="wishlist-item__info">
            <a class="wishlist-item__title" href="<?= e(url('/games/' . $game->slug)) ?>"><?= e($game->title) ?></a>
            <?= $this->partial('partials/price', ['game' => $game]) ?>
          </div>
          <div class="wishlist-item__actions">
            <?php if (in_array($game->id, $cartGameIds, true)): ?>
              <a class="btn btn--secondary btn--small" href="<?= e(url('/cart')) ?>">În coș</a>
            <?php else: ?>
              <form class="form--inline" method="post" action="<?= e(url('/cart/add')) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="game_id" value="<?= e($game->id) ?>">
                <button type="submit" class="btn btn--primary btn--small">Adaugă în coș</button>
              </form>
            <?php endif; ?>
            <form class="form--inline" method="post" action="<?= e(url('/wishlist/remove')) ?>">
              <?= csrf_field() ?>
              <input type="hidden" name="game_id" value="<?= e($game->id) ?>">
              <button type="submit" class="btn btn--ghost btn--small">Elimină</button>
            </form>
          </div>
        </li>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>
</div>
