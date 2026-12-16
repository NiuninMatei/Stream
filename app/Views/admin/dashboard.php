<?php
/**
 * Panoul de administrare: cifrele magazinului, ultimele comenzi și cele mai vândute jocuri.
 *
 * @var App\Core\View $this
 * @var string $title
 * @var int $userCount
 * @var int $gameCount
 * @var int $orderCount
 * @var int $revenueCents încasările fără liniile rambursate
 * @var list<App\Models\Order> $recentOrders
 * @var list<App\Models\GameSales> $topGames
 */
?>
<header class="page-header">
  <h1 class="page-header__title"><?= e($title) ?></h1>
  <p class="page-header__subtitle">Situația magazinului în acest moment.</p>
</header>

<div class="admin-stats">
  <section class="stat-card">
    <h2 class="stat-card__label">Utilizatori</h2>
    <p class="stat-card__value"><?= e($userCount) ?></p>
  </section>
  <section class="stat-card">
    <h2 class="stat-card__label">Jocuri</h2>
    <p class="stat-card__value"><?= e($gameCount) ?></p>
  </section>
  <section class="stat-card">
    <h2 class="stat-card__label">Comenzi</h2>
    <p class="stat-card__value"><?= e($orderCount) ?></p>
  </section>
  <section class="stat-card">
    <h2 class="stat-card__label">Încasări fără rambursări</h2>
    <p class="stat-card__value"><?= e(format_money($revenueCents)) ?></p>
  </section>
</div>

<?php if ($recentOrders === []): ?>
  <?= $this->partial('partials/empty-state', [
      'heading' => 'Nicio comandă încă',
      'text' => 'Comenzile plasate de utilizatori vor apărea aici.',
  ]) ?>
<?php else: ?>
  <div class="table-wrapper">
    <table class="table">
      <caption>Ultimele comenzi</caption>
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
        <?php foreach ($recentOrders as $order): ?>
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

<?php if ($topGames !== []): ?>
  <div class="table-wrapper">
    <table class="table">
      <caption>Cele mai vândute jocuri</caption>
      <thead>
        <tr>
          <th scope="col">Joc</th>
          <th scope="col" class="table__num">Vânzări</th>
          <th scope="col" class="table__num">Încasări</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($topGames as $sales): ?>
          <tr>
            <td><a href="<?= e(url('/games/' . $sales->slug)) ?>"><?= e($sales->title) ?></a></td>
            <td class="table__num"><?= e($sales->salesCount) ?></td>
            <td class="table__num"><?= e(format_money($sales->revenueCents)) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
<?php endif; ?>
