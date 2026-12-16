<?php
/**
 * Formularul de adăugare și de editare a unui joc, cu fișierele lui; la editare, și capturile
 * existente și ștergerea jocului (în afara formularului principal: formularele nu se imbrică).
 *
 * @var App\Core\View $this
 * @var string $title
 * @var ?App\Models\Game $game null la adăugare
 * @var list<App\Models\Genre> $genres
 * @var list<int> $selectedGenreIds
 * @var list<App\Models\Screenshot> $screenshots
 * @var string $formAction calea fără bază la care se trimite formularul
 */
$checkedGenreIds = old_list('genre_ids', array_map('strval', $selectedGenreIds));
$isFeatured = old('is_featured', $game?->isFeatured ? '1' : '0') === '1';
// La adăugare jocul este implicit publicat.
$isPublished = old('is_published', ($game === null || $game->isPublished) ? '1' : '0') === '1';
$requirementFields = [
    'min_os' => ['Sistemul de operare', 100, $game?->minOs],
    'min_processor' => ['Procesorul', 150, $game?->minProcessor],
    'min_memory' => ['Memoria', 50, $game?->minMemory],
    'min_graphics' => ['Placa video', 150, $game?->minGraphics],
    'min_storage' => ['Spațiul de stocare', 50, $game?->minStorage],
];
?>
<header class="page-header">
  <h1 class="page-header__title"><?= e($title) ?></h1>
  <?php if ($game !== null): ?>
    <div class="page-header__actions">
      <a class="btn btn--ghost btn--small" href="<?= e(url('/games/' . $game->slug)) ?>">Vezi pagina jocului</a>
      <a class="btn btn--ghost btn--small" href="<?= e(url('/admin/games')) ?>">Înapoi la jocuri</a>
    </div>
  <?php endif; ?>
</header>

<form class="form admin-form" method="post" action="<?= e(url($formAction)) ?>" enctype="multipart/form-data">
  <?= csrf_field() ?>

  <fieldset class="form__fieldset admin-form__section">
    <legend class="form__legend">Date generale</legend>
    <div class="admin-form__grid">
      <div class="form__group admin-form__wide">
        <label class="form__label" for="title">Titlul</label>
        <input class="form__input" id="title" name="title" type="text" required maxlength="120"
               value="<?= e(old('title', $game?->title ?? '')) ?>"
               <?php if (field_error('title') !== null): ?>aria-invalid="true" aria-describedby="title-error"<?php endif; ?>>
        <?php if (field_error('title') !== null): ?>
          <p class="form__error" id="title-error"><?= e(field_error('title')) ?></p>
        <?php endif; ?>
      </div>

      <div class="form__group admin-form__wide">
        <label class="form__label" for="short_description">Descrierea scurtă</label>
        <textarea class="form__input form__textarea" id="short_description" name="short_description" rows="3" required maxlength="300"
                  <?php if (field_error('short_description') !== null): ?>aria-invalid="true" aria-describedby="short_description-error"<?php endif; ?>><?= e(old('short_description', $game?->shortDescription ?? '')) ?></textarea>
        <?php if (field_error('short_description') !== null): ?>
          <p class="form__error" id="short_description-error"><?= e(field_error('short_description')) ?></p>
        <?php endif; ?>
      </div>

      <div class="form__group admin-form__wide">
        <label class="form__label" for="description">Descrierea</label>
        <textarea class="form__input form__textarea" id="description" name="description" rows="8" required maxlength="10000"
                  aria-describedby="description-hint<?= e(field_error('description') !== null ? ' description-error' : '') ?>"
                  <?php if (field_error('description') !== null): ?>aria-invalid="true"<?php endif; ?>><?= e(old('description', $game?->description ?? '')) ?></textarea>
        <p class="form__hint" id="description-hint">Paragrafele se despart printr-un rând liber.</p>
        <?php if (field_error('description') !== null): ?>
          <p class="form__error" id="description-error"><?= e(field_error('description')) ?></p>
        <?php endif; ?>
      </div>

      <div class="form__group">
        <label class="form__label" for="price">Prețul (lei)</label>
        <input class="form__input" id="price" name="price" type="text" inputmode="decimal" required maxlength="6"
               placeholder="129,99" value="<?= e(old('price', $game !== null ? format_amount($game->priceCents) : '')) ?>"
               aria-describedby="price-hint<?= e(field_error('price') !== null ? ' price-error' : '') ?>"
               <?php if (field_error('price') !== null): ?>aria-invalid="true"<?php endif; ?>>
        <p class="form__hint" id="price-hint">Între 0 și 999,99 lei; 0 înseamnă gratuit.</p>
        <?php if (field_error('price') !== null): ?>
          <p class="form__error" id="price-error"><?= e(field_error('price')) ?></p>
        <?php endif; ?>
      </div>

      <div class="form__group">
        <label class="form__label" for="discount_percent">Reducerea (%)</label>
        <input class="form__input" id="discount_percent" name="discount_percent" type="number" required min="0" max="90" step="1"
               value="<?= e(old('discount_percent', $game !== null ? (string) $game->discountPercent : '0')) ?>"
               <?php if (field_error('discount_percent') !== null): ?>aria-invalid="true" aria-describedby="discount_percent-error"<?php endif; ?>>
        <?php if (field_error('discount_percent') !== null): ?>
          <p class="form__error" id="discount_percent-error"><?= e(field_error('discount_percent')) ?></p>
        <?php endif; ?>
      </div>

      <div class="form__group">
        <label class="form__label" for="developer">Dezvoltatorul</label>
        <input class="form__input" id="developer" name="developer" type="text" required maxlength="100"
               value="<?= e(old('developer', $game?->developer ?? '')) ?>"
               <?php if (field_error('developer') !== null): ?>aria-invalid="true" aria-describedby="developer-error"<?php endif; ?>>
        <?php if (field_error('developer') !== null): ?>
          <p class="form__error" id="developer-error"><?= e(field_error('developer')) ?></p>
        <?php endif; ?>
      </div>

      <div class="form__group">
        <label class="form__label" for="publisher">Editorul</label>
        <input class="form__input" id="publisher" name="publisher" type="text" required maxlength="100"
               value="<?= e(old('publisher', $game?->publisher ?? '')) ?>"
               <?php if (field_error('publisher') !== null): ?>aria-invalid="true" aria-describedby="publisher-error"<?php endif; ?>>
        <?php if (field_error('publisher') !== null): ?>
          <p class="form__error" id="publisher-error"><?= e(field_error('publisher')) ?></p>
        <?php endif; ?>
      </div>

      <div class="form__group">
        <label class="form__label" for="release_date">Data lansării</label>
        <input class="form__input" id="release_date" name="release_date" type="date" required
               value="<?= e(old('release_date', $game?->releaseDate->format('Y-m-d') ?? '')) ?>"
               <?php if (field_error('release_date') !== null): ?>aria-invalid="true" aria-describedby="release_date-error"<?php endif; ?>>
        <?php if (field_error('release_date') !== null): ?>
          <p class="form__error" id="release_date-error"><?= e(field_error('release_date')) ?></p>
        <?php endif; ?>
      </div>
    </div>
  </fieldset>

  <fieldset class="form__fieldset admin-form__section"
            <?php if (field_error('genre_ids') !== null): ?>aria-describedby="genre_ids-error"<?php endif; ?>>
    <legend class="form__legend">Genuri</legend>
    <div class="form__checks">
      <?php foreach ($genres as $genre): ?>
        <label class="form__check">
          <input type="checkbox" name="genre_ids[]" value="<?= e($genre->id) ?>"
                 <?php if (in_array((string) $genre->id, $checkedGenreIds, true)): ?>checked<?php endif; ?>>
          <?= e($genre->name) ?>
        </label>
      <?php endforeach; ?>
    </div>
    <?php if (field_error('genre_ids') !== null): ?>
      <p class="form__error" id="genre_ids-error"><?= e(field_error('genre_ids')) ?></p>
    <?php endif; ?>
  </fieldset>

  <fieldset class="form__fieldset admin-form__section">
    <legend class="form__legend">Cerințe minime de sistem</legend>
    <div class="admin-form__grid">
      <?php foreach ($requirementFields as $field => [$label, $maxLength, $current]): ?>
        <div class="form__group">
          <label class="form__label" for="<?= e($field) ?>"><?= e($label) ?></label>
          <input class="form__input" id="<?= e($field) ?>" name="<?= e($field) ?>" type="text" required maxlength="<?= e($maxLength) ?>"
                 value="<?= e(old($field, $current ?? '')) ?>"
                 <?php if (field_error($field) !== null): ?>aria-invalid="true" aria-describedby="<?= e($field) ?>-error"<?php endif; ?>>
          <?php if (field_error($field) !== null): ?>
            <p class="form__error" id="<?= e($field) ?>-error"><?= e(field_error($field)) ?></p>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>
    </div>
  </fieldset>

  <fieldset class="form__fieldset admin-form__section">
    <legend class="form__legend">Imagini și sunet</legend>
    <p class="form__hint">JPEG, PNG sau WebP de cel mult 4 MB; MP3 de cel mult 6 MB; cel mult 6 capturi odată.</p>
    <div class="admin-form__grid">
      <div class="form__group">
        <label class="form__label" for="cover">Coperta (3:4)</label>
        <input class="form__input" id="cover" name="cover" type="file" accept="image/jpeg,image/png,image/webp"
               data-preview-input data-preview-target="cover-preview"
               <?php if ($game === null): ?>required<?php endif; ?>
               <?php if (field_error('cover') !== null): ?>aria-invalid="true" aria-describedby="cover-error"<?php endif; ?>>
        <?php if ($game !== null): ?>
          <p class="form__hint">Lasă câmpul gol pentru a păstra coperta actuală.</p>
        <?php endif; ?>
        <?php if (field_error('cover') !== null): ?>
          <p class="form__error" id="cover-error"><?= e(field_error('cover')) ?></p>
        <?php endif; ?>
        <img class="media-preview__image" id="cover-preview" alt="Previzualizarea copertei" width="600" height="800"
             <?php if ($game !== null): ?>src="<?= e(asset($game->coverImage)) ?>"<?php else: ?>hidden<?php endif; ?>>
      </div>

      <div class="form__group">
        <label class="form__label" for="banner">Bannerul (16:9, opțional)</label>
        <input class="form__input" id="banner" name="banner" type="file" accept="image/jpeg,image/png,image/webp"
               data-preview-input data-preview-target="banner-preview"
               <?php if (field_error('banner') !== null): ?>aria-invalid="true" aria-describedby="banner-error"<?php endif; ?>>
        <?php if ($game?->bannerImage !== null): ?>
          <p class="form__hint">Lasă câmpul gol pentru a păstra bannerul actual.</p>
        <?php endif; ?>
        <?php if (field_error('banner') !== null): ?>
          <p class="form__error" id="banner-error"><?= e(field_error('banner')) ?></p>
        <?php endif; ?>
        <img class="media-preview__image media-preview__image--wide" id="banner-preview" alt="Previzualizarea bannerului" width="1280" height="720"
             <?php if ($game?->bannerImage !== null): ?>src="<?= e(asset($game->bannerImage)) ?>"<?php else: ?>hidden<?php endif; ?>>
      </div>

      <div class="form__group">
        <label class="form__label" for="soundtrack">Coloana sonoră (MP3, opțional)</label>
        <input class="form__input" id="soundtrack" name="soundtrack" type="file" accept="audio/mpeg"
               <?php if (field_error('soundtrack') !== null): ?>aria-invalid="true" aria-describedby="soundtrack-error"<?php endif; ?>>
        <?php if ($game?->soundtrackFile !== null): ?>
          <p class="form__hint">Jocul are deja o coloană sonoră; alege un fișier doar pentru a o înlocui.</p>
          <audio class="admin-form__audio" controls preload="none" src="<?= e(asset($game->soundtrackFile)) ?>">Browserul tău nu poate reda fișiere audio.</audio>
        <?php endif; ?>
        <?php if (field_error('soundtrack') !== null): ?>
          <p class="form__error" id="soundtrack-error"><?= e(field_error('soundtrack')) ?></p>
        <?php endif; ?>
      </div>

      <div class="form__group">
        <label class="form__label" for="screenshots">Capturi noi (opțional)</label>
        <input class="form__input" id="screenshots" name="screenshots[]" type="file" multiple accept="image/jpeg,image/png,image/webp"
               <?php if (field_error('screenshots') !== null): ?>aria-invalid="true" aria-describedby="screenshots-error"<?php endif; ?>>
        <p class="form__hint">Capturile noi se adaugă după cele existente.</p>
        <?php if (field_error('screenshots') !== null): ?>
          <p class="form__error" id="screenshots-error"><?= e(field_error('screenshots')) ?></p>
        <?php endif; ?>
      </div>
    </div>
  </fieldset>

  <fieldset class="form__fieldset admin-form__section">
    <legend class="form__legend">Publicare</legend>
    <div class="form__checks">
      <label class="form__check">
        <input type="hidden" name="is_featured" value="0">
        <input type="checkbox" name="is_featured" value="1" <?php if ($isFeatured): ?>checked<?php endif; ?>>
        Recomandat pe pagina principală
      </label>
      <label class="form__check">
        <input type="hidden" name="is_published" value="0">
        <input type="checkbox" name="is_published" value="1" <?php if ($isPublished): ?>checked<?php endif; ?>>
        Publicat în magazin
      </label>
    </div>
  </fieldset>

  <div class="form__actions">
    <button type="submit" class="btn btn--primary">Salvează</button>
    <a class="btn btn--ghost" href="<?= e(url('/admin/games')) ?>">Renunță</a>
  </div>
</form>

<?php if ($game !== null): ?>
  <section class="admin-form__section">
    <h2>Capturi existente</h2>
    <?php if ($screenshots === []): ?>
      <p class="text-muted">Jocul nu are capturi. Le poți adăuga din formularul de mai sus.</p>
    <?php else: ?>
      <ul class="screenshot-grid">
        <?php foreach ($screenshots as $index => $screenshot): ?>
          <li class="screenshot-grid__item">
            <img class="screenshot-grid__image" src="<?= e(asset($screenshot->imagePath)) ?>"
                 alt="Captura <?= e($index + 1) ?> din <?= e($game->title) ?>" width="640" height="360">
            <form method="post" action="<?= e(url('/admin/screenshots/' . $screenshot->id . '/delete')) ?>"
                  data-confirm="Ștergi această captură?">
              <?= csrf_field() ?>
              <button type="submit" class="btn btn--danger btn--small btn--block">Șterge captura</button>
            </form>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </section>

  <section class="danger-zone">
    <h2>Ștergerea jocului</h2>
    <p>Un joc cumpărat de utilizatori nu poate fi șters; îl poți retrage din magazin debifând „Publicat în magazin”.</p>
    <form method="post" action="<?= e(url('/admin/games/' . $game->id . '/delete')) ?>"
          data-confirm="Ștergi definitiv „<?= e($game->title) ?>”?">
      <?= csrf_field() ?>
      <button type="submit" class="btn btn--danger">Șterge jocul</button>
    </form>
  </section>
<?php endif; ?>
