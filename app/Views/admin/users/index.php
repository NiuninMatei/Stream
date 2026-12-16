<?php
/**
 * Administrarea conturilor: rolul și starea fiecărui utilizator; propriul cont nu se poate modifica.
 *
 * @var App\Core\View $this
 * @var string $title
 * @var list<App\Models\User> $users
 * @var list<App\Enums\UserRole> $roles
 * @var int $currentAdminId
 */
?>
<header class="page-header">
  <h1 class="page-header__title"><?= e($title) ?></h1>
  <p class="page-header__subtitle">Un cont dezactivat este deconectat la următoarea cerere și nu se mai poate autentifica.</p>
</header>

<?php $userError = field_error('role') ?? field_error('is_active'); ?>
<?php if ($userError !== null): ?>
  <p class="alert alert--error" role="alert"><?= e($userError) ?></p>
<?php endif; ?>

<div class="table-wrapper">
  <table class="table">
    <caption class="visually-hidden">Utilizatori</caption>
    <thead>
      <tr>
        <th scope="col">Utilizator</th>
        <th scope="col">Rol</th>
        <th scope="col">Stare</th>
        <th scope="col" class="table__num">Sold</th>
        <th scope="col">Înregistrat</th>
        <th scope="col">Acțiuni</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($users as $user): ?>
        <tr>
          <td>
            <?= e($user->username) ?><br>
            <span class="text-muted text-small"><?= e($user->email) ?></span>
          </td>
          <?php if ($user->id === $currentAdminId): ?>
            <td><?= e($user->role->label()) ?></td>
          <?php else: ?>
            <td class="table__actions table__actions--row">
              <form class="form--inline" method="post" action="<?= e(url('/admin/users/' . $user->id . '/role')) ?>">
                <?= csrf_field() ?>
                <label class="visually-hidden" for="user-role-<?= e($user->id) ?>">Rolul utilizatorului <?= e($user->username) ?></label>
                <select class="form__input form__select" id="user-role-<?= e($user->id) ?>" name="role">
                  <?php foreach ($roles as $role): ?>
                    <option value="<?= e($role->value) ?>"<?php if ($role === $user->role): ?> selected<?php endif; ?>><?= e($role->label()) ?></option>
                  <?php endforeach; ?>
                </select>
                <button type="submit" class="btn btn--secondary btn--small">Salvează<span class="visually-hidden"> rolul utilizatorului <?= e($user->username) ?></span></button>
              </form>
            </td>
          <?php endif; ?>
          <td>
            <?php if ($user->isActive): ?>
              <span class="badge badge--success">Activ</span>
            <?php else: ?>
              <span class="badge badge--danger">Dezactivat</span>
            <?php endif; ?>
          </td>
          <td class="table__num"><?= e(format_money($user->walletBalanceCents)) ?></td>
          <td><?= e(format_date($user->createdAt)) ?></td>
          <td class="table__actions table__actions--row">
            <?php if ($user->id === $currentAdminId): ?>
              <span class="text-muted">Contul tău</span>
            <?php elseif ($user->isActive): ?>
              <form method="post" action="<?= e(url('/admin/users/' . $user->id . '/status')) ?>"
                    data-confirm="Dezactivezi contul utilizatorului „<?= e($user->username) ?>”?">
                <?= csrf_field() ?>
                <input type="hidden" name="is_active" value="0">
                <button type="submit" class="btn btn--danger btn--small">Dezactivează</button>
              </form>
            <?php else: ?>
              <form method="post" action="<?= e(url('/admin/users/' . $user->id . '/status')) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="is_active" value="1">
                <button type="submit" class="btn btn--secondary btn--small">Activează</button>
              </form>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
