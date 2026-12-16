<?php
/**
 * Mesajele flash ale cererii anterioare (succes, eroare, informare); fiecare se poate închide.
 * Mesajele de eroare au role="alert", ca cititoarele de ecran să le anunțe imediat.
 */
$messages = flash_messages();
?>
<?php if ($messages !== []): ?>
  <div class="alerts">
    <?php foreach ($messages as $flash): ?>
      <div class="alert alert--<?= e($flash['type']) ?>" role="<?= e($flash['type'] === 'error' ? 'alert' : 'status') ?>">
        <p class="alert__text"><?= e($flash['message']) ?></p>
        <button type="button" class="alert__close" data-dismiss="alert" aria-label="Închide mesajul">&times;</button>
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>
