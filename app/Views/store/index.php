<?php
/**
 * Catalogul: formularul de filtre (GET), grila de jocuri găsite și paginarea.
 *
 * @var App\Core\View $this
 * @var string $title
 * @var list<App\Models\Game> $games
 * @var list<App\Models\Genre> $genres
 * @var App\Support\GameFilter $filter
 * @var App\Support\Paginator $paginator
 * @var list<App\Enums\GameSort> $sortOptions
 */
$total = $paginator->totalItems();
?>
<div class="container">
  <header class="page-header">
    <h1 class="page-header__title"><?= e($title) ?></h1>
    <p class="page-header__subtitle"><?= e($total === 1 ? '1 joc găsit' : $total . ' jocuri găsite') ?></p>
  </header>

  <div class="store-layout">
    <aside class="store-filters" aria-label="Filtre">
      <form class="form store-filters__form" method="get" action="<?= e(url('/store')) ?>">
        <div class="form__group">
          <label class="form__label" for="q">Caută după titlu</label>
          <input class="form__input" id="q" name="q" type="search" maxlength="100"
                 value="<?= e($filter->search) ?>" placeholder="de exemplu: noapte">
        </div>

        <div class="form__group">
          <label class="form__label" for="genre">Gen</label>
          <select class="form__input form__select" id="genre" name="genre">
            <option value="">Toate genurile</option>
            <?php foreach ($genres as $genre): ?>
              <option value="<?= e($genre->slug) ?>"<?php if ($genre->slug === $filter->genreSlug): ?> selected<?php endif; ?>><?= e($genre->name) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <label class="form__check" for="sale">
          <input id="sale" name="sale" type="checkbox" value="1"<?php if ($filter->onSaleOnly): ?> checked<?php endif; ?>>
          Doar reduceri
        </label>

        <div class="form__group">
          <label class="form__label" for="sort">Sortează după</label>
          <select class="form__input form__select" id="sort" name="sort">
            <?php foreach ($sortOptions as $sort): ?>
              <option value="<?= e($sort->value) ?>"<?php if ($sort === $filter->sort): ?> selected<?php endif; ?>><?= e($sort->label()) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="form__actions">
          <button type="submit" class="btn btn--primary">Aplică filtrele</button>
          <a class="btn btn--ghost" href="<?= e(url('/store')) ?>">Resetează</a>
        </div>
      </form>
    </aside>

    <section class="store-results" aria-label="Rezultate">
      <?php if ($games === []): ?>
        <?= $this->partial('partials/empty-state', [
            'heading' => 'Niciun joc nu corespunde filtrelor',
            'text' => 'Încearcă alt titlu, alt gen sau renunță la unele filtre.',
            'actionPath' => '/store',
            'actionLabel' => 'Vezi toate jocurile',
        ]) ?>
      <?php else: ?>
        <div class="grid grid--games">
          <?php foreach ($games as $game): ?>
            <?= $this->partial('partials/game-card', ['game' => $game]) ?>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
      <?= $this->partial('partials/pagination', ['paginator' => $paginator, 'filter' => $filter]) ?>
    </section>
  </div>
</div>
