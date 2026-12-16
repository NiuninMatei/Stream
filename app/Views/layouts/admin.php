<?php
/**
 * Layout-ul panoului de administrare: antetul magazinului, meniul lateral și conținutul paginii.
 *
 * @var App\Core\View $this
 * @var string $title
 * @var string $content HTML deja randat de șablonul paginii (fiecare valoare a fost escapată acolo)
 * @var string $currentPath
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
  <link rel="stylesheet" href="<?= e(asset('assets/css/admin.css')) ?>">
  <script src="<?= e(asset('assets/js/app.js')) ?>" defer></script>
  <script src="<?= e(asset('assets/js/admin.js')) ?>" defer></script>
</head>
<body class="admin-body">
  <a class="skip-link" href="#main">Sari la conținut</a>
  <?= $this->partial('partials/header') ?>
  <div class="admin-layout container">
    <aside class="admin-layout__sidebar">
      <nav class="admin-nav" aria-label="Administrare">
        <ul class="admin-nav__list">
          <?php /* Panoul este activ doar pe /admin: is_current('/admin') ar marca și subpaginile. */ ?>
          <li>
            <a class="<?= e($currentPath === '/admin' ? 'admin-nav__link is-active' : 'admin-nav__link') ?>"
               href="<?= e(url('/admin')) ?>"<?php if ($currentPath === '/admin'): ?> aria-current="page"<?php endif; ?>>Panou</a>
          </li>
          <li>
            <a class="<?= e(is_current('/admin/games') ? 'admin-nav__link is-active' : 'admin-nav__link') ?>"
               href="<?= e(url('/admin/games')) ?>"<?php if (is_current('/admin/games')): ?> aria-current="page"<?php endif; ?>>Jocuri</a>
          </li>
          <li>
            <a class="<?= e(is_current('/admin/genres') ? 'admin-nav__link is-active' : 'admin-nav__link') ?>"
               href="<?= e(url('/admin/genres')) ?>"<?php if (is_current('/admin/genres')): ?> aria-current="page"<?php endif; ?>>Genuri</a>
          </li>
          <li>
            <a class="<?= e(is_current('/admin/users') ? 'admin-nav__link is-active' : 'admin-nav__link') ?>"
               href="<?= e(url('/admin/users')) ?>"<?php if (is_current('/admin/users')): ?> aria-current="page"<?php endif; ?>>Utilizatori</a>
          </li>
          <li>
            <a class="<?= e(is_current('/admin/orders') ? 'admin-nav__link is-active' : 'admin-nav__link') ?>"
               href="<?= e(url('/admin/orders')) ?>"<?php if (is_current('/admin/orders')): ?> aria-current="page"<?php endif; ?>>Comenzi</a>
          </li>
          <li>
            <a class="admin-nav__link" href="<?= e(url('/')) ?>">Înapoi la magazin</a>
          </li>
        </ul>
      </nav>
    </aside>
    <main id="main" class="admin-layout__content">
      <?= $this->partial('partials/flash') ?>
      <?= $content ?>
    </main>
  </div>
  <?= $this->partial('partials/footer') ?>
</body>
</html>
