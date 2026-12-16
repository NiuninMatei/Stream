<?php
/**
 * Layout-ul paginilor magazinului: antet, mesaje flash, conținutul paginii și subsol.
 *
 * @var App\Core\View $this
 * @var string $title
 * @var string $content HTML deja randat de șablonul paginii (fiecare valoare a fost escapată acolo)
 */
?>
<!DOCTYPE html>
<html lang="ro" class="no-js">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($title) ?> · Stream</title>
  <link rel="icon" href="<?= e(asset('assets/img/favicon.svg')) ?>" type="image/svg+xml">
  <link rel="stylesheet" href="<?= e(asset('assets/css/base.css')) ?>">
  <link rel="stylesheet" href="<?= e(asset('assets/css/layout.css')) ?>">
  <link rel="stylesheet" href="<?= e(asset('assets/css/components.css')) ?>">
  <link rel="stylesheet" href="<?= e(asset('assets/css/carousel.css')) ?>">
  <link rel="stylesheet" href="<?= e(asset('assets/css/store.css')) ?>">
  <link rel="stylesheet" href="<?= e(asset('assets/css/account.css')) ?>">
  <link rel="stylesheet" href="<?= e(asset('assets/css/commerce.css')) ?>">
  <script src="<?= e(asset('assets/js/app.js')) ?>" defer></script>
  <script src="<?= e(asset('assets/js/carousel.js')) ?>" defer></script>
</head>
<body>
  <a class="skip-link" href="#main">Sari la conținut</a>
  <?= $this->partial('partials/header') ?>
  <main id="main" class="site-main">
    <div class="container"><?= $this->partial('partials/flash') ?></div>
    <?= $content ?>
  </main>
  <?= $this->partial('partials/footer') ?>
</body>
</html>
