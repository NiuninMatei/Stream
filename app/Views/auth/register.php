<?php
/**
 * Formularul de înregistrare a unui cont nou.
 *
 * @var App\Core\View $this
 * @var string $title
 */
?>
<div class="container container--narrow">
  <section class="auth-card">
    <h1 class="auth-card__title"><?= e($title) ?></h1>

    <form class="form" method="post" action="<?= e(url('/register')) ?>">
      <?= csrf_field() ?>

      <div class="form__group">
        <label class="form__label" for="username">Nume de utilizator</label>
        <input class="form__input" id="username" name="username" type="text" required minlength="3" maxlength="30"
               autocomplete="username" value="<?= e(old('username')) ?>"
               <?php if (field_error('username') !== null): ?>aria-invalid="true" aria-describedby="username-error"<?php endif; ?>>
        <?php if (field_error('username') !== null): ?>
          <p class="form__error" id="username-error"><?= e(field_error('username')) ?></p>
        <?php endif; ?>
      </div>

      <div class="form__group">
        <label class="form__label" for="email">E-mail</label>
        <input class="form__input" id="email" name="email" type="email" required maxlength="190"
               autocomplete="email" value="<?= e(old('email')) ?>"
               <?php if (field_error('email') !== null): ?>aria-invalid="true" aria-describedby="email-error"<?php endif; ?>>
        <?php if (field_error('email') !== null): ?>
          <p class="form__error" id="email-error"><?= e(field_error('email')) ?></p>
        <?php endif; ?>
      </div>

      <div class="form__group">
        <label class="form__label" for="password">Parola</label>
        <input class="form__input" id="password" name="password" type="password" required minlength="8"
               autocomplete="new-password"
               <?php if (field_error('password') !== null): ?>aria-invalid="true" aria-describedby="password-hint password-error"<?php else: ?>aria-describedby="password-hint"<?php endif; ?>>
        <p class="form__hint" id="password-hint">Cel puțin 8 caractere, cu cel puțin o literă și o cifră.</p>
        <?php if (field_error('password') !== null): ?>
          <p class="form__error" id="password-error"><?= e(field_error('password')) ?></p>
        <?php endif; ?>
      </div>

      <div class="form__group">
        <label class="form__label" for="password_confirmation">Confirmarea parolei</label>
        <input class="form__input" id="password_confirmation" name="password_confirmation" type="password" required
               autocomplete="new-password"
               <?php if (field_error('password_confirmation') !== null): ?>aria-invalid="true" aria-describedby="password_confirmation-error"<?php endif; ?>>
        <?php if (field_error('password_confirmation') !== null): ?>
          <p class="form__error" id="password_confirmation-error"><?= e(field_error('password_confirmation')) ?></p>
        <?php endif; ?>
      </div>

      <button type="submit" class="btn btn--primary btn--block">Creează contul</button>
    </form>

    <p class="auth-card__footer">Ai deja cont? <a href="<?= e(url('/login')) ?>">Autentifică-te</a>.</p>
  </section>
</div>
