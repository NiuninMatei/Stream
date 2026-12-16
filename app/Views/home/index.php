<?php
/**
 * Pagina principală: caruselul cu jocurile recomandate, ofertele, noutățile și genurile.
 * Secțiunile fără jocuri se omit.
 *
 * @var App\Core\View $this
 * @var string $title
 * @var list<App\Models\Game> $featured
 * @var list<App\Models\Game> $onSale
 * @var list<App\Models\Game> $newest
 * @var list<App\Models\Genre> $genres
 */
?>
<div class="container">
  <h1 class="visually-hidden">Stream — magazinul tău de jocuri</h1>

  <?php if ($featured !== []): ?>
    <section class="carousel carousel--hero" data-carousel data-carousel-autoplay="6000"
             aria-roledescription="carusel" aria-label="Jocuri recomandate">
      <div class="carousel__viewport">
        <ul class="carousel__track" data-carousel-track tabindex="0">
          <?php foreach ($featured as $index => $game): ?>
            <li class="carousel__slide" data-carousel-slide role="group" aria-roledescription="diapozitiv"
                aria-label="<?= e(($index + 1) . ' din ' . count($featured)) ?>">
              <img class="carousel__image" src="<?= e(asset($game->bannerImage ?? $game->coverImage)) ?>"
                   alt="Imagine din jocul <?= e($game->title) ?>" width="1280" height="720">
              <div class="carousel__caption">
                <h2 class="carousel__caption-title"><?= e($game->title) ?></h2>
                <p class="carousel__caption-text"><?= e($game->shortDescription) ?></p>
                <?= $this->partial('partials/price', ['game' => $game]) ?>
                <a class="btn btn--primary" href="<?= e(url('/games/' . $game->slug)) ?>">Vezi jocul</a>
              </div>
            </li>
          <?php endforeach; ?>
        </ul>
      </div>
      <div class="carousel__controls" data-carousel-controls hidden>
        <button type="button" class="carousel__button carousel__button--prev" data-carousel-prev aria-label="Diapozitivul anterior">‹</button>
        <div class="carousel__dots" data-carousel-dots></div>
        <button type="button" class="carousel__button carousel__button--next" data-carousel-next aria-label="Diapozitivul următor">›</button>
        <button type="button" class="carousel__toggle" data-carousel-toggle aria-label="Oprește derularea automată">❚❚</button>
      </div>
    </section>
  <?php endif; ?>

  <?php if ($onSale !== []): ?>
    <section class="section" aria-labelledby="on-sale-title">
      <div class="section__header">
        <h2 class="section__title" id="on-sale-title">Oferte</h2>
        <a class="section__link" href="<?= e(url('/store', ['sale' => '1'])) ?>">Toate ofertele</a>
      </div>
      <div class="grid grid--games">
        <?php foreach ($onSale as $game): ?>
          <?= $this->partial('partials/game-card', ['game' => $game]) ?>
        <?php endforeach; ?>
      </div>
    </section>
  <?php endif; ?>

  <?php if ($newest !== []): ?>
    <section class="section" aria-labelledby="newest-title">
      <div class="section__header">
        <h2 class="section__title" id="newest-title">Noutăți</h2>
        <a class="section__link" href="<?= e(url('/store', ['sort' => 'newest'])) ?>">Toate noutățile</a>
      </div>
      <div class="grid grid--games">
        <?php foreach ($newest as $game): ?>
          <?= $this->partial('partials/game-card', ['game' => $game]) ?>
        <?php endforeach; ?>
      </div>
    </section>
  <?php endif; ?>

  <?php if ($genres !== []): ?>
    <section class="section" aria-labelledby="genres-title">
      <div class="section__header">
        <h2 class="section__title" id="genres-title">Genuri</h2>
      </div>
      <ul class="tag-list">
        <?php foreach ($genres as $genre): ?>
          <li><a class="tag" href="<?= e(url('/store', ['genre' => $genre->slug])) ?>"><?= e($genre->name) ?></a></li>
        <?php endforeach; ?>
      </ul>
    </section>
  <?php endif; ?>
</div>
