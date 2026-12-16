<?php
/**
 * Pagina 503: baza de date nu este disponibilă (de obicei, MySQL oprit în XAMPP).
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
    <p class="error-page__text">Dacă rulezi aplicația local: deschide XAMPP Control Panel și apasă Start la modulul MySQL.</p>
    <a class="btn btn--primary" href="<?= e(url('/')) ?>">Înapoi la pagina principală</a>
  </section>
</div>
