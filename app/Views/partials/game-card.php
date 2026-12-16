<?php
/**
 * Cardul unui joc din grile (pagina principală, catalog): coperta, titlul, dezvoltatorul și prețul.
 *
 * @var App\Core\View $this
 * @var App\Models\Game $game
 */
?>
<article class="game-card">
  <a class="game-card__link" href="<?= e(url('/games/' . $game->slug)) ?>">
    <img class="game-card__image" src="<?= e(asset($game->coverImage)) ?>" alt="Coperta jocului <?= e($game->title) ?>"
         width="600" height="800" loading="lazy">
    <div class="game-card__body">
      <h3 class="game-card__title"><?= e($game->title) ?></h3>
      <p class="game-card__meta"><?= e($game->developer) ?></p>
    </div>
  </a>
  <div class="game-card__price"><?= $this->partial('partials/price', ['game' => $game]) ?></div>
</article>
