<?php
/**
 * Mesajul afișat în locul unei liste goale, cu o acțiune opțională.
 *
 * @var string $heading
 * @var string $text
 * @var ?string $actionPath opțional: calea fără bază a butonului (de exemplu '/store')
 * @var ?string $actionLabel opțional: textul butonului
 */
$actionPath ??= null;
$actionLabel ??= null;
?>
<section class="empty-state">
  <h2 class="empty-state__title"><?= e($heading) ?></h2>
  <p class="empty-state__text"><?= e($text) ?></p>
  <?php if ($actionPath !== null): ?>
    <a class="btn btn--primary" href="<?= e(url($actionPath)) ?>"><?= e($actionLabel) ?></a>
  <?php endif; ?>
</section>
