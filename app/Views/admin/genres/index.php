<?php
/**
 * Administrarea genurilor: adăugarea, lista cu numărul de jocuri, redenumirea și ștergerea.
 *
 * @var App\Core\View $this
 * @var string $title
 * @var list<App\Models\Genre> $genres cu gameCount completat
 */
?>
<header class="page-header">
  <h1 class="page-header__title"><?= e($title) ?></h1>
  <p class="page-header__subtitle">Un gen cu jocuri asociate nu poate fi șters.</p>
</header>

<?php if (field_error('name') !== null): ?>
  <p class="alert alert--error" id="genre-name-error" role="alert"><?= e(field_error('name')) ?></p>
<?php endif; ?>

<form class="admin-toolbar" method="post" action="<?= e(url('/admin/genres')) ?>">
  <?= csrf_field() ?>
  <div class="form__group admin-toolbar__field">
    <label class="form__label" for="genre-name-new">Gen nou</label>
    <input class="form__input" id="genre-name-new" name="name" type="text" required maxlength="50"
           placeholder="De exemplu: Simulare" value="<?= e(old('name')) ?>"
           <?php if (field_error('name') !== null): ?>aria-invalid="true" aria-describedby="genre-name-error"<?php endif; ?>>
  </div>
  <button type="submit" class="btn btn--primary">Adaugă genul</button>
</form>

<?php if ($genres === []): ?>
  <?= $this->partial('partials/empty-state', [
      'heading' => 'Niciun gen încă',
      'text' => 'Adaugă primul gen folosind formularul de mai sus.',
  ]) ?>
<?php else: ?>
  <div class="table-wrapper">
    <table class="table">
      <caption class="visually-hidden">Genuri</caption>
      <thead>
        <tr>
          <th scope="col">Nume</th>
          <th scope="col">Adresa (slug)</th>
          <th scope="col" class="table__num">Jocuri</th>
          <th scope="col">Acțiuni</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($genres as $genre): ?>
          <tr>
            <td class="table__actions">
              <form class="form--inline" method="post" action="<?= e(url('/admin/genres/' . $genre->id)) ?>">
                <?= csrf_field() ?>
                <label class="visually-hidden" for="genre-name-<?= e($genre->id) ?>">Numele genului <?= e($genre->name) ?></label>
                <input class="form__input" id="genre-name-<?= e($genre->id) ?>" name="name" type="text" required maxlength="50"
                       value="<?= e($genre->name) ?>">
                <button type="submit" class="btn btn--secondary btn--small">Redenumește</button>
              </form>
            </td>
            <td><code><?= e($genre->slug) ?></code></td>
            <td class="table__num"><?= e($genre->gameCount) ?></td>
            <td class="table__actions">
              <?php if ($genre->gameCount === 0): ?>
                <form method="post" action="<?= e(url('/admin/genres/' . $genre->id . '/delete')) ?>"
                      data-confirm="Ștergi genul „<?= e($genre->name) ?>”?">
                  <?= csrf_field() ?>
                  <button type="submit" class="btn btn--danger btn--small">Șterge</button>
                </form>
              <?php else: ?>
                <span class="text-muted">Are jocuri</span>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
<?php endif; ?>
