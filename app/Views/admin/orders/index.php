<?php
/**
 * Toate comenzile din magazin, cele mai noi primele, cu cumpărătorul fiecăreia.
 *
 * @var App\Core\View $this
 * @var string $title
 * @var list<App\Models\Order> $orders cu username completat
 */
?>
<header class="page-header">
  <h1 class="page-header__title"><?= e($title) ?></h1>
  <p class="page-header__subtitle"><?= e(count($orders) === 1 ? '1 comandă' : count($orders) . ' comenzi') ?></p>
</header>

<?php if ($orders === []): ?>
  <?= $this->partial('partials/empty-state', [
      'heading' => 'Nicio comandă încă',
      'text' => 'Comenzile plasate de utilizatori vor apărea aici.',
  ]) ?>
<?php else: ?>
  <div class="table-wrapper">
    <table class="table">
      <caption class="visually-hidden">Toate comenzile</caption>
      <thead>
        <tr>
          <th scope="col">#</th>
          <th scope="col">Utilizator</th>
          <th scope="col">Data</th>
          <th scope="col" class="table__num">Jocuri</th>
          <th scope="col" class="table__num">Total</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($orders as $order): ?>
          <tr>
            <td>#<?= e($order->id) ?></td>
            <td><?= e($order->username) ?></td>
            <td><?= e(format_date($order->createdAt, true)) ?></td>
            <td class="table__num"><?= e($order->itemCount) ?></td>
            <td class="table__num"><?= e(format_price($order->totalCents)) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
<?php endif; ?>
