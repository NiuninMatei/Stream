<?php
/**
 * Biblioteca utilizatorului: jocurile deținute, cu descărcarea și cererea de rambursare.
 *
 * @var App\Core\View $this
 * @var string $title
 * @var list<App\Models\LibraryItem> $items
 * @var list<int> $refundableGameIds
 * @var int $refundDays
 */
?>
<div class="container">
  <header class="page-header">
    <h1 class="page-header__title"><?= e($title) ?></h1>
    <p class="page-header__subtitle">Poți cere rambursarea unui joc plătit în <?= e($refundDays) ?> zile de la cumpărare, dacă nu l-ai descărcat.</p>
  </header>

  <?php if ($items === []): ?>
    <?= $this->partial('partials/empty-state', [
        'heading' => 'Biblioteca ta este goală',
        'text' => 'Jocurile cumpărate apar aici, gata de descărcat.',
        'actionPath' => '/store',
        'actionLabel' => 'Descoperă jocuri',
    ]) ?>
  <?php else: ?>
    <ul class="library-grid">
      <?php foreach ($items as $item): ?>
        <?php $game = $item->game; ?>
        <?php $isRefundable = in_array($game->id, $refundableGameIds, true); ?>
        <li class="library-item">
          <img class="library-item__image" src="<?= e(asset($game->coverImage)) ?>"
               alt="Coperta jocului <?= e($game->title) ?>" width="120" height="160" loading="lazy">
          <div class="library-item__body">
            <h2 class="library-item__title"><a href="<?= e(url('/games/' . $game->slug)) ?>"><?= e($game->title) ?></a></h2>
            <p class="library-item__meta">Adăugat pe <?= e(format_date($item->acquiredAt)) ?> · <?= e($item->paidCents === 0 ? 'Gratuit' : 'Plătit ' . format_money($item->paidCents)) ?></p>
            <?php if (!$game->isPublished): ?>
              <span class="badge badge--muted">Retras din magazin</span>
            <?php endif; ?>
            <?php if ($item->wasDownloaded()): ?>
              <span class="badge badge--success">Descărcat</span>
            <?php endif; ?>
            <?php if ($isRefundable): ?>
              <span class="badge badge--accent">Rambursabil</span>
            <?php endif; ?>
          </div>
          <div class="library-item__actions">
            <form method="post" action="<?= e(url('/library/' . $game->slug . '/download')) ?>">
              <?= csrf_field() ?>
              <button type="submit" class="btn btn--primary btn--small">Descarcă</button>
              <?php if ($isRefundable): ?>
                <p class="library-item__refund-note">Descărcarea anulează dreptul de rambursare.</p>
              <?php endif; ?>
            </form>
            <?php if ($isRefundable): ?>
              <form method="post" action="<?= e(url('/library/' . $game->slug . '/refund')) ?>"
                    data-confirm="Rambursezi „<?= e($game->title) ?>”? Jocul va ieși din bibliotecă.">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn--danger btn--small">Cere rambursarea</button>
              </form>
            <?php endif; ?>
          </div>
        </li>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>
</div>
