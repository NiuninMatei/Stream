<?php
/**
 * Pagina contului: datele utilizatorului și formularul de schimbare a parolei.
 *
 * @var App\Core\View $this
 * @var string $title
 * @var App\Models\User $user
 * @var int $libraryCount
 * @var int $orderCount
 */
?>
<div class="container">
  <header class="page-header">
    <h1 class="page-header__title"><?= e($title) ?></h1>
  </header>

  <div class="account-grid">
    <section class="account-card">
      <h2 class="account-card__title">Datele contului</h2>
      <dl class="account-summary">
        <dt>Nume de utilizator</dt>
        <dd><?= e($user->username) ?></dd>
        <dt>E-mail</dt>
        <dd><?= e($user->email) ?></dd>
        <dt>Rol</dt>
        <dd><?= e($user->role->label()) ?></dd>
        <dt>Membru din</dt>
        <dd><?= e(format_date($user->createdAt)) ?></dd>
        <dt>Jocuri în bibliotecă</dt>
        <dd><?= e($libraryCount) ?></dd>
        <dt>Comenzi</dt>
        <dd><?= e($orderCount) ?></dd>
      </dl>
      <p class="cluster">
        <a class="btn btn--secondary btn--small" href="<?= e(url('/library')) ?>">Biblioteca</a>
        <a class="btn btn--secondary btn--small" href="<?= e(url('/orders')) ?>">Comenzile mele</a>
        <a class="btn btn--secondary btn--small" href="<?= e(url('/wallet')) ?>">Portofelul</a>
      </p>
    </section>

    <section class="account-card">
      <h2 class="account-card__title">Schimbă parola</h2>
      <form class="form" method="post" action="<?= e(url('/account/password')) ?>">
        <?= csrf_field() ?>

        <div class="form__group">
          <label class="form__label" for="current_password">Parola actuală</label>
          <input class="form__input" id="current_password" name="current_password" type="password" required
                 autocomplete="current-password"
                 <?php if (field_error('current_password') !== null): ?>aria-invalid="true" aria-describedby="current_password-error"<?php endif; ?>>
          <?php if (field_error('current_password') !== null): ?>
            <p class="form__error" id="current_password-error"><?= e(field_error('current_password')) ?></p>
          <?php endif; ?>
        </div>

        <div class="form__group">
          <label class="form__label" for="new_password">Parola nouă</label>
          <input class="form__input" id="new_password" name="new_password" type="password" required minlength="8"
                 autocomplete="new-password"
                 <?php if (field_error('new_password') !== null): ?>aria-invalid="true" aria-describedby="new_password-hint new_password-error"<?php else: ?>aria-describedby="new_password-hint"<?php endif; ?>>
          <p class="form__hint" id="new_password-hint">Cel puțin 8 caractere, cu cel puțin o literă și o cifră.</p>
          <?php if (field_error('new_password') !== null): ?>
            <p class="form__error" id="new_password-error"><?= e(field_error('new_password')) ?></p>
          <?php endif; ?>
        </div>

        <div class="form__group">
          <label class="form__label" for="new_password_confirmation">Confirmarea parolei noi</label>
          <input class="form__input" id="new_password_confirmation" name="new_password_confirmation" type="password" required
                 autocomplete="new-password"
                 <?php if (field_error('new_password_confirmation') !== null): ?>aria-invalid="true" aria-describedby="new_password_confirmation-error"<?php endif; ?>>
          <?php if (field_error('new_password_confirmation') !== null): ?>
            <p class="form__error" id="new_password_confirmation-error"><?= e(field_error('new_password_confirmation')) ?></p>
          <?php endif; ?>
        </div>

        <div class="form__actions">
          <button type="submit" class="btn btn--primary">Schimbă parola</button>
        </div>
      </form>
    </section>
  </div>
</div>
