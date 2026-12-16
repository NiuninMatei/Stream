<?php
/**
 * Istoricul comenzilor utilizatorului, cele mai noi primele.
 *
 * @var App\Core\View $this
 * @var string $title
 * @var list<App\Models\Order> $orders
 */
?>
<div class="container">
  <header class="page-header">
    <h1 class="page-header__title"><?= e($title) ?></h1>
  </header>

  <?php if ($orders === []): ?>
    <?= $this->partial('partials/empty-state', [
        'heading' => 'Nu ai nicio comandă',
        'text' => 'Comenzile tale apar aici după prima cumpărare.',
        'actionPath' => '/store',
        'actionLabel' => 'Mergi la magazin',
    ]) ?>
  <?php else: ?>
    <div class="table-wrapper">
      <table class="table">
        <caption class="visually-hidden">Comenzile mele</caption>
        <thead>
          <tr>
            <th scope="col">Comanda</th>
            <th scope="col">Data</th>
            <th scope="col">Jocuri</th>
            <th scope="col" class="table__num">Total</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($orders as $order): ?>
            <tr>
              <th scope="row"><a href="<?= e(url('/orders/' . $order->id)) ?>">#<?= e($order->id) ?></a></th>
              <td><?= e(format_date($order->createdAt)) ?></td>
              <td><?= e($order->itemCount) ?></td>
              <td class="table__num"><?= e(format_price($order->totalCents)) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>
