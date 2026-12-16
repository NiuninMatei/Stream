<?php
/**
 * Pagina unui joc: prezentarea, galeria de capturi, descrierea, cerințele de sistem,
 * coloana sonoră, caseta de cumpărare și recenziile.
 *
 * @var App\Core\View $this
 * @var string $title
 * @var ?App\Models\User $currentUser
 * @var App\Models\Game $game
 * @var list<App\Models\Genre> $genres
 * @var list<App\Models\Screenshot> $screenshots
 * @var list<App\Models\Review> $reviews
 * @var App\Support\ReviewSummary $summary
 * @var string $purchaseState 'guest' | 'owned' | 'in_cart' | 'available'
 * @var bool $inWishlist
 * @var ?App\Models\Review $userReview
 * @var bool $canReview
 */
$gamePath = '/games/' . $game->slug;
$screenshotCount = count($screenshots);
// Radio-ul bifat: valoarea retrimisă după o eroare de validare, altfel recenzia existentă.
$recommendation = old('is_recommended', $userReview === null ? '' : ($userReview->isRecommended ? '1' : '0'));
?>
<div class="container">
  <?php if (!$game->isPublished): ?>
    <p class="alert alert--warning">Acest joc a fost retras din magazin. Îl vezi pentru că îl deții sau ești administrator.</p>
  <?php endif; ?>

  <header class="game-hero">
    <img class="game-hero__image" src="<?= e(asset($game->bannerImage ?? $game->coverImage)) ?>"
         alt="Imagine din jocul <?= e($game->title) ?>" width="1280" height="720">
    <div class="game-hero__content">
      <h1 class="game-hero__title"><?= e($game->title) ?></h1>
      <p class="game-hero__developer"><?= e($game->developer === $game->publisher ? $game->developer : $game->developer . ' · ' . $game->publisher) ?></p>
      <?php if ($genres !== []): ?>
        <ul class="tag-list" aria-label="Genuri">
          <?php foreach ($genres as $genre): ?>
            <li><a class="tag" href="<?= e(url('/store', ['genre' => $genre->slug])) ?>"><?= e($genre->name) ?></a></li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
    </div>
  </header>

  <div class="game-layout">
    <div class="game-main">
      <?php if ($screenshotCount > 0): ?>
        <section class="carousel carousel--gallery" data-carousel
                 aria-roledescription="carusel" aria-label="Capturi din <?= e($game->title) ?>">
          <div class="carousel__viewport">
            <ul class="carousel__track" data-carousel-track tabindex="0">
              <?php foreach ($screenshots as $index => $screenshot): ?>
                <li class="carousel__slide" data-carousel-slide role="group" aria-roledescription="diapozitiv"
                    aria-label="<?= e(($index + 1) . ' din ' . $screenshotCount) ?>">
                  <img class="carousel__image" src="<?= e(asset($screenshot->imagePath)) ?>"
                       alt="Captură din <?= e($game->title . ' (' . ($index + 1) . ' din ' . $screenshotCount . ')') ?>"
                       width="1280" height="720">
                </li>
              <?php endforeach; ?>
            </ul>
          </div>
          <div class="carousel__controls" data-carousel-controls hidden>
            <button type="button" class="carousel__button carousel__button--prev" data-carousel-prev aria-label="Diapozitivul anterior">‹</button>
            <div class="carousel__dots" data-carousel-dots></div>
            <button type="button" class="carousel__button carousel__button--next" data-carousel-next aria-label="Diapozitivul următor">›</button>
          </div>
        </section>
      <?php endif; ?>

      <section class="game-description">
        <h2>Despre joc</h2>
        <?php foreach ($game->descriptionParagraphs() as $paragraph): ?>
          <p><?= e($paragraph) ?></p>
        <?php endforeach; ?>
      </section>

      <dl class="game-details">
        <dt class="game-details__term">Dezvoltator</dt>
        <dd class="game-details__value"><?= e($game->developer) ?></dd>
        <dt class="game-details__term">Editor</dt>
        <dd class="game-details__value"><?= e($game->publisher) ?></dd>
        <dt class="game-details__term">Data lansării</dt>
        <dd class="game-details__value">
          <time datetime="<?= e($game->releaseDate->format('Y-m-d')) ?>"><?= e(format_date($game->releaseDate)) ?></time>
        </dd>
      </dl>

      <div class="table-wrapper">
        <table class="table">
          <caption>Cerințe minime de sistem</caption>
          <thead>
            <tr>
              <th scope="col">Componentă</th>
              <th scope="col">Cerință</th>
            </tr>
          </thead>
          <tbody>
            <tr>
              <th scope="row">Sistem de operare</th>
              <td><?= e($game->minOs) ?></td>
            </tr>
            <tr>
              <th scope="row">Procesor</th>
              <td><?= e($game->minProcessor) ?></td>
            </tr>
            <tr>
              <th scope="row">Memorie</th>
              <td><?= e($game->minMemory) ?></td>
            </tr>
            <tr>
              <th scope="row">Placă video</th>
              <td><?= e($game->minGraphics) ?></td>
            </tr>
            <tr>
              <th scope="row">Spațiu de stocare</th>
              <td><?= e($game->minStorage) ?></td>
            </tr>
          </tbody>
        </table>
      </div>

      <?php if ($game->soundtrackFile !== null): ?>
        <section class="soundtrack">
          <h2>Coloana sonoră</h2>
          <audio class="soundtrack__player" controls preload="none" src="<?= e(asset($game->soundtrackFile)) ?>">Browserul tău nu poate reda fișiere audio.</audio>
        </section>
      <?php endif; ?>
    </div>

    <aside class="game-aside">
      <section class="purchase-box" aria-label="Cumpărare">
        <?= $this->partial('partials/price', ['game' => $game, 'large' => true]) ?>

        <?php if ($purchaseState === 'guest'): ?>
          <a class="btn btn--primary btn--block" href="<?= e(url('/login', ['next' => $gamePath])) ?>">Autentifică-te pentru a cumpăra</a>
        <?php elseif ($purchaseState === 'owned'): ?>
          <p class="purchase-box__state badge badge--success">În bibliotecă</p>
          <a class="btn btn--primary btn--block" href="<?= e(url('/library')) ?>">Mergi la bibliotecă</a>
        <?php elseif ($purchaseState === 'in_cart'): ?>
          <p class="purchase-box__state badge badge--accent">În coș</p>
          <a class="btn btn--primary btn--block" href="<?= e(url('/cart')) ?>">Vezi coșul</a>
        <?php elseif ($purchaseState === 'unavailable'): ?>
          <p class="purchase-box__state badge badge--muted">Retras din magazin</p>
        <?php else: ?>
          <form method="post" action="<?= e(url('/cart/add')) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="game_id" value="<?= e($game->id) ?>">
            <button type="submit" class="btn btn--primary btn--block">Adaugă în coș</button>
          </form>
        <?php endif; ?>

        <?php if ($purchaseState === 'available' || $purchaseState === 'in_cart'): ?>
          <form method="post" action="<?= e(url($inWishlist ? '/wishlist/remove' : '/wishlist/add')) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="game_id" value="<?= e($game->id) ?>">
            <button type="submit" class="btn btn--secondary btn--block">
              <?= e($inWishlist ? 'Scoate din lista de dorințe' : 'Adaugă în lista de dorințe') ?>
            </button>
          </form>
        <?php endif; ?>
      </section>
    </aside>
  </div>

  <section class="reviews" id="reviews">
    <h2>Recenzii</h2>

    <?php if ($summary->hasReviews()): ?>
      <p class="review-summary">
        <span class="review-summary__label"><?= e($summary->label()) ?></span>
        <span class="review-summary__percent"><?= e($summary->percentPositive() . '% dintre jucători au apreciat jocul (' . $summary->total . ($summary->total === 1 ? ' recenzie)' : ' recenzii)')) ?></span>
      </p>
    <?php endif; ?>

    <?php if ($canReview): ?>
      <form class="form review-form" method="post" action="<?= e(url($gamePath . '/reviews')) ?>">
        <?= csrf_field() ?>
        <fieldset class="form__fieldset"<?php if (field_error('is_recommended') !== null): ?> aria-describedby="is_recommended-error"<?php endif; ?>>
          <legend class="form__legend">Ți-a plăcut jocul?</legend>
          <div class="form__checks">
            <label class="form__check" for="is-recommended-yes">
              <input id="is-recommended-yes" name="is_recommended" type="radio" value="1" required<?php if ($recommendation === '1'): ?> checked<?php endif; ?>>
              Da, mi-a plăcut
            </label>
            <label class="form__check" for="is-recommended-no">
              <input id="is-recommended-no" name="is_recommended" type="radio" value="0" required<?php if ($recommendation === '0'): ?> checked<?php endif; ?>>
              Nu mi-a plăcut
            </label>
          </div>
          <?php if (field_error('is_recommended') !== null): ?>
            <p class="form__error" id="is_recommended-error"><?= e(field_error('is_recommended')) ?></p>
          <?php endif; ?>
        </fieldset>

        <div class="form__group">
          <label class="form__label" for="body">Recenzia ta</label>
          <textarea class="form__input form__textarea" id="body" name="body" rows="5" required minlength="10" maxlength="2000"
                    <?php if (field_error('body') !== null): ?>aria-invalid="true" aria-describedby="body-error"<?php endif; ?>><?= e(old('body', $userReview?->body ?? '')) ?></textarea>
          <?php if (field_error('body') !== null): ?>
            <p class="form__error" id="body-error"><?= e(field_error('body')) ?></p>
          <?php endif; ?>
        </div>

        <div class="form__actions">
          <button type="submit" class="btn btn--primary"><?= e($userReview === null ? 'Publică recenzia' : 'Actualizează recenzia') ?></button>
        </div>
      </form>
    <?php elseif ($currentUser !== null): ?>
      <p class="text-muted">Poți scrie o recenzie după ce cumperi jocul.</p>
    <?php endif; ?>

    <?php if ($reviews === []): ?>
      <p class="text-muted">Nicio recenzie încă.</p>
    <?php else: ?>
      <ul class="review-list">
        <?php foreach ($reviews as $review): ?>
          <li>
            <article class="review">
              <header class="review__header">
                <span class="review__author"><?= e($review->username) ?></span>
                <span class="<?= e($review->isRecommended ? 'review__verdict review__verdict--positive' : 'review__verdict review__verdict--negative') ?>"><?= e($review->isRecommended ? 'I-a plăcut' : 'Nu i-a plăcut') ?></span>
                <time class="review__date" datetime="<?= e($review->createdAt->format('Y-m-d')) ?>"><?= e(format_date($review->createdAt) . ($review->isEdited() ? ' (editată)' : '')) ?></time>
              </header>
              <p class="review__body"><?= nl2br(e($review->body)) ?></p>
              <?php if ($currentUser !== null && $review->canBeDeletedBy($currentUser)): ?>
                <div class="review__actions">
                  <form class="form--inline" method="post" action="<?= e(url('/reviews/' . $review->id . '/delete')) ?>"
                        data-confirm="Ștergi această recenzie?">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn--ghost btn--small">Șterge</button>
                  </form>
                </div>
              <?php endif; ?>
            </article>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </section>
</div>
