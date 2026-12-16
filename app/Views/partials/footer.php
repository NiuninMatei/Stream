<?php
/**
 * Subsolul site-ului: linkuri utile și nota despre proiect.
 *
 * @var ?App\Models\User $currentUser
 */
?>
<footer class="site-footer">
  <div class="site-footer__inner container">
    <nav aria-label="Linkuri din subsol">
      <ul class="site-footer__links">
        <li><a href="<?= e(url('/store')) ?>">Magazin</a></li>
        <li><a href="<?= e(url('/about')) ?>">Despre</a></li>
        <?php if ($currentUser !== null): ?>
          <li><a href="<?= e(url('/orders')) ?>">Comenzile mele</a></li>
        <?php endif; ?>
        <li><a href="<?= e(url('/health')) ?>">Starea aplicației</a></li>
      </ul>
    </nav>
    <p class="site-footer__note">Stream este un proiect de facultate la disciplina „Dezvoltarea aplicațiilor WEB”. Toate jocurile sunt fictive, iar plățile sunt simulate.</p>
    <p class="site-footer__copy">© 2026 Stream</p>
  </div>
</footer>
