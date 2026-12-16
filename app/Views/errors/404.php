<?php
/**
 * Pagina 404: adresa nu există sau resursa nu este vizibilă pentru utilizatorul curent.
 *
 * @var string $title
 * @var int $status
 * @var string $message
 * @var ?string $debug
 */
?>
<div class="container container--narrow">
  <section class="error-page">
    <p class="error-page__code"><?= e($status) ?></p>
    <h1 class="error-page__title"><?= e($title) ?></h1>
    <p class="error-page__text"><?= e($message) ?></p>
    <a class="btn btn--primary" href="<?= e(url('/')) ?>">Înapoi la pagina principală</a>
  </section>
</div>
