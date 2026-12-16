<?php
/**
 * Detaliile unei comenzi: data, totalul și jocurile cumpărate, cu starea fiecăruia.
 *
 * @var App\Core\View $this
 * @var string $title
 * @var App\Models\Order $order
 * @var list<App\Models\OrderItem> $items
 */
?>
<div class="container">
  <header class="page-header">
    <h1 class="page-header__title"><?= e($title) ?></h1>
  </header>

  <dl class="order-summary">
    <dt>Data</dt>
    <dd><?= e(format_date($order->createdAt, true)) ?></dd>
    <dt>Total</dt>
    <dd><?= e(format_price($order->totalCents)) ?></dd>
  </dl>

  <div class="table-wrapper">
    <table class="table">
      <caption>Jocurile din comandă</caption>
      <thead>
        <tr>
          <th scope="col">Joc</th>
          <th scope="col" class="table__num">Preț plătit</th>
          <th scope="col">Stare</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($items as $item): ?>
          <tr>
            <th scope="row"><a href="<?= e(url('/games/' . $item->gameSlug)) ?>"><?= e($item->gameTitle) ?></a></th>
            <td class="table__num"><?= e(format_price($item->priceCents)) ?></td>
            <td>
              <?php if ($item->isRefunded()): ?>
                <span class="badge badge--warning">Rambursat pe <?= e(format_date($item->refundedAt)) ?></span>
              <?php else: ?>
                <span class="badge badge--success">Activ</span>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <a class="btn btn--ghost" href="<?= e(url('/orders')) ?>">Înapoi la comenzi</a>
</div>
