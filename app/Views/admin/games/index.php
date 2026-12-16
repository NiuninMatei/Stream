<?php
/**
 * Lista jocurilor pentru administrare (toate stările), cu căutare după titlu.
 *
 * @var App\Core\View $this
 * @var string $title
 * @var list<App\Models\Game> $games
 * @var string $search termenul căutat ('' = fără căutare)
 */
?>
<header class="page-header">
  <h1 class="page-header__title"><?= e($title) ?></h1>
  <p class="page-header__subtitle"><?= e(count($games) === 1 ? '1 joc' : count($games) . ' jocuri') ?></p>
</header>

<div class="admin-toolbar">
  <form class="form--inline" method="get" action="<?= e(url('/admin/games')) ?>" role="search">
    <label class="visually-hidden" for="admin-games-search">Caută după titlu</label>
    <input class="form__input" id="admin-games-search" name="q" type="search" maxlength="100"
           placeholder="Caută după titlu" value="<?= e($search) ?>">
    <button type="submit" class="btn btn--secondary">Caută</button>
  </form>
  <a class="btn btn--primary" href="<?= e(url('/admin/games/create')) ?>">Adaugă un joc</a>
</div>

<?php if ($games === []): ?>
  <?= $this->partial('partials/empty-state', [
      'heading' => $search === '' ? 'Niciun joc încă' : 'Niciun joc nu corespunde căutării',
      'text' => $search === '' ? 'Adaugă primul joc al magazinului.' : 'Încearcă alt titlu sau vezi toate jocurile.',
      'actionPath' => $search === '' ? '/admin/games/create' : '/admin/games',
      'actionLabel' => $search === '' ? 'Adaugă un joc' : 'Vezi toate jocurile',
  ]) ?>
<?php else: ?>
  <div class="table-wrapper">
    <table class="table">
      <caption class="visually-hidden">Jocuri</caption>
      <thead>
        <tr>
          <th scope="col">Copertă</th>
          <th scope="col">Titlu</th>
          <th scope="col" class="table__num">Preț final</th>
          <th scope="col" class="table__num">Reducere</th>
          <th scope="col">Stare</th>
          <th scope="col">Recomandat</th>
          <th scope="col">Acțiuni</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($games as $game): ?>
          <tr>
            <td>
              <img class="admin-thumb" src="<?= e(asset($game->coverImage)) ?>"
                   alt="Coperta jocului <?= e($game->title) ?>" width="48" height="64" loading="lazy">
            </td>
            <td><?= e($game->title) ?></td>
            <td class="table__num"><?= e(format_price($game->finalPriceCents())) ?></td>
            <td class="table__num"><?= e($game->discountPercent > 0 ? $game->discountPercent . '%' : '—') ?></td>
            <td>
              <?php if ($game->isPublished): ?>
                <span class="badge badge--success">Publicat</span>
              <?php else: ?>
                <span class="badge badge--muted">Retras</span>
              <?php endif; ?>
            </td>
            <td><?= e($game->isFeatured ? 'Da' : 'Nu') ?></td>
            <td class="table__actions table__actions--row">
              <a class="btn btn--secondary btn--small" href="<?= e(url('/admin/games/' . $game->id . '/edit')) ?>">Editează</a>
              <a class="btn btn--ghost btn--small" href="<?= e(url('/games/' . $game->slug)) ?>">Vezi</a>
              <form method="post" action="<?= e(url('/admin/games/' . $game->id . '/publish')) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="is_published" value="<?= e($game->isPublished ? '0' : '1') ?>">
                <button type="submit" class="btn btn--ghost btn--small"><?= e($game->isPublished ? 'Retrage' : 'Publică') ?></button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
<?php endif; ?>
