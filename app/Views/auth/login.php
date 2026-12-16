<?php
/**
 * Formularul de autentificare.
 *
 * @var App\Core\View $this
 * @var string $title
 * @var string $next calea internă la care se întoarce utilizatorul după autentificare
 */
?>
<div class="container container--narrow">
  <section class="auth-card">
    <h1 class="auth-card__title"><?= e($title) ?></h1>

    <form class="form" method="post" action="<?= e(url('/login')) ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="next" value="<?= e($next) ?>">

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
        <input class="form__input" id="password" name="password" type="password" required
               autocomplete="current-password"
               <?php if (field_error('password') !== null): ?>aria-invalid="true" aria-describedby="password-error"<?php endif; ?>>
        <?php if (field_error('password') !== null): ?>
          <p class="form__error" id="password-error"><?= e(field_error('password')) ?></p>
        <?php endif; ?>
      </div>

      <button type="submit" class="btn btn--primary btn--block">Intră în cont</button>
      <p class="form__hint">Cont demo: jucator@stream.test / parola1234</p>
    </form>

    <p class="auth-card__footer">Nu ai cont? <a href="<?= e(url('/register')) ?>">Creează unul</a>.</p>
  </section>
</div>
